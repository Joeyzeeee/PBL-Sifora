<?php

namespace App\Livewire\Bookings;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\BookingDocument;
use App\Models\BookingStatusHistory;
use App\Models\OrganizationMember;
use App\Services\Booking\BookingDocumentService;
use App\Services\Booking\BookingWorkflowService;
use App\Services\Booking\ApprovalNotificationService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class BookingTracker extends Component
{
    use WithPagination, WithFileUploads;

    #[Url(as: 'kode')]
    public string $selectedCode = '';

    #[Url(as: 'status', except: 'all')]
    public string $statusFilter = 'all';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    /** State modal revisi */
    public bool $showRevisionModal = false;
    public string $revision_event_name = '';
    public string $revision_purpose = '';
    public string $revision_description = '';
    public $revision_document = null;

    /** State modal pembatalan */
    public bool $showCancelModal = false;
    public string $cancel_reason = '';

    public ?string $errorMessage = null;

    public function mount(?string $selectedCode = null, ?string $kode = null): void
    {
        $code = $selectedCode ?? $kode ?? $this->selectedCode;
        if (! empty($code)) {
            $this->selectedCode = $code;
            $booking = Booking::where('booking_code', $code)->first();
            if ($booking && Gate::denies('view', $booking)) {
                $this->selectedCode = '';
                $this->errorMessage = 'Anda tidak memiliki hak akses untuk melihat pengajuan ini.';
                session()->flash('error', $this->errorMessage);
            }
        }
    }



    public function selectBooking(string $code): void
    {
        $booking = Booking::where('booking_code', $code)->firstOrFail();
        Gate::authorize('view', $booking);

        $this->selectedCode = $code;
        $this->showRevisionModal = false;
        $this->showCancelModal = false;
    }

    public function backToList(): void
    {
        $this->selectedCode = '';
        $this->showRevisionModal = false;
        $this->showCancelModal = false;
    }

    public function openRevisionModal(): void
    {
        $booking = $this->getSelectedBookingProperty();
        if (! $booking) {
            return;
        }

        Gate::authorize('update', $booking);

        $this->revision_event_name = $booking->event_name;
        $this->revision_purpose = $booking->purpose ?? '';
        $this->revision_description = $booking->event_description ?? '';
        $this->revision_document = null;
        $this->showRevisionModal = true;
    }

    public function submitRevision(BookingDocumentService $documentService): void
    {
        $booking = $this->getSelectedBookingProperty();
        if (! $booking) {
            return;
        }

        Gate::authorize('update', $booking);

        $this->validate([
            'revision_event_name' => 'required|string|min:3|max:255',
            'revision_purpose' => 'required|string|min:5|max:1000',
            'revision_description' => 'nullable|string|max:2000',
            'revision_document' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        $user = Auth::user();

        if ($booking->applicant_type === 'organization') {
            try {
                app(\App\Services\Booking\OrganizationApprovalService::class)->restartAfterRevision(
                    $booking, $user,
                    ['event_name' => $this->revision_event_name, 'purpose' => $this->revision_purpose,
                        'event_description' => $this->revision_description],
                    $this->revision_document,
                );
                $this->showRevisionModal = false;
                session()->flash('success', 'Revisi organisasi dikirim sebagai versi baru. Seluruh persetujuan dimulai ulang.');
            } catch (\Illuminate\Validation\ValidationException $exception) {
                foreach ($exception->errors() as $key => $messages) {
                    $this->addError($key, $messages[0]);
                }
            }
            return;
        }

        $newPdfPath = null;
        try {
            DB::transaction(function () use ($booking, $documentService, $user, &$newPdfPath) {
                $booking->update([
                    'event_name' => $this->revision_event_name,
                    'purpose' => $this->revision_purpose,
                    'event_description' => $this->revision_description,
                    'status' => 'submitted',
                ]);

                if ($this->revision_document) {
                    $documentService->storeDocument($booking, $this->revision_document, 'proposal_revision', $user);
                }

                if ($booking->applicant_type === 'external') {
                    $newPdfPath = "private/booking_documents/{$booking->id}/permohonan-revisi-".Str::random(10).'.pdf';
                    $documentService->storeApplicationForm($booking, $user, $newPdfPath);
                }

                $revisionStep = $booking->approvals()->where('status', 'revision')->orderByDesc('step_order')->first();
                if ($revisionStep) {
                    $revisionStep->update([
                        'status' => 'pending', 'approver_id' => null, 'decided_at' => null,
                        'note' => null, 'assigned_at' => now(),
                        'deadline_at' => $revisionStep->deadline_hours ? now()->addHours($revisionStep->deadline_hours) : null,
                    ]);
                    app(ApprovalNotificationService::class)->afterCommit($revisionStep);
                }

                BookingStatusHistory::create([
                    'booking_id' => $booking->id,
                    'old_status' => 'revision_required',
                    'new_status' => 'submitted',
                    'changed_by' => $user->id,
                    'note' => 'Pemohon telah memperbarui data dan mengunggah dokumen revisi.',
                    'created_at' => Carbon::now(),
                ]);

                ActivityLog::create([
                    'user_id' => $user->id,
                    'action' => 'booking.revised',
                    'subject_type' => Booking::class,
                    'subject_id' => $booking->id,
                    'description' => "Pengajuan {$booking->booking_code} telah diperbaiki oleh pemohon.",
                    'ip_address' => request()?->ip(),
                    'created_at' => Carbon::now(),
                ]);
            });
        } catch (\Throwable $exception) {
            if ($newPdfPath) {
                Storage::disk('local')->delete($newPdfPath);
            }
            report($exception);
            $this->addError('revision_document', 'Revisi belum tersimpan. Silakan coba lagi.');
            return;
        }

        $this->showRevisionModal = false;
        session()->flash('success', 'Revisi berhasil disimpan dan pengajuan telah dikirim ulang untuk verifikasi!');
    }

    public function openCancelModal(): void
    {
        $booking = $this->getSelectedBookingProperty();
        if (! $booking) {
            return;
        }

        Gate::authorize('cancel', $booking);
        $this->cancel_reason = '';
        $this->showCancelModal = true;
    }

    public function confirmCancel(): void
    {
        $booking = $this->getSelectedBookingProperty();
        if (! $booking) {
            return;
        }

        Gate::authorize('cancel', $booking);

        $this->validate([
            'cancel_reason' => 'required|string|min:5|max:500',
        ], [
            'cancel_reason.required' => 'Mohon berikan alasan pembatalan pengajuan.',
        ]);

        $user = Auth::user();
        $oldStatus = $booking->status;

        $booking->update([
            'status' => 'cancelled',
            'cancelled_at' => Carbon::now(),
        ]);

        // Catat riwayat status
        BookingStatusHistory::create([
            'booking_id' => $booking->id,
            'old_status' => $oldStatus,
            'new_status' => 'cancelled',
            'changed_by' => $user->id,
            'note' => 'Dibatalkan oleh pemohon: '.$this->cancel_reason,
            'created_at' => Carbon::now(),
        ]);

        app(\App\Services\Booking\BookingWorkflowService::class)->syncMaintenanceSchedule(
            $booking->fresh(),
            'cancelled',
            $user,
            'Dibatalkan oleh pemohon: '.$this->cancel_reason,
        );

        // Catat activity log
        ActivityLog::create([
            'user_id' => $user->id,
            'action' => 'booking.cancelled',
            'subject_type' => Booking::class,
            'subject_id' => $booking->id,
            'description' => "Pengajuan {$booking->booking_code} dibatalkan oleh pemohon.",
            'ip_address' => request()?->ip(),
            'created_at' => Carbon::now(),
        ]);

        $this->showCancelModal = false;
        session()->flash('success', 'Pengajuan peminjaman berhasil dibatalkan.');
    }

    public function getSelectedBookingProperty(): ?Booking
    {
        if (empty($this->selectedCode)) {
            return null;
        }

        $booking = Booking::where('booking_code', $this->selectedCode)
            ->when(! Auth::user()?->hasRole('bau'), fn ($query) => $query->where(fn ($visible) => $visible
                ->where('status', '!=', 'draft')->orWhere('user_id', Auth::id())))
            ->with([
                'facility.category',
                'facility.images',
                'organization',
                'user',
                'approvals' => fn ($q) => $q->orderBy('step_order'),
                'documents',
                'statusHistories.changer',
            ])
            ->first();

        return $booking && Gate::allows('view', $booking) ? $booking : null;
    }

    public function render(): View
    {
        $user = Auth::user();
        $selectedBooking = $this->getSelectedBookingProperty();

        $bookings = null;

        if (! $selectedBooking) {
            $query = Booking::query()
                ->with(['facility', 'organization', 'approvals'])
                ->orderBy('created_at', 'desc');

            // 1. Batasi kepemilikan data sesuai peran dan organisasi
            if ($user->hasRole('bau') || $user->hasRole('leadership')) {
                // Admin BAU & Pimpinan dapat melihat seluruh booking
                if (! $user->hasRole('bau')) {
                    $query->where('status', '!=', 'draft');
                }
            } elseif ($user->hasRole('advisor')) {
                // Dosen pembina melihat booking ormawa binaannya
                $advisedOrgIds = $user->advisedOrganizations()->pluck('id')->toArray();
                $query->whereIn('organization_id', $advisedOrgIds);
                $query->where('status', '!=', 'draft');
            } else {
                // Mahasiswa & Mitra Eksternal:
                // Hanya melihat booking pribadinya ATAU booking organisasi yang dipimpinnya
                $leadOrgIds = OrganizationMember::where('user_id', $user->id)
                    ->where('is_active', true)
                    ->whereIn('position', ['ketua', 'Ketua', 'penanggung jawab', 'Penanggung Jawab', 'PJ'])
                    ->pluck('organization_id')
                    ->toArray();

                $query->where(function ($q) use ($user, $leadOrgIds) {
                    $q->where('user_id', $user->id);
                    if (! empty($leadOrgIds)) {
                        $q->orWhere(fn ($organization) => $organization->whereIn('organization_id', $leadOrgIds)->where('status', '!=', 'draft'));
                    }
                });
            }

            // 2. Filter Status Tab
            if ($this->statusFilter === 'pending') {
                $query->whereIn('status', ['submitted', 'in_review']);
            } elseif ($this->statusFilter === 'approved') {
                $query->where('status', 'approved');
            } elseif ($this->statusFilter === 'rejected') {
                $query->where('status', 'rejected');
            } elseif ($this->statusFilter === 'revision') {
                $query->where('status', 'revision_required');
            } elseif ($this->statusFilter === 'history') {
                $query->whereIn('status', ['completed', 'cancelled', 'rejected']);
            }

            // 3. Pencarian kode atau nama kegiatan
            $term = trim($this->search);
            if ($term !== '') {
                $like = '%'.addcslashes(mb_strtolower($term), '\\%_').'%';
                $query->where(function ($q) use ($like) {
                    $q->whereRaw('LOWER(booking_code) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(event_name) LIKE ?', [$like]);
                });
            }

            $bookings = $query->paginate(8);
        }

        return view('livewire.bookings.booking-tracker', [
            'selectedBooking' => $selectedBooking,
            'bookings' => $bookings,
            'user' => $user,
        ]);
    }
}
