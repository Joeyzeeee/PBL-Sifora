@extends('layouts.dashboard')

@section('title', 'Dashboard Operasional Sarpras - SIFORA Polinema')
@section('breadcrumb', 'Portal Administrator BAU')

@section('content')
<div class="flex flex-col gap-6">

    <!-- Header Section -->
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4 pb-4 border-b border-surface-container-high/60">
        <div class="flex flex-col gap-1.5">
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-secondary-fixed text-on-secondary-fixed text-xs font-semibold">
                    <span class="material-symbols-outlined text-[14px]">admin_panel_settings</span>
                    <span>Admin Sarpras &amp; BAU</span>
                </span>
                <span class="text-xs text-on-surface-variant">• ID: <strong class="text-on-surface">{{ $user->login_id }}</strong></span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-on-surface">Pusat Kendali Operasional Sarana &amp; Prasarana</h1>
            <p class="text-xs sm:text-sm text-on-surface-variant leading-relaxed">
                Monitoring menyeluruh pemanfaatan aset kampus, validasi jadwal peminjaman, dan pengelolaan fasilitas Politeknik Negeri Malang.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 flex-shrink-0">
            <a href="{{ route('admin.fasilitas') }}" class="inline-flex items-center gap-1.5 h-10 px-4 rounded-xl border border-outline-variant/60 bg-surface-container-lowest text-on-surface text-xs font-semibold hover:bg-surface-container transition-all shadow-sm">
                <span class="material-symbols-outlined text-[18px]">domain</span>
                <span>Kelola Fasilitas</span>
            </a>
            <a href="{{ route('admin.pengajuan') }}" class="inline-flex items-center gap-1.5 h-10 px-4 rounded-xl bg-secondary text-on-secondary text-xs font-semibold hover:bg-secondary-container transition-all shadow-sm">
                <span class="material-symbols-outlined text-[18px]">rule</span>
                <span>Proses Antrean ({{ $pendingBauQueue }})</span>
            </a>
        </div>
    </div>

    @if($dbError)
        <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-800 text-xs flex items-center gap-3">
            <span class="material-symbols-outlined text-[20px] text-amber-600">cloud_off</span>
            <span>Koneksi data operasional sedang lambat. Silakan muat ulang halaman.</span>
        </div>
    @endif
    @if($grahaRateIssue)
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900" role="alert">Tarif harian resmi Graha belum disahkan. Pengajuan dapat ditinjau, tetapi Wadir II tidak dapat menerbitkan invoice sampai tarif berlaku. <a href="{{ route('admin.fasilitas', ['edit' => config('sifora.graha_facility_code')]) }}" class="font-bold underline">Ajukan tarif Graha</a>.</div>
    @endif

    <!-- 5 Real KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
        <!-- KPI 1: Antrean Pengajuan -->
        <div class="p-5 rounded-2xl bg-surface-container-lowest border border-outline-variant/40 shadow-sm flex flex-col justify-between gap-3">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-on-surface-variant font-mono">Antrean BAU</span>
                <span class="w-8 h-8 rounded-xl bg-amber-500/10 flex items-center justify-center text-amber-600">
                    <span class="material-symbols-outlined text-[18px]">pending_actions</span>
                </span>
            </div>
            <div class="flex items-baseline justify-between">
                <div class="text-3xl font-extrabold tracking-tight text-amber-600 leading-none">{{ $pendingBauQueue }}</div>
                <span class="text-[11px] font-medium text-amber-700 bg-amber-50 px-2 py-0.5 rounded-lg">Verifikasi</span>
            </div>
        </div>

        <!-- KPI 2: Total Fasilitas -->
        <div class="p-5 rounded-2xl bg-surface-container-lowest border border-outline-variant/40 shadow-sm flex flex-col justify-between gap-3">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-on-surface-variant font-mono">Total Aset</span>
                <span class="w-8 h-8 rounded-xl bg-secondary-fixed/50 flex items-center justify-center text-secondary">
                    <span class="material-symbols-outlined text-[18px]">apartment</span>
                </span>
            </div>
            <div class="flex items-baseline justify-between">
                <div class="text-3xl font-extrabold tracking-tight text-on-surface leading-none">{{ $totalFacilities }}</div>
                <span class="text-[11px] text-secondary bg-surface-container px-2 py-0.5 rounded-lg font-medium">Gedung/Ruang</span>
            </div>
        </div>

        <!-- KPI 3: Fasilitas Siap -->
        <div class="p-5 rounded-2xl bg-surface-container-lowest border border-outline-variant/40 shadow-sm flex flex-col justify-between gap-3">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-on-surface-variant font-mono">Fasilitas Siap</span>
                <span class="w-8 h-8 rounded-xl bg-emerald-500/10 flex items-center justify-center text-emerald-600">
                    <span class="material-symbols-outlined text-[18px]">check_circle</span>
                </span>
            </div>
            <div class="flex items-baseline justify-between">
                <div class="text-3xl font-extrabold tracking-tight text-emerald-600 leading-none">{{ $availableFacilities }}</div>
                <span class="text-[11px] text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-lg font-medium">Tersedia</span>
            </div>
        </div>

        <!-- KPI 4: Perawatan / Blokir -->
        <div class="p-5 rounded-2xl bg-surface-container-lowest border border-outline-variant/40 shadow-sm flex flex-col justify-between gap-3">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-on-surface-variant font-mono">Maintenance</span>
                <span class="w-8 h-8 rounded-xl bg-rose-500/10 flex items-center justify-center text-rose-600">
                    <span class="material-symbols-outlined text-[18px]">build</span>
                </span>
            </div>
            <div class="flex items-baseline justify-between">
                <div class="text-3xl font-extrabold tracking-tight text-rose-600 leading-none">{{ $maintenanceFacilities }}</div>
                <span class="text-[11px] text-rose-700 bg-rose-50 px-2 py-0.5 rounded-lg font-medium">Perawatan</span>
            </div>
        </div>

        <!-- KPI 5: Total Booking -->
        <div class="p-5 rounded-2xl bg-surface-container-lowest border border-outline-variant/40 shadow-sm flex flex-col justify-between gap-3">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-on-surface-variant font-mono">Total Booking</span>
                <span class="w-8 h-8 rounded-xl bg-surface-container-high flex items-center justify-center text-on-surface">
                    <span class="material-symbols-outlined text-[18px]">receipt_long</span>
                </span>
            </div>
            <div class="flex items-baseline justify-between">
                <div class="text-3xl font-extrabold tracking-tight text-on-surface leading-none">{{ $totalBookings }}</div>
                <span class="text-[11px] text-on-surface-variant bg-surface-container px-2 py-0.5 rounded-lg font-medium">Semester Ini</span>
            </div>
        </div>
    </div>

    <!-- Operasional & Maintenance Summary -->
    <div class="bg-surface-container-lowest border border-outline-variant/40 rounded-2xl p-5 shadow-sm flex flex-col gap-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-surface-container-high/60 pb-3">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-[20px] text-secondary">engineering</span>
                <h2 class="text-base font-bold text-on-surface">Ringkasan Operasional &amp; Maintenance</h2>
            </div>
            <a href="{{ route('admin.maintenance.calendar') }}" class="text-xs font-semibold text-secondary hover:underline">Buka Kalender Maintenance →</a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <a href="{{ route('admin.maintenance.tasks') }}" class="p-4 rounded-xl bg-surface-container-low/70 hover:bg-surface-container transition-colors border border-outline-variant/30 flex items-center justify-between gap-3">
                <div>
                    <div class="text-[11px] font-semibold uppercase tracking-wider text-on-surface-variant font-mono">Tugas Aktif</div>
                    <div class="text-2xl font-extrabold text-on-surface mt-1">{{ $maintenanceOpenCount ?? 0 }}</div>
                </div>
                <span class="w-9 h-9 rounded-xl bg-secondary-fixed/60 text-secondary flex items-center justify-center">
                    <span class="material-symbols-outlined text-[18px]">assignment</span>
                </span>
            </a>

            <a href="{{ route('admin.maintenance.tasks', ['filter' => 'unassigned']) }}" class="p-4 rounded-xl bg-surface-container-low/70 hover:bg-surface-container transition-colors border border-outline-variant/30 flex items-center justify-between gap-3">
                <div>
                    <div class="text-[11px] font-semibold uppercase tracking-wider text-on-surface-variant font-mono">Belum Ada Petugas</div>
                    <div class="text-2xl font-extrabold text-amber-600 mt-1">{{ $maintenanceUnassignedCount ?? 0 }}</div>
                </div>
                <span class="w-9 h-9 rounded-xl bg-amber-500/10 text-amber-600 flex items-center justify-center">
                    <span class="material-symbols-outlined text-[18px]">person_off</span>
                </span>
            </a>

            <a href="{{ route('admin.maintenance.reports', ['status' => 'pending_verification']) }}" class="p-4 rounded-xl bg-surface-container-low/70 hover:bg-surface-container transition-colors border border-outline-variant/30 flex items-center justify-between gap-3">
                <div>
                    <div class="text-[11px] font-semibold uppercase tracking-wider text-on-surface-variant font-mono">Menunggu Verifikasi</div>
                    <div class="text-2xl font-extrabold text-rose-600 mt-1">{{ $maintenancePendingVerificationCount ?? 0 }}</div>
                </div>
                <span class="w-9 h-9 rounded-xl bg-rose-500/10 text-rose-600 flex items-center justify-center">
                    <span class="material-symbols-outlined text-[18px]">verified</span>
                </span>
            </a>

            <a href="{{ route('admin.maintenance.shifts') }}" class="p-4 rounded-xl bg-surface-container-low/70 hover:bg-surface-container transition-colors border border-outline-variant/30 flex items-center justify-between gap-3">
                <div>
                    <div class="text-[11px] font-semibold uppercase tracking-wider text-on-surface-variant font-mono">Jadwal Piket</div>
                    <div class="text-xs font-semibold text-secondary mt-2">Kelola Rotasi Petugas →</div>
                </div>
                <span class="w-9 h-9 rounded-xl bg-emerald-500/10 text-emerald-600 flex items-center justify-center">
                    <span class="material-symbols-outlined text-[18px]">calendar_month</span>
                </span>
            </a>
        </div>
    </div>

    <!-- Incoming Bookings Table -->
    <div class="bg-surface-container-lowest border border-outline-variant/40 rounded-2xl p-5 shadow-sm flex flex-col gap-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-surface-container-high/60 pb-3">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-[20px] text-secondary">inbox</span>
                <h2 class="text-base font-bold text-on-surface">Antrean Pengajuan Terkini Seluruh Kampus</h2>
            </div>
            <a href="{{ route('admin.pengajuan') }}" class="text-xs font-semibold text-secondary hover:underline">Buka Menu Pengajuan Lengkap →</a>
        </div>

        @if($recentQueue->isEmpty())
            <div class="py-12 px-4 flex flex-col items-center justify-center text-center gap-3">
                <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <span class="material-symbols-outlined text-[28px]">task_alt</span>
                </div>
                <div class="flex flex-col gap-1 max-w-sm">
                    <h3 class="text-sm font-bold text-on-surface">Tidak Ada Antrean Peminjaman</h3>
                    <p class="text-xs text-on-surface-variant">Seluruh permohonan reservasi sarpras telah tertangani dengan baik.</p>
                </div>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-surface-container-high/60 text-on-surface-variant font-semibold">
                            <th class="py-2.5 px-3">Kode</th>
                            <th class="py-2.5 px-3">Pemohon</th>
                            <th class="py-2.5 px-3">Fasilitas / Lokasi</th>
                            <th class="py-2.5 px-3">Kegiatan</th>
                            <th class="py-2.5 px-3">Jadwal Mulai</th>
                            <th class="py-2.5 px-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-surface-container-high/40">
                        @foreach($recentQueue as $item)
                            <tr class="hover:bg-surface-container-low/50 transition-colors">
                                <td class="py-3 px-3 font-mono font-semibold text-secondary">{{ $item->booking_code }}</td>
                                <td class="py-3 px-3">
                                    <div class="font-bold text-on-surface">{{ $item->user?->name ?? 'Pemohon' }}</div>
                                    <div class="text-[10px] text-on-surface-variant">
                                        {{ $item->organization?->abbreviation ?: ($item->user?->login_id ?: $item->user?->email) }}
                                    </div>
                                </td>
                                <td class="py-3 px-3">
                                    <div class="font-bold text-on-surface">{{ $item->facility?->name }}</div>
                                    <div class="text-[11px] text-on-surface-variant">{{ $item->facility?->location }}</div>
                                </td>
                                <td class="py-3 px-3 font-medium text-on-surface">{{ $item->event_name }}</td>
                                <td class="py-3 px-3 text-[11px] text-on-surface-variant">
                                    {{ $item->start_at?->translatedFormat('d M Y, H:i') }}
                                </td>
                                <td class="py-3 px-3">
                                    @php
                                        $statusClass = match($item->status) {
                                            'approved' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                            'rejected' => 'bg-rose-50 text-rose-700 border-rose-200',
                                            'under_review', 'submitted' => 'bg-amber-50 text-amber-700 border-amber-200',
                                            default => 'bg-slate-50 text-slate-700 border-slate-200'
                                        };
                                    @endphp
                                    <span class="inline-block px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider border {{ $statusClass }}">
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
