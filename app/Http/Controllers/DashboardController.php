<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingApproval;
use App\Models\Facility;
use App\Models\FacilityDailyRate;
use App\Models\MaintenanceTask;
use App\Models\Organization;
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
                ->where('status', 'approved')
                ->count();

            $data['revisionCount'] = Booking::where('user_id', $user->id)
                ->where('status', 'revision_requested')
                ->count();

            $data['recentBookings'] = Booking::where('user_id', $user->id)
                ->with(['facility:id,code,name,location', 'organization:id,name,abbreviation'])
                ->latest()
                ->limit(6)
                ->get();

            $data['memberships'] = $user->activeMemberships()->with('organization')->get();
            $data['isLeader'] = $user->isOrganizationLead();

            $data['catalogShortcuts'] = Facility::where('status', 'available')
                ->limit(4)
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
            'dbError' => false,
        ];

        try {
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
        $data = [
            'user' => $user,
            'totalFacilities' => 0,
            'availableFacilities' => 0,
            'maintenanceFacilities' => 0,
            'totalBookings' => 0,
            'pendingBauQueue' => 0,
            'approvedBookings' => 0,
            'maintenanceOpenCount' => 0,
            'maintenanceUnassignedCount' => 0,
            'maintenancePendingVerificationCount' => 0,
            'maintenanceNeedsBauCount' => 0,
            'missingMaintenanceConfigCount' => 0,
            'recentQueue' => collect(),
            'grahaRateIssue' => false,
            'dbError' => false,
        ];

        try {
            $data['totalFacilities'] = Facility::count();
            $data['availableFacilities'] = Facility::where('status', 'available')->count();
            $data['maintenanceFacilities'] = Facility::where('status', '!=', 'available')->count();
            $data['missingMaintenanceConfigCount'] = Facility::query()->active()->whereNull('maintenance_duration_minutes')->count();
            $data['totalBookings'] = Booking::count();
            $data['pendingBauQueue'] = BookingApproval::where('role_name', 'bau')
                ->where('status', 'pending')->whereNotNull('assigned_at')->count();
            $data['approvedBookings'] = Booking::where('status', 'approved')->count();
            $graha = Facility::where('code', config('sifora.graha_facility_code'))->first();
            $data['grahaRateIssue'] = $graha && ! FacilityDailyRate::where('facility_id', $graha->id)
                ->where('status', 'approved')->whereDate('effective_date', '<=', now()->toDateString())->exists();

            if (Schema::hasTable('maintenance_tasks')) {
                $data['maintenanceOpenCount'] = MaintenanceTask::query()->open()->count();
                $data['maintenanceUnassignedCount'] = MaintenanceTask::query()
                    ->open()
                    ->where('assignment_status', 'unassigned')
                    ->count();
                $data['maintenancePendingVerificationCount'] = MaintenanceTask::query()
                    ->where('status', 'pending_verification')
                    ->count();
                $data['maintenanceNeedsBauCount'] = MaintenanceTask::query()->open()
                    ->where('scheduled_end_at', '<=', now())->count();
            }

            $data['recentQueue'] = Booking::with([
                'user:id,name,login_id,email',
                'facility:id,code,name,location',
                'organization:id,name,abbreviation'
            ])->latest()->limit(10)->get();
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
            'dbError' => false,
        ];

        try {
            $data['totalCampusBookings'] = Booking::count();

            $leadershipApprovals = BookingApproval::where('role_name', 'leadership')
                ->where('status', 'pending')
                ->whereNotNull('assigned_at')
                ->whereHas('booking', fn ($booking) => $booking->whereIn('status', ['submitted', 'under_review'])
                    ->where(function ($query) {
                        $query->whereNotNull('user_id')->orWhereHas('approvals', fn ($bau) => $bau
                            ->where('role_name', 'bau')->where('status', 'approved'));
                    }))
                ->with(['booking.facility', 'booking.organization', 'booking.user', 'booking.guestApplicant'])
                ->latest()
                ->get();

            $data['pendingLeadershipCount'] = $leadershipApprovals->count();
            $data['pendingApprovals'] = $leadershipApprovals;

            $ownDecisions = BookingApproval::where('role_name', 'leadership')->where('approver_id', $user->id)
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
