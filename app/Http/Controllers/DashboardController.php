<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingApproval;
use App\Models\Facility;
use App\Models\FacilityDailyRate;
use App\Models\MaintenanceTask;
use App\Models\Organization;
use App\Services\Booking\OrganizationApprovalService;
use App\Support\StagingDemoMode;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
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
            'bemPendingApprovals' => collect(),
            'bemPendingCount' => 0,
            'bemRecentDecisions' => collect(),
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

            if ($data['canApproveBem']) {
                $bemPending = BookingApproval::where('role_name', OrganizationApprovalService::BEM)
                    ->where('status', 'pending')
                    ->whereNotNull('assigned_at')
                    ->whereHas('booking', fn ($query) => $query->where('applicant_type', 'organization')
                        ->whereIn('status', ['submitted', 'under_review']))
                    ->with(['booking.organization', 'booking.facility', 'booking.user'])
                    ->latest()
                    ->get()
                    ->filter(fn ($approval) => $authority->canReview($approval, $user)
                        && (int) $approval->document_version === (int) $approval->booking->document_version
                        && $authority->isCanonical($approval->booking))
                    ->values();

                $data['bemPendingApprovals'] = $bemPending;
                $data['bemPendingCount'] = $bemPending->count();

                $data['bemRecentDecisions'] = BookingApproval::where('role_name', OrganizationApprovalService::BEM)
                    ->where('approver_id', $user->id)
                    ->whereIn('status', ['approved', 'rejected', 'revision'])
                    ->with(['booking.facility', 'booking.organization'])
                    ->latest('decided_at')
                    ->limit(5)
                    ->get();
            }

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
            'approvedThisMonthCount' => 0,
            'advisedOrganizationsCount' => 0,
            'pendingBookings' => collect(),
            'recentBookings' => collect(),
            'recentDecisions' => collect(),
            'canApproveOrganization' => false,
            'dbError' => false,
        ];

        try {
            $authority = app(OrganizationApprovalService::class);
            $data['canApproveOrganization'] = $authority->hasActiveAppointment($user, ['advisor']);

            // Dosen pembina organisasi binaan: cek melalui relasi organisasi (advisor_user_id)
            // dan penugasan aktif pada organization_positions
            $assignedOrgIds = collect();
            if (Schema::hasTable('organization_positions')) {
                $assignedOrgIds = \App\Models\OrganizationPosition::query()
                    ->where('user_id', $user->id)
                    ->where('position', 'advisor')
                    ->whereNull('revoked_at')
                    ->whereDate('starts_on', '<=', now()->toDateString())
                    ->whereDate('ends_on', '>=', now()->toDateString())
                    ->pluck('organization_id')
                    ->filter();
            }

            $organizations = Organization::query()
                ->where(function ($query) use ($user, $assignedOrgIds) {
                    $query->where('advisor_user_id', $user->id)
                        ->orWhereIn('id', $assignedOrgIds);
                })
                ->where('is_active', true)
                ->withCount('members')
                ->orderBy('name')
                ->get();

            $data['advisedOrganizations'] = $organizations;
            $data['advisedOrganizationsCount'] = $organizations->count();
            $orgIds = $organizations->pluck('id');

            if ($orgIds->isNotEmpty()) {
                // Antrean persetujuan dosen: maksimal 5 permohonan yang sedang menunggu keputusan
                $advisorQueue = Booking::whereNotNull('user_id')
                    ->where(function ($query) use ($orgIds) {
                        $query->whereIn('organization_id', $orgIds)
                            ->orWhereIn('partner_organization_id', $orgIds);
                    })
                    ->whereIn('status', ['submitted', 'under_review'])
                    ->whereHas('approvals', fn ($approval) => $approval->where('role_name', 'advisor')
                        ->where('status', 'pending')->whereNotNull('assigned_at'));

                $data['pendingReviewsCount'] = (clone $advisorQueue)->count();

                $data['pendingBookings'] = (clone $advisorQueue)
                    ->with([
                        'organization:id,name,abbreviation',
                        'partnerOrganization:id,name,abbreviation',
                        'facility:id,code,name,location',
                        'user:id,name,login_id',
                        'approvals',
                    ])
                    ->latest()
                    ->limit(5)
                    ->get();

                // Disetujui Bulan Ini: keputusan dosen yang disetujui pada bulan berjalan
                $data['approvedThisMonthCount'] = BookingApproval::where('role_name', 'advisor')
                    ->where('approver_id', $user->id)
                    ->where('status', 'approved')
                    ->where('decided_at', '>=', now()->startOfMonth())
                    ->count();

                // Riwayat Keputusan: daftar ringkas keputusan dosen (maksimal 5)
                $data['recentDecisions'] = BookingApproval::where('role_name', 'advisor')
                    ->where('approver_id', $user->id)
                    ->whereIn('status', ['approved', 'rejected', 'revision'])
                    ->with(['booking.facility', 'booking.organization'])
                    ->latest('decided_at')
                    ->limit(5)
                    ->get();

                // Variabel kompatibilitas
                $data['approvedBookingsCount'] = $data['approvedThisMonthCount'];
                $data['totalBookingsCount'] = Booking::whereIn('organization_id', $orgIds)->whereNotNull('user_id')->count();
                $data['recentBookings'] = Booking::whereIn('organization_id', $orgIds)
                    ->whereNotNull('user_id')
                    ->with(['organization:id,name,abbreviation', 'facility:id,code,name,location', 'user:id,name'])
                    ->latest()
                    ->limit(5)
                    ->get();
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
        $authority = app(OrganizationApprovalService::class);
        $isWadirII = $authority->hasActiveAppointment($user, ['wadir_ii']);
        $isWadirIII = $authority->hasActiveAppointment($user, ['wadir_iii']);

        $period = $request->query('period', '30d');
        if (! in_array($period, ['7d', '30d', '90d', 'semester'], true)) {
            $period = '30d';
        }

        $data = [
            'user' => $user,
            'period' => $period,
            'isWadirII' => $isWadirII,
            'isWadirIII' => $isWadirIII,
            'isDualRole' => $isWadirII && $isWadirIII,
            'isUnassigned' => ! $isWadirII && ! $isWadirIII,
            'canApproveWadirII' => $isWadirII,
            'canApproveWadirIII' => $isWadirIII,
            // Charts & Recent Queue
            'trendChart' => ['labels' => [], 'internal' => [], 'external' => [], 'max' => 5, 'total' => 0],
            'statusChart' => ['pending' => 0, 'approved' => 0, 'rejected' => 0, 'cancelled' => 0, 'total' => 0, 'items' => []],
            'facilityChart' => ['items' => [], 'total_sessions' => 0],
            'recentQueue' => collect(),
            // Wadir II Stats & Data
            'wadirIIPendingCount' => 0,
            'wadirIIPendingApprovals' => collect(),
            'pendingGrahaRates' => collect(),
            'pendingGrahaRatesCount' => 0,
            'wadirIIApprovedThisMonthCount' => 0,
            'wadirIIRejectedThisMonthCount' => 0,
            'wadirIIRecentDecisions' => collect(),
            // Wadir III Stats & Data
            'wadirIIIPendingCount' => 0,
            'wadirIIIPendingApprovals' => collect(),
            'wadirIIIApprovedThisMonthCount' => 0,
            'wadirIIIRejectedThisMonthCount' => 0,
            'wadirIIIRevisionThisMonthCount' => 0,
            'wadirIIIRecentDecisions' => collect(),
            'relevantActivities' => collect(),
            // Legacy compatibility vars
            'pendingLeadershipCount' => 0,
            'pendingApprovals' => collect(),
            'decidedCount' => 0,
            'rejectedCount' => 0,
            'recentDecisions' => collect(),
            'totalCampusBookings' => 0,
            'dbError' => false,
        ];

        try {
            // Only bookings with a current review stage or this officer's own decision
            // may contribute to leadership lists and charts.
            $activeReviewRoles = [];
            if ($isWadirII) {
                $activeReviewRoles = ['leadership', OrganizationApprovalService::WADIR_II];
            }
            if ($isWadirIII) {
                $activeReviewRoles[] = OrganizationApprovalService::WADIR_III;
            }
            $visibleBookings = Booking::whereHas('approvals', fn ($query) => $query
                ->whereIn('role_name', ['leadership', OrganizationApprovalService::WADIR_II, OrganizationApprovalService::WADIR_III])
                ->where(function ($stage) use ($user, $activeReviewRoles): void {
                    $stage->where('approver_id', $user->id);
                    if ($activeReviewRoles !== []) {
                        $stage->orWhere(fn ($active) => $active->whereIn('role_name', $activeReviewRoles)
                            ->where('status', 'pending')->whereNotNull('assigned_at'));
                    }
                }))
                ->with(['user:id,name,login_id,email', 'facility:id,code,name,location',
                    'organization:id,name,abbreviation', 'guestApplicant:id,booking_id,name,institution_name', 'approvals'])
                ->get()->filter(fn (Booking $booking) => Gate::forUser($user)->allows('view', $booking))
                ->each(function (Booking $booking) use ($user, $authority, $isWadirII): void {
                    $booking->setRelation('approvals', $booking->approvals->filter(function (BookingApproval $approval) use ($booking, $user, $authority, $isWadirII): bool {
                        if ($booking->applicant_type === 'organization') {
                            return in_array($approval->role_name, [OrganizationApprovalService::WADIR_II, OrganizationApprovalService::WADIR_III], true)
                                && $authority->canReview($approval, $user);
                        }
                        return $approval->role_name === 'leadership'
                            && ($approval->approver_id === $user->id
                                || ($isWadirII && $approval->status === 'pending' && $approval->assigned_at !== null));
                    })->sortBy(fn (BookingApproval $approval) => $approval->status === 'pending' ? 0 : 1)->values());
                })->filter(fn (Booking $booking) => $booking->approvals->isNotEmpty());
            $visibleBookingIds = $visibleBookings->pluck('id')->all();
            $data['totalCampusBookings'] = $visibleBookings->count();

            // Metrik Grafik & Pengajuan Terkini
            $metricsService = app(\App\Services\Dashboard\BauDashboardMetricsService::class);
            $metrics = $metricsService->getMetrics($period, $visibleBookingIds);
            $data['trendChart'] = $metrics['trendChart'];
            $data['statusChart'] = $metrics['statusChart'];
            $data['facilityChart'] = $metrics['facilityChart'];

            $data['recentQueue'] = $visibleBookings->sortByDesc('created_at')->take(8)->values();

            // WADIR II SECTION: Persetujuan Fasilitas
            if ($isWadirII) {
                $data['pendingGrahaRates'] = FacilityDailyRate::with(['facility', 'proposer'])
                    ->where('status', 'pending')
                    ->whereHas('facility', fn ($facility) => $facility->where('code', config('sifora.graha_facility_code')))
                    ->orderBy('effective_date')->get();
                $data['pendingGrahaRatesCount'] = $data['pendingGrahaRates']->count();
                // 1. Antrean persetujuan fasilitas untuk Wadir II:
                // a. Tamu eksternal yang sudah disetujui BAU (tahap 'leadership')
                // b. Organisasi mahasiswa kanonik yang memerlukan pengesahan Wadir II (tahap 'wadir_ii')
                $externalWadirII = BookingApproval::where('role_name', 'leadership')
                    ->where('status', 'pending')
                    ->whereNotNull('assigned_at')
                    ->whereHas('booking', fn ($booking) => $booking->where('applicant_type', 'external')
                        ->whereIn('status', ['submitted', 'under_review'])
                        ->whereHas('approvals', fn ($bau) => $bau->where('role_name', 'bau')->where('status', 'approved')))
                    ->with(['booking.facility', 'booking.guestApplicant'])
                    ->latest()
                    ->get();

                $orgWadirII = BookingApproval::where('role_name', OrganizationApprovalService::WADIR_II)
                    ->where('status', 'pending')
                    ->whereNotNull('assigned_at')
                    ->whereHas('booking', fn ($booking) => $booking->where('applicant_type', 'organization')
                        ->whereIn('status', ['submitted', 'under_review']))
                    ->with(['booking.facility', 'booking.organization', 'booking.user'])
                    ->latest()
                    ->get()
                    ->filter(fn ($approval) => $authority->canReview($approval, $user))
                    ->values();

                $wadirIIQueue = $externalWadirII->concat($orgWadirII)->sortByDesc('created_at')->values();
                $data['wadirIIPendingApprovals'] = $wadirIIQueue;
                $data['wadirIIPendingCount'] = $wadirIIQueue->count();

                // 2. Keputusan Wadir II bulan ini
                $wadirIIDecisions = BookingApproval::whereIn('role_name', ['leadership', OrganizationApprovalService::WADIR_II])
                    ->where('approver_id', $user->id);

                $data['wadirIIApprovedThisMonthCount'] = (clone $wadirIIDecisions)->where('status', 'approved')
                    ->where('decided_at', '>=', now()->startOfMonth())->count();
                $data['wadirIIRejectedThisMonthCount'] = (clone $wadirIIDecisions)->where('status', 'rejected')
                    ->where('decided_at', '>=', now()->startOfMonth())->count();

                $data['wadirIIRecentDecisions'] = (clone $wadirIIDecisions)
                    ->whereIn('status', ['approved', 'rejected'])
                    ->with(['booking.facility', 'booking.organization', 'booking.guestApplicant'])
                    ->latest('decided_at')
                    ->limit(5)
                    ->get();
            }

            // WADIR III SECTION: Persetujuan Kegiatan Kemahasiswaan
            if ($isWadirIII) {
                // 1. Antrean persetujuan organisasi untuk Wadir III:
                // Hanya pengajuan yang telah disetujui Ketua, Pembina, dan BEM
                $wadirIIIQueue = BookingApproval::where('role_name', OrganizationApprovalService::WADIR_III)
                    ->where('status', 'pending')
                    ->whereNotNull('assigned_at')
                    ->whereHas('booking', fn ($booking) => $booking->where('applicant_type', 'organization')
                        ->whereIn('status', ['submitted', 'under_review']))
                    ->with(['booking.facility', 'booking.organization', 'booking.user'])
                    ->latest()
                    ->get()
                    ->filter(fn ($approval) => $authority->canReview($approval, $user)
                        && (int) $approval->document_version === (int) $approval->booking->document_version
                        && $authority->isCanonical($approval->booking))
                    ->values();

                $data['wadirIIIPendingApprovals'] = $wadirIIIQueue;
                $data['wadirIIIPendingCount'] = $wadirIIIQueue->count();

                // 2. Keputusan Wadir III bulan ini
                $wadirIIIDecisions = BookingApproval::where('role_name', OrganizationApprovalService::WADIR_III)
                    ->where('approver_id', $user->id);

                $data['wadirIIIApprovedThisMonthCount'] = (clone $wadirIIIDecisions)->where('status', 'approved')
                    ->where('decided_at', '>=', now()->startOfMonth())->count();
                $data['wadirIIIRejectedThisMonthCount'] = (clone $wadirIIIDecisions)->where('status', 'rejected')
                    ->where('decided_at', '>=', now()->startOfMonth())->count();
                $data['wadirIIIRevisionThisMonthCount'] = (clone $wadirIIIDecisions)->where('status', 'revision')
                    ->where('decided_at', '>=', now()->startOfMonth())->count();

                $data['wadirIIIRecentDecisions'] = (clone $wadirIIIDecisions)
                    ->whereIn('status', ['approved', 'rejected', 'revision'])
                    ->with(['booking.facility', 'booking.organization'])
                    ->latest('decided_at')
                    ->limit(5)
                    ->get();

                // 3. Informasi kegiatan organisasi yang relevan
                $data['relevantActivities'] = Booking::where('applicant_type', 'organization')
                    ->whereIn('id', $visibleBookingIds)
                    ->whereIn('status', ['approved', 'under_review'])
                    ->with(['organization:id,name,abbreviation', 'facility:id,code,name,location'])
                    ->latest('start_at')
                    ->limit(5)
                    ->get();
            }

            // Sync legacy variables for backwards compatibility
            $combinedPending = $data['wadirIIPendingApprovals']->concat($data['wadirIIIPendingApprovals'])->sortByDesc('created_at')->values();
            $data['pendingApprovals'] = $combinedPending;
            $data['pendingLeadershipCount'] = $combinedPending->count();
            $data['decidedCount'] = $data['wadirIIApprovedThisMonthCount'] + $data['wadirIIIApprovedThisMonthCount'];
            $data['rejectedCount'] = $data['wadirIIRejectedThisMonthCount'] + $data['wadirIIIRejectedThisMonthCount'];
            $data['recentDecisions'] = $data['wadirIIRecentDecisions']->concat($data['wadirIIIRecentDecisions'])->sortByDesc('decided_at')->take(5);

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

            $catalogShortcuts = Facility::query()->where('allow_external', true)
                ->where('status', 'available')
                ->limit(4);
            app(StagingDemoMode::class)->constrainVisitorFacilities($catalogShortcuts, $request);
            $data['catalogShortcuts'] = $catalogShortcuts
                ->get(['id', 'code', 'name', 'capacity', 'rental_price', 'location']);
        } catch (QueryException $e) {
            report($e);
            $data['dbError'] = true;
        }

        return view('dashboard.external', $data);
    }
}
