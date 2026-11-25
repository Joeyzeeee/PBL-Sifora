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
                    Ringkasan persetujuan fasilitas dan kegiatan kemahasiswaan.
                @elseif($isWadirII)
                    Ringkasan persetujuan fasilitas kampus.
                @elseif($isWadirIII)
                    Ringkasan persetujuan kegiatan kemahasiswaan.
                @else
                    Portal Pimpinan Kampus.
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <!-- Filter Periode Grafik -->
            <form method="GET" action="{{ route('leadership.dashboard') }}" class="flex items-center gap-1.5 bg-surface-container-lowest border border-outline-variant/60 rounded-xl p-1 shadow-sm text-xs font-semibold">
                <span class="px-2 text-on-surface-variant font-medium">Periode:</span>
                @foreach(['7d' => '7 Hari', '30d' => '30 Hari', '90d' => '90 Hari', 'semester' => 'Semester'] as $val => $lbl)
                    <button type="submit" name="period" value="{{ $val }}" class="px-2.5 py-1 rounded-lg transition-all {{ ($period ?? '30d') === $val ? 'bg-secondary text-on-secondary shadow-sm' : 'text-on-surface-variant hover:text-on-surface hover:bg-surface-container' }}">
                        {{ $lbl }}
                    </button>
                @endforeach
            </form>

            <a href="{{ route('fasilitas.index') }}" class="inline-flex items-center gap-2 rounded-xl border border-outline-variant/60 bg-surface-container-lowest px-3.5 py-2 text-xs font-semibold shadow-xs hover:bg-surface-container transition-colors">
                <span class="material-symbols-outlined text-[18px]">apartment</span>
                <span>Katalog Fasilitas</span>
            </a>
            @if($isWadirII && !$isWadirIII)
            <a href="{{ route('facility.approvals.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-secondary text-on-secondary px-3.5 py-2 text-xs font-semibold shadow-xs hover:bg-secondary/90 transition-colors">
                <span class="material-symbols-outlined text-[18px]">domain_verification</span>
                <span>Persetujuan Fasilitas</span>
            </a>
            @elseif($isWadirIII && !$isWadirII)
            <a href="{{ route('organization.approvals.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-secondary text-on-secondary px-3.5 py-2 text-xs font-semibold shadow-xs hover:bg-secondary/90 transition-colors">
                <span class="material-symbols-outlined text-[18px]">verified_user</span>
                <span>Persetujuan Organisasi</span>
            </a>
            @elseif($isWadirII || $isWadirIII)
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
        <!-- 3 Kartu Statistik Wadir II -->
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

            <!-- 2. Tarif Graha Menunggu Pengesahan -->
            <div class="p-5 rounded-2xl bg-surface-container-lowest border border-outline-variant/40 shadow-xs flex flex-col justify-between gap-3">
                <span class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Tarif Menunggu</span>
                <span class="text-3xl font-extrabold tracking-tight text-on-surface">{{ $pendingGrahaRatesCount }}</span>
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
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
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

    <!-- 3 Grafik Dashboard (Sama seperti Role BAU) -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 min-w-0">

        <!-- Grafik A: Tren Pengajuan (Internal vs Eksternal) -->
        <div class="xl:col-span-7 bg-surface-container-lowest border border-outline-variant/40 rounded-2xl p-5 shadow-sm flex flex-col justify-between gap-4 min-w-0 overflow-hidden">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-surface-container-high/60 pb-3">
                <div>
                    <h2 class="text-sm font-bold text-on-surface">Tren Pengajuan Peminjaman</h2>
                    <p class="text-xs text-on-surface-variant">Jumlah pengajuan baru per periode (Internal Mahasiswa vs Eksternal Graha).</p>
                </div>
                <div class="flex items-center gap-3 text-xs">
                    <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-secondary inline-block"></span><span class="text-on-surface-variant">Internal</span></span>
                    <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-amber-500 inline-block"></span><span class="text-on-surface-variant">Eksternal</span></span>
                </div>
            </div>

            @if(empty($trendChart['labels']) || $trendChart['total'] === 0)
                <div class="py-12 flex flex-col items-center justify-center text-center gap-2 text-on-surface-variant">
                    <span class="material-symbols-outlined text-[32px] text-outline">bar_chart</span>
                    <p class="text-xs">Belum ada aktivitas pengajuan pada periode ini.</p>
                </div>
            @else
                <div class="relative w-full h-56 pt-2">
                    @php
                        $bars = count($trendChart['labels']);
                        $chartH = 170;
                        $chartW = 600;
                        $maxVal = max($trendChart['max'], 1);
                        $colW = $chartW / max($bars, 1);
                        $barWidth = min(24, $colW * 0.35);
                    @endphp
                    <svg viewBox="0 0 {{ $chartW }} {{ $chartH + 30 }}" class="w-full h-full overflow-visible" preserveAspectRatio="none">
                        <!-- Horizontal Grid Lines -->
                        @for($g = 0; $g <= 4; $g++)
                            @php
                                $yPos = $chartH - ($g * ($chartH / 4));
                                $gridVal = round(($maxVal / 4) * $g);
                            @endphp
                            <line x1="0" y1="{{ $yPos }}" x2="{{ $chartW }}" y2="{{ $yPos }}" stroke="#e2e8f0" stroke-width="0.8" stroke-dasharray="3,3" />
                            <text x="0" y="{{ $yPos - 4 }}" font-size="9" fill="#94a3b8" font-family="sans-serif">{{ $gridVal }}</text>
                        @endfor

                        <!-- Bars -->
                        @foreach($trendChart['labels'] as $idx => $label)
                            @php
                                $xCenter = ($idx * $colW) + ($colW / 2);
                                $intCount = $trendChart['internal'][$idx] ?? 0;
                                $extCount = $trendChart['external'][$idx] ?? 0;

                                $intH = ($intCount / $maxVal) * $chartH;
                                $extH = ($extCount / $maxVal) * $chartH;

                                $intX = $xCenter - $barWidth - 1;
                                $extX = $xCenter + 1;

                                $intY = $chartH - $intH;
                                $extY = $chartH - $extH;
                            @endphp
                            <!-- Internal Bar (Purple) -->
                            <rect x="{{ $intX }}" y="{{ $intY }}" width="{{ $barWidth }}" height="{{ max($intH, 0) }}" rx="3" fill="#4f46e5" class="transition-all hover:opacity-80">
                                <title>{{ $label }}: Internal {{ $intCount }} pengajuan</title>
                            </rect>
                            <!-- External Bar (Amber) -->
                            <rect x="{{ $extX }}" y="{{ $extY }}" width="{{ $barWidth }}" height="{{ max($extH, 0) }}" rx="3" fill="#f59e0b" class="transition-all hover:opacity-80">
                                <title>{{ $label }}: Eksternal {{ $extCount }} pengajuan</title>
                            </rect>

                            <!-- Label Sumbu X -->
                            <text x="{{ $xCenter }}" y="{{ $chartH + 18 }}" font-size="9" fill="#64748b" text-anchor="middle" font-family="sans-serif">
                                {{ strlen($label) > 12 ? substr($label, 0, 10).'..' : $label }}
                            </text>
                        @endforeach
                    </svg>
                </div>
            @endif
        </div>

        <!-- Grafik B: Distribusi Status Pengajuan -->
        <div class="xl:col-span-5 bg-surface-container-lowest border border-outline-variant/40 rounded-2xl p-5 shadow-sm flex flex-col justify-between gap-4 min-w-0 overflow-hidden">
            <div class="border-b border-surface-container-high/60 pb-3">
                <h2 class="text-sm font-bold text-on-surface">Status Pengajuan</h2>
                <p class="text-xs text-on-surface-variant">Proporsi status berkas dalam periode terpilih.</p>
            </div>

            @if($statusChart['total'] === 0)
                <div class="py-12 flex flex-col items-center justify-center text-center gap-2 text-on-surface-variant">
                    <span class="material-symbols-outlined text-[32px] text-outline">donut_large</span>
                    <p class="text-xs">Tidak ada data status berkas.</p>
                </div>
            @else
                <!-- Donut Chart SVG & Legend -->
                <div class="flex flex-col sm:flex-row items-center justify-center sm:justify-around gap-4 sm:gap-6 py-2 my-auto w-full min-w-0">
                    <div class="relative w-28 h-28 sm:w-32 sm:h-32 flex-shrink-0">
                        <svg viewBox="0 0 100 100" class="w-full h-full -rotate-90 transform">
                            @php
                                $cumulative = 0;
                                $circumference = 2 * M_PI * 38;
                            @endphp
                            @foreach($statusChart['items'] as $item)
                                @if($item['pct'] > 0)
                                    @php
                                        $dashLength = ($item['pct'] / 100) * $circumference;
                                        $dashOffset = - ($cumulative / 100) * $circumference;
                                        $cumulative += $item['pct'];
                                    @endphp
                                    <circle cx="50" cy="50" r="38" fill="transparent" stroke="{{ $item['color'] }}" stroke-width="14" stroke-dasharray="{{ $dashLength }} {{ $circumference - $dashLength }}" stroke-dashoffset="{{ $dashOffset }}" class="transition-all hover:stroke-width-16" />
                                @endif
                            @endforeach
                        </svg>
                        <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                            <span class="text-xs text-on-surface-variant leading-none">Total</span>
                            <span class="text-base font-extrabold text-on-surface mt-0.5">{{ $statusChart['total'] }}</span>
                        </div>
                    </div>

                    <!-- Legend & Persentase -->
                    <div class="flex flex-col gap-2 w-full min-w-0 text-xs">
                        @foreach($statusChart['items'] as $item)
                            <div class="flex items-center justify-between gap-2 min-w-0">
                                <span class="flex items-center gap-2 min-w-0 truncate" title="{{ $item['label'] }}">
                                    <span class="w-2.5 h-2.5 rounded-full flex-shrink-0" style="background-color: {{ $item['color'] }}"></span>
                                    <span class="text-on-surface-variant truncate text-xs">{{ $item['label'] }}</span>
                                </span>
                                <span class="font-bold text-on-surface flex-shrink-0 text-xs whitespace-nowrap ml-auto pl-1">{{ $item['count'] }} ({{ $item['pct'] }}%)</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>

    <!-- Grafik C: Penggunaan Fasilitas Terbanyak (Horizontal Bar) -->
    <div class="bg-surface-container-lowest border border-outline-variant/40 rounded-2xl p-5 shadow-sm flex flex-col gap-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-surface-container-high/60 pb-3">
            <div>
                <h2 class="text-sm font-bold text-on-surface">Intensitas Penggunaan Fasilitas</h2>
                <p class="text-xs text-on-surface-variant">Fasilitas dengan frekuensi permohonan dan kegiatan terbanyak pada periode ini.</p>
            </div>
            <a href="{{ route('fasilitas.index') }}" class="text-xs font-semibold text-secondary hover:underline">Lihat Semua Fasilitas →</a>
        </div>

        @if(empty($facilityChart['items']))
            <div class="py-8 flex flex-col items-center justify-center text-center gap-2 text-on-surface-variant">
                <span class="material-symbols-outlined text-[32px] text-outline">apartment</span>
                <p class="text-xs">Belum ada peminjaman fasilitas pada periode ini.</p>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-1">
                @foreach($facilityChart['items'] as $fac)
                    <div class="flex flex-col gap-1.5 p-3 rounded-xl bg-surface-container-low/60 border border-outline-variant/30">
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <span class="font-bold text-on-surface truncate">{{ $fac['name'] }}</span>
                            <span class="font-semibold text-secondary flex-shrink-0">{{ $fac['count'] }} Pengajuan</span>
                        </div>
                        <div class="w-full bg-surface-container h-2.5 rounded-full overflow-hidden">
                            <div class="bg-secondary h-full rounded-full transition-all duration-500" style="width: {{ $fac['pct'] }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Section: Pengajuan Terkini (Sama seperti Role BAU) -->
    <div class="bg-surface-container-lowest border border-outline-variant/40 rounded-2xl p-5 shadow-sm flex flex-col gap-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-surface-container-high/60 pb-3">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-[20px] text-secondary">inbox</span>
                <h2 class="text-base font-bold text-on-surface">Pengajuan Terkini</h2>
            </div>
            @php
                $allBookingsUrl = ($isWadirII && ! $isDualRole)
                    ? route('facility.approvals.index')
                    : route('organization.approvals.index');
            @endphp
            <a href="{{ $allBookingsUrl }}" class="text-xs font-semibold text-secondary hover:underline">Buka Semua Pengajuan →</a>
        </div>

        @if($recentQueue->isEmpty())
            <div class="py-8 px-4 flex flex-col items-center justify-center text-center gap-2">
                <p class="text-xs text-on-surface-variant">Belum ada permohonan reservasi sarpras yang terdaftar.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-surface-container-high/60 text-on-surface-variant font-semibold">
                            <th class="py-2.5 px-3">Kode</th>
                            <th class="py-2.5 px-3">Pemohon</th>
                            <th class="py-2.5 px-3">Fasilitas</th>
                            <th class="py-2.5 px-3">Kegiatan</th>
                            <th class="py-2.5 px-3">Jadwal Mulai</th>
                            <th class="py-2.5 px-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-surface-container-high/40">
                        @foreach($recentQueue as $item)
                            @php
                                $leadApproval = $item->approvals->first(fn ($a) => in_array($a->role_name, ['leadership', 'wadir_ii', 'wadir_iii'], true));
                            @endphp
                            <tr class="hover:bg-surface-container-low/50 transition-colors">
                                <td class="py-2.5 px-3 font-mono font-semibold text-secondary">
                                    @if($leadApproval)
                                        <a href="{{ route('approval.review', $leadApproval) }}" class="hover:underline">{{ $item->booking_code }}</a>
                                    @else
                                        <span>{{ $item->booking_code }}</span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3">
                                    <div class="font-bold text-on-surface">{{ $item->guestApplicant?->name ?? $item->user?->name ?? 'Pemohon' }}</div>
                                    <div class="text-[10px] text-on-surface-variant">
                                        {{ $item->guestApplicant?->institution_name ?: ($item->organization?->abbreviation ?: ($item->user?->login_id ?: 'Tamu Eksternal')) }}
                                    </div>
                                </td>
                                <td class="py-2.5 px-3">
                                    <div class="font-medium text-on-surface">{{ $item->facility?->name }}</div>
                                </td>
                                <td class="py-2.5 px-3 text-on-surface">{{ $item->event_name }}</td>
                                <td class="py-2.5 px-3 text-on-surface-variant">
                                    {{ $item->start_at?->translatedFormat('d M Y, H:i') }}
                                </td>
                                <td class="py-2.5 px-3">
                                    @php
                                        $statusClass = match($item->status) {
                                            'approved' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                            'rejected' => 'bg-rose-50 text-rose-700 border-rose-200',
                                            'under_review', 'submitted', 'awaiting_payment' => 'bg-amber-50 text-amber-700 border-amber-200',
                                            default => 'bg-slate-50 text-slate-700 border-slate-200'
                                        };
                                    @endphp
                                    <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider border {{ $statusClass }}">
                                        {{ str_replace('_', ' ', $item->status) }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- ========================================================================= --}}
    {{-- WADIR II SECTION: Persetujuan Fasilitas --}}
    {{-- ========================================================================= --}}
    @if($isWadirII)
        <div class="space-y-6">
            @if($isDualRole)
                <div class="flex items-center gap-2 pt-2 border-t border-surface-container-high/60">
                    <span class="px-2.5 py-1 rounded-lg bg-blue-100 text-blue-800 text-xs font-bold uppercase tracking-wider">Kewenangan Wakil Direktur II</span>
                    <span class="text-xs text-on-surface-variant">Persetujuan Fasilitas</span>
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
                        <a href="{{ route('facility.approvals.index') }}" class="text-xs font-semibold text-secondary hover:underline flex items-center gap-1">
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

            <!-- Pengesahan tarif berlaku untuk Wadir II, termasuk penugasan ganda. -->
            <div class="rounded-2xl border border-outline-variant/40 bg-surface-container-lowest p-5 shadow-xs">
                <div class="mb-4">
                    <h2 class="text-base font-bold text-on-surface">Pengesahan Tarif Graha</h2>
                    <p class="text-xs text-on-surface-variant mt-0.5">Usulan tarif harian yang menunggu keputusan Wakil Direktur II.</p>
                </div>
                @forelse($pendingGrahaRates as $rate)
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 py-3 border-t border-outline-variant/30">
                        <div class="text-sm text-on-surface">
                            <strong>{{ $rate->facility?->name }}</strong> · Rp {{ number_format((float) $rate->daily_amount, 0, ',', '.') }} / hari
                            <p class="text-xs text-on-surface-variant mt-1">Berlaku {{ $rate->effective_date?->format('d M Y') }} · {{ $rate->note }}</p>
                        </div>
                        <div class="flex gap-2">
                            <form method="POST" action="{{ route('leadership.graha.rates.decide', $rate) }}" data-confirm="Sahkan tarif Graha Rp {{ number_format((float) $rate->daily_amount, 0, ',', '.') }} / hari ini?" data-confirm-title="Sahkan Tarif Graha" data-confirm-variant="confirm" data-confirm-ok="Ya, Sahkan">
                                @csrf
                                <input type="hidden" name="decision" value="approved">
                                <button type="submit" class="rounded-lg bg-emerald-600 px-3 py-2 text-xs font-semibold text-white">Sahkan</button>
                            </form>
                            <form method="POST" action="{{ route('leadership.graha.rates.decide', $rate) }}" data-confirm="Tolak usulan tarif Graha ini?" data-confirm-title="Tolak Usulan Tarif" data-confirm-variant="danger" data-confirm-ok="Ya, Tolak">
                                @csrf
                                <input type="hidden" name="decision" value="rejected">
                                <button type="submit" class="rounded-lg border border-rose-200 px-3 py-2 text-xs font-semibold text-rose-700">Tolak</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="py-4 text-sm text-on-surface-variant">Belum ada usulan tarif yang menunggu pengesahan.</p>
                @endforelse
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
