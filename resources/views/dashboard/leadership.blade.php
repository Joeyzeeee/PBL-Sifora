@extends('layouts.dashboard')

@section('title', 'Dashboard - SIFORA Polinema')
@section('breadcrumb', 'Dashboard')

@section('content')
<div class="flex flex-col gap-6">

    <!-- Header Section Minimalis -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-3 border-b border-surface-container-high/60">
        <div>
            <span class="text-[11px] font-semibold text-secondary uppercase tracking-wider block mb-0.5">Persetujuan &amp; Otorisasi Tahap Pimpinan</span>
            <h1 class="text-2xl font-bold tracking-tight text-on-surface">Dashboard</h1>
            <p class="text-sm text-on-surface-variant mt-0.5">
                @if($isDualRole)
                    Ringkasan persetujuan fasilitas, tarif, dan kegiatan kemahasiswaan.
                @elseif($isWadirII)
                    Ringkasan persetujuan fasilitas dan tarif.
                @elseif($isWadirIII)
                    Ringkasan persetujuan kegiatan kemahasiswaan.
                @else
                    Portal Pimpinan Kampus.
                @endif
            </p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('fasilitas.index') }}" class="inline-flex items-center gap-2 rounded-xl border border-outline-variant/60 bg-surface-container-lowest px-3.5 py-2 text-xs font-semibold shadow-xs hover:bg-surface-container transition-colors">
                <span class="material-symbols-outlined text-[18px]">apartment</span>
                <span>Katalog Fasilitas</span>
            </a>
            @if($isWadirII || $isWadirIII)
            <a href="{{ route('organization.approvals.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-secondary text-on-secondary px-3.5 py-2 text-xs font-semibold shadow-xs hover:bg-secondary/90 transition-colors">
                <span class="material-symbols-outlined text-[18px]">fact_check</span>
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

    @if($isUnassigned)
        <!-- Panel Akun Belum Memiliki Penugasan -->
        <div class="rounded-2xl border border-amber-200 bg-amber-50/80 p-6 shadow-xs flex flex-col md:flex-row items-start md:items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-amber-100 flex items-center justify-center text-amber-700 flex-shrink-0">
                <span class="material-symbols-outlined text-3xl">admin_panel_settings</span>
            </div>
            <div class="flex-1">
                <h2 class="text-base font-bold text-amber-900">Penugasan Jabatan Pimpinan Belum Ditetapkan</h2>
                <p class="text-sm text-amber-800 mt-1 leading-relaxed">
                    Akun Anda memiliki hak akses pimpinan (<code class="bg-amber-100/80 px-1.5 py-0.5 rounded text-amber-900 font-mono text-xs">leadership</code>), namun belum memiliki penugasan aktif sebagai <strong>Wakil Direktur II</strong> atau <strong>Wakil Direktur III</strong> pada tabel kewenangan organisasi.
                </p>
                <p class="text-xs text-amber-700 mt-2">
                    Silakan hubungi Administrator BAU untuk menetapkan jabatan Anda melalui menu <strong>Kewenangan Organisasi &rarr; Penugasan Jabatan</strong> agar dapat memproses persetujuan berkas.
                </p>
            </div>
        </div>
    @endif

    {{-- ========================================================================= --}}
    {{-- STATS SECTION --}}
    {{-- ========================================================================= --}}
    @if($isWadirII && ! $isDualRole)
        <!-- 4 Kartu Statistik Wadir II -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <!-- 1. Menunggu Persetujuan Fasilitas -->
            <div class="p-5 rounded-2xl bg-surface-container-lowest border border-outline-variant/40 shadow-xs flex flex-col justify-between gap-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Menunggu Persetujuan</span>
                    <span class="w-9 h-9 rounded-xl bg-amber-500/10 flex items-center justify-center text-amber-600">
                        <span class="material-symbols-outlined text-[20px]">domain_verification</span>
                    </span>
                </div>
                <div class="flex items-baseline justify-between mt-1">
                    <span class="text-3xl font-extrabold tracking-tight text-on-surface">{{ $wadirIIPendingCount }}</span>
                    <span class="text-xs text-on-surface-variant font-medium">fasilitas</span>
                </div>
            </div>

            <!-- 2. Tarif Menunggu Pengesahan -->
            <div class="p-5 rounded-2xl bg-surface-container-lowest border border-outline-variant/40 shadow-xs flex flex-col justify-between gap-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Tarif Menunggu</span>
                    <span class="w-9 h-9 rounded-xl bg-purple-500/10 flex items-center justify-center text-purple-600">
                        <span class="material-symbols-outlined text-[20px]">price_check</span>
                    </span>
                </div>
                <div class="flex items-baseline justify-between mt-1">
                    <span class="text-3xl font-extrabold tracking-tight text-on-surface">{{ $pendingGrahaRatesCount }}</span>
                    <span class="text-xs text-on-surface-variant font-medium">usulan tarif</span>
                </div>
            </div>

            <!-- 3. Disetujui Bulan Ini -->
            <div class="p-5 rounded-2xl bg-surface-container-lowest border border-outline-variant/40 shadow-xs flex flex-col justify-between gap-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Disetujui Bulan Ini</span>
                    <span class="w-9 h-9 rounded-xl bg-emerald-500/10 flex items-center justify-center text-emerald-600">
                        <span class="material-symbols-outlined text-[20px]">check_circle</span>
                    </span>
                </div>
                <div class="flex items-baseline justify-between mt-1">
                    <span class="text-3xl font-extrabold tracking-tight text-on-surface">{{ $wadirIIApprovedThisMonthCount }}</span>
                    <span class="text-xs text-on-surface-variant font-medium">disetujui</span>
                </div>
            </div>

            <!-- 4. Ditolak Bulan Ini -->
            <div class="p-5 rounded-2xl bg-surface-container-lowest border border-outline-variant/40 shadow-xs flex flex-col justify-between gap-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Ditolak Bulan Ini</span>
                    <span class="w-9 h-9 rounded-xl bg-rose-500/10 flex items-center justify-center text-rose-600">
                        <span class="material-symbols-outlined text-[20px]">cancel</span>
                    </span>
                </div>
                <div class="flex items-baseline justify-between mt-1">
                    <span class="text-3xl font-extrabold tracking-tight text-on-surface">{{ $wadirIIRejectedThisMonthCount }}</span>
                    <span class="text-xs text-on-surface-variant font-medium">ditolak</span>
                </div>
            </div>
        </div>
    @elseif($isWadirIII && ! $isDualRole)
        <!-- 4 Kartu Statistik Wadir III -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <!-- 1. Menunggu Persetujuan Organisasi -->
            <div class="p-5 rounded-2xl bg-surface-container-lowest border border-outline-variant/40 shadow-xs flex flex-col justify-between gap-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Menunggu Persetujuan</span>
                    <span class="w-9 h-9 rounded-xl bg-amber-500/10 flex items-center justify-center text-amber-600">
                        <span class="material-symbols-outlined text-[20px]">verified_user</span>
                    </span>
                </div>
                <div class="flex items-baseline justify-between mt-1">
                    <span class="text-3xl font-extrabold tracking-tight text-on-surface">{{ $wadirIIIPendingCount }}</span>
                    <span class="text-xs text-on-surface-variant font-medium">organisasi</span>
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
                    <span class="text-3xl font-extrabold tracking-tight text-on-surface">{{ $wadirIIIApprovedThisMonthCount }}</span>
                    <span class="text-xs text-on-surface-variant font-medium">kegiatan</span>
                </div>
            </div>

            <!-- 3. Ditolak Bulan Ini -->
            <div class="p-5 rounded-2xl bg-surface-container-lowest border border-outline-variant/40 shadow-xs flex flex-col justify-between gap-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Ditolak Bulan Ini</span>
                    <span class="w-9 h-9 rounded-xl bg-rose-500/10 flex items-center justify-center text-rose-600">
                        <span class="material-symbols-outlined text-[20px]">cancel</span>
                    </span>
                </div>
                <div class="flex items-baseline justify-between mt-1">
                    <span class="text-3xl font-extrabold tracking-tight text-on-surface">{{ $wadirIIIRejectedThisMonthCount }}</span>
                    <span class="text-xs text-on-surface-variant font-medium">kegiatan</span>
                </div>
            </div>

            <!-- 4. Memerlukan Revisi -->
            <div class="p-5 rounded-2xl bg-surface-container-lowest border border-outline-variant/40 shadow-xs flex flex-col justify-between gap-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Memerlukan Revisi</span>
                    <span class="w-9 h-9 rounded-xl bg-blue-500/10 flex items-center justify-center text-blue-600">
                        <span class="material-symbols-outlined text-[20px]">edit_note</span>
                    </span>
                </div>
                <div class="flex items-baseline justify-between mt-1">
                    <span class="text-3xl font-extrabold tracking-tight text-on-surface">{{ $wadirIIIRevisionThisMonthCount }}</span>
                    <span class="text-xs text-on-surface-variant font-medium">catatan revisi</span>
                </div>
            </div>
        </div>
    @elseif($isDualRole)
        <!-- Statistik Gabungan Dual-Role -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="p-5 rounded-2xl bg-surface-container-lowest border border-outline-variant/40 shadow-xs flex flex-col justify-between gap-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Antrean Wadir II</span>
                    <span class="w-9 h-9 rounded-xl bg-amber-500/10 flex items-center justify-center text-amber-600">
                        <span class="material-symbols-outlined text-[20px]">domain_verification</span>
                    </span>
                </div>
                <div class="flex items-baseline justify-between mt-1">
                    <span class="text-3xl font-extrabold tracking-tight text-on-surface">{{ $wadirIIPendingCount }}</span>
                    <span class="text-xs text-on-surface-variant font-medium">fasilitas</span>
                </div>
            </div>

            <div class="p-5 rounded-2xl bg-surface-container-lowest border border-outline-variant/40 shadow-xs flex flex-col justify-between gap-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Antrean Wadir III</span>
                    <span class="w-9 h-9 rounded-xl bg-indigo-500/10 flex items-center justify-center text-indigo-600">
                        <span class="material-symbols-outlined text-[20px]">verified_user</span>
                    </span>
                </div>
                <div class="flex items-baseline justify-between mt-1">
                    <span class="text-3xl font-extrabold tracking-tight text-on-surface">{{ $wadirIIIPendingCount }}</span>
                    <span class="text-xs text-on-surface-variant font-medium">organisasi</span>
                </div>
            </div>

            <div class="p-5 rounded-2xl bg-surface-container-lowest border border-outline-variant/40 shadow-xs flex flex-col justify-between gap-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Tarif Menunggu</span>
                    <span class="w-9 h-9 rounded-xl bg-purple-500/10 flex items-center justify-center text-purple-600">
                        <span class="material-symbols-outlined text-[20px]">price_check</span>
                    </span>
                </div>
                <div class="flex items-baseline justify-between mt-1">
                    <span class="text-3xl font-extrabold tracking-tight text-on-surface">{{ $pendingGrahaRatesCount }}</span>
                    <span class="text-xs text-on-surface-variant font-medium">usulan tarif</span>
                </div>
            </div>

            <div class="p-5 rounded-2xl bg-surface-container-lowest border border-outline-variant/40 shadow-xs flex flex-col justify-between gap-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Disetujui Bulan Ini</span>
                    <span class="w-9 h-9 rounded-xl bg-emerald-500/10 flex items-center justify-center text-emerald-600">
                        <span class="material-symbols-outlined text-[20px]">check_circle</span>
                    </span>
                </div>
                <div class="flex items-baseline justify-between mt-1">
                    <span class="text-3xl font-extrabold tracking-tight text-on-surface">{{ $wadirIIApprovedThisMonthCount + $wadirIIIApprovedThisMonthCount }}</span>
                    <span class="text-xs text-on-surface-variant font-medium">seluruh tugas</span>
                </div>
            </div>
        </div>
    @endif

    {{-- ========================================================================= --}}
    {{-- WADIR II SECTION: Persetujuan Fasilitas & Pengesahan Tarif Graha --}}
    {{-- ========================================================================= --}}
    @if($isWadirII)
        <div class="space-y-6">
            @if($isDualRole)
                <div class="flex items-center gap-2 pt-2 border-t border-surface-container-high/60">
                    <span class="px-2.5 py-1 rounded-lg bg-blue-100 text-blue-800 text-xs font-bold uppercase tracking-wider">Kewenangan Wakil Direktur II</span>
                    <span class="text-xs text-on-surface-variant">Persetujuan Fasilitas & Pengesahan Tarif</span>
                </div>
            @endif

            <!-- 1. Persetujuan Fasilitas -->
            <div class="rounded-2xl border border-outline-variant/40 bg-surface-container-lowest p-5 shadow-xs">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h2 class="text-base font-bold text-on-surface">Persetujuan Fasilitas</h2>
                        <p class="text-xs text-on-surface-variant mt-0.5">Antrean permohonan fasilitas yang memerlukan keputusan Wakil Direktur II.</p>
                    </div>
                    @if($wadirIIPendingCount > 0)
                        <a href="{{ route('organization.approvals.index') }}" class="text-xs font-semibold text-secondary hover:underline flex items-center gap-1">
                            <span>Buka Antrean</span>
                            <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
                        </a>
                    @endif
                </div>

                @if($wadirIIPendingApprovals->isEmpty())
                    <div class="py-8 text-center text-on-surface-variant text-sm">
                        <span class="material-symbols-outlined text-3xl text-slate-400 block mb-1">domain_verification</span>
                        <p class="font-medium text-slate-700">Tidak ada antrean persetujuan fasilitas</p>
                        <p class="text-xs text-slate-500 mt-0.5">Permohonan fasilitas akan muncul di sini setelah diverifikasi oleh Admin BAU.</p>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[700px] text-left text-sm">
                            <thead>
                                <tr class="border-b border-surface-container-high text-xs font-bold uppercase tracking-wider text-on-surface-variant">
                                    <th class="pb-3 pr-4">Kode / Pemohon</th>
                                    <th class="pb-3 px-4">Kegiatan</th>
                                    <th class="pb-3 px-4">Fasilitas</th>
                                    <th class="pb-3 px-4">Jadwal</th>
                                    <th class="pb-3 px-4">Tipe</th>
                                    <th class="pb-3 pl-4 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-outline-variant/30">
                                @foreach($wadirIIPendingApprovals as $approval)
                                    @php($booking = $approval->booking)
                                    <tr class="hover:bg-surface-container-low/40 transition-colors">
                                        <td class="py-3.5 pr-4">
                                            <div class="font-mono text-xs font-bold text-secondary">{{ $booking->booking_code }}</div>
                                            <div class="text-xs text-on-surface-variant mt-0.5">{{ $booking->guestApplicant?->name ?? $booking->organization?->name ?? $booking->user?->name }}</div>
                                        </td>
                                        <td class="py-3.5 px-4">
                                            <div class="font-medium text-on-surface">{{ $booking->event_name }}</div>
                                        </td>
                                        <td class="py-3.5 px-4 text-xs text-on-surface">
                                            {{ $booking->facility?->name }}
                                        </td>
                                        <td class="py-3.5 px-4 whitespace-nowrap text-xs text-on-surface-variant">
                                            {{ $booking->start_at?->format('d M Y H:i') }}
                                        </td>
                                        <td class="py-3.5 px-4">
                                            <span class="inline-block px-2 py-0.5 rounded text-[11px] font-semibold {{ $booking->applicant_type === 'external' ? 'bg-amber-100 text-amber-800' : 'bg-blue-100 text-blue-800' }}">
                                                {{ $booking->applicant_type === 'external' ? 'Eksternal' : 'Ormawa' }}
                                            </span>
                                        </td>
                                        <td class="py-3.5 pl-4 text-right">
                                            <a href="{{ route('approval.review', $approval) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-secondary text-on-secondary text-xs font-semibold hover:bg-secondary/90 transition-colors shadow-xs">
                                                <span>Tinjau berkas</span>
                                                <span class="material-symbols-outlined text-[14px]">arrow_forward</span>
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <!-- 2. Pengesahan Tarif Graha -->
            <div class="rounded-2xl border border-outline-variant/40 bg-surface-container-lowest p-5 shadow-xs">
                <div class="mb-4">
                    <h2 class="text-base font-bold text-on-surface">Pengesahan Tarif Graha</h2>
                    <p class="text-xs text-on-surface-variant mt-0.5">Usulan tarif sewa harian Graha dari BAU yang memerlukan pengesahan Wadir II.</p>
                </div>

                @if($pendingGrahaRates->isEmpty())
                    <div class="py-8 text-center text-on-surface-variant text-sm">
                        <span class="material-symbols-outlined text-3xl text-slate-400 block mb-1">price_check</span>
                        <p class="font-medium text-slate-700">Tidak ada usulan tarif menunggu pengesahan</p>
                        <p class="text-xs text-slate-500 mt-0.5">Usulan tarif baru dari Admin Sarpras/BAU akan tampil di sini.</p>
                    </div>
                @else
                    <div class="divide-y divide-outline-variant/30">
                        @foreach($pendingGrahaRates as $rate)
                            <div class="py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="text-sm font-bold text-on-surface">{{ $rate->facility?->name ?? 'Graha Polinema' }}</span>
                                        <span class="px-2 py-0.5 rounded bg-purple-100 text-purple-800 text-xs font-bold font-mono">
                                            Rp {{ number_format((float)$rate->daily_amount, 0, ',', '.') }} / hari
                                        </span>
                                    </div>
                                    <div class="text-xs text-on-surface-variant mt-1">
                                        Berlaku mulai: <strong>{{ $rate->effective_date->format('d M Y') }}</strong>
                                        · Diusulkan oleh: {{ $rate->proposer?->name ?? 'Admin BAU' }}
                                        @if($rate->note)
                                            · Catatan: <span class="italic text-slate-600">"{{ $rate->note }}"</span>
                                        @endif
                                    </div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <form method="POST" action="{{ route('leadership.graha.rates.decide', $rate) }}" onsubmit="return confirm('Sahkan usulan tarif harian Graha ini?')">
                                        @csrf
                                        <input type="hidden" name="decision" value="approved">
                                        <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700 transition-colors shadow-xs">
                                            <span class="material-symbols-outlined text-[16px]">check</span>
                                            <span>Sahkan</span>
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('leadership.graha.rates.decide', $rate) }}" onsubmit="return confirm('Tolak usulan tarif harian ini?')">
                                        @csrf
                                        <input type="hidden" name="decision" value="rejected">
                                        <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-outline-variant bg-surface-container-lowest text-rose-600 text-xs font-semibold hover:bg-rose-50 transition-colors shadow-xs">
                                            <span class="material-symbols-outlined text-[16px]">close</span>
                                            <span>Tolak</span>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- 3. Riwayat Keputusan Wadir II (jika single role) -->
            @if(! $isDualRole)
                <div class="rounded-2xl border border-outline-variant/40 bg-surface-container-lowest p-5 shadow-xs">
                    <div class="mb-4">
                        <h2 class="text-base font-bold text-on-surface">Riwayat Keputusan</h2>
                        <p class="text-xs text-on-surface-variant mt-0.5">Daftar keputusan persetujuan fasilitas yang pernah Anda berikan.</p>
                    </div>

                    @if($wadirIIRecentDecisions->isEmpty())
                        <div class="py-8 text-center text-on-surface-variant text-sm">
                            <span class="material-symbols-outlined text-3xl text-slate-400 block mb-1">history</span>
                            <p class="font-medium text-slate-700">Belum ada riwayat keputusan</p>
                            <p class="text-xs text-slate-500 mt-0.5">Keputusan yang Anda berikan akan tercatat otomatis di sini.</p>
                        </div>
                    @else
                        <div class="divide-y divide-outline-variant/30">
                            @foreach($wadirIIRecentDecisions as $decision)
                                <div class="py-3 flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-2">
                                            <a href="{{ route('approval.review', $decision) }}" class="font-mono text-xs font-bold text-secondary hover:underline">
                                                {{ $decision->booking?->booking_code }}
                                            </a>
                                            <span class="text-xs text-slate-300">·</span>
                                            <span class="text-xs text-on-surface-variant truncate">
                                                {{ $decision->booking?->guestApplicant?->name ?? $decision->booking?->organization?->name }}
                                            </span>
                                        </div>
                                        <div class="text-sm font-medium text-on-surface mt-0.5 truncate">{{ $decision->booking?->event_name }} · {{ $decision->booking?->facility?->name }}</div>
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
            @endif
        </div>
    @endif

    {{-- ========================================================================= --}}
    {{-- WADIR III SECTION: Persetujuan Organisasi & Kegiatan Kemahasiswaan --}}
    {{-- ========================================================================= --}}
    @if($isWadirIII)
        <div class="space-y-6">
            @if($isDualRole)
                <div class="flex items-center gap-2 pt-4 border-t border-surface-container-high/60">
                    <span class="px-2.5 py-1 rounded-lg bg-indigo-100 text-indigo-800 text-xs font-bold uppercase tracking-wider">Kewenangan Wakil Direktur III</span>
                    <span class="text-xs text-on-surface-variant">Persetujuan Kegiatan Kemahasiswaan & Ormawa</span>
                </div>
            @endif

            <!-- 1. Antrean Persetujuan Organisasi -->
            <div class="rounded-2xl border border-outline-variant/40 bg-surface-container-lowest p-5 shadow-xs">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h2 class="text-base font-bold text-on-surface">Antrean Persetujuan Organisasi</h2>
                        <p class="text-xs text-on-surface-variant mt-0.5">Pengajuan kegiatan kemahasiswaan yang telah disetujui Ketua, Dosen Pembina, dan BEM.</p>
                    </div>
                    @if($wadirIIIPendingCount > 0)
                        <a href="{{ route('organization.approvals.index') }}" class="text-xs font-semibold text-secondary hover:underline flex items-center gap-1">
                            <span>Buka Antrean</span>
                            <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
                        </a>
                    @endif
                </div>

                @if($wadirIIIPendingApprovals->isEmpty())
                    <div class="py-8 text-center text-on-surface-variant text-sm">
                        <span class="material-symbols-outlined text-3xl text-slate-400 block mb-1">task_alt</span>
                        <p class="font-medium text-slate-700">Tidak ada antrean kegiatan organisasi</p>
                        <p class="text-xs text-slate-500 mt-0.5">Pengajuan baru akan masuk setelah disahkan oleh Presiden BEM.</p>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[700px] text-left text-sm">
                            <thead>
                                <tr class="border-b border-surface-container-high text-xs font-bold uppercase tracking-wider text-on-surface-variant">
                                    <th class="pb-3 pr-4">Kode / Organisasi</th>
                                    <th class="pb-3 px-4">Kegiatan</th>
                                    <th class="pb-3 px-4">Fasilitas</th>
                                    <th class="pb-3 px-4">Jadwal</th>
                                    <th class="pb-3 px-4">Pemohon</th>
                                    <th class="pb-3 pl-4 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-outline-variant/30">
                                @foreach($wadirIIIPendingApprovals as $approval)
                                    @php($booking = $approval->booking)
                                    <tr class="hover:bg-surface-container-low/40 transition-colors">
                                        <td class="py-3.5 pr-4">
                                            <div class="font-mono text-xs font-bold text-secondary">{{ $booking->booking_code }}</div>
                                            <div class="text-xs text-on-surface-variant mt-0.5">{{ $booking->organization?->name ?? 'Organisasi' }}</div>
                                        </td>
                                        <td class="py-3.5 px-4">
                                            <div class="font-medium text-on-surface">{{ $booking->event_name }}</div>
                                        </td>
                                        <td class="py-3.5 px-4 text-xs text-on-surface">
                                            {{ $booking->facility?->name }}
                                        </td>
                                        <td class="py-3.5 px-4 whitespace-nowrap text-xs text-on-surface-variant">
                                            {{ $booking->start_at?->format('d M Y H:i') }}
                                        </td>
                                        <td class="py-3.5 px-4 text-xs text-on-surface-variant">
                                            {{ $booking->user?->name }}
                                        </td>
                                        <td class="py-3.5 pl-4 text-right">
                                            <a href="{{ route('approval.review', $approval) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-secondary text-on-secondary text-xs font-semibold hover:bg-secondary/90 transition-colors shadow-xs">
                                                <span>Tinjau berkas</span>
                                                <span class="material-symbols-outlined text-[14px]">arrow_forward</span>
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <!-- Grid 2 Kolom: Riwayat Keputusan & Informasi Kegiatan Relevan -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                <!-- 2. Riwayat Keputusan Wadir III -->
                <div class="rounded-2xl border border-outline-variant/40 bg-surface-container-lowest p-5 shadow-xs flex flex-col">
                    <div class="mb-4">
                        <h2 class="text-base font-bold text-on-surface">Riwayat Keputusan</h2>
                        <p class="text-xs text-on-surface-variant mt-0.5">Daftar keputusan persetujuan kegiatan organisasi yang Anda berikan.</p>
                    </div>

                    @if($wadirIIIRecentDecisions->isEmpty())
                        <div class="py-8 text-center text-on-surface-variant text-sm my-auto">
                            <span class="material-symbols-outlined text-3xl text-slate-400 block mb-1">history</span>
                            <p class="font-medium text-slate-700">Belum ada riwayat keputusan</p>
                            <p class="text-xs text-slate-500 mt-0.5">Keputusan Anda pada tahap Wadir III akan tercatat di sini.</p>
                        </div>
                    @else
                        <div class="divide-y divide-outline-variant/30">
                            @foreach($wadirIIIRecentDecisions as $decision)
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

                <!-- 3. Informasi Kegiatan Organisasi yang Relevan -->
                <div class="rounded-2xl border border-outline-variant/40 bg-surface-container-lowest p-5 shadow-xs flex flex-col">
                    <div class="mb-4">
                        <h2 class="text-base font-bold text-on-surface">Informasi Kegiatan Kemahasiswaan</h2>
                        <p class="text-xs text-on-surface-variant mt-0.5">Agenda kegiatan organisasi mahasiswa terkini yang aktif di kampus.</p>
                    </div>

                    @if($relevantActivities->isEmpty())
                        <div class="py-8 text-center text-on-surface-variant text-sm my-auto">
                            <span class="material-symbols-outlined text-3xl text-slate-400 block mb-1">event_available</span>
                            <p class="font-medium text-slate-700">Belum ada kegiatan terdaftar</p>
                            <p class="text-xs text-slate-500 mt-0.5">Agenda kegiatan mahasiswa yang disetujui akan ditampilkan di sini.</p>
                        </div>
                    @else
                        <div class="divide-y divide-outline-variant/30">
                            @foreach($relevantActivities as $act)
                                <div class="py-3 flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="text-sm font-semibold text-on-surface truncate">{{ $act->event_name }}</div>
                                        <div class="text-xs text-on-surface-variant mt-0.5">
                                            {{ $act->organization?->name }} · {{ $act->facility?->name }}
                                        </div>
                                        <div class="text-xs text-secondary mt-0.5 font-medium">
                                            {{ $act->start_at?->format('d M Y H:i') }}
                                        </div>
                                    </div>
                                    <div class="flex-shrink-0 mt-0.5">
                                        <x-admin.status-badge :status="$act->status" />
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- Riwayat Keputusan Gabungan Jika Dual Role --}}
    @if($isDualRole)
        <div class="rounded-2xl border border-outline-variant/40 bg-surface-container-lowest p-5 shadow-xs">
            <div class="mb-4">
                <h2 class="text-base font-bold text-on-surface">Riwayat Keputusan Keseluruhan</h2>
                <p class="text-xs text-on-surface-variant mt-0.5">Ringkasan keputusan yang telah Anda tetapkan baik sebagai Wadir II maupun Wadir III.</p>
            </div>

            @if($recentDecisions->isEmpty())
                <div class="py-8 text-center text-on-surface-variant text-sm">
                    <span class="material-symbols-outlined text-3xl text-slate-400 block mb-1">history</span>
                    <p class="font-medium text-slate-700">Belum ada riwayat keputusan</p>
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
                                    <span class="text-xs text-on-surface-variant truncate">
                                        {{ $decision->booking?->guestApplicant?->name ?? $decision->booking?->organization?->name }}
                                    </span>
                                </div>
                                <div class="text-sm font-medium text-on-surface mt-0.5 truncate">{{ $decision->booking?->event_name }} · {{ $decision->booking?->facility?->name }}</div>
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
    @endif

</div>
@endsection
