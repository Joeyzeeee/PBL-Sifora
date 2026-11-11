@extends('layouts.dashboard')

@section('title', 'Dashboard Pimpinan - SIFORA Polinema')
@section('breadcrumb', 'Portal Pimpinan Kampus')

@section('content')
<div class="flex flex-col gap-6">

    <!-- Header Section -->
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 pb-4 border-b border-surface-container-high/60">
        <div class="flex flex-col gap-1.5">
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-secondary-fixed text-on-secondary-fixed text-xs font-semibold">
                    <span class="material-symbols-outlined text-[14px]">account_balance</span>
                    <span>Pimpinan Politeknik Negeri Malang</span>
                </span>
                <span class="text-xs text-on-surface-variant">• ID: <strong class="text-on-surface">{{ $user->login_id }}</strong></span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-on-surface">Persetujuan &amp; Otorisasi Tahap Pimpinan</h1>
            <p class="text-xs sm:text-sm text-on-surface-variant leading-relaxed">
                Tinjau dan sahkan permohonan penggunaan sarana dan prasarana strategis skala besar atau tingkat institusi.
            </p>
        </div>

        <div class="flex items-center gap-2.5 flex-shrink-0">
            <a href="{{ route('fasilitas.index') }}" class="inline-flex items-center gap-1.5 h-10 px-4 rounded-xl border border-outline-variant/60 bg-surface-container-lowest text-on-surface text-xs font-semibold hover:bg-surface-container transition-all shadow-sm">
                <span class="material-symbols-outlined text-[18px]">apartment</span>
                <span>Katalog Sarana</span>
            </a>
        </div>
    </div>

    @if($dbError)
        <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-800 text-xs flex items-center gap-3">
            <span class="material-symbols-outlined text-[20px] text-amber-600">cloud_off</span>
            <span>Koneksi data pimpinan sedang diperbarui.</span>
        </div>
    @endif

    <!-- 3 Summary KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <!-- KPI 1: Antrean Pimpinan -->
        <div class="p-5 rounded-2xl bg-surface-container-lowest border border-outline-variant/40 shadow-sm flex flex-col justify-between gap-3">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Menunggu Disposisi Pimpinan</span>
                <span class="w-8 h-8 rounded-xl bg-amber-500/10 flex items-center justify-center text-amber-600">
                    <span class="material-symbols-outlined text-[18px]">gavel</span>
                </span>
            </div>
            <div class="flex items-baseline justify-between">
                <div class="text-3xl font-extrabold tracking-tight text-amber-600 leading-none">{{ $pendingLeadershipCount }}</div>
                <span class="text-[11px] font-medium text-amber-700 bg-amber-50 px-2 py-0.5 rounded-lg">Tahap Akhir</span>
            </div>
        </div>

        <!-- KPI 2: Disahkan Bulan Ini -->
        <div class="p-5 rounded-2xl bg-surface-container-lowest border border-outline-variant/40 shadow-sm flex flex-col justify-between gap-3">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Disahkan Bulan Ini</span>
                <span class="w-8 h-8 rounded-xl bg-emerald-500/10 flex items-center justify-center text-emerald-600">
                    <span class="material-symbols-outlined text-[18px]">verified</span>
                </span>
            </div>
            <div class="flex items-baseline justify-between">
                <div class="text-3xl font-extrabold tracking-tight text-emerald-600 leading-none">{{ $decidedCount }}</div>
                <span class="text-[11px] text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-lg font-medium">Bulan Berjalan</span>
            </div>
        </div>

        <!-- KPI 3: Total Permohonan Kampus -->
        <div class="p-5 rounded-2xl bg-surface-container-lowest border border-outline-variant/40 shadow-sm flex flex-col justify-between gap-3">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Total Utilisasi Kampus</span>
                <span class="w-8 h-8 rounded-xl bg-secondary-fixed/50 flex items-center justify-center text-secondary">
                    <span class="material-symbols-outlined text-[18px]">monitoring</span>
                </span>
            </div>
            <div class="flex items-baseline justify-between">
                <div class="text-3xl font-extrabold tracking-tight text-on-surface leading-none">{{ $totalCampusBookings }}</div>
                <span class="text-[11px] text-secondary bg-surface-container px-2 py-0.5 rounded-lg font-medium">Kegiatan Terdaftar</span>
            </div>
        </div>
    </div>

    <!-- Leadership Approvals Queue Table -->
    <div class="bg-surface-container-lowest border border-outline-variant/40 rounded-2xl p-5 shadow-sm flex flex-col gap-4">
        <div class="flex items-center justify-between border-b border-surface-container-high/60 pb-3">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-[20px] text-secondary">checklist</span>
                <h2 class="text-base font-bold text-on-surface">Antrean Otorisasi Surat Keputusan / Izin Pimpinan</h2>
            </div>
            <span class="text-xs font-mono text-on-surface-variant">{{ $pendingLeadershipCount }} berkas</span>
        </div>

        @if($pendingApprovals->isEmpty())
            <div class="py-12 px-4 flex flex-col items-center justify-center text-center gap-3">
                <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <span class="material-symbols-outlined text-[28px]">check_circle</span>
                </div>
                <div class="flex flex-col gap-1 max-w-sm">
                    <h3 class="text-sm font-bold text-on-surface">Seluruh Berkas Telah Selesai</h3>
                    <p class="text-xs text-on-surface-variant">Tidak ada pengajuan sarana yang memerlukan persetujuan pimpinan saat ini.</p>
                </div>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-surface-container-high/60 text-on-surface-variant font-semibold">
                            <th class="py-2.5 px-3">Kode Berkas</th>
                            <th class="py-2.5 px-3">Kegiatan & Ormawa</th>
                            <th class="py-2.5 px-3">Fasilitas yang Diajukan</th>
                            <th class="py-2.5 px-3">Pemohon</th>
                            <th class="py-2.5 px-3">Jadwal Acara</th>
                            <th class="py-2.5 px-3">Status</th>
                            <th class="py-2.5 px-3">Berkas</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-surface-container-high/40">
                        @foreach($pendingApprovals as $item)
                            @php
                                $b = $item instanceof \App\Models\BookingApproval ? $item->booking : $item;
                            @endphp
                            <tr class="hover:bg-surface-container-low/50 transition-colors">
                                <td class="py-3 px-3 font-mono font-semibold text-secondary">{{ $b?->booking_code }}</td>
                                <td class="py-3 px-3">
                                    <div class="font-bold text-on-surface">{{ $b?->event_name }}</div>
                                    <div class="text-[11px] text-on-surface-variant">{{ $b?->organization?->name ?? 'Kegiatan Khusus' }}</div>
                                </td>
                                <td class="py-3 px-3">
                                    <div class="font-bold text-on-surface">{{ $b?->facility?->name }}</div>
                                    <div class="text-[11px] text-on-surface-variant">{{ $b?->facility?->location }}</div>
                                </td>
                                <td class="py-3 px-3 text-[11px]">
                                    <div class="font-medium text-on-surface">{{ $b?->user?->name }}</div>
                                    <div class="text-outline">{{ $b?->user?->login_id ?: $b?->user?->email }}</div>
                                </td>
                                <td class="py-3 px-3 text-[11px] text-on-surface-variant">
                                    {{ $b?->start_at?->translatedFormat('d M Y, H:i') }}
                                </td>
                                <td class="py-3 px-3">
                                    <span class="inline-block px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-amber-50 text-amber-700 border border-amber-200">
                                        Tahap Pimpinan
                                    </span>
                                </td>
                                <td class="py-3 px-3">@if($item instanceof \App\Models\BookingApproval)<a href="{{ route('approval.review', $item) }}" class="font-bold text-secondary">Tinjau berkas</a>@endif</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
