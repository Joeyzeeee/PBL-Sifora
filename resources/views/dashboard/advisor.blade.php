@extends('layouts.dashboard')

@section('title', 'Dashboard - SIFORA Polinema')
@section('breadcrumb', 'Dashboard')

@section('content')
<div class="flex flex-col gap-6">

    <!-- Header Section Minimalis -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-3 border-b border-surface-container-high/60">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-on-surface">Dashboard</h1>
            <p class="text-sm text-on-surface-variant mt-0.5">Ringkasan kegiatan organisasi binaan.</p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('fasilitas.index') }}" class="inline-flex items-center gap-2 rounded-xl border border-outline-variant/60 bg-surface-container-lowest px-3.5 py-2 text-xs font-semibold shadow-xs hover:bg-surface-container transition-colors">
                <span class="material-symbols-outlined text-[18px]">apartment</span>
                <span>Katalog Fasilitas</span>
            </a>
            @if($canApproveOrganization)
            <a href="{{ route('organization.approvals.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-secondary text-on-secondary px-3.5 py-2 text-xs font-semibold shadow-xs hover:bg-secondary/90 transition-colors">
                <span class="material-symbols-outlined text-[18px]">assignment_turned_in</span>
                <span>Antrean Persetujuan</span>
            </a>
            @endif
        </div>
    </div>

    @if($dbError)
        <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs flex items-center gap-3">
            <span class="material-symbols-outlined text-[20px] text-amber-600">cloud_off</span>
            <span>Koneksi data operasional sedang lambat. Silakan muat ulang halaman.</span>
        </div>
    @endif

    <!-- 3 Kartu Statistik Utama -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <!-- 1. Menunggu Persetujuan -->
        <div class="p-5 rounded-2xl bg-surface-container-lowest border border-outline-variant/40 shadow-xs flex flex-col justify-between gap-3">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Menunggu Persetujuan</span>
                <span class="w-9 h-9 rounded-xl bg-amber-500/10 flex items-center justify-center text-amber-600">
                    <span class="material-symbols-outlined text-[20px]">pending_actions</span>
                </span>
            </div>
            <div class="flex items-baseline justify-between mt-1">
                <span class="text-3xl font-extrabold tracking-tight text-on-surface">{{ $pendingReviewsCount }}</span>
                <span class="text-xs text-on-surface-variant font-medium">permohonan</span>
            </div>
        </div>

        <!-- 2. Disetujui Bulan Ini -->
        <div class="p-5 rounded-2xl bg-surface-container-lowest border border-outline-variant/40 shadow-xs flex flex-col justify-between gap-3">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Disetujui Bulan Ini</span>
                <span class="w-9 h-9 rounded-xl bg-emerald-500/10 flex items-center justify-center text-emerald-600">
                    <span class="material-symbols-outlined text-[20px]">check_circle</span>
                </span>
            </div>
            <div class="flex items-baseline justify-between mt-1">
                <span class="text-3xl font-extrabold tracking-tight text-on-surface">{{ $approvedThisMonthCount }}</span>
                <span class="text-xs text-on-surface-variant font-medium">disetujui</span>
            </div>
        </div>

        <!-- 3. Organisasi Binaan -->
        <div class="p-5 rounded-2xl bg-surface-container-lowest border border-outline-variant/40 shadow-xs flex flex-col justify-between gap-3">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Organisasi Binaan</span>
                <span class="w-9 h-9 rounded-xl bg-blue-500/10 flex items-center justify-center text-blue-600">
                    <span class="material-symbols-outlined text-[20px]">groups</span>
                </span>
            </div>
            <div class="flex items-baseline justify-between mt-1">
                <span class="text-3xl font-extrabold tracking-tight text-on-surface">{{ $advisedOrganizationsCount }}</span>
                <span class="text-xs text-on-surface-variant font-medium">ormawa / UKM</span>
            </div>
        </div>
    </div>

    <!-- Antrean Persetujuan (Maksimal 5) -->
    <div class="rounded-2xl border border-outline-variant/40 bg-surface-container-lowest p-5 shadow-xs">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h2 class="text-base font-bold text-on-surface">Antrean Persetujuan</h2>
                <p class="text-xs text-on-surface-variant mt-0.5">Maksimal lima permohonan yang sedang menunggu keputusan Anda.</p>
            </div>
            @if($canApproveOrganization && $pendingReviewsCount > 0)
                <a href="{{ route('organization.approvals.index') }}" class="text-xs font-semibold text-secondary hover:underline flex items-center gap-1">
                    <span>Lihat Semua</span>
                    <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
                </a>
            @endif
        </div>

        @if($pendingBookings->isEmpty())
            <div class="py-8 text-center text-on-surface-variant text-sm">
                <span class="material-symbols-outlined text-3xl text-slate-400 block mb-1">task_alt</span>
                <p class="font-medium text-slate-700">Tidak ada antrean menunggu</p>
                <p class="text-xs text-slate-500 mt-0.5">Semua permohonan kegiatan organisasi binaan telah Anda proses.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[640px] text-left text-sm">
                    <thead>
                        <tr class="border-b border-surface-container-high text-xs font-bold uppercase tracking-wider text-on-surface-variant">
                            <th class="pb-3 pr-4">Organisasi / Kode</th>
                            <th class="pb-3 px-4">Kegiatan / Fasilitas</th>
                            <th class="pb-3 px-4">Jadwal</th>
                            <th class="pb-3 px-4">Status</th>
                            <th class="pb-3 pl-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-outline-variant/30">
                        @foreach($pendingBookings as $booking)
                            @php
                                $review = $booking->approvals->first(fn ($item) => $item->role_name === 'advisor' && $item->status === 'pending' && $item->assigned_at);
                            @endphp
                            <tr class="hover:bg-surface-container-low/40 transition-colors">
                                <td class="py-3.5 pr-4">
                                    <div class="font-semibold text-on-surface">{{ $booking->organization?->name ?? $booking->partnerOrganization?->name ?? 'Organisasi' }}</div>
                                    <div class="font-mono text-xs text-secondary mt-0.5">{{ $booking->booking_code }}</div>
                                </td>
                                <td class="py-3.5 px-4">
                                    <div class="font-medium text-on-surface">{{ $booking->event_name }}</div>
                                    <div class="text-xs text-on-surface-variant mt-0.5">{{ $booking->facility?->name }}</div>
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap text-xs text-on-surface-variant">
                                    {{ $booking->start_at?->format('d M Y H:i') }}
                                </td>
                                <td class="py-3.5 px-4">
                                    <x-admin.status-badge :status="$booking->status" />
                                </td>
                                <td class="py-3.5 pl-4 text-right">
                                    @if($review)
                                        <a href="{{ route('approval.review', $review) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-secondary text-on-secondary text-xs font-semibold hover:bg-secondary/90 transition-colors shadow-xs">
                                            <span>Tinjau berkas</span>
                                            <span class="material-symbols-outlined text-[14px]">arrow_forward</span>
                                        </a>
                                    @else
                                        <span class="text-xs text-slate-400">Dalam antrean</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <!-- Bagian Bawah: Organisasi Binaan & Riwayat Keputusan -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <!-- Organisasi Binaan -->
        <div class="rounded-2xl border border-outline-variant/40 bg-surface-container-lowest p-5 shadow-xs flex flex-col">
            <div class="mb-4">
                <h2 class="text-base font-bold text-on-surface">Organisasi Binaan</h2>
                <p class="text-xs text-on-surface-variant mt-0.5">Daftar organisasi mahasiswa yang berada di bawah pembinaan Anda.</p>
            </div>

            @if($advisedOrganizations->isEmpty())
                <div class="py-8 text-center text-on-surface-variant text-sm my-auto">
                    <span class="material-symbols-outlined text-3xl text-slate-400 block mb-1">group_off</span>
                    <p class="font-medium text-slate-700">Belum ada organisasi binaan</p>
                    <p class="text-xs text-slate-500 mt-0.5">Penugasan pembina akan ditetapkan oleh Admin Sarpras/BAU.</p>
                </div>
            @else
                <div class="divide-y divide-outline-variant/30">
                    @foreach($advisedOrganizations as $org)
                        <div class="py-3 flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-9 h-9 rounded-xl bg-surface-container-high flex items-center justify-center font-bold text-xs text-secondary flex-shrink-0">
                                    {{ substr($org->abbreviation ?? $org->name, 0, 3) }}
                                </div>
                                <div class="min-w-0">
                                    <div class="text-sm font-semibold text-on-surface truncate">{{ $org->name }}</div>
                                    <div class="text-xs text-on-surface-variant">{{ $org->abbreviation }} · {{ $org->members_count ?? 0 }} anggota aktif</div>
                                </div>
                            </div>
                            <span class="text-[11px] font-medium px-2 py-0.5 rounded-md bg-secondary/10 text-secondary flex-shrink-0">
                                Aktif
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Riwayat Keputusan -->
        <div class="rounded-2xl border border-outline-variant/40 bg-surface-container-lowest p-5 shadow-xs flex flex-col">
            <div class="mb-4">
                <h2 class="text-base font-bold text-on-surface">Riwayat Keputusan</h2>
                <p class="text-xs text-on-surface-variant mt-0.5">Daftar ringkas keputusan yang pernah Anda berikan.</p>
            </div>

            @if($recentDecisions->isEmpty())
                <div class="py-8 text-center text-on-surface-variant text-sm my-auto">
                    <span class="material-symbols-outlined text-3xl text-slate-400 block mb-1">history</span>
                    <p class="font-medium text-slate-700">Belum ada keputusan</p>
                    <p class="text-xs text-slate-500 mt-0.5">Riwayat keputusan otorisasi Anda akan tercatat di sini.</p>
                </div>
            @else
                <div class="divide-y divide-outline-variant/30">
                    @foreach($recentDecisions as $decision)
                        <div class="py-3 flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <a href="{{ route('approval.review', $decision) }}" class="font-mono text-xs font-bold text-secondary hover:underline">
                                        {{ $decision->booking?->booking_code }}
                                    </a>
                                    <span class="text-xs text-slate-300">·</span>
                                    <span class="text-xs text-on-surface-variant truncate">{{ $decision->booking?->organization?->name }}</span>
                                </div>
                                <div class="text-sm font-medium text-on-surface mt-0.5 truncate">{{ $decision->booking?->event_name }}</div>
                                <div class="text-xs text-on-surface-variant mt-0.5">
                                    {{ $decision->decided_at?->format('d M Y H:i') }}
                                    @if($decision->note)
                                        <span class="italic text-slate-500">"{{ Str::limit($decision->note, 40) }}"</span>
                                    @endif
                                </div>
                            </div>
                            <div class="flex-shrink-0 mt-0.5">
                                <x-admin.status-badge :status="$decision->status" />
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

</div>
@endsection
