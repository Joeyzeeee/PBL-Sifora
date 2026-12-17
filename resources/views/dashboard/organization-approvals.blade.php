@extends('layouts.dashboard')
@section('title', ($pageTitle ?? 'Persetujuan Organisasi') . ' - SIFORA')
@section('breadcrumb', $breadcrumb ?? 'Persetujuan Organisasi')
@section('content')
<div class="space-y-6">
    <x-admin.page-header
        :title="$pageTitle ?? 'Persetujuan Organisasi Mahasiswa'"
        :eyebrow="$eyebrow ?? 'Tahap Digital'"
        :description="$pageDescription ?? 'Hanya penugasan aktif sesuai organisasi atau jabatan kampus yang dapat memutuskan berkas.'"
    />
    @if(session('status'))
        <div role="status" class="rounded-xl bg-emerald-50 p-4 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif
    @if($errors->any())
        <div role="alert" class="rounded-xl bg-red-50 p-4 text-sm text-red-800">{{ $errors->first() }}</div>
    @endif
    <x-admin.panel
        :title="$panelTitle ?? 'Antrean yang dapat Anda tinjau'"
        :description="$panelDescription ?? 'Tahap berikutnya aktif setelah keputusan tahap sebelumnya disetujui.'"
    >
        @forelse($pending as $approval)
            <div class="flex flex-wrap items-center justify-between gap-4 border-t border-outline-variant/40 p-5 text-sm">
                <div>
                    <p class="font-mono text-xs text-secondary">
                        {{ $approval->booking->booking_code }}
                        @if($approval->document_version) · Versi {{ $approval->document_version }} @endif
                    </p>
                    <strong>{{ $approval->booking->event_name }}</strong>
                    <p class="text-on-surface-variant">
                        {{ match ($approval->booking->applicant_type) {
                            'external' => $approval->booking->guestApplicant?->institution_name ?? $approval->booking->guestApplicant?->name ?? 'Peminjam Eksternal',
                            'student' => $approval->booking->user?->name ?? 'Pemohon Pribadi',
                            default => $approval->booking->organization?->name ?? 'Organisasi Mahasiswa',
                        } }}
                        · {{ $approval->booking->facility?->name }}
                    </p>
                    <p class="mt-1 text-xs font-semibold text-amber-700">
                        Tahap {{ $approval->step_order }}: {{ $approval->step_name ?? ($approval->role_name === 'leadership' ? 'Persetujuan Wakil Direktur II' : $approval->role_name) }}
                    </p>
                    @if($user->hasRole('bau') && $approval->booking->applicant_type === 'organization' && ! $workflow->hasEligibleOfficer($approval))
                        <p class="mt-1 text-xs font-bold text-red-700">{{ $workflow->hasUnresolvedReviewer($approval->booking) ? 'Memerlukan verifikasi kewenangan: riwayat pemohon belum cukup untuk menentukan peninjau.' : 'Menunggu penetapan pejabat oleh admin' }}</p>
                    @endif
                </div>
                <a href="{{ route('approval.review', $approval) }}" class="rounded-xl bg-secondary px-4 py-2.5 font-semibold text-on-secondary">Tinjau berkas</a>
            </div>
        @empty
            <x-admin.empty-state
                class="m-5"
                :icon="$emptyIcon ?? 'task_alt'"
                :title="$emptyTitle ?? 'Belum ada antrean aktif'"
                :description="$emptyDesc ?? 'Berkas tampil ketika giliran jabatan Anda aktif dan penugasannya masih berlaku.'"
            />
        @endforelse
    </x-admin.panel>
    @if($user->hasRole('bau'))
        <x-admin.panel title="Pengajuan lama perlu rekonsiliasi" description="Workflow tiga tahap lama tidak dapat menghasilkan izin organisasi. Keputusan yang sudah ada tidak dihapus.">
            @forelse($legacy as $booking)
                <div class="flex flex-wrap items-center justify-between gap-4 border-t border-outline-variant/40 p-5 text-sm">
                    <div>
                        <strong>{{ $booking->booking_code }}</strong> · {{ $booking->event_name }}
                        <p class="text-on-surface-variant">{{ $booking->organization?->name }} · Status {{ $booking->status }}</p>
                        <p class="text-xs text-amber-800">Menunggu pemeriksaan BAU dan penetapan mandat/pejabat. Tidak ada persetujuan otomatis.</p>
                    </div>
                    @if(in_array($booking->status, ['submitted', 'under_review'], true) && ! $booking->approved_at)
                        <form method="post" action="{{ route('organization.approvals.reconcile', $booking) }}" data-confirm="Mulai ulang seluruh tahap persetujuan? Keputusan lama tetap tercatat." data-confirm-title="Mulai Ulang Persetujuan" data-confirm-variant="warning" data-confirm-ok="Ya, Mulai Ulang">
                            @csrf
                            <button class="rounded-xl border border-secondary px-4 py-2.5 font-semibold text-secondary">Periksa dan mulai ulang</button>
                        </form>
                    @else
                        <span class="rounded-xl bg-amber-50 px-3 py-2 text-xs text-amber-900">Perlu penanganan manual</span>
                    @endif
                </div>
            @empty
                <p class="p-5 text-sm text-on-surface-variant">Tidak ada pengajuan lama yang perlu direkonsiliasi.</p>
            @endforelse
        </x-admin.panel>
    @endif
</div>
@endsection
