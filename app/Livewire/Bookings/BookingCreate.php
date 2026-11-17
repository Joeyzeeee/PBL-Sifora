<?php

namespace App\Livewire\Bookings;

use App\Models\Booking;
use App\Models\BookingSession;
use App\Models\Facility;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Services\Booking\BookingDocumentService;
use App\Services\Booking\BookingValidationService;
use App\Services\Booking\BookingWorkflowService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

class BookingCreate extends Component
{
    use WithFileUploads;

    #[Url(as: 'facility')]
    public string $facility_id = '';

    public string $applicant_type = 'student';
    public ?string $organization_id = null;
    public ?string $partner_organization_id = null;
    public int $step = 1;

    public string $event_name = '';
    public string $purpose = '';
    public string $event_description = '';

    public string $booking_date = '';
    public string $additional_dates_input = '';
    public string $start_time = '';
    public string $end_time = '';
    public ?int $participant_count = null;

    public string $activity_context = 'academic';
    public bool $has_external_partner = false;
    public bool $is_commercial = false;
    public bool $terms_accepted = false;

    /** File upload */
    public $proposal_file = null;
    public $supporting_files = [];

    /** Real-time schedule checking state */
    public string $scheduleStatus = 'unchecked'; // unchecked | checking | available | conflict | error
    public string $scheduleMessage = '';

    public function mount(): void
    {
        $user = Auth::user();

        if ($this->facility_id && ! Facility::query()->whereKey($this->facility_id)->exists()) {
            $this->facility_id = Facility::query()->where('code', $this->facility_id)->value('id') ?? '';
        }
        if (request()->query('tanggal')) {
            $this->booking_date = (string) request()->query('tanggal');
        }
        $this->start_time = (string) request()->query('mulai', $this->start_time);
        $this->end_time = (string) request()->query('selesai', $this->end_time);

        if ($user->hasRole('external')) {
            $this->applicant_type = 'external';
            $this->activity_context = 'external';
        } else {
            // Cek apakah mahasiswa merupakan ketua/PJ di organisasi aktif
            $leadOrgs = $this->getUserLeadOrganizations();
            if ($leadOrgs->isNotEmpty() && request()->query('type') === 'organization') {
                $this->applicant_type = 'organization';
                $this->organization_id = $leadOrgs->first()->id;
                $this->activity_context = 'organization';
            }
        }

        // Set default tanggal minimal besok
        if (empty($this->booking_date)) {
            $this->booking_date = Carbon::tomorrow()->format('Y-m-d');
        }

        $this->checkScheduleAvailability();
    }

    public function updated($propertyName): void
    {
        if (in_array($propertyName, ['booking_date', 'additional_dates_input', 'start_time', 'end_time', 'facility_id'], true)) {
            $this->checkScheduleAvailability();
        }

        if ($propertyName === 'applicant_type') {
            if ($this->applicant_type !== 'organization') {
                $this->organization_id = null;
            } else {
                $leadOrgs = $this->getUserLeadOrganizations();
                $this->organization_id = $leadOrgs->first()?->id;
            }
        }
    }

    public function nextStep(): void
    {
        if (! Auth::user()?->hasRole('external')) {
            return;
        }

        if ($this->step === 1) {
            $this->validate([
                'facility_id' => 'required|exists:facilities,id',
                'partner_organization_id' => 'nullable|uuid|exists:organizations,id',
            ]);
            $facility = Facility::findOrFail($this->facility_id);
            if (! $facility->allow_external || $facility->status !== Facility::STATUS_ACTIVE) {
                $this->addError('facility_id', 'Fasilitas ini tidak tersedia bagi pihak eksternal.');
                return;
            }
        } elseif ($this->step === 2) {
            $this->validate([
                'event_name' => 'required|string|min:3|max:255',
                'purpose' => 'required|string|min:5|max:1000',
                'booking_date' => 'required|date_format:Y-m-d',
                'start_time' => 'required|date_format:H:i',
                'end_time' => 'required|date_format:H:i',
                'participant_count' => 'required|integer|min:1',
            ]);
            $this->checkScheduleAvailability();
            if ($this->scheduleStatus !== 'available') {
                $this->addError('schedule', $this->scheduleMessage ?: 'Periksa jadwal peminjaman.');
                return;
            }
        }

        $this->step = min(3, $this->step + 1);
    }

    public function previousStep(): void
    {
        $this->step = max(1, $this->step - 1);
    }

    public function checkScheduleAvailability(): void
    {
        if (empty($this->facility_id) || empty($this->booking_date) || empty($this->start_time) || empty($this->end_time)) {
            $this->scheduleStatus = 'unchecked';
            $this->scheduleMessage = '';
            return;
        }

        $facility = Facility::find($this->facility_id);
        if (! $facility) {
            $this->scheduleStatus = 'error';
            $this->scheduleMessage = 'Fasilitas tidak ditemukan.';
            return;
        }

        try {
            $windows = $this->resolveSessionWindows();
            $validationService = app(BookingValidationService::class);

            foreach ($windows as $window) {
                $scheduleErrors = $validationService->validateSchedule($facility, $window['start'], $window['end']);
                if (! empty($scheduleErrors)) {
                    $this->scheduleStatus = 'conflict';
                    $prefix = count($windows) > 1 ? "Tanggal {$window['date']}: " : '';
                    $this->scheduleMessage = $prefix.reset($scheduleErrors);
                    return;
                }
            }

            $this->scheduleStatus = 'available';
            $this->scheduleMessage = count($windows) > 1
                ? 'Semua '.count($windows).' sesi jadwal tersedia untuk dipinjam!'
                : 'Jadwal dan slot fasilitas tersedia untuk dipinjam!';
        } catch (\Throwable $e) {
            $this->scheduleStatus = 'error';
            $this->scheduleMessage = 'Format tanggal atau jam belum lengkap atau tidak valid.';
        }
    }

    public function submit(
        BookingValidationService $validationService,
        BookingWorkflowService $workflowService,
        BookingDocumentService $documentService
    ) {
        $user = Auth::user();

        // Tipe pemohon harus berasal dari role server, bukan nilai Livewire yang dapat dimanipulasi.
        if ($user->hasRole('external')) {
            $this->applicant_type = 'external';
            $this->organization_id = null;
            $this->activity_context = 'external';
        } else {
            $this->partner_organization_id = null;
            if ($user->hasRole('student') && $this->applicant_type !== 'student') {
                $this->addError($this->applicant_type === 'organization' ? 'organization_id' : 'applicant_type', 'Mahasiswa harus menggunakan formulir lima langkah untuk mengajukan peminjaman.');
                return;
            }
        }

        // 1. Validasi form input
        $rules = [
            'facility_id' => 'required|exists:facilities,id',
            'applicant_type' => 'required|in:student,organization,external',
            'event_name' => 'required|string|min:3|max:255',
            'purpose' => 'required|string|min:5|max:1000',
            'event_description' => 'nullable|string|max:2000',
            'booking_date' => 'required|date_format:Y-m-d',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i',
            'participant_count' => 'required|integer|min:1',
            'activity_context' => 'required|string|max:30',
            'has_external_partner' => 'boolean',
            'is_commercial' => 'boolean',
            'terms_accepted' => 'accepted',
            'proposal_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'supporting_files.*' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ];

        if ($this->applicant_type === 'organization') {
            $rules['organization_id'] = 'required|exists:organizations,id';
        }

        if ($user->hasRole('external')) {
            $rules['partner_organization_id'] = 'nullable|uuid|exists:organizations,id';
        }

        $this->validate($rules, [
            'facility_id.required' => 'Silakan pilih fasilitas yang ingin dipinjam.',
            'event_name.required' => 'Nama kegiatan wajib diisi.',
            'purpose.required' => 'Tujuan peminjaman wajib diisi.',
            'booking_date.required' => 'Tanggal kegiatan wajib dipilih.',
            'start_time.required' => 'Jam mulai wajib diisi.',
            'end_time.required' => 'Jam selesai wajib diisi.',
            'participant_count.required' => 'Jumlah perkiraan peserta wajib diisi.',
            'participant_count.min' => 'Jumlah peserta minimal 1 orang.',
            'terms_accepted.accepted' => 'Anda harus menyetujui syarat & ketentuan penggunaan fasilitas.',
            'proposal_file.max' => 'Ukuran file proposal maksimal 5 MB.',
        ]);

        $facility = Facility::findOrFail($this->facility_id);

        if ($user->hasRole('external') && $this->partner_organization_id) {
            $partner = Organization::query()->whereKey($this->partner_organization_id)
                ->where('is_active', true)->whereNotNull('advisor_user_id')->first();
            if (! $partner || ! $partner->advisor?->hasRole('advisor')) {
                $this->addError('partner_organization_id', 'Pilih organisasi aktif yang memiliki dosen pembimbing.');
                return;
            }
        }

        // 2. Validasi kelayakan pemohon & fasilitas (aturan server)
        $eligibilityErrors = $validationService->validateEligibility(
            $facility,
            $user,
            (int) $this->participant_count,
            $this->applicant_type === 'organization' ? $this->organization_id : null
        );

        if (! empty($eligibilityErrors)) {
            foreach ($eligibilityErrors as $key => $msg) {
                $this->addError($key, $msg);
            }
            return;
        }

        // 3. Konversi & validasi seluruh sesi tanggal peminjaman
        try {
            $windows = $this->resolveSessionWindows();
        } catch (\Throwable) {
            $this->addError('schedule', 'Format tanggal atau jam tambahan tidak valid. Gunakan format YYYY-MM-DD.');
            return;
        }

        foreach ($windows as $window) {
            $scheduleErrors = $validationService->validateSchedule($facility, $window['start'], $window['end']);
            if (! empty($scheduleErrors)) {
                foreach ($scheduleErrors as $key => $msg) {
                    $prefix = count($windows) > 1 ? "Tanggal {$window['date']}: " : '';
                    $this->addError('schedule', $prefix.$msg);
                }
                return;
            }
        }

        $startAt = $windows[0]['start'];
        $endAt = $windows[count($windows) - 1]['end'];

        // 4. Transaksi database dengan Locking untuk mencegah race condition / bentrok
        $generatedPath = null;
        try {
            $booking = DB::transaction(function () use ($facility, $windows, $startAt, $endAt, $user, $validationService, $workflowService, $documentService, &$generatedPath) {
                // Kunci baris fasilitas dan verifikasi seluruh sesi tidak bentrok secara real-time
                foreach ($windows as $window) {
                    $validationService->lockAndVerifyAvailability($facility, $window['start'], $window['end']);
                }


                $bookingCode = 'BK-'.Carbon::now()->format('Ymd').'-'.Str::upper(Str::random(5));

                $newBooking = Booking::create([
                    'booking_code' => $bookingCode,
                    'user_id' => $user->id,
                    'organization_id' => $this->applicant_type === 'organization' ? $this->organization_id : null,
                    ...($this->applicant_type === 'external' && $this->partner_organization_id
                        ? ['partner_organization_id' => $this->partner_organization_id] : []),
                    'facility_id' => $facility->id,
                    'applicant_type' => $this->applicant_type,
                    'event_name' => $this->event_name,
                    'event_description' => $this->event_description,
                    'purpose' => $this->purpose,
                    'participant_count' => (int) $this->participant_count,
                    'start_at' => $startAt,
                    'end_at' => $endAt,
                    'status' => 'submitted',
                    'submitted_at' => Carbon::now(),
                    'activity_context' => $this->activity_context,
                    'has_external_partner' => (bool) $this->has_external_partner,
                    'is_commercial' => (bool) $this->is_commercial,
                    'price_amount' => $this->applicant_type === 'external' && $facility->requires_payment
                        ? $facility->rental_price : 0,
                ]);

                if (Schema::hasTable('booking_sessions')) {
                    foreach ($windows as $index => $window) {
                        BookingSession::create([
                            'booking_id' => $newBooking->id,
                            'session_number' => $index + 1,
                            'start_at' => $window['start'],
                            'end_at' => $window['end'],
                            'status' => 'active',
                        ]);
                    }
                }

                // Simpan proposal jika diunggah
                if ($this->proposal_file) {
                    $documentService->storeDocument($newBooking, $this->proposal_file, 'proposal', $user);
                }

                // Simpan dokumen pendukung tambahan
                if (! empty($this->supporting_files)) {
                    foreach ($this->supporting_files as $file) {
                        $documentService->storeDocument($newBooking, $file, 'supporting', $user);
                    }
                }

                if ($this->applicant_type === 'external') {
                    $generatedPath = "private/booking_documents/{$newBooking->id}/permohonan-{$newBooking->booking_code}.pdf";
                    $documentService->storeApplicationForm($newBooking, $user);
                }

                // Inisialisasi workflow persetujuan, riwayat status, dan audit activity log
                $workflowService->initializeBookingWorkflow($newBooking, $user);

                return $newBooking;
            });

            session()->flash('success', "Pengajuan {$booking->booking_code} terkirim. PDF permohonan dapat diunduh pada detail pengajuan.");
            return redirect()->route('peminjaman.track');
        } catch (ValidationException $ve) {
            if ($generatedPath) {
                Storage::disk('local')->delete($generatedPath);
            }
            foreach ($ve->errors() as $key => $messages) {
                $this->addError('schedule', $messages[0]);
            }
        } catch (\Throwable $th) {
            if ($generatedPath) {
                Storage::disk('local')->delete($generatedPath);
            }
            report($th);
            $this->addError('general', 'Terjadi kesalahan pada sistem saat memproses permohonan. Silakan coba kembali.');
        }
    }

    /** @return array<int, array{date: string, start: Carbon, end: Carbon}> */
    private function resolveSessionWindows(): array
    {
        $tz = config('app.timezone', 'Asia/Jakarta');
        $dates = [$this->booking_date];

        if ($this->applicant_type !== 'external' && trim($this->additional_dates_input) !== '') {
            $extra = preg_split('/[\s,;]+/', trim($this->additional_dates_input)) ?: [];
            foreach ($extra as $item) {
                if ($item !== '') {
                    $dates[] = $item;
                }
            }
        }

        $dates = array_values(array_unique($dates));
        sort($dates);

        $windows = [];
        foreach ($dates as $date) {
            if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                throw new \InvalidArgumentException('Format tanggal tidak valid.');
            }
            $start = Carbon::createFromFormat('!Y-m-d H:i', "{$date} {$this->start_time}", $tz);
            $end = Carbon::createFromFormat('!Y-m-d H:i', "{$date} {$this->end_time}", $tz);
            if (! $start || ! $end || $start->format('Y-m-d') !== $date) {
                throw new \InvalidArgumentException('Tanggal tidak valid.');
            }
            $windows[] = [
                'date' => $date,
                'start' => $start,
                'end' => $end,
            ];
        }

        return $windows;
    }

    public function getUserLeadOrganizations(): \Illuminate\Support\Collection
    {
        $user = Auth::user();
        if (! $user) {
            return collect();
        }

        return Organization::where('is_active', true)
            ->whereHas('members', function ($q) use ($user) {
                $q->where('user_id', $user->id)
                    ->where('is_active', true)
                    ->whereIn('position', ['ketua', 'Ketua', 'penanggung jawab', 'Penanggung Jawab', 'PJ']);
            })
            ->get();
    }

    public function render(): View
    {
        $user = Auth::user();
        $isExternal = $user->hasRole('external');

        $facilitiesQuery = Facility::query()->active()->orderBy('name');
        if ($isExternal) {
            $facilitiesQuery->where('allow_external', true);
        }
        $facilities = $facilitiesQuery->get();

        $selectedFacility = $this->facility_id ? Facility::find($this->facility_id) : null;
        $leadOrganizations = $this->getUserLeadOrganizations();
        $partnerOrganizations = $isExternal
            ? Organization::query()->where('is_active', true)->whereNotNull('advisor_user_id')->orderBy('name')->get()
            : collect();

        return view('livewire.bookings.booking-create', [
            'facilities' => $facilities,
            'selectedFacility' => $selectedFacility,
            'leadOrganizations' => $leadOrganizations,
            'partnerOrganizations' => $partnerOrganizations,
            'isExternal' => $isExternal,
        ]);
    }
}
