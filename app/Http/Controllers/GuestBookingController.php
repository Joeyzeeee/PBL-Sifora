<?php

namespace App\Http\Controllers;

use App\Models\BookingDocument;
use App\Models\Booking;
use App\Models\Facility;
use App\Models\GuestApplicant;
use App\Notifications\GuestTrackingLink;
use App\Services\Booking\GuestBookingService;
use App\Services\Booking\MidtransSnapService;
use App\Support\FacilityAvailability;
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
        $facilities = Facility::query()->active()->where('allow_external', true)->orderBy('name')->get();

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
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
        ]);
        $facility = Facility::query()->active()->where('allow_external', true)->findOrFail($data['facility_id']);
        [$window, $errors] = FacilityAvailability::parseWindow($data['booking_date'], $data['start_time'], $data['end_time']);
        if ($errors) {
            return response()->json(['status' => 'invalid', 'message' => reset($errors)], 422);
        }
        $reason = FacilityAvailability::reason($facility, $window['start'], $window['end']);
        return response()->json([
            'status' => $reason ?? 'available',
            'message' => match ($reason) {
                FacilityAvailability::REASON_PENDING => 'Ada pengajuan lain. Anda tetap dapat mengajukan, tetapi jadwal belum dijamin.',
                FacilityAvailability::REASON_HELD => 'Jadwal sedang ditahan sementara untuk pembayaran.',
                FacilityAvailability::REASON_BLOCKED => 'Jadwal diblokir untuk pemeliharaan.',
                FacilityAvailability::REASON_BOOKED => 'Jadwal sudah terisi.',
                FacilityAvailability::REASON_CLOSED_HOURS => 'Jadwal berada di luar jam operasional fasilitas.',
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
                ->notify(new GuestTrackingLink($result['booking']->booking_code, $url));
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
            ? Booking::with('facility')->where('booking_code', $code)
                ->where('applicant_type', 'external')->whereNull('user_id')->first()
            : null;

        return response()->view('public.guest-track-index', compact('code', 'searched', 'invalid', 'booking'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function track(string $token): \Illuminate\Http\Response
    {
        $guest = $this->findGuest($token);
        $booking = $guest->booking->load(['facility', 'documents', 'statusHistories', 'payments']);

        return response()->view('public.guest-track', compact('booking', 'guest', 'token'))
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
        $payment = $booking->payments()->where('status', 'pending')->latest()->firstOrFail();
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
        return GuestApplicant::with('booking')->where('tracking_token_hash', hash('sha256', $token))->firstOrFail();
    }
}
