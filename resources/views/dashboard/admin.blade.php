@extends('layouts.dashboard')

@section('title', 'Dashboard - SIFORA Polinema')
@section('breadcrumb', 'Dashboard')

@section('content')
<div class="flex flex-col gap-6">

    <!-- Header Section Minimalis -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-3 border-b border-surface-container-high/60">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-on-surface">Dashboard</h1>
            <p class="text-sm text-on-surface-variant mt-0.5">Ringkasan pengajuan dan fasilitas.</p>
        </div>

        <div class="flex items-center gap-2">
            <!-- Filter Periode Grafik -->
            <form method="GET" action="{{ route('admin.dashboard') }}" class="flex items-center gap-1.5 bg-surface-container-lowest border border-outline-variant/60 rounded-xl p-1 shadow-sm text-xs font-semibold">
                <span class="px-2 text-on-surface-variant font-medium">Periode:</span>
                @foreach(['7d' => '7 Hari', '30d' => '30 Hari', '90d' => '90 Hari', 'semester' => 'Semester'] as $val => $lbl)
                    <button type="submit" name="period" value="{{ $val }}" class="px-2.5 py-1 rounded-lg transition-all {{ $period === $val ? 'bg-secondary text-on-secondary shadow-sm' : 'text-on-surface-variant hover:text-on-surface hover:bg-surface-container' }}">
                        {{ $lbl }}
                    </button>
                @endforeach
            </form>
        </div>
    </div>

    @if($dbError)
        <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs flex items-center gap-3">
            <span class="material-symbols-outlined text-[20px] text-amber-600">cloud_off</span>
            <span>Koneksi data operasional sedang lambat. Silakan muat ulang halaman.</span>
        </div>
    @endif

    @if($grahaRateIssue)
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-xs sm:text-sm text-amber-900 flex items-start justify-between gap-3" role="alert">
            <div class="flex items-start gap-2.5">
                <span class="material-symbols-outlined text-amber-600 text-[20px] flex-shrink-0 mt-0.5">warning</span>
                <div>
                    <span class="font-bold">Tarif harian resmi Graha belum disahkan.</span>
                    <p class="mt-0.5 text-xs text-amber-800">Pengajuan dapat ditinjau, namun Wadir II belum dapat menerbitkan invoice sampai tarif aktif berlaku.</p>
                </div>
            </div>
            <a href="{{ route('admin.fasilitas', ['edit' => config('sifora.graha_facility_code')]) }}" class="px-3 py-1.5 rounded-lg bg-amber-600 text-white text-xs font-semibold hover:bg-amber-700 flex-shrink-0 shadow-sm">
                Ajukan Tarif
            </a>
        </div>
    @endif

    <!-- 4 Kartu Statistik Utama -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- 1. Pengajuan Aktif -->
        <a href="{{ route('admin.pengajuan') }}" class="p-5 rounded-2xl bg-surface-container-lowest border border-outline-variant/40 shadow-sm flex flex-col justify-between gap-3 hover:border-secondary/40 transition-colors group">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Pengajuan Aktif</span>
                <span class="w-9 h-9 rounded-xl bg-secondary-fixed/50 flex items-center justify-center text-secondary group-hover:bg-secondary group-hover:text-on-secondary transition-colors">
                    <span class="material-symbols-outlined text-[20px]">assignment</span>
                </span>
            </div>
            <div class="flex items-baseline justify-between mt-1">
                <div class="text-3xl font-extrabold tracking-tight text-on-surface leading-none">{{ $kpi['active_bookings'] }}</div>
                <span class="text-[11px] font-medium text-secondary bg-surface-container px-2 py-0.5 rounded-lg">Internal &amp; Tamu</span>
            </div>
        </a>

        <!-- 2. Menunggu Tindakan BAU -->
        <a href="{{ route('admin.pengajuan.verification') }}" class="p-5 rounded-2xl bg-surface-container-lowest border border-outline-variant/40 shadow-sm flex flex-col justify-between gap-3 hover:border-amber-300 transition-colors group">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Menunggu Tindakan BAU</span>
                <span class="w-9 h-9 rounded-xl bg-amber-500/10 flex items-center justify-center text-amber-600 group-hover:bg-amber-500 group-hover:text-white transition-colors">
                    <span class="material-symbols-outlined text-[20px]">pending_actions</span>
                </span>
            </div>
            <div class="flex items-baseline justify-between mt-1">
                <div class="text-3xl font-extrabold tracking-tight text-amber-600 leading-none">{{ $kpi['pending_bau'] }}</div>
                <span class="text-[11px] font-medium text-amber-800 bg-amber-50 border border-amber-200/60 px-2 py-0.5 rounded-lg">Antrean Verifikasi</span>
            </div>
        </a>

        <!-- 3. Fasilitas Tersedia (Real-time) -->
        <a href="{{ route('admin.maintenance.calendar') }}" class="p-5 rounded-2xl bg-surface-container-lowest border border-outline-variant/40 shadow-sm flex flex-col justify-between gap-3 hover:border-emerald-300 transition-colors group">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Fasilitas Tersedia</span>
                <span class="w-9 h-9 rounded-xl bg-emerald-500/10 flex items-center justify-center text-emerald-600 group-hover:bg-emerald-500 group-hover:text-white transition-colors">
                    <span class="material-symbols-outlined text-[20px]">check_circle</span>
                </span>
            </div>
            <div class="flex items-baseline justify-between mt-1">
                <div class="text-3xl font-extrabold tracking-tight text-emerald-600 leading-none">{{ $kpi['available_facilities'] }}</div>
                <span class="text-[11px] font-medium text-emerald-800 bg-emerald-50 border border-emerald-200/60 px-2 py-0.5 rounded-lg">
                    Dari {{ $kpi['total_facilities'] }} Aset Siap
                </span>
            </div>
        </a>

        <!-- 4. Perlu Tindakan -->
        <a href="{{ route('admin.maintenance.calendar') }}" class="p-5 rounded-2xl bg-surface-container-lowest border border-outline-variant/40 shadow-sm flex flex-col justify-between gap-3 hover:border-rose-300 transition-colors group">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Perlu Tindakan</span>
                <span class="w-9 h-9 rounded-xl bg-rose-500/10 flex items-center justify-center text-rose-600 group-hover:bg-rose-500 group-hover:text-white transition-colors">
                    <span class="material-symbols-outlined text-[20px]">rule_folder</span>
                </span>
            </div>
            <div class="flex items-baseline justify-between mt-1">
                <div class="text-3xl font-extrabold tracking-tight {{ $kpi['needs_action'] > 0 ? 'text-rose-600' : 'text-slate-600' }} leading-none">
                    {{ $kpi['needs_action'] }}
                </div>
                <span class="text-[11px] font-medium {{ $kpi['needs_action'] > 0 ? 'text-rose-800 bg-rose-50 border border-rose-200/60' : 'text-slate-600 bg-slate-100' }} px-2 py-0.5 rounded-lg">
                    {{ $kpi['needs_action'] > 0 ? 'Perlu Diputuskan' : 'Tertangani' }}
                </span>
            </div>
        </a>
    </div>

    <!-- 3 Grafik Dashboard (Native SVG, Responsive, Zero CDN Dependency) -->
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
                                $circumference = 2 * M_PI * 38; // r=38 -> ~238.76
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
            <a href="{{ route('admin.fasilitas') }}" class="text-xs font-semibold text-secondary hover:underline">Lihat Semua Fasilitas →</a>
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

    <!-- Section: Perlu Ditindaklanjuti (Prioritas Pekerjaan BAU) -->
    <div class="bg-surface-container-lowest border border-outline-variant/40 rounded-2xl p-5 shadow-sm flex flex-col gap-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-surface-container-high/60 pb-3">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-[20px] text-rose-600">notification_important</span>
                <div>
                    <h2 class="text-base font-bold text-on-surface">Perlu Ditindaklanjuti</h2>
                    <p class="text-xs text-on-surface-variant">Tugas verifikasi permohonan atau pemeriksaan kesiapan fasilitas yang membutuhkan tindakan BAU.</p>
                </div>
            </div>
            <span class="text-xs font-semibold text-on-surface-variant">{{ $actionItems->count() }} Tugas Menunggu</span>
        </div>

        @if($actionItems->isEmpty())
            <div class="py-10 px-4 flex flex-col items-center justify-center text-center gap-2.5">
                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <span class="material-symbols-outlined text-[24px]">verified</span>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-on-surface">Seluruh Tugas Tertangani</h3>
                    <p class="text-xs text-on-surface-variant mt-0.5">Tidak ada antrean verifikasi mendesak atau kendala fasilitas saat ini.</p>
                </div>
            </div>
        @else
            <div class="divide-y divide-surface-container-high/40">
                @foreach($actionItems as $task)
                    <div class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-surface-container-low/40 px-2 rounded-xl transition-colors">
                        <div class="flex items-start gap-3">
                            <span class="inline-block px-2.5 py-1 rounded-lg text-[10px] font-bold uppercase tracking-wider border {{ $task['badge_class'] }} flex-shrink-0 mt-0.5">
                                {{ $task['type_label'] }}
                            </span>
                            <div class="flex flex-col">
                                <span class="text-xs font-bold text-on-surface">{{ $task['title'] }}</span>
                                <span class="text-[11px] text-on-surface-variant mt-0.5">{{ $task['subtitle'] }} · <strong class="text-on-surface">{{ $task['time_label'] }}</strong></span>
                            </div>
                        </div>
                        <a href="{{ $task['url'] }}" class="inline-flex items-center justify-center gap-1.5 h-8 px-3 rounded-lg bg-secondary text-on-secondary text-xs font-semibold hover:bg-secondary-container transition-all flex-shrink-0 shadow-sm">
                            <span>{{ $task['action_label'] }}</span>
                            <span class="material-symbols-outlined text-[14px]">arrow_forward</span>
                        </a>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Section: Antrean Pengajuan Terkini (Ringkasan Pengajuan Terbaru) -->
    <div class="bg-surface-container-lowest border border-outline-variant/40 rounded-2xl p-5 shadow-sm flex flex-col gap-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-surface-container-high/60 pb-3">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-[20px] text-secondary">inbox</span>
                <h2 class="text-base font-bold text-on-surface">Pengajuan Terkini</h2>
            </div>
            <a href="{{ route('admin.pengajuan') }}" class="text-xs font-semibold text-secondary hover:underline">Buka Semua Pengajuan →</a>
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
                            <tr class="hover:bg-surface-container-low/50 transition-colors">
                                <td class="py-2.5 px-3 font-mono font-semibold text-secondary">
                                    <a href="{{ route('admin.pengajuan.show', $item) }}" class="hover:underline">{{ $item->booking_code }}</a>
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
</div>
@endsection
