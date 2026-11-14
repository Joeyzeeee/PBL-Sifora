<?php

namespace App\Http\Controllers;

use App\Models\BookingDocument;
use App\Models\Booking;
use App\Models\Facility;
use App\Models\GuestApplicant;
use App\Notifications\GuestTrackingLink;
use App\Notifications\GuestTrackingLinkRenewed;
use App\Services\Booking\GuestBookingService;
use App\Services\Booking\GuestBookingRevisionService;
use App\Services\Booking\MidtransSnapService;
use App\Support\FacilityAvailability;
use App\Support\GuestBookingWindows;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class GuestBookingController extends Controller
{
    public function create(Request $request): View
    {
        $request->session()->put('guest_submission_key', (string) Str::uuid());
        $facilities = Facility::query()->active()->where('allow_external', true)
            ->where('code', config('sifora.graha_facility_code'))->get();

        return view('public.guest-booking', [
            'facilities' => $facilities,
            'submissionKey' => $request->session()->get('guest_submission_key'),
        ]);
    }

    public function availability(Request $request): \Illuminate\Http\JsonResponse
    {
        $data = $request->validate([
            'facility_id' => ['required', 'uuid', 'exists:facilities,id'],
            'booking_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:booking_date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
        ]);
        $facility = Facility::query()->active()->where('allow_external', true)
            ->where('code', config('sifora.graha_facility_code'))->findOrFail($data['facility_id']);
        try {
            $windows = GuestBookingWindows::fromInput($data);
        } catch (\Illuminate\Validation\ValidationException $exception) {
            return response()->json(['status' => 'invalid', 'message' => collect($exception->errors())->flatten()->first()], 422);
        }
        $reason = null;
        foreach ($windows as $window) {
            $dailyReason = FacilityAvailability::reason($facility, $window['start'], $window['end']);
            if ($dailyReason === FacilityAvailability::REASON_PENDING) $reason = $dailyReason;
            if ($dailyReason && $dailyReason !== FacilityAvailability::REASON_PENDING) {
                $reason = $dailyReason;
                break;
            }
        }
        return response()->json([
            'status' => $reason ?? 'available',
            'message' => match ($reason) {
                FacilityAvailability::REASON_PENDING => 'Ada pengajuan lain. Anda tetap dapat mengajukan, tetapi jadwal belum dijamin.',
                FacilityAvailability::REASON_HELD => 'Jadwal sedang ditahan sementara untuk pembayaran.',
                FacilityAvailability::REASON_BLOCKED => 'Jadwal diblokir untuk pemeliharaan.',
                FacilityAvailability::REASON_BOOKED => 'Jadwal sudah terisi.',
                FacilityAvailability::REASON_CLOSED_HOURS => 'Jadwal berada di luar jam operasional fasilitas.',
                FacilityAvailability::REASON_INACTIVE => 'Fasilitas sedang tidak aktif.',
                default => 'Jadwal tersedia.',
            },
        ]);
    }

    public function store(Request $request, GuestBookingService $service): RedirectResponse
    {
        $data = $request->validate([
            'submission_key' => ['required', 'uuid'],
            'name' => ['required', 'string', 'min:3', 'max:150'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'identity_type' => ['required', 'in:ktp,passport,sim,lainnya'],
            'identity_number' => ['required', 'string', 'min:3', 'max:80'],
            'institution_name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'facility_id' => ['required', 'uuid', 'exists:facilities,id'],
            'event_name' => ['required', 'string', 'min:3', 'max:255'],
            'event_description' => ['nullable', 'string', 'max:2000'],
            'purpose' => ['required', 'string', 'min:5', 'max:1000'],
            'participant_count' => ['required', 'integer', 'min:1'],
            'booking_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:booking_date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'terms_accepted' => ['accepted'],
        ]);

        if (! hash_equals((string) $request->session()->get('guest_submission_key'), $data['submission_key'])) {
            abort(419, 'Form telah digunakan. Buka kembali halaman pengajuan.');
        }

        $result = $service->submit($data, $data['submission_key']);
        $request->session()->forget('guest_submission_key');
        $url = route('guest.track', $result['token']);

        try {
            Notification::route('mail', $data['email'])
                ->notify(new GuestTrackingLink($result['booking']->booking_code, $url,
                    route('guest.email.verify', $result['verificationToken'])));
        } catch (\Throwable $exception) {
            report($exception);
        }

        return redirect()->to($url.'?submitted=1');
    }

    public function trackIndex(Request $request): \Illuminate\Http\Response
    {
        $input = $request->query('kode');
        $code = is_string($input) ? strtoupper(trim($input)) : '';
        $searched = $input !== null;
        $invalid = $searched && ! preg_match('/^EXT-\d{8}-[A-Z0-9]{6}$/D', $code);
        $booking = $searched && ! $invalid
            ? Booking::with(['facility', 'invoices:id,booking_id,status'])->where('booking_code', $code)
                ->where('applicant_type', 'external')->whereNull('user_id')->first()
            : null;
        $permit = $booking?->documents()->where('document_type', 'surat_izin')->first();
        $permitAvailable = $permit && Storage::disk('local')->exists($permit->file_path);

        return response()->view('public.guest-track-index', compact('code', 'searched', 'invalid', 'booking', 'permitAvailable'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function renewTracking(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'regex:/^EXT-\\d{8}-[A-Z0-9]{6}$/D'],
            'email' => ['required', 'email', 'max:255'],
        ]);
        $guest = GuestApplicant::whereHas('booking', fn ($query) => $query->where('booking_code', $data['code'])
            ->where('applicant_type', 'external')->whereNull('user_id'))
            ->whereRaw('LOWER(email) = ?', [mb_strtolower($data['email'])])->first();
        if ($guest) {
            $token = Str::random(48);
            $verificationToken = $guest->email_verified_at ? null : Str::random(48);
            try {
                Notification::route('mail', $guest->email)->notify(new GuestTrackingLinkRenewed(
                    $guest->booking->booking_code,
                    route('guest.track', $token),
                    $verificationToken ? route('guest.email.verify', $verificationToken) : null
                ));
                GuestApplicant::whereKey($guest->id)->where('tracking_token_hash', $guest->tracking_token_hash)
                    ->update([
                        'tracking_token_hash' => hash('sha256', $token),
                        'tracking_expires_at' => now()->addDays(90),
                        'email_verification_token_hash' => $verificationToken ? hash('sha256', $verificationToken) : $guest->email_verification_token_hash,
                        'email_verification_expires_at' => $verificationToken ? now()->addDays(2) : $guest->email_verification_expires_at,
                    ]);
            } catch (\Throwable $exception) {
                report($exception);
            }
        }
        return back()->with('tracking_renew_status', 'Permintaan diproses. Jika data cocok dan layanan email tersedia, tautan baru akan masuk ke email PIC atau Mailpit lokal. Jika belum masuk, periksa layanan email lalu coba lagi.');
    }

    public function verifyEmail(string $token): RedirectResponse
    {
        $guest = GuestApplicant::where('email_verification_token_hash', hash('sha256', $token))->firstOrFail();
        abort_unless($guest->email_verification_expires_at?->isFuture(), 410);
        $guest->update([
            'email_verified_at' => now(),
            'email_verification_token_hash' => null,
            'email_verification_expires_at' => null,
        ]);
        foreach ($guest->booking->invoices()->where('email_status', 'waiting_verification')->get() as $invoice) {
            try {
                \App\Jobs\SendGuestInvoiceEmail::dispatch($invoice->id);
            } catch (\Throwable $exception) {
                report($exception);
            }
        }
        return redirect()->route('guest.track.index', ['kode' => $guest->booking->booking_code])
            ->with('status', 'Alamat email berhasil diverifikasi. Simpan tautan pribadi dari email untuk melihat dokumen dan tagihan.');
    }

    public function revisionForm(Request $request, string $token): View
    {
        $guest = $this->findGuest($token);
        abort_unless($guest->booking->status === 'revision_required', 409);
        $request->session()->put('guest_revision_key', (string) Str::uuid());
        return view('public.guest-booking', [
            'facilities' => Facility::query()->active()->whereKey($guest->booking->facility_id)->get(),
            'submissionKey' => $request->session()->get('guest_revision_key'),
            'revisionBooking' => $guest->booking->load('guestApplicant'),
            'revisionToken' => $token,
        ]);
    }

    public function updateRevision(Request $request, string $token, GuestBookingRevisionService $service): RedirectResponse
    {
        $guest = $this->findGuest($token);
        $data = $request->validate([
            'submission_key' => ['required', 'uuid'],
            'name' => ['required', 'string', 'min:3', 'max:150'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'identity_type' => ['required', 'in:ktp,passport,sim,lainnya'],
            'identity_number' => ['required', 'string', 'min:3', 'max:80'],
            'institution_name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'facility_id' => ['required', 'uuid', 'exists:facilities,id'],
            'event_name' => ['required', 'string', 'min:3', 'max:255'],
            'event_description' => ['nullable', 'string', 'max:2000'],
            'purpose' => ['required', 'string', 'min:5', 'max:1000'],
            'participant_count' => ['required', 'integer', 'min:1'],
            'booking_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:booking_date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'terms_accepted' => ['accepted'],
        ]);
        if (! hash_equals((string) $request->session()->get('guest_revision_key'), $data['submission_key'])) {
            abort(419, 'Form revisi telah digunakan. Buka kembali tautan pribadi pengajuan.');
        }
        $result = $service->revise($guest, $data);
        $request->session()->forget('guest_revision_key');
        $activeToken = $result['trackingToken'] ?? $token;
        if ($result['verificationToken']) {
            try {
                Notification::route('mail', $data['email'])->notify(new GuestTrackingLink(
                    $guest->booking->booking_code, route('guest.track', $activeToken),
                    route('guest.email.verify', $result['verificationToken'])
                ));
            } catch (\Throwable $exception) {
                report($exception);
            }
        }
        return redirect()->route('guest.track', ['token' => $activeToken, 'revised' => 1]);
    }

    public function track(string $token): \Illuminate\Http\Response
    {
        $guest = $this->findGuest($token);
        $booking = $guest->booking->load(['facility', 'documents', 'statusHistories', 'payments', 'invoices.payment']);
        $invoice = $booking->invoices->first();
        $downloadUrl = $invoice ? \Illuminate\Support\Facades\URL::temporarySignedRoute('guest.invoice.download', now()->addMinutes(30), ['invoice' => $invoice->id]) : null;
        $payUrl = $invoice ? \Illuminate\Support\Facades\URL::temporarySignedRoute('guest.invoice.pay', now()->addMinutes(30), ['invoice' => $invoice->id]) : null;

        return response()->view('public.guest-track', compact('booking', 'guest', 'token', 'invoice', 'downloadUrl', 'payUrl'))
            ->header('Cache-Control', 'private, no-store')
            ->header('Referrer-Policy', 'no-referrer');
    }

    public function download(string $token, BookingDocument $document): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        $guest = $this->findGuest($token);
        abort_unless($document->booking_id === $guest->booking_id, 404);
        abort_unless(Storage::disk('local')->exists($document->file_path), 404);

        return response()->download(Storage::disk('local')->path($document->file_path), $document->original_name, [
            'Cache-Control' => 'private, no-store',
            'Referrer-Policy' => 'no-referrer',
        ]);
    }

    public function preparePayment(string $token, MidtransSnapService $gateway): RedirectResponse
    {
        $guest = $this->findGuest($token);
        $booking = $guest->booking;
        abort_unless($booking->status === 'awaiting_payment' && $booking->payment_due_at?->isFuture(), 409);
        $invoice = $booking->invoices()->where('status', 'issued')->first();
        abort_unless($invoice && $invoice->due_at->isFuture(), 409);
        abort_unless($booking->approvals()->where('role_name', 'bau')->where('status', 'approved')->exists()
            && $booking->approvals()->where('role_name', 'leadership')->where('status', 'approved')->exists(), 409);
        $payment = $booking->payments()->whereKey($invoice->payment_id)->where('status', 'pending')->firstOrFail();
        abort_unless((int) $payment->amount === (int) $invoice->total, 409);
        try {
            $gateway->initiate($payment);
        } catch (\Throwable $exception) {
            report($exception);
            return back()->withErrors(['payment' => 'Tautan pembayaran belum dapat dibuat. Silakan coba lagi beberapa saat.']);
        }

        return back();
    }

    private function findGuest(string $token): GuestApplicant
    {
        $guest = GuestApplicant::with('booking')->where('tracking_token_hash', hash('sha256', $token))->firstOrFail();
        abort_if($guest->tracking_expires_at?->isPast(), 410, 'Tautan lacak pribadi telah kedaluwarsa. Minta tautan baru melalui email terdaftar.');
        return $guest;
    }
}
