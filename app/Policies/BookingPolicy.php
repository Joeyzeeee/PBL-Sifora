<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\User;

class BookingPolicy
{
    /**
     * Tentukan apakah pengguna dapat melihat detail booking.
     */
    public function view(User $user, Booking $booking): bool
    {
        if ($booking->applicant_type === 'organization') {
            return app(\App\Services\Booking\OrganizationApprovalService::class)->canViewBooking($booking, $user);
        }
        // 1. Pemilik booking pribadi
        if ($booking->user_id === $user->id) {
            return true;
        }

        // 2. Admin BAU
        if ($user->hasRole('bau')) {
            return true;
        }

        if ($booking->status === 'draft') {
            return false;
        }

        // 3. Pimpinan kampus (Hanya melihat jika booking sudah mencapai tahap pimpinan ATAU sudah pernah diproses olehnya)
        if ($user->hasRole('leadership')) {
            $canReviewNow = $user->account_status === 'active'
                && app(\App\Services\Booking\OrganizationApprovalService::class)
                    ->hasActiveAppointment($user, ['wadir_ii']);
            return $booking->approvals()->where('role_name', 'leadership')
                ->where(function ($query) use ($user, $booking, $canReviewNow) {
                    $query->where('approver_id', $user->id);
                    if ($canReviewNow && in_array($booking->status, ['submitted', 'under_review'], true)) {
                        $query->orWhere(function ($active) use ($booking) {
                            $active->where('status', 'pending')->whereNotNull('assigned_at');
                            if ($booking->applicant_type === 'external') {
                                $active->whereHas('booking.approvals', fn ($bau) => $bau->where('role_name', 'bau')->where('status', 'approved'));
                            }
                        });
                    }
                })->exists();
        }

        // 4. Dosen pembina organisasi terkait
        if ($user->hasRole('advisor')) {
            return $booking->user_id !== null && ($booking->organization?->advisor_user_id === $user->id
                || $booking->partnerOrganization?->advisor_user_id === $user->id);
        }

        // 5. Mahasiswa pengurus/ketua organisasi yang bersangkutan
        if ($booking->organization_id && $user->hasRole('student')) {
            return $user->isOrganizationLead($booking->organization_id);
        }

        return false;
    }

    /**
     * Tentukan apakah pengguna dapat mengajukan booking baru.
     */
    public function create(User $user): bool
    {
        return $user->account_status === 'active';
    }

    /**
     * Tentukan apakah pengguna dapat mengajukan booking atas nama organisasi.
     */
    public function applyForOrganization(User $user, Organization|string $organization): bool
    {
        $orgId = $organization instanceof Organization ? $organization->id : $organization;

        return $user->account_status === 'active' && $user->isOrganizationLead($orgId);
    }

    /**
     * Tentukan apakah pengguna dapat memperbarui/mengirim revisi booking.
     */
    public function update(User $user, Booking $booking): bool
    {
        $isOwnerOrLead = $booking->user_id === $user->id
            || ($booking->organization_id && $user->isOrganizationLead($booking->organization_id));

        return $isOwnerOrLead && in_array($booking->status, ['draft', 'revision_required'], true);
    }

    /**
     * Tentukan apakah pengguna dapat membatalkan booking.
     */
    public function cancel(User $user, Booking $booking): bool
    {
        $isOwnerOrLead = $booking->user_id === $user->id
            || ($booking->organization_id && $user->isOrganizationLead($booking->organization_id));

        return $isOwnerOrLead && ! in_array($booking->status, ['cancelled', 'completed', 'rejected'], true);
    }

    /**
     * Tentukan apakah pengguna dapat mengunduh dokumen pengajuan.
     */
    public function downloadDocument(User $user, Booking $booking): bool
    {
        return $this->view($user, $booking);
    }

    /**
     * Tentukan apakah pengguna dapat mengunduh surat izin.
     */
    public function downloadPermit(User $user, Booking $booking): bool
    {
        if ($booking->applicant_type === 'organization'
            && ($booking->status !== 'approved'
                || ! app(\App\Services\Booking\OrganizationApprovalService::class)->isComplete($booking))) {
            return false;
        }
        return $this->view($user, $booking);
    }
}
