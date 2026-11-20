<?php

namespace App\Http\Controllers;

use App\Jobs\SendGuestInvoiceEmail;
use App\Models\Booking;
use App\Models\BookingDocument;
use App\Models\Facility;
use App\Models\GuestApplicant;
use App\Notifications\GuestTrackingLink;
use App\Notifications\GuestTrackingLinkRenewed;
use App\Services\Booking\BookingWorkflowService;
use App\Services\Booking\GuestBookingRevisionService;
use App\Services\Booking\GuestBookingService;
use App\Services\Booking\GuestPaymentNoticeService;
use App\Services\Booking\GuestPermitAccess;
use App\Services\Booking\MidtransSnapService;
use App\Services\Booking\OfficialDocumentDataFactory;
use App\Services\Booking\PermitService;
use App\Support\FacilityAvailability;
use App\Support\GuestBookingWindows;
use App\Support\GuestPaymentReturnAccess;
use App\Support\SimplePdf;
use App\Support\StagingDemoMode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class GuestBookingController extends Controller
{
    /**
     * Mengambil data fasilitas Graha secara konsisten.
     */
    protected function resolveGrahaFacility(): ?Facility
    {
        $grahaCode = (string) (config('sifora.graha_facility_code') ?: 'GRH-01');

        $graha = Facility::query()
            ->where(function ($q) use ($grahaCode) {
                $q->where('code', $grahaCode)
                    ->orWhereRaw('UPPER(code) = ?', [strtoupper($grahaCode)]);
            })
            ->first();

        if (! $graha) {
            $graha = Facility::query()
                ->where('code', 'LIKE', '%GRH%')
                ->orWhere('name', 'LIKE', '%Graha%')
                ->first();
        }

        return $graha;
    }

    public function create(Request $request): View
    {
        $request->session()->put('guest_submission_key', (string) Str::uuid());
        $graha = $this->resolveGrahaFacility();
        $facilities = ($graha && $graha->status === Facility::STATUS_ACTIVE && $graha->allow_external)
            ? collect([$graha])
            : collect();

        return view('public.guest-booking', [
            'graha' => $graha,
            'facilities' => $facilities,
            'submissionKey' => $request->session()->get('guest_submission_key'),
            'stagingDemo' => app(StagingDemoMode::class)->enabled(),
        ]);
    }

    public function availability(Request $request): JsonResponse
    {
        $graha = $this->resolveGrahaFacility();
        if (! $request->filled('facility_id') && $graha) {
            $request->merge(['facility_id' => $graha->id]);
        }

        $data = $request->validate([
            'facility_id' => ['required', 'uuid', 'exists:facilities,id'],
            'booking_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:booking_date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
        ]);
        $facility = Facility::query()->active()->where('allow_external', true)->findOrFail($data['facility_id']);
        if (! $facility->isGraha()) {
            return response()->json(['status' => 'invalid', 'message' => 'Peminjaman eksternal hanya diperbolehkan untuk gedung Graha.'], 422);
        }
        try {
            $windows = GuestBookingWindows::fromInput($data);
        } catch (ValidationException $exception) {
            return response()->json(['status' => 'invalid', 'message' => collect($exception->errors())->flatten()->first()], 422);
        }
        $reason = null;
        foreach ($windows as $window) {
            $dailyReason = FacilityAvailability::reason($facility, $window['start'], $window['end']);
            if ($dailyReason === FacilityAvailability::REASON_PENDING) {
                $reason = $dailyReason;
            }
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

    protected function validationMessages(): array
    {
        return [
            'name.required' => 'Nama lengkap / PIC wajib diisi.',
            'name.min' => 'Nama lengkap / PIC minimal 3 karakter.',
            'name.max' => 'Nama lengkap / PIC maksimal 150 karakter.',
            'email.required' => 'Alamat email aktif wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'phone.required' => 'Nomor telepon / WhatsApp wajib diisi.',
            'identity_type.required' => 'Jenis identitas wajib dipilih.',
            'identity_number.required' => 'Nomor identitas wajib diisi.',
            'identity_number.min' => 'Nomor identitas minimal 3 karakter.',
            'institution_name.required' => 'Nama instansi / lembaga wajib diisi.',
            'facility_id.required' => 'Fasilitas Graha belum dipilih.',
            'facility_id.exists' => 'Fasilitas yang dipilih tidak terdaftar di sistem.',
            'event_name.required' => 'Nama kegiatan wajib diisi.',
            'event_name.min' => 'Nama kegiatan minimal 3 karakter.',
            'purpose.required' => 'Tujuan penggunaan wajib diisi.',
            'purpose.min' => 'Tujuan penggunaan minimal 5 karakter.',
            'participant_count.required' => 'Jumlah peserta wajib diisi.',
            'participant_count.min' => 'Jumlah peserta minimal 1 orang.',
            'booking_date.required' => 'Tanggal mulai peminjaman wajib diisi.',
            'booking_date.date_format' => 'Format tanggal mulai harus YYYY-MM-DD.',
            'end_date.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
            'start_time.required' => 'Jam mulai kegiatan wajib diisi.',
            'end_time.required' => 'Jam selesai kegiatan wajib diisi.',
            'terms_accepted.accepted' => 'Anda harus menyetujui ketentuan dan tata tertib penggunaan fasilitas Graha.',
        ];
    }

    public function store(Request $request, GuestBookingService $service): RedirectResponse
    {
        $graha = $this->resolveGrahaFacility();
        if (! $request->filled('facility_id') && $graha) {
            $request->merge(['facility_id' => $graha->id]);
        }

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
        ], $this->validationMessages());

        if (! hash_equals((string) $request->session()->get('guest_submission_key'), $data['submission_key'])) {
            abort(419, 'Form telah digunakan. Buka kembali halaman pengajuan.');
        }

        $data['_staging_demo'] = app(StagingDemoMode::class)->enabled();
        $result = $service->submit($data, $data['submission_key']);
        $request->session()->forget('guest_submission_key');
        $url = route('guest.track', $result['token']);

        try {
            Notification::route('mail', $data['email'])
                ->notify(new GuestTrackingLink($result['booking']->booking_code, $url,
                    route('guest.email.verify', $result['verificationToken']),
                    app(StagingDemoMode::class)->isDemoBooking($result['booking'])));
        } catch (\Throwable $exception) {
            report($exception);
        }

        return redirect()->to($url.'?submitted=1');
    }

    public function trackIndex(Request $request, GuestPaymentReturnAccess $returnAccess): Response
    {
        if (! $request->has('kode') && $returnBooking = $returnAccess->booking($request)) {
            return $this->renderTracking($returnBooking->guestApplicant, null, true);
        }

        $input = $request->query('kode');
        $code = is_string($input) ? strtoupper(trim($input)) : '';
        $searched = $input !== null;
        $invalid = $searched && ! preg_match('/^EXT-\d{8}-[A-Z0-9]{6}$/D', $code);
        $booking = $searched && ! $invalid
            ? Booking::with(['facility', 'invoices:id,booking_id,status', 'payments'])->where('booking_code', $code)
                ->where('applicant_type', 'external')->whereNull('user_id')->first()
            : null;

        // Sinkronisasi status pembayaran dengan Midtrans jika masih awaiting_payment
        if ($booking && in_array($booking->status, ['awaiting_payment', 'waiting_payment'], true)) {
            $pendingPayment = $booking->payments()->where('status', 'pending')->latest()->first();
            if ($pendingPayment && app(MidtransSnapService::class)->syncPaymentStatus($pendingPayment)) {
                $booking = $booking->fresh(['facility', 'invoices:id,booking_id,status']);
            }
        }
        $permitAvailable = $booking && app(GuestPermitAccess::class)->documentFor($booking) !== null;
        $permitDownloadUrl = null;

        return response()->view('public.guest-track-index', compact('code', 'searched', 'invalid', 'booking', 'permitAvailable', 'permitDownloadUrl'))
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
                    $verificationToken ? route('guest.email.verify', $verificationToken) : null,
                    app(StagingDemoMode::class)->isDemoBooking($guest->booking),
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
                SendGuestInvoiceEmail::dispatch($invoice->id);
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

        $graha = $guest->booking->facility ?: $this->resolveGrahaFacility();
        $facilities = ($graha && $graha->status === Facility::STATUS_ACTIVE && $graha->allow_external)
            ? collect([$graha])
            : collect();

        return view('public.guest-booking', [
            'graha' => $graha,
            'facilities' => $facilities,
            'submissionKey' => $request->session()->get('guest_revision_key'),
            'revisionBooking' => $guest->booking->load('guestApplicant'),
            'revisionToken' => $token,
            'stagingDemo' => app(StagingDemoMode::class)->isDemoBooking($guest->booking),
        ]);
    }

    public function updateRevision(Request $request, string $token, GuestBookingRevisionService $service): RedirectResponse
    {
        $guest = $this->findGuest($token);
        $graha = $guest->booking->facility ?: $this->resolveGrahaFacility();
        if (! $request->filled('facility_id') && $graha) {
            $request->merge(['facility_id' => $graha->id]);
        }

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
        ], $this->validationMessages());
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
                    route('guest.email.verify', $result['verificationToken']),
                    app(StagingDemoMode::class)->isDemoBooking($guest->booking),
                ));
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        return redirect()->route('guest.track', ['token' => $activeToken, 'revised' => 1]);
    }

    public function track(string $token): Response
    {
        $guest = $this->findGuest($token);

        return $this->renderTracking($guest, $token);
    }

    public function trackByEmail(Booking $booking): Response
    {
        abort_unless($booking->isGuestExternalRental() && $booking->guestApplicant, 404);

        return $this->renderTracking($booking->guestApplicant, null);
    }

    private function renderTracking(GuestApplicant $guest, ?string $token, bool $paymentReturn = false): Response
    {
        $booking = $guest->booking;

        // Sinkronisasi status pembayaran dengan Midtrans jika masih awaiting_payment
        if (in_array($booking->status, ['awaiting_payment', 'waiting_payment'], true)) {
            $pendingPayment = $booking->payments()->where('status', 'pending')->latest()->first();
            if ($pendingPayment && app(MidtransSnapService::class)->syncPaymentStatus($pendingPayment)) {
                $booking = $guest->booking->fresh();
            }
        }

        $booking = $booking->load(['facility', 'documents', 'statusHistories', 'payments', 'invoices.payment']);
        $invoice = $booking->invoices->first();
        if ($invoice && $invoice->pdf_path && ! Storage::disk('local')->exists($invoice->pdf_path)) {
            try {
                $invoice->loadMissing(['booking.guestApplicant', 'booking.facility', 'booking.sessions', 'payment']);
                $pdf = SimplePdf::renderInvoice(app(OfficialDocumentDataFactory::class)->invoice($invoice));
                Storage::disk('local')->put($invoice->pdf_path, $pdf);
            } catch (\Throwable $exception) {
                report($exception);
            }
        }
        $downloadUrl = $invoice ? URL::temporarySignedRoute('guest.invoice.download', now()->addMinutes(30), ['invoice' => $invoice->id]) : null;
        $payUrl = $invoice ? URL::temporarySignedRoute('guest.invoice.pay', now()->addMinutes(30), ['invoice' => $invoice->id]) : null;

        $paymentVerified = $booking->status === 'approved'
            && $booking->payments->contains('status', 'paid')
            && $booking->invoices->contains('status', 'paid');
        $permitRecoveryFailed = false;
        $permit = app(GuestPermitAccess::class)->documentFor($booking);
        if ($paymentVerified && ! $permit) {
            try {
                app(PermitService::class)->issueIfReady($booking);
                $booking = $booking->fresh(['facility', 'documents', 'statusHistories', 'payments', 'invoices.payment']);
                $invoice = $booking->invoices->first();
                $permit = app(GuestPermitAccess::class)->documentFor($booking);
                if ($permit) {
                    app(GuestPaymentNoticeService::class)->sendIfReady($booking);
                }
            } catch (\Throwable $exception) {
                $permitRecoveryFailed = true;
                report($exception);
            }
        }
        $permitDownloadUrl = $permit ? URL::temporarySignedRoute(
            'guest.public.permit.download', now()->addMinutes(30), ['booking' => $booking->id, 'document' => $permit->id]
        ) : null;

        $paymentConfirmationPending = $paymentReturn
            && in_array($booking->status, ['awaiting_payment', 'waiting_payment'], true)
            && $booking->payments->contains('status', 'pending');

        return response()->view('public.guest-track', compact(
            'booking', 'guest', 'token', 'invoice', 'downloadUrl', 'payUrl', 'permitDownloadUrl',
            'paymentReturn', 'paymentVerified', 'paymentConfirmationPending', 'permitRecoveryFailed'
        ))
            ->header('Cache-Control', 'private, no-store')
            ->header('Referrer-Policy', 'no-referrer');
    }

    public function download(string $token, BookingDocument $document): BinaryFileResponse
    {
        $guest = $this->findGuest($token);
        abort_unless($document->booking_id === $guest->booking_id, 404);
        if ($document->document_type === 'surat_izin') {
            $valid = app(GuestPermitAccess::class)->documentFor($guest->booking);
            abort_unless($valid && $valid->id === $document->id, 404);
        }
        abort_unless(Storage::disk('local')->exists($document->file_path), 404);

        return response()->download(Storage::disk('local')->path($document->file_path), $document->original_name, [
            'Cache-Control' => 'private, no-store',
            'Referrer-Policy' => 'no-referrer',
        ]);
    }

    public function downloadPublicPermit(Booking $booking, BookingDocument $document): BinaryFileResponse
    {
        $validDocument = app(GuestPermitAccess::class)->documentFor($booking);
        abort_unless($validDocument && $validDocument->id === $document->id, 404);

        return response()->download(Storage::disk('local')->path($document->file_path), 'Surat-Izin-'.$booking->booking_code.'.pdf', [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, no-store',
            'Referrer-Policy' => 'no-referrer',
        ]);
    }

    public function preparePayment(
        Request $request,
        string $token,
        MidtransSnapService $gateway,
        GuestPaymentReturnAccess $returnAccess,
    ): RedirectResponse {
        $guest = $this->findGuest($token);
        $booking = $guest->booking;
        abort_unless($booking->status === 'awaiting_payment' && $booking->payment_due_at?->isFuture(), 409);
        $invoice = $booking->invoices()->where('status', 'issued')->first();
        abort_unless($invoice && $invoice->due_at->isFuture(), 409);
        abort_unless($booking->approvals()->where('role_name', 'bau')->where('status', 'approved')->exists()
            && $booking->approvals()->where('role_name', 'leadership')->where('status', 'approved')->exists(), 409);
        $payment = $booking->payments()->whereKey($invoice->payment_id)->where('status', 'pending')->firstOrFail();
        abort_unless((int) $payment->amount === (int) $invoice->total, 409);

        // Jika MIDTRANS_SERVER_KEY belum diisi (lingkungan development lokal)
        if (! config('services.midtrans.server_key')) {
            return DB::transaction(function () use ($invoice, $payment, $booking) {
                $payment->update([
                    'status' => 'paid',
                    'transaction_id' => 'SIMULATED-'.time(),
                    'payment_type' => 'bank_transfer_simulation',
                    'paid_at' => now(),
                ]);
                $invoice->update([
                    'status' => 'paid',
                    'paid_at' => now(),
                ]);

                app(BookingWorkflowService::class)->changeStatus(
                    $booking,
                    'approved',
                    null,
                    'Pembayaran diverifikasi secara otomatis (Simulasi Pembayaran Lokal).'
                );
                $booking->update(['approved_at' => now()]);

                $fresh = Booking::with(['guestApplicant', 'facility', 'approvals.approver', 'sessions'])->find($booking->id);
                $permit = app(PermitService::class)->issueIfReady($fresh);

                if ($permit) {
                    $notices = app(GuestPaymentNoticeService::class);
                    $notices->markPending($payment);
                    DB::afterCommit(function () use ($notices, $fresh): void {
                        try {
                            $notices->sendIfReady($fresh);
                        } catch (\Throwable $exception) {
                            report($exception);
                        }
                    });
                }

                return back()->with('status', 'Pembayaran berhasil diselesaikan (Simulasi Lokal)! Surat Izin telah resmi diterbitkan.');
            });
        }

        try {
            $payment = $gateway->initiate($payment);
            $returnAccess->grant($request, $payment);
        } catch (\Throwable $exception) {
            report($exception);

            return back()->withErrors(['payment' => 'Gagal memproses pembayaran Midtrans: '.$exception->getMessage()]);
        }

        return redirect()->away($payment->redirect_url);
    }

    private function findGuest(string $token): GuestApplicant
    {
        $guest = GuestApplicant::with('booking')->where('tracking_token_hash', hash('sha256', $token))->firstOrFail();
        abort_if($guest->tracking_expires_at?->isPast(), 410, 'Tautan lacak pribadi telah kedaluwarsa. Minta tautan baru melalui email terdaftar.');

        return $guest;
    }
}
