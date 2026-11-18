<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingApproval;
use App\Models\Facility;
use App\Models\FacilityDailyRate;
use App\Models\MaintenanceTask;
use App\Models\Organization;
use App\Services\Booking\OrganizationApprovalService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if ($user->hasRole('student')) {
            return redirect()->route('mahasiswa.dashboard');
        }

        if ($user->hasRole('advisor')) {
            return redirect()->route('advisor.dashboard');
        }

        if ($user->hasRole('bau')) {
            return redirect()->route('admin.dashboard');
        }

        if ($user->hasRole('leadership')) {
            return redirect()->route('leadership.dashboard');
        }

        if ($user->hasRole('external')) {
            return redirect()->route('mitra.home');
        }

        abort(403, 'Peran akun Anda belum dikonfigurasikan pada sistem SIFORA.');
    }

    public function mahasiswa(Request $request): View
    {
        $user = $request->user();
        $data = [
            'user' => $user,
            'activeBookingsCount' => 0,
            'underReviewCount' => 0,
            'approvedCount' => 0,
            'revisionCount' => 0,
            'recentBookings' => collect(),
            'memberships' => collect(),
            'isLeader' => false,
            'canApproveOrganization' => false,
            'canApproveBem' => false,
            'catalogShortcuts' => collect(),
            'dbError' => false,
        ];

        try {
            $data['activeBookingsCount'] = Booking::where('user_id', $user->id)
                ->whereIn('status', ['submitted', 'under_review', 'awaiting_payment'])
                ->count();

            $data['underReviewCount'] = Booking::where('user_id', $user->id)
                ->whereIn('status', ['submitted', 'under_review'])
                ->count();

            $data['approvedCount'] = Booking::where('user_id', $user->id)
                ->whereIn('status', ['approved', 'completed'])
                ->count();

            $data['revisionCount'] = Booking::where('user_id', $user->id)
                ->whereIn('status', ['revision_required', 'revision_requested'])
                ->count();

            $data['draftsCount'] = Booking::where('user_id', $user->id)
                ->where('status', 'draft')
                ->count();

            $data['recentBookings'] = Booking::where('user_id', $user->id)
                ->with(['facility:id,code,name,location', 'organization:id,name,abbreviation'])
                ->latest('created_at')
                ->limit(5)
                ->get();

            $data['memberships'] = $user->activeMemberships()->with('organization')->get();
            $data['isLeader'] = $user->isOrganizationLead();
            $authority = app(OrganizationApprovalService::class);
            $data['canApproveOrganization'] = $authority->hasActiveAppointment($user, ['chair', 'vice_chair']);
            $data['canApproveBem'] = $authority->hasActiveAppointment($user, ['bem_president', 'bem_vice_president']);

            $data['catalogShortcuts'] = Facility::where('status', 'available')
                ->limit(3)
                ->get(['id', 'code', 'name', 'capacity', 'location']);
        } catch (QueryException $e) {
            report($e);
            $data['dbError'] = true;
        }

        return view('dashboard.mahasiswa', $data);
    }

    public function advisor(Request $request): View
    {
        $user = $request->user();
        $data = [
            'user' => $user,
            'advisedOrganizations' => collect(),
            'pendingReviewsCount' => 0,
            'approvedBookingsCount' => 0,
            'totalBookingsCount' => 0,
            'pendingBookings' => collect(),
            'recentBookings' => collect(),
            'recentDecisions' => collect(),
            'canApproveOrganization' => false,
            'dbError' => false,
        ];

        try {
            $data['canApproveOrganization'] = app(OrganizationApprovalService::class)->hasActiveAppointment($user, ['advisor']);
            $organizations = Organization::where('advisor_user_id', $user->id)
                ->withCount('members')
                ->get();

            $data['advisedOrganizations'] = $organizations;
            $orgIds = $organizations->pluck('id');

            if ($orgIds->isNotEmpty()) {
                $advisorQueue = Booking::whereNotNull('user_id')
                    ->where(function ($query) use ($orgIds) {
                        $query->whereIn('organization_id', $orgIds)->orWhereIn('partner_organization_id', $orgIds);
                    })
                    ->whereIn('status', ['submitted', 'under_review'])
                    ->whereHas('approvals', fn ($approval) => $approval->where('role_name', 'advisor')
                        ->where('status', 'pending')->whereNotNull('assigned_at'));
                $data['pendingReviewsCount'] = (clone $advisorQueue)->count();

                $data['approvedBookingsCount'] = Booking::whereIn('organization_id', $orgIds)
                    ->whereNotNull('user_id')
                    ->where('status', 'approved')
                    ->count();

                $data['totalBookingsCount'] = Booking::whereIn('organization_id', $orgIds)->whereNotNull('user_id')->count();

                $data['pendingBookings'] = (clone $advisorQueue)
                    ->with(['organization:id,name,abbreviation', 'partnerOrganization:id,name,abbreviation', 'facility:id,code,name,location', 'user:id,name,login_id', 'approvals'])
                    ->latest()
                    ->limit(8)
                    ->get();

                $data['recentBookings'] = Booking::whereIn('organization_id', $orgIds)
                    ->whereNotNull('user_id')
                    ->with(['organization:id,name,abbreviation', 'facility:id,code,name,location', 'user:id,name'])
                    ->latest()
                    ->limit(6)
                    ->get();
                $data['recentDecisions'] = BookingApproval::where('role_name', 'advisor')
                    ->where('approver_id', $user->id)->whereIn('status', ['approved', 'rejected', 'revision'])
                    ->whereHas('booking', fn ($booking) => $booking->whereNotNull('user_id')
                        ->where(function ($query) use ($orgIds) {
                            $query->whereIn('organization_id', $orgIds)->orWhereIn('partner_organization_id', $orgIds);
                        }))
                    ->with(['booking.facility', 'booking.organization'])
                    ->latest('decided_at')->limit(6)->get();
            }
        } catch (QueryException $e) {
            report($e);
            $data['dbError'] = true;
        }

        return view('dashboard.advisor', $data);
    }

    public function bau(Request $request): View
    {
        $user = $request->user();
        $period = $request->query('period', '30d');
        if (! in_array($period, ['7d', '30d', '90d', 'semester'], true)) {
            $period = '30d';
        }

        $metricsService = app(\App\Services\Dashboard\BauDashboardMetricsService::class);
        $data = [
            'user' => $user,
            'period' => $period,
            'kpi' => [
                'active_bookings' => 0,
                'pending_bau' => 0,
                'available_facilities' => 0,
                'total_facilities' => 0,
                'needs_action' => 0,
                'graha_rate_issue' => false,
                'missing_config_count' => 0,
                'overdue_maintenance_count' => 0,
            ],
            'trendChart' => ['labels' => [], 'internal' => [], 'external' => [], 'max' => 5, 'total' => 0],
            'statusChart' => ['pending' => 0, 'approved' => 0, 'rejected' => 0, 'cancelled' => 0, 'total' => 0, 'items' => []],
            'facilityChart' => ['items' => [], 'total_sessions' => 0],
            'actionItems' => collect(),
            'recentQueue' => collect(),
            'pendingBauQueue' => 0,
            'grahaRateIssue' => false,
            'dbError' => false,
        ];

        try {
            $metrics = $metricsService->getMetrics($period);
            $data = array_merge($data, $metrics);
            $data['pendingBauQueue'] = $metrics['kpi']['pending_bau'];
            $data['grahaRateIssue'] = $metrics['kpi']['graha_rate_issue'];

            $data['recentQueue'] = Booking::with([
                'user:id,name,login_id,email',
                'facility:id,code,name,location',
                'organization:id,name,abbreviation',
                'guestApplicant:id,booking_id,name,institution_name',
            ])->latest()->limit(8)->get();
        } catch (QueryException $e) {
            report($e);
            $data['dbError'] = true;
        }

        return view('dashboard.admin', $data);
    }

    public function leadership(Request $request): View
    {
        $user = $request->user();
        $data = [
            'user' => $user,
            'pendingLeadershipCount' => 0,
            'decidedCount' => 0,
            'totalCampusBookings' => 0,
            'pendingApprovals' => collect(),
            'recentDecisions' => collect(),
            'pendingGrahaRates' => collect(),
            'canApproveWadirIII' => false,
            'canApproveWadirII' => false,
            'dbError' => false,
        ];

        try {
            $authority = app(OrganizationApprovalService::class);
            $data['canApproveWadirIII'] = $authority->hasActiveAppointment($user, ['wadir_iii']);
            $data['canApproveWadirII'] = $authority->hasActiveAppointment($user, ['wadir_ii']);
            $data['totalCampusBookings'] = Booking::count();

            // Antrean pimpinan mencakup:
            // 1. Tahap 'leadership' (alur lama / eksternal / mahasiswa personal)
            // 2. Tahap 'wadir_iii' dan 'wadir_ii' (alur organisasi canonical Fase 4)
            $leadershipApprovals = BookingApproval::whereIn('role_name', ['leadership', 'wadir_iii', 'wadir_ii'])
                ->where('status', 'pending')
                ->whereNotNull('assigned_at')
                ->whereHas('booking', fn ($booking) => $booking->whereIn('status', ['submitted', 'under_review'])
                    ->where(function ($query) {
                        $query->whereNotNull('user_id')->orWhereHas('approvals', fn ($bau) => $bau
                            ->where('role_name', 'bau')->where('status', 'approved'));
                    }))
                ->with(['booking.facility', 'booking.organization', 'booking.user', 'booking.guestApplicant'])
                ->latest()
                ->get()
                // Filter: hanya tampilkan antrean yang bisa diputuskan oleh user ini
                ->filter(function (BookingApproval $approval) use ($user) {
                    // Untuk antrean organisasi canonical (wadir_iii/wadir_ii), gunakan OrganizationApprovalService
                    if (in_array($approval->role_name, ['wadir_iii', 'wadir_ii'], true)) {
                        return app(OrganizationApprovalService::class)->canReview($approval, $user);
                    }
                    // Untuk leadership lama, cukup periksa role
                    return $user->hasRole('leadership');
                })
                ->values();

            $data['pendingLeadershipCount'] = $leadershipApprovals->count();
            $data['pendingApprovals'] = $leadershipApprovals;

            $ownDecisions = BookingApproval::whereIn('role_name', ['leadership', 'wadir_iii', 'wadir_ii'])
                ->where('approver_id', $user->id)
                ->whereIn('status', ['approved', 'rejected']);
            $data['decidedCount'] = (clone $ownDecisions)->where('status', 'approved')
                ->where('decided_at', '>=', now()->startOfMonth())->count();
            $data['rejectedCount'] = (clone $ownDecisions)->where('status', 'rejected')
                ->where('decided_at', '>=', now()->startOfMonth())->count();
            $data['recentDecisions'] = $ownDecisions->with(['booking.facility', 'booking.organization', 'booking.guestApplicant'])
                ->latest('decided_at')
                ->limit(6)
                ->get();
            $data['pendingGrahaRates'] = FacilityDailyRate::where('status', 'pending')
                ->whereHas('facility', fn ($facility) => $facility->where('code', config('sifora.graha_facility_code')))
                ->with(['facility', 'proposer'])->orderBy('created_at')->get();
        } catch (QueryException $e) {
            report($e);
            $data['dbError'] = true;
        }

        return view('dashboard.leadership', $data);
    }

    public function external(Request $request): View
    {
        $user = $request->user();
        $data = [
            'user' => $user,
            'profile' => null,
            'activeBookingsCount' => 0,
            'awaitingPaymentCount' => 0,
            'approvedCount' => 0,
            'totalBookings' => 0,
            'myBookings' => collect(),
            'catalogShortcuts' => collect(),
            'dbError' => false,
        ];

        try {
            $data['profile'] = $user->externalProfile;

            $data['activeBookingsCount'] = Booking::where('user_id', $user->id)
                ->whereIn('status', ['submitted', 'under_review', 'awaiting_payment'])
                ->count();

            $data['awaitingPaymentCount'] = Booking::where('user_id', $user->id)
                ->where('status', 'awaiting_payment')
                ->count();

            $data['approvedCount'] = Booking::where('user_id', $user->id)
                ->where('status', 'approved')
                ->count();

            $data['totalBookings'] = Booking::where('user_id', $user->id)->count();

            $data['myBookings'] = Booking::where('user_id', $user->id)
                ->with(['facility:id,code,name,location,rental_price'])
                ->latest()
                ->limit(6)
                ->get();

            $data['catalogShortcuts'] = Facility::where('allow_external', true)
                ->where('status', 'available')
                ->limit(4)
                ->get(['id', 'code', 'name', 'capacity', 'rental_price', 'location']);
        } catch (QueryException $e) {
            report($e);
            $data['dbError'] = true;
        }

        return view('dashboard.external', $data);
    }
}
