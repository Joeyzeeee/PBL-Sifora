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

        $isWadirII = $workflow->hasActiveAppointment($user, ['wadir_ii']);
        $isWadirIII = $workflow->hasActiveAppointment($user, ['wadir_iii']);
        $isDual = $isWadirII && $isWadirIII;

        // Tentukan metadata antrean berdasarkan peran pengguna
        if ($user->hasRole('leadership')) {
            if ($isWadirII && ! $isDual) {
                $pageTitle = 'Persetujuan Fasilitas';
                $breadcrumb = 'Persetujuan Fasilitas';
                $eyebrow = 'Kewenangan Wakil Direktur II';
                $pageDescription = 'Daftar permohonan fasilitas kampus yang memerlukan keputusan dan pengesahan Wakil Direktur II.';
                $panelTitle = 'Antrean Persetujuan Fasilitas';
                $panelDescription = 'Permohonan fasilitas yang sedang menunggu keputusan Anda.';
                $emptyIcon = 'domain_verification';
                $emptyTitle = 'Belum ada antrean persetujuan fasilitas';
                $emptyDesc = 'Permohonan fasilitas akan muncul di sini setelah diverifikasi oleh Admin BAU.';
            } elseif ($isWadirIII && ! $isDual) {
                $pageTitle = 'Persetujuan Organisasi Mahasiswa';
                $breadcrumb = 'Persetujuan Organisasi';
                $eyebrow = 'Kewenangan Wakil Direktur III';
                $pageDescription = 'Hanya penugasan aktif sesuai organisasi atau jabatan kampus yang dapat memutuskan berkas.';
                $panelTitle = 'Antrean yang dapat Anda tinjau';
                $panelDescription = 'Tahap berikutnya aktif setelah keputusan tahap sebelumnya disetujui.';
                $emptyIcon = 'verified_user';
                $emptyTitle = 'Belum ada antrean aktif';
                $emptyDesc = 'Berkas tampil ketika giliran jabatan Anda aktif dan penugasannya masih berlaku.';
            } elseif ($isDual) {
                $pageTitle = 'Antrean Persetujuan Pimpinan';
                $breadcrumb = 'Antrean Persetujuan';
                $eyebrow = 'Kewenangan Wakil Direktur II & III';
                $pageDescription = 'Daftar persetujuan fasilitas kampus dan kegiatan organisasi mahasiswa.';
                $panelTitle = 'Antrean yang dapat Anda tinjau';
                $panelDescription = 'Tahap berikutnya aktif setelah keputusan tahap sebelumnya disetujui.';
                $emptyIcon = 'fact_check';
                $emptyTitle = 'Belum ada antrean persetujuan';
                $emptyDesc = 'Berkas tampil ketika giliran jabatan Anda aktif dan penugasannya masih berlaku.';
            } else {
                $pageTitle = 'Persetujuan Fasilitas & Organisasi';
                $breadcrumb = 'Persetujuan Fasilitas';
                $eyebrow = 'Pimpinan Kampus';
                $pageDescription = 'Daftar permohonan yang memerlukan keputusan pimpinan kampus.';
                $panelTitle = 'Antrean yang dapat Anda tinjau';
                $panelDescription = 'Tahap berikutnya aktif setelah keputusan tahap sebelumnya disetujui.';
                $emptyIcon = 'domain_verification';
                $emptyTitle = 'Belum ada antrean aktif';
                $emptyDesc = 'Berkas tampil ketika giliran jabatan Anda aktif dan penugasannya masih berlaku.';
            }
        } elseif ($user->hasRole('advisor')) {
            $pageTitle = 'Persetujuan Fasilitas';
            $breadcrumb = 'Persetujuan Fasilitas';
            $eyebrow = 'Kewenangan Dosen Pembina';
            $pageDescription = 'Daftar permohonan fasilitas organisasi binaan yang memerlukan keputusan dan pengesahan Dosen Pembina.';
            $panelTitle = 'Antrean Persetujuan Fasilitas';
            $panelDescription = 'Permohonan fasilitas organisasi binaan yang sedang menunggu keputusan Anda.';
            $emptyIcon = 'domain_verification';
            $emptyTitle = 'Belum ada antrean persetujuan fasilitas';
            $emptyDesc = 'Permohonan fasilitas organisasi binaan akan muncul di sini setelah diajukan oleh pengurus.';
        } else {
            $pageTitle = 'Persetujuan Organisasi Mahasiswa';
            $breadcrumb = 'Persetujuan Organisasi';
            $eyebrow = 'Tahap Digital';
            $pageDescription = 'Hanya penugasan aktif sesuai organisasi atau jabatan kampus yang dapat memutuskan berkas.';
            $panelTitle = 'Antrean yang dapat Anda tinjau';
            $panelDescription = 'Tahap berikutnya aktif setelah keputusan tahap sebelumnya disetujui.';
            $emptyIcon = 'task_alt';
            $emptyTitle = 'Belum ada antrean aktif';
            $emptyDesc = 'Berkas tampil ketika giliran jabatan Anda aktif dan penugasannya masih berlaku.';
        }

        // 1. Antrean persetujuan permohonan organisasi
        $orgPending = BookingApproval::with(['booking.organization', 'booking.facility', 'booking.user'])
            ->where('status', 'pending')->whereNotNull('assigned_at')
            ->whereHas('booking', fn ($query) => $query->where('applicant_type', 'organization')
                ->whereIn('status', ['submitted', 'under_review']))
            ->orderBy('created_at')->get()
            ->filter(fn ($approval) => $workflow->canReview($approval, $user)
                && (int) $approval->document_version === (int) $approval->booking->document_version
                && $workflow->isCanonical($approval->booking))->values();

        // 2. Antrean persetujuan fasilitas eksternal untuk pimpinan / Wadir II (setelah disetujui BAU)
        $externalPending = collect();
        if ($user->hasRole('leadership') && ($isWadirII || (! $isWadirII && ! $isWadirIII))) {
            $externalPending = BookingApproval::with(['booking.facility', 'booking.guestApplicant'])
                ->where('role_name', 'leadership')
                ->where('status', 'pending')
                ->whereNotNull('assigned_at')
                ->whereHas('booking', fn ($b) => $b->where('applicant_type', 'external')
                    ->whereIn('status', ['submitted', 'under_review'])
                    ->whereHas('approvals', fn ($bau) => $bau->where('role_name', 'bau')->where('status', 'approved')))
                ->latest()
                ->get();
        }

        // 3. Gabungkan antrean sesuai kewenangan
        if ($user->hasRole('leadership') && $isWadirII && ! $isDual) {
            $pending = $externalPending->concat($orgPending->filter(fn ($a) => $a->role_name === OrganizationApprovalService::WADIR_II))
                ->sortByDesc('created_at')->values();
        } elseif ($user->hasRole('leadership') && $isWadirIII && ! $isDual) {
            $pending = $orgPending->filter(fn ($a) => $a->role_name === OrganizationApprovalService::WADIR_III)
                ->sortByDesc('created_at')->values();
        } elseif ($user->hasRole('advisor')) {
            $advisedOrgIds = \App\Models\Organization::where('advisor_user_id', $user->id)->pluck('id');
            if (\Illuminate\Support\Facades\Schema::hasTable('organization_positions')) {
                $posOrgIds = \App\Models\OrganizationPosition::where('user_id', $user->id)
                    ->where('position', 'advisor')
                    ->whereNull('revoked_at')
                    ->whereDate('starts_on', '<=', now()->toDateString())
                    ->whereDate('ends_on', '>=', now()->toDateString())
                    ->pluck('organization_id')
                    ->filter();
                $advisedOrgIds = $advisedOrgIds->concat($posOrgIds)->unique();
            }

            $advisorDirect = BookingApproval::with(['booking.organization', 'booking.facility', 'booking.user'])
                ->where('status', 'pending')->whereNotNull('assigned_at')
                ->whereIn('role_name', ['advisor', OrganizationApprovalService::ADVISOR])
                ->whereHas('booking', fn ($query) => $query->where('applicant_type', 'organization')
                    ->whereIn('status', ['submitted', 'under_review'])
                    ->where(function ($q) use ($advisedOrgIds) {
                        $q->whereIn('organization_id', $advisedOrgIds)
                          ->orWhereIn('partner_organization_id', $advisedOrgIds);
                    }))
                ->latest()
                ->get();

            $pending = $advisorDirect->concat($orgPending)->unique('id')->sortByDesc('created_at')->values();
        } else {
            $pending = $externalPending->concat($orgPending)->sortByDesc('created_at')->values();
        }

        $legacy = $user->hasRole('bau')
            ? Booking::with(['organization', 'facility', 'approvals'])
                ->where('applicant_type', 'organization')
                ->whereIn('status', ['submitted', 'under_review', 'revision_required', 'approved', 'awaiting_payment'])
                ->orderByDesc('created_at')->get()
                ->reject(fn ($booking) => $workflow->isCanonical($booking))->values()
            : collect();

        return view('dashboard.organization-approvals', compact(
            'pending',
            'legacy',
            'user',
            'workflow',
            'pageTitle',
            'breadcrumb',
            'eyebrow',
            'pageDescription',
            'panelTitle',
            'panelDescription',
            'emptyIcon',
            'emptyTitle',
            'emptyDesc'
        ));
    }

    public function reconcile(Request $request, Booking $booking, OrganizationApprovalService $workflow)
    {
        abort_unless($request->user()->hasRole('bau'), 403);
        $workflow->reconcileLegacy($booking, $request->user());
        return back()->with('status', 'Pengajuan lama masuk ulang ke seluruh tahapan organisasi tanpa persetujuan otomatis.');
    }
}
