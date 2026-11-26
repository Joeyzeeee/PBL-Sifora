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
use App\Services\Booking\BookingDocumentService;
use App\Services\Booking\GuestBookingRevisionService;
use App\Services\Booking\GuestBookingService;
use App\Services\Booking\GuestPaymentNoticeService;
use App\Services\Booking\GuestPermitAccess;
use App\Services\Booking\MidtransSnapService;
use App\Services\Booking\OfficialDocumentDataFactory;
use App\Services\Booking\PermitDocumentIdentity;
use App\Services\Booking\PermitService;
use App\Support\EmailDeliveryGuard;
use App\Support\FacilityAvailability;
use App\Support\GuestBookingWindows;
use App\Support\GuestPaymentReturnAccess;
use App\Support\SimplePdf;
use App\Support\StagingDemoMode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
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
        return Facility::query()->where('code', Facility::grahaCode())->first();
    }

    public function create(Request $request): View
    {
        $request->session()->put('guest_submission_key', (string) Str::uuid());
        $grahaCode = Facility::grahaCode();
        $graha = $this->resolveGrahaFacility();
        $facilities = ($graha && $graha->status === Facility::STATUS_ACTIVE && $graha->allow_external)
            ? collect([$graha])
            : collect();

        $grahaIssueReason = match (true) {
            ! $graha => 'not_configured',
            $graha->status === Facility::STATUS_MAINTENANCE => 'maintenance',
            $graha->status !== Facility::STATUS_ACTIVE || ! $graha->allow_external => 'unavailable',
            default => null,
        };

        return view('public.guest-booking', [
            'graha' => $graha,
            'grahaCode' => $grahaCode,
            'grahaIssueReason' => $grahaIssueReason,
            'facilities' => $facilities,
            'submissionKey' => $request->session()->get('guest_submission_key'),
            'stagingDemo' => app(StagingDemoMode::class)->enabled(),
        ]);
    }

    public function availability(Request $request): JsonResponse
    {
        $graha = $this->resolveGrahaFacility();
        if (! $request->filled('facility_id') && ! $graha) {
            return response()->json([
                'status' => 'invalid',
                'message' => 'Gedung Graha belum terkonfigurasi di katalog (kode target: '.Facility::grahaCode().'). Silakan hubungi admin BAU.',
            ], 422);
        }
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
        $selectedFacility = Facility::query()->find($data['facility_id']);
        if ($selectedFacility && $selectedFacility->isGraha() && $selectedFacility->status === Facility::STATUS_MAINTENANCE) {
            return response()->json([
                'status' => FacilityAvailability::REASON_INACTIVE,
                'message' => 'Gedung Graha sedang dalam pemeliharaan (maintenance) dan sementara tidak tersedia.',
            ], 422);
        }
        if ($selectedFacility && $selectedFacility->isGraha() && ($selectedFacility->status !== Facility::STATUS_ACTIVE || ! $selectedFacility->allow_external)) {
            return response()->json([
                'status' => FacilityAvailability::REASON_INACTIVE,
                'message' => 'Gedung Graha saat ini belum dibuka untuk pengajuan eksternal.',
            ], 422);
        }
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
        if ($request->filled('website_url')) {
            abort(422, 'Permintaan tidak dapat diproses.');
        }

        $graha = $this->resolveGrahaFacility();
        if (! $request->filled('facility_id') && ! $graha) {
            throw ValidationException::withMessages([
                'facility_id' => 'Gedung Graha belum terkonfigurasi di katalog (kode target: '.Facility::grahaCode().'). Silakan hubungi admin BAU.',
            ]);
        }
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
            'supporting_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:'.BookingDocumentService::MAX_FILE_SIZE_KB],
        ], $this->validationMessages());

        if (! hash_equals((string) $request->session()->get('guest_submission_key'), $data['submission_key'])) {
            abort(419, 'Form telah digunakan. Buka kembali halaman pengajuan.');
        }

        $data['_staging_demo'] = app(StagingDemoMode::class)->enabled();
        $result = $service->submit($data, $data['submission_key']);
        $request->session()->forget('guest_submission_key');
        $url = route('guest.track', $result['token']);

        try {
            $quota = EmailDeliveryGuard::authorizeAndReserveQuota(
                EmailDeliveryGuard::PURPOSE_GUEST_TRACKING_SUBMISSION,
                $data['email'],
                enforceCooldown: false,
                enforceRecipientRate: true,
            );
            if ($quota['allowed']) {
                EmailDeliveryGuard::withAuthorizedContext(
                    EmailDeliveryGuard::PURPOSE_GUEST_TRACKING_SUBMISSION,
                    [$data['email']],
                    fn () => Notification::route('mail', $data['email'])
                        ->notify(new GuestTrackingLink($result['booking']->booking_code, $url,
                            route('guest.email.verify', $result['verificationToken']),
                            app(StagingDemoMode::class)->isDemoBooking($result['booking']),
                            \App\Support\ProductionDemo::marked($result['booking'])))
                );
            }
        } catch (\Throwable $exception) {
            report($exception);
        }

        return redirect()->to($url.'?submitted=1');
    }

    public function trackIndex(Request $request, GuestPaymentReturnAccess $returnAccess): Response
    {
        $returnAccess->clear($request);

        $input = $request->query('kode');
        $code = is_string($input) ? strtoupper(trim($input)) : '';
        $searched = $input !== null;
        $invalid = $searched && ! preg_match('/^(?:DEMO-)?EXT-\d{8}-[A-Z0-9]{6}$/D', $code);
        $booking = $searched && ! $invalid
            ? Booking::where('booking_code', $code)
                ->where('applicant_type', 'external')->whereNull('user_id')->first()
            : null;

        return response()->view('public.guest-track-index', compact('code', 'searched', 'invalid', 'booking'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function renewTracking(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'regex:/^(?:DEMO-)?EXT-\\d{8}-[A-Z0-9]{6}$/D'],
            'email' => ['required', 'email', 'max:255'],
        ]);

        if (! $request->filled('website_url')) {
            $guest = GuestApplicant::whereHas('booking', fn ($query) => $query->where('booking_code', $data['code'])
                ->where('applicant_type', 'external')->whereNull('user_id'))
                ->whereRaw('LOWER(email) = ?', [mb_strtolower($data['email'])])->first();
            if ($guest) {
                if (! EmailDeliveryGuard::isRecipientAllowed($guest->email)) {
                    EmailDeliveryGuard::logBlocked('GuestTrackingLinkRenewed', $guest->email, 'Penerima tidak diizinkan oleh kebijakan pengiriman email; token lama dipertahankan.');
                } else {
                    $lock = Cache::lock("sifora:renew_tracking:{$guest->booking_id}", 30);
                    if ($lock->get()) {
                        try {
                            $freshGuest = GuestApplicant::with('booking')->find($guest->id);
                            if ($freshGuest) {
                                $quota = EmailDeliveryGuard::authorizeAndReserveQuota(
                                    EmailDeliveryGuard::PURPOSE_GUEST_TRACKING_RENEWAL,
                                    $freshGuest->email,
                                    enforceCooldown: true,
                                    enforceRecipientRate: true,
                                );
                                if ($quota['allowed']) {
                                    $token = Str::random(48);
                                    $verificationToken = $freshGuest->email_verified_at ? null : Str::random(48);
                                    $delivery = EmailDeliveryGuard::withAuthorizedContext(
                                        EmailDeliveryGuard::PURPOSE_GUEST_TRACKING_RENEWAL,
                                        [$freshGuest->email],
                                        fn () => EmailDeliveryGuard::trackMailDelivery(
                                            fn () => Notification::route('mail', $freshGuest->email)->notify(new GuestTrackingLinkRenewed(
                                                $freshGuest->booking->booking_code,
                                                route('guest.track', $token),
                                                $verificationToken ? route('guest.email.verify', $verificationToken) : null,
                                                app(StagingDemoMode::class)->isDemoBooking($freshGuest->booking),
                                                \App\Support\ProductionDemo::marked($freshGuest->booking),
                                            )),
                                            'notification'
                                        )
                                    );

                                    if ($delivery['outcome'] === 'sent') {
                                        GuestApplicant::whereKey($freshGuest->id)
                                            ->where('tracking_token_hash', $freshGuest->tracking_token_hash)
                                            ->update([
                                                'tracking_token_hash' => hash('sha256', $token),
                                                'tracking_expires_at' => now()->addDays(90),
                                                'email_verification_token_hash' => $verificationToken ? hash('sha256', $verificationToken) : $freshGuest->email_verification_token_hash,
                                                'email_verification_expires_at' => $verificationToken ? now()->addDays(2) : $freshGuest->email_verification_expires_at,
                                            ]);
                                    } else {
                                        EmailDeliveryGuard::logBlocked(
                                            'GuestTrackingLinkRenewed',
                                            $freshGuest->email,
                                            $delivery['outcome'] === 'simulated'
                                                ? 'Transport simulasi aktif; token lama dipertahankan agar tautan aktual tidak terbatalkan.'
                                                : 'Pengiriman dibatalkan guard; token lama dipertahankan.'
                                        );
                                    }
                                }
                            }
                        } catch (\Throwable $exception) {
                            report($exception);
                        } finally {
                            $lock->release();
                        }
                    }
                }
            }
        }

        $message = \App\Support\ProductionDemo::enabled()
            ? 'Permintaan diproses. Jika kode pengajuan dan email PIC cocok serta kuota layanan email tersedia, tautan lacak baru dikirim ke email tersebut.'
            : 'Permintaan diproses. Jika data cocok dan layanan email tersedia, tautan baru akan dikirim ke email PIC. Jika belum masuk, periksa kembali nanti atau hubungi BAU.';

        return back()->with('tracking_renew_status', $message);
    }

    public function verifyEmail(string $token): RedirectResponse
    {
        $guest = DB::transaction(function () use ($token): GuestApplicant {
            $guest = GuestApplicant::where('email_verification_token_hash', hash('sha256', $token))
                ->lockForUpdate()->firstOrFail();
            abort_unless($guest->email_verification_expires_at?->isFuture(), 410);
            $guest->update([
                'email_verified_at' => now(),
                'email_verification_token_hash' => null,
                'email_verification_expires_at' => null,
            ]);

            return $guest;
        });
        $guest->loadMissing('booking');
        if (! in_array($guest->booking->status, ['payment_expired', 'expired', 'cancelled', 'rejected'], true)) {
            foreach ($guest->booking->invoices()
                ->where('status', 'issued')
                ->where('email_status', 'waiting_verification')
                ->get() as $invoice) {
                if ($invoice->due_at && $invoice->due_at->isPast()) {
                    continue;
                }
                try {
                    SendGuestInvoiceEmail::dispatch($invoice->id);
                } catch (\Throwable $exception) {
                    report($exception);
                }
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
        if ($request->filled('website_url')) {
            abort(422, 'Permintaan tidak dapat diproses.');
        }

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
            'supporting_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:'.BookingDocumentService::MAX_FILE_SIZE_KB],
        ], $this->validationMessages());
        if (! hash_equals((string) $request->session()->get('guest_revision_key'), $data['submission_key'])) {
            abort(419, 'Form revisi telah digunakan. Buka kembali tautan pribadi pengajuan.');
        }
        $result = $service->revise($guest, $data);
        $request->session()->forget('guest_revision_key');
        $activeToken = $result['trackingToken'] ?? $token;
        if ($result['verificationToken']) {
            try {
                $quota = EmailDeliveryGuard::authorizeAndReserveQuota(
                    EmailDeliveryGuard::PURPOSE_GUEST_TRACKING_SUBMISSION,
                    $data['email'],
                    enforceCooldown: false,
                    enforceRecipientRate: true,
                );
                if ($quota['allowed']) {
                    EmailDeliveryGuard::withAuthorizedContext(
                        EmailDeliveryGuard::PURPOSE_GUEST_TRACKING_SUBMISSION,
                        [$data['email']],
                        fn () => Notification::route('mail', $data['email'])->notify(new GuestTrackingLink(
                            $guest->booking->booking_code, route('guest.track', $activeToken),
                            route('guest.email.verify', $result['verificationToken']),
                            app(StagingDemoMode::class)->isDemoBooking($guest->booking),
                            \App\Support\ProductionDemo::marked($guest->booking),
                        ))
                    );
                }
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        return redirect()->route('guest.track', ['token' => $activeToken, 'revised' => 1]);
    }

    public function track(string $token): Response
    {
        $guest = $this->findGuest($token);

        return $this->renderTrackingResponse($guest, $token);
    }

    public function trackByEmail(Booking $booking): Response
    {
        abort_unless($booking->isGuestExternalRental() && $booking->guestApplicant, 404);

        return $this->renderTrackingResponse($booking->guestApplicant, null);
    }

    public function renderTrackingResponse(
        GuestApplicant $guest,
        ?string $token = null,
        bool $paymentReturn = false,
        bool $syncPayment = true,
    ): Response {
        $booking = $guest->booking;

        // Sinkronisasi status pembayaran dengan Midtrans jika masih awaiting_payment
        if ($syncPayment && in_array($booking->status, ['awaiting_payment', 'waiting_payment'], true)) {
            $pendingPayment = $booking->payments()->where('status', 'pending')->latest()->first();
            if ($pendingPayment) {
                try {
                    if (app(MidtransSnapService::class)->syncPaymentStatus($pendingPayment)) {
                        $booking = $booking->fresh();
                    }
                } catch (\Throwable $exception) {
                    report($exception);
                }
            }
        }

        $booking = $booking->load(['facility', 'documents', 'statusHistories', 'payments', 'invoices.payment']);
        $invoice = $guest->email_verified_at ? $booking->invoices->first() : null;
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
        $permitDownloadUrl = $permit && $guest->email_verified_at ? URL::temporarySignedRoute(
            'guest.public.permit.download', now()->addMinutes(30), ['booking' => $booking->id, 'document' => $permit->id]
        ) : null;
        $permitIsSimulation = $permitDownloadUrl
            && app(PermitDocumentIdentity::class)->classify($booking) === PermitDocumentIdentity::SIMULATION;

        $paymentConfirmationPending = $paymentReturn
            && in_array($booking->status, ['awaiting_payment', 'waiting_payment'], true)
            && $booking->payments->contains('status', 'pending');

        return response()->view('public.guest-track', compact(
            'booking', 'guest', 'token', 'invoice', 'downloadUrl', 'payUrl', 'permitDownloadUrl',
            'paymentReturn', 'paymentVerified', 'paymentConfirmationPending', 'permitRecoveryFailed', 'permitIsSimulation'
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

        $isSimulation = app(PermitDocumentIdentity::class)->classify($booking) === PermitDocumentIdentity::SIMULATION;
        $filename = ($isSimulation ? 'Dokumen-Uji-SIFORA-' : 'Surat-Izin-').$booking->booking_code.'.pdf';

        return response()->download(Storage::disk('local')->path($document->file_path), $filename, [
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
        abort_unless($guest->email_verified_at, 403);
        $booking = $guest->booking;
        abort_unless($booking->status === 'awaiting_payment' && $booking->payment_due_at?->isFuture(), 409);
        $invoice = $booking->invoices()->where('status', 'issued')->first();
        abort_unless($invoice && $invoice->due_at->isFuture(), 409);
        abort_if(! app(\App\Support\StagingDemoMode::class)->isDemoBooking($booking)
            && app(\App\Support\StagingDemoMode::class)->isSimulationRate($invoice->rate), 409);
        abort_unless($booking->approvals()->where('role_name', 'bau')->reorder()->orderByDesc('step_order')->value('status') === 'approved'
            && $booking->approvals()->where('role_name', 'leadership')->reorder()->orderByDesc('step_order')->value('status') === 'approved', 409);
        $payment = $booking->payments()->whereKey($invoice->payment_id)->where('status', 'pending')->firstOrFail();
        abort_unless((int) $payment->amount === (int) $invoice->total, 409);

        try {
            $payment = $gateway->initiate($payment);
            $returnAccess->grant($request, $payment);
        } catch (\Throwable $exception) {
            report($exception);

            return back()->withErrors(['payment' => 'Tautan pembayaran belum tersedia. Coba lagi atau hubungi BAU.']);
        }

        return redirect()->away($payment->redirect_url);
    }

    private function findGuest(string $token): GuestApplicant
    {
        $guest = GuestApplicant::with('booking')->where('tracking_token_hash', hash('sha256', $token))->firstOrFail();
        abort_unless($guest->tracking_expires_at?->isFuture(), 410, 'Tautan lacak pribadi telah kedaluwarsa. Minta tautan baru melalui email terdaftar.');

        return $guest;
    }
}
