<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingApproval;
use App\Services\Booking\OrganizationApprovalService;
use Illuminate\Http\Request;

class OrganizationApprovalQueueController extends Controller
{
    public function index(Request $request, OrganizationApprovalService $workflow)
    {
        $user = $request->user();
        abort_unless($user->hasAnyRole(['student', 'advisor', 'leadership', 'bau']), 403);
        $pending = BookingApproval::with(['booking.organization', 'booking.facility', 'booking.user'])
            ->where('status', 'pending')->whereNotNull('assigned_at')
            ->whereHas('booking', fn ($query) => $query->where('applicant_type', 'organization')
                ->whereIn('status', ['submitted', 'under_review']))
            ->orderBy('created_at')->get()
            ->filter(fn ($approval) => $workflow->canReview($approval, $user)
                && (int) $approval->document_version === (int) $approval->booking->document_version
                && $workflow->isCanonical($approval->booking))->values();

        $legacy = $user->hasRole('bau')
            ? Booking::with(['organization', 'facility', 'approvals'])
                ->where('applicant_type', 'organization')
                ->whereIn('status', ['submitted', 'under_review', 'revision_required', 'approved', 'awaiting_payment'])
                ->orderByDesc('created_at')->get()
                ->reject(fn ($booking) => $workflow->isCanonical($booking))->values()
            : collect();

        return view('dashboard.organization-approvals', compact('pending', 'legacy', 'user', 'workflow'));
    }

    public function reconcile(Request $request, Booking $booking, OrganizationApprovalService $workflow)
    {
        abort_unless($request->user()->hasRole('bau'), 403);
        $workflow->reconcileLegacy($booking, $request->user());
        return back()->with('status', 'Pengajuan lama masuk ulang ke seluruh tahapan organisasi tanpa persetujuan otomatis.');
    }
}
