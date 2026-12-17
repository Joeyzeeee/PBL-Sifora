<?php

namespace App\Livewire\Bookings;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\BookingSession;
use App\Models\Facility;
use App\Models\Organization;
use App\Models\OrganizationMandate;
use App\Models\OrganizationMember;
use App\Services\Booking\BookingDocumentService;
use App\Services\Booking\BookingValidationService;
use App\Services\Booking\BookingWorkflowService;
use App\Services\Booking\OrganizationAuthorityService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Student-only five-step form. Drafts are not reservations or approvals. */
class StudentBookingWizard extends Component
{
    use WithFileUploads;

    public int $step = 1;
    public ?string $draft_id = null;
    public string $applicant_type = 'student';
    public ?string $organization_id = null;
    public string $committee_role = '';
    public string $event_name = '';
    public string $purpose = '';
    public string $event_description = '';
    public ?int $participant_count = null;
    public string $activity_context = 'academic';
    public bool $has_external_partner = false;
    public bool $is_commercial = false;
    public string $facility_id = '';
    public string $booking_date = '';
    public string $additional_dates_input = '';
    public int $repeat_weeks = 0;
    public string $start_time = '';
    public string $end_time = '';
    public bool $terms_accepted = false;
    public $proposal_file = null;
    public array $supporting_files = [];
    public string $schedule_message = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->hasRole('student'), 403);
        $draftId = request()->query('draft');
        if ($draftId) {
            $draft = Booking::with('sessions')->whereKey($draftId)->where('user_id', auth()->id())
                ->where('status', 'draft')->whereIn('applicant_type', ['student', 'organization'])->firstOrFail();
            $this->draft_id = $draft->id;
            $this->applicant_type = $draft->applicant_type;
            $this->organization_id = $draft->organization_id;
            $this->committee_role = $draft->organization_snapshot['committee_role'] ?? '';
            $this->event_name = $draft->event_name;
            $this->purpose = $draft->purpose ?? '';
            $this->event_description = $draft->event_description ?? '';
            $this->participant_count = $draft->participant_count;
            $this->activity_context = $draft->activity_context ?: 'academic';
            $this->has_external_partner = (bool) $draft->has_external_partner;
            $this->is_commercial = (bool) $draft->is_commercial;
            $this->facility_id = $draft->facility_id;
            $first = $draft->sessions->first();
            $start = $first?->start_at ?? $draft->start_at;
            $end = $first?->end_at ?? $draft->end_at;
            $this->booking_date = $start->format('Y-m-d');
            $this->start_time = $start->format('H:i');
            $this->end_time = $end->format('H:i');
            $this->additional_dates_input = $draft->sessions->skip(1)->map(fn ($session) => $session->start_at->format('Y-m-d'))->implode(', ');
        } else {
            $facility = request()->query('facility', request()->query('fasilitas'));
            if ($facility) {
                $facilityQuery = Facility::query();
                if (Str::isUuid($facility)) {
                    $facilityQuery->whereKey($facility);
                } else {
                    $facilityQuery->where('code', $facility);
                }
                $this->facility_id = $facilityQuery->value('id') ?? '';
            }
            if (request()->query('type') === 'organization') {
                $organizationId = OrganizationMember::where('user_id', auth()->id())->where('is_active', true)
                    ->whereHas('organization', fn ($query) => $query->where('is_active', true))->value('organization_id');
                if ($organizationId) {
                    $this->applicant_type = 'organization';
                    $this->organization_id = $organizationId;
                    $this->activity_context = 'organization';
                }
            }
            $this->booking_date = (string) request()->query('tanggal', now()->addDay()->toDateString());
            $this->start_time = (string) request()->query('mulai', '08:00');
            $this->end_time = (string) request()->query('selesai', '10:00');
        }
    }

    public function updatedApplicantType(): void
    {
        if ($this->applicant_type !== 'organization') {
            $this->organization_id = null;
        }
    }

    public function nextStep(): void
    {
        $this->validate($this->rulesForStep($this->step));
        if ($this->step === 1) {
            $this->validateOrganizationSelection();
        }
        if ($this->step === 3) {
            $this->checkSchedule();
            if ($this->getErrorBag()->has('schedule')) {
                return;
            }
        }
        $this->step = min(5, $this->step + 1);
    }

    public function previousStep(): void
    {
        $this->step = max(1, $this->step - 1);
    }

    public function checkSchedule(): void
    {
        $this->resetErrorBag('schedule');
        $this->validate($this->rulesForStep(3));
        $facility = Facility::findOrFail($this->facility_id);
        foreach ($this->windows() as $window) {
            $errors = app(BookingValidationService::class)->validateSchedule($facility, $window['start'], $window['end'], $this->draft_id);
            if ($errors) {
                $this->addError('schedule', $window['date'].': '.reset($errors));
                $this->schedule_message = '';
                return;
            }
        }
        $this->schedule_message = 'Semua sesi tersedia saat diperiksa. Ketersediaan akan diperiksa ulang saat dikirim.';
    }

    public function saveDraft(): mixed
    {
        $this->validate($this->baseRules() + [
            'proposal_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'supporting_files' => 'array|max:3',
            'supporting_files.*' => 'file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);
        $this->validateOrganizationSelection();
        $windows = $this->windows();
        $facility = Facility::findOrFail($this->facility_id);
        $this->assertEligibility($facility);

        $storedFiles = [];
        try {
            $draft = DB::transaction(function () use ($windows, $facility, &$storedFiles): Booking {
            $draft = $this->draft_id ? $this->ownedDraft(true) : new Booking();
            if ($draft->exists && ! \App\Support\ProductionDemo::matches($draft)) {
                throw ValidationException::withMessages(['general' => 'Draf berasal dari mode lingkungan yang berbeda dan tidak dapat dilanjutkan.']);
            }
            $this->assertDraftScope($draft);
            $this->assertEventMandateScope($draft, $windows, $facility);
            $draft->fill($this->bookingAttributes($windows, $facility, 'draft'));
            if (! $draft->exists) {
                $draft->booking_code = 'DRF-'.now()->format('Ymd').'-'.Str::upper(Str::random(8));
            }
            $draft->save();
            $this->syncSessions($draft, $windows);
            $this->storeUploads($draft, $storedFiles);
            ActivityLog::create([
                'user_id' => auth()->id(), 'action' => 'student.booking.draft_saved',
                'subject_type' => Booking::class, 'subject_id' => $draft->id,
                'description' => 'Draf '.$draft->booking_code.' disimpan; jadwal belum dipesan.',
                'ip_address' => request()->ip(), 'created_at' => now(),
            ]);
            return $draft;
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($storedFiles);
            throw $exception;
        }

        $this->draft_id = $draft->id;
        session()->flash('success', 'Draf tersimpan. Jadwal belum dipesan. Anda dapat melanjutkan dari daftar draf.');
        return redirect()->route('peminjaman.create', ['draft' => $draft->id]);
    }

    public function submit(): mixed
    {
        $this->validate($this->baseRules() + [
            'terms_accepted' => 'accepted',
            'proposal_file' => $this->proposalRequired() && ! $this->hasSavedProposal() ? 'required|file|mimes:pdf,jpg,jpeg,png|max:5120' : 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'supporting_files' => 'array|max:3',
            'supporting_files.*' => 'file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);
        $this->validateOrganizationSelection();
        $windows = $this->windows();
        $facility = Facility::findOrFail($this->facility_id);
        $this->assertEligibility($facility);
        $storedFiles = [];

        try {
            $booking = DB::transaction(function () use ($windows, $facility, &$storedFiles): Booking {
                // Lock the facility before checking slots; a draft does not hold the lock or a slot.
                Facility::whereKey($facility->id)->lockForUpdate()->firstOrFail();
                $draft = $this->draft_id ? $this->ownedDraft(true) : null;
                if ($draft) {
                    if (! \App\Support\ProductionDemo::matches($draft)) {
                        throw ValidationException::withMessages(['general' => 'Draf berasal dari mode lingkungan yang berbeda dan tidak dapat dilanjutkan.']);
                    }
                    $this->assertDraftScope($draft);
                    $this->assertEventMandateScope($draft, $windows, $facility);
                }
                $mandate = $this->verifiedMandate($draft);
                $validator = app(BookingValidationService::class);
                foreach ($windows as $window) {
                    $validator->lockAndVerifyAvailability($facility, $window['start'], $window['end'], $draft?->id);
                }

                $duplicate = Booking::where('user_id', auth()->id())->where('facility_id', $facility->id)
                    ->where('event_name', $this->event_name)->where('start_at', $windows[0]['start'])
                    ->where('end_at', end($windows)['end'])->whereNotIn('status', ['draft', 'cancelled', 'rejected', 'expired'])
                    ->when($draft, fn ($query) => $query->whereKeyNot($draft->id))->exists();
                if ($duplicate) {
                    throw ValidationException::withMessages(['general' => 'Pengajuan yang sama sudah terkirim. Periksa daftar pengajuan Anda.']);
                }

                $booking = $draft ?? new Booking();
                $booking->fill($this->bookingAttributes($windows, $facility, 'submitted', $mandate));
                if (! $booking->exists) {
                    $booking->booking_code = 'BK-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
                }
                $booking->submitted_at = now();
                $booking->save();
                $this->syncSessions($booking, $windows);

                $this->storeUploads($booking, $storedFiles);
                app(BookingWorkflowService::class)->initializeBookingWorkflow($booking, auth()->user());
                app(BookingDocumentService::class)->syncStudentApplicationDocuments($booking->fresh(), auth()->user());
                return $booking;
            });
        } catch (ValidationException $exception) {
            Storage::disk('local')->delete($storedFiles);
            throw $exception;
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($storedFiles);
            report($exception);
            $this->addError('general', 'Pengajuan belum berhasil dikirim. Silakan coba lagi.');
            return null;
        }

        session()->flash('success', 'Pengajuan '.$booking->booking_code.' berhasil dikirim dan menunggu verifikasi.');
        return redirect()->route('peminjaman.track');
    }

    private function rulesForStep(int $step): array
    {
        return match ($step) {
            1 => ['applicant_type' => 'required|in:student,organization', 'organization_id' => $this->applicant_type === 'organization' ? 'required|uuid|exists:organizations,id' : 'nullable', 'committee_role' => 'nullable|string|max:100'],
            2 => ['event_name' => 'required|string|min:3|max:255', 'purpose' => 'required|string|min:5|max:1000', 'event_description' => 'nullable|string|max:2000', 'participant_count' => 'required|integer|min:1', 'activity_context' => 'required|in:academic,organization,internal,external', 'has_external_partner' => 'boolean', 'is_commercial' => 'boolean'],
            3 => ['facility_id' => 'required|uuid|exists:facilities,id', 'booking_date' => 'required|date_format:Y-m-d', 'additional_dates_input' => 'nullable|string|max:1000', 'repeat_weeks' => 'integer|min:0|max:8', 'start_time' => 'required|date_format:H:i', 'end_time' => 'required|date_format:H:i'],
            4 => ['terms_accepted' => 'accepted', 'proposal_file' => $this->proposalRequired() && ! $this->hasSavedProposal() ? 'required|file|mimes:pdf,jpg,jpeg,png|max:5120' : 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120', 'supporting_files' => 'array|max:3', 'supporting_files.*' => 'file|mimes:pdf,jpg,jpeg,png|max:5120'],
            default => [],
        };
    }

    private function baseRules(): array
    {
        return $this->rulesForStep(1) + $this->rulesForStep(2) + $this->rulesForStep(3);
    }

    private function proposalRequired(): bool
    {
        return ($this->applicant_type === 'organization' && config('sifora.organization_proposal_required', true))
            || $this->has_external_partner || $this->is_commercial;
    }

    private function hasSavedProposal(): bool
    {
        return $this->draft_id !== null && Booking::whereKey($this->draft_id)
            ->where('user_id', auth()->id())->where('status', 'draft')
            ->whereHas('documents', fn ($query) => $query->where('document_type', 'proposal'))->exists();
    }

    private function storeUploads(Booking $booking, array &$storedFiles): void
    {
        if ($booking->documents()->where('document_type', 'supporting')->count() + count($this->supporting_files) > 3) {
            throw ValidationException::withMessages(['supporting_files' => 'Maksimal tiga dokumen tambahan per pengajuan.']);
        }
        $documents = app(BookingDocumentService::class);
        if ($this->proposal_file) {
            $document = $documents->storeDocument($booking, $this->proposal_file, 'proposal', auth()->user());
            $storedFiles[] = $document->file_path;
        }
        foreach ($this->supporting_files as $file) {
            $document = $documents->storeDocument($booking, $file, 'supporting', auth()->user());
            $storedFiles[] = $document->file_path;
        }
    }

    private function validateOrganizationSelection(): void
    {
        if ($this->applicant_type !== 'organization') {
            return;
        }
        $member = OrganizationMember::where('organization_id', $this->organization_id)
            ->where('user_id', auth()->id())->where('is_active', true)
            ->whereHas('organization', fn ($query) => $query->where('is_active', true))->first();
        if (! $member) {
            throw ValidationException::withMessages(['organization_id' => 'Anda bukan anggota aktif organisasi ini.']);
        }
    }

    private function assertEligibility(Facility $facility): void
    {
        $errors = app(BookingValidationService::class)->validateEligibility($facility, auth()->user(), $this->participant_count);
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function ownedDraft(bool $lock = false): Booking
    {
        $query = Booking::whereKey($this->draft_id)->where('user_id', auth()->id())
            ->where('status', 'draft')->whereIn('applicant_type', ['student', 'organization']);
        return ($lock ? $query->lockForUpdate() : $query)->firstOrFail();
    }

    private function assertDraftScope(Booking $draft): void
    {
        if ($draft->exists && ($draft->applicant_type !== $this->applicant_type || $draft->organization_id !== $this->organization_id)) {
            throw ValidationException::withMessages(['organization_id' => 'Identitas draf tidak dapat diubah. Buat draf baru untuk pemohon lain.']);
        }
    }

    private function assertEventMandateScope(Booking $draft, array $windows, Facility $facility): void
    {
        if (! $draft->exists || ! $draft->organizationMandate?->booking_id) {
            return;
        }
        $original = $draft->sessions()->orderBy('session_number')->get();
        $sameSessions = $original->isEmpty()
            ? count($windows) === 1 && $draft->start_at->equalTo($windows[0]['start']) && $draft->end_at->equalTo($windows[0]['end'])
            : $original->count() === count($windows) && $original->every(fn ($session, $index) =>
                $session->start_at->equalTo($windows[$index]['start']) && $session->end_at->equalTo($windows[$index]['end']));
        if ($draft->event_name !== $this->event_name || $draft->facility_id !== $facility->id || ! $sameSessions
            || ($draft->purpose ?? '') !== $this->purpose || ($draft->event_description ?? '') !== $this->event_description
            || $draft->participant_count !== $this->participant_count
            || (bool) $draft->has_external_partner !== $this->has_external_partner
            || (bool) $draft->is_commercial !== $this->is_commercial) {
            throw ValidationException::withMessages(['general' => 'Isi kegiatan dan jadwal draf yang sudah dikaitkan dengan mandat tidak dapat diubah. Minta BAU mencabut mandat lalu buat draf baru.']);
        }
    }

    private function verifiedMandate(?Booking $draft): ?OrganizationMandate
    {
        if ($this->applicant_type !== 'organization') {
            return null;
        }
        $service = app(OrganizationAuthorityService::class);
        $mandate = $service->validMandate(auth()->user(), $this->organization_id, $draft, now());
        if (! $mandate) {
            throw ValidationException::withMessages(['organization_id' => 'Mandat aktif dan terverifikasi diperlukan sebelum pengajuan organisasi dikirim. Simpan draf dan minta BAU memverifikasi mandat.']);
        }
        OrganizationMandate::whereKey($mandate->id)->lockForUpdate()->firstOrFail();
        if ($service->validMandate(auth()->user(), $this->organization_id, $draft, now())?->id !== $mandate->id) {
            throw ValidationException::withMessages(['organization_id' => 'Mandat berubah. Muat ulang dan periksa kembali.']);
        }
        return $mandate;
    }

    /** @return array<int, array{date:string,start:Carbon,end:Carbon}> */
    private function windows(): array
    {
        $dates = [$this->booking_date];
        foreach (preg_split('/[\s,;]+/', trim($this->additional_dates_input)) ?: [] as $date) {
            if ($date !== '') {
                $dates[] = $date;
            }
        }
        if ($this->repeat_weeks > 0) {
            for ($week = 1; $week <= $this->repeat_weeks; $week++) {
                $dates[] = Carbon::parse($this->booking_date)->addWeeks($week)->toDateString();
            }
        }
        $dates = array_values(array_unique($dates));
        sort($dates);
        if (count($dates) > 30) {
            throw ValidationException::withMessages(['additional_dates_input' => 'Maksimal 30 tanggal penggunaan.']);
        }
        $windows = [];
        $tz = config('app.timezone', 'Asia/Jakarta');
        foreach ($dates as $date) {
            if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                throw ValidationException::withMessages(['additional_dates_input' => 'Gunakan tanggal YYYY-MM-DD.']);
            }
            try {
                $start = Carbon::createFromFormat('!Y-m-d H:i', $date.' '.$this->start_time, $tz);
                $end = Carbon::createFromFormat('!Y-m-d H:i', $date.' '.$this->end_time, $tz);
            } catch (\Throwable) {
                throw ValidationException::withMessages(['booking_date' => 'Tanggal atau jam tidak valid.']);
            }
            if (! $start || ! $end || $start->format('Y-m-d H:i') !== $date.' '.$this->start_time
                || $end->format('Y-m-d H:i') !== $date.' '.$this->end_time || $start->isPast() || $end->lessThanOrEqualTo($start)) {
                throw ValidationException::withMessages(['booking_date' => 'Tanggal/jam harus valid, mendatang, dan jam selesai setelah jam mulai.']);
            }
            $windows[] = ['date' => $date, 'start' => $start, 'end' => $end];
        }
        return $windows;
    }

    private function bookingAttributes(array $windows, Facility $facility, string $status, ?OrganizationMandate $mandate = null): array
    {
        $member = $this->applicant_type === 'organization'
            ? OrganizationMember::where('organization_id', $this->organization_id)->where('user_id', auth()->id())->where('is_active', true)->first()
            : null;
        $organization = $member ? Organization::find($this->organization_id) : null;
        return [
            'user_id' => auth()->id(), 'organization_id' => $organization?->id,
            'facility_id' => $facility->id, 'applicant_type' => $this->applicant_type,
            'event_name' => $this->event_name, 'purpose' => $this->purpose,
            'event_description' => $this->event_description, 'participant_count' => $this->participant_count,
            'start_at' => $windows[0]['start'], 'end_at' => end($windows)['end'],
            'status' => $status, 'activity_context' => $this->applicant_type === 'organization' ? 'organization' : $this->activity_context,
            'has_external_partner' => $this->has_external_partner, 'is_commercial' => $this->is_commercial,
            // Tarif fasilitas berlaku untuk penyewa eksternal, bukan mahasiswa internal.
            'price_amount' => 0, 'payment_due_at' => null,
            'pricing_snapshot' => \App\Support\ProductionDemo::enabled() ? ['production_demo' => true] : null,
            'organization_snapshot' => [
                'student_name' => auth()->user()->name, 'nim' => auth()->user()->login_id,
                'facility_name' => $facility->name,
                'organization_id' => $organization?->id, 'name' => $organization?->name,
                'member_position' => $member?->position, 'committee_role' => $this->committee_role,
                'mandate_id' => $mandate?->id, 'mandate_kind' => $mandate?->kind,
                'applicant_chair_at_submission' => $organization
                    ? app(OrganizationAuthorityService::class)->hasPosition(auth()->user(), 'chair', $organization->id, now()) : false,
                'applicant_bem_president_at_submission' => $organization
                    ? app(OrganizationAuthorityService::class)->hasPosition(auth()->user(), 'bem_president', null, now()) : false,
            ],
        ];
    }

    private function syncSessions(Booking $booking, array $windows): void
    {
        $booking->sessions()->delete();
        foreach ($windows as $index => $window) {
            BookingSession::create([
                'booking_id' => $booking->id, 'session_number' => $index + 1,
                'start_at' => $window['start'], 'end_at' => $window['end'], 'status' => 'active',
            ]);
        }
    }

    public function render(): View
    {
        $user = auth()->user();
        $organizationIds = OrganizationMember::where('user_id', $user->id)->where('is_active', true)->pluck('organization_id');
        $organizations = Organization::where('is_active', true)->whereIn('id', $organizationIds)->orderBy('name')->get();
        $draft = $this->draft_id ? Booking::with('documents')->whereKey($this->draft_id)->where('user_id', $user->id)->where('status', 'draft')->first() : null;
        $mandate = $this->organization_id
            ? app(OrganizationAuthorityService::class)->validMandate($user, $this->organization_id, $draft, now()) : null;
        return view('livewire.bookings.student-booking-wizard', [
            'organizations' => $organizations,
            'facilities' => Facility::active()->orderBy('name')->get(),
            'mandate' => $mandate,
            'draft' => $draft,
            'proposalRequired' => $this->proposalRequired(),
            'savedDrafts' => Booking::where('user_id', $user->id)->where('status', 'draft')
                ->whereIn('applicant_type', ['student', 'organization'])->orderByDesc('updated_at')->limit(10)->get(),
        ]);
    }
}
