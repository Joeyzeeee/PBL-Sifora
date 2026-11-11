@extends('layouts.dashboard')

@section('title', 'Dashboard Dosen Pembina - SIFORA Polinema')
@section('breadcrumb', 'Portal Dosen Pembina')

@section('content')
<div class="flex flex-col gap-6">

    <!-- Header Section -->
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 pb-4 border-b border-surface-container-high/60">
        <div class="flex flex-col gap-1.5">
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-secondary-fixed text-on-secondary-fixed text-xs font-semibold">
                    <span class="material-symbols-outlined text-[14px]">supervisor_account</span>
                    <span>Dosen Pembina Ormawa</span>
                </span>
                <span class="text-xs text-on-surface-variant">• ID Pegawai: <strong class="text-on-surface">{{ $user->login_id }}</strong></span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-on-surface">Antrean Otorisasi Peminjaman Organisasi Binaan</h1>
            <p class="text-xs sm:text-sm text-on-surface-variant leading-relaxed">
                Tinjau permohonan fasilitas kampus yang diajukan oleh ormawa/UKM yang berada di bawah pembinaan Anda.
            </p>
        </div>

        <div class="flex items-center gap-2.5 flex-shrink-0">
            <a href="{{ route('fasilitas.index') }}" class="inline-flex items-center gap-1.5 h-10 px-4 rounded-xl border border-outline-variant/60 bg-surface-container-lowest text-on-surface text-xs font-semibold hover:bg-surface-container transition-all shadow-sm">
                <span class="material-symbols-outlined text-[18px]">apartment</span>
                <span>Katalog Sarpras</span>
            </a>
        </div>
    </div>

    @if($dbError)
        <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-800 text-xs flex items-center gap-3">
            <span class="material-symbols-outlined text-[20px] text-amber-600">cloud_off</span>
            <span>Koneksi ke database sedang mengalami gangguan sementara. Silakan muat ulang beberapa saat lagi.</span>
        </div>
    @endif

    <!-- 3 KPI Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <!-- Metric 1: Antrean Menunggu Otorisasi -->
        <div class="p-5 rounded-2xl bg-surface-container-lowest border border-outline-variant/40 shadow-sm flex flex-col justify-between gap-3">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Menunggu Otorisasi</span>
                <span class="w-8 h-8 rounded-xl bg-amber-500/10 flex items-center justify-center text-amber-600">
                    <span class="material-symbols-outlined text-[18px]">hourglass_top</span>
                </span>
            </div>
            <div class="flex items-baseline justify-between">
                <div class="text-3xl font-extrabold tracking-tight text-amber-600 leading-none">{{ $pendingReviewsCount }}</div>
                <span class="text-[11px] font-medium text-amber-700 bg-amber-50 px-2 py-0.5 rounded-lg">Perlu Tindakan</span>
            </div>
        </div>

        <!-- Metric 2: Disetujui -->
        <div class="p-5 rounded-2xl bg-surface-container-lowest border border-outline-variant/40 shadow-sm flex flex-col justify-between gap-3">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Kegiatan Disetujui</span>
                <span class="w-8 h-8 rounded-xl bg-emerald-500/10 flex items-center justify-center text-emerald-600">
                    <span class="material-symbols-outlined text-[18px]">verified</span>
                </span>
            </div>
            <div class="flex items-baseline justify-between">
                <div class="text-3xl font-extrabold tracking-tight text-emerald-600 leading-none">{{ $approvedBookingsCount }}</div>
                <span class="text-[11px] text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-lg font-medium">Telah Diterbitkan</span>
            </div>
        </div>

        <!-- Metric 3: Organisasi Binaan -->
        <div class="p-5 rounded-2xl bg-surface-container-lowest border border-outline-variant/40 shadow-sm flex flex-col justify-between gap-3">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Organisasi Binaan</span>
                <span class="w-8 h-8 rounded-xl bg-secondary-fixed/50 flex items-center justify-center text-secondary">
                    <span class="material-symbols-outlined text-[18px]">domain</span>
                </span>
            </div>
            <div class="flex items-baseline justify-between">
                <div class="text-3xl font-extrabold tracking-tight text-on-surface leading-none">{{ $advisedOrganizations->count() }}</div>
                <span class="text-[11px] text-secondary bg-surface-container px-2 py-0.5 rounded-lg font-medium">Ormawa / UKM</span>
            </div>
        </div>
    </div>

    <!-- Main Grid: Pending Queue & Advised Orgs List -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Column 1 & 2: Queue for Advisor Approval -->
        <div class="lg:col-span-2 bg-surface-container-lowest border border-outline-variant/40 rounded-2xl p-5 shadow-sm flex flex-col gap-4">
            <div class="flex items-center justify-between border-b border-surface-container-high/60 pb-3">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-[20px] text-secondary">assignment</span>
                    <h2 class="text-base font-bold text-on-surface">Antrean Pengajuan Ormawa Binaan</h2>
                </div>
                <span class="text-xs font-mono text-on-surface-variant">{{ $pendingReviewsCount }} pengajuan aktif</span>
            </div>

            @if($pendingBookings->isEmpty())
                <div class="py-12 px-4 flex flex-col items-center justify-center text-center gap-3">
                    <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                        <span class="material-symbols-outlined text-[28px]">check_circle</span>
                    </div>
                    <div class="flex flex-col gap-1 max-w-sm">
                        <h3 class="text-sm font-bold text-on-surface">Tidak Ada Antrean Menunggu</h3>
                        <p class="text-xs text-on-surface-variant">Semua permohonan peminjaman dari organisasi binaan Anda telah ditindaklanjuti.</p>
                    </div>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="border-b border-surface-container-high/60 text-on-surface-variant font-semibold">
                                <th class="py-2.5 px-3">Ormawa</th>
                                <th class="py-2.5 px-3">Fasilitas & Kegiatan</th>
                                <th class="py-2.5 px-3">Pemohon</th>
                                <th class="py-2.5 px-3">Waktu Pelaksanaan</th>
                                <th class="py-2.5 px-3">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-surface-container-high/40">
                            @foreach($pendingBookings as $booking)
                                <tr class="hover:bg-surface-container-low/50 transition-colors">
                                    <td class="py-3 px-3">
                                        <div class="font-bold text-on-surface">{{ $booking->organization?->abbreviation ?? $booking->partnerOrganization?->abbreviation ?? $booking->partnerOrganization?->name ?? $booking->organization?->name }}</div>
                                        <div class="text-[10px] text-secondary font-mono">{{ $booking->booking_code }}</div>
                                        @php($review = $booking->approvals->first(fn ($item) => $item->role_name === 'advisor' && $item->status === 'pending' && $item->assigned_at))
                                        @if($review)<a href="{{ route('approval.review', $review) }}" class="text-xs font-bold text-secondary">Tinjau berkas</a>@endif
                                    </td>
                                    <td class="py-3 px-3">
                                        <div class="font-bold text-on-surface">{{ $booking->facility?->name }}</div>
                                        <div class="text-[11px] text-on-surface-variant">{{ $booking->event_name }}</div>
                                    </td>
                                    <td class="py-3 px-3 text-[11px]">
                                        <div class="font-medium text-on-surface">{{ $booking->user?->name }}</div>
                                        <div class="text-outline">{{ $booking->user?->login_id }}</div>
                                    </td>
                                    <td class="py-3 px-3 text-[11px] text-on-surface-variant">
                                        {{ $booking->start_at?->translatedFormat('d M Y, H:i') }}
                                    </td>
                                    <td class="py-3 px-3">
                                        <span class="inline-block px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-amber-50 text-amber-700 border border-amber-200">
                                            {{ str_replace('_', ' ', $booking->status) }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <!-- Column 3: Advised Organizations List -->
        <div class="bg-surface-container-lowest border border-outline-variant/40 rounded-2xl p-5 shadow-sm flex flex-col gap-3">
            <div class="flex items-center gap-2 border-b border-surface-container-high/60 pb-3">
                <span class="material-symbols-outlined text-[20px] text-secondary">groups</span>
                <h2 class="text-base font-bold text-on-surface">Daftar Ormawa Binaan</h2>
            </div>

            @if($advisedOrganizations->isEmpty())
                <div class="py-6 text-center text-xs text-on-surface-variant flex flex-col items-center gap-2">
                    <span class="material-symbols-outlined text-[24px] text-outline">group_off</span>
                    <span>Anda belum ditugaskan sebagai dosen pembina pada organisasi mahasiswa manapun.</span>
                </div>
            @else
                <div class="flex flex-col gap-2.5">
                    @foreach($advisedOrganizations as $org)
                        <div class="p-3.5 rounded-xl bg-surface-container-low border border-outline-variant/40 flex flex-col gap-1">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-on-surface">{{ $org->name }}</span>
                                <span class="text-[10px] font-mono px-2 py-0.5 rounded bg-surface-container font-semibold text-secondary">{{ $org->abbreviation }}</span>
                            </div>
                            <span class="text-[11px] text-on-surface-variant">Tipe: {{ ucwords(str_replace('_', ' ', $org->type)) }}</span>
                            <div class="flex items-center justify-between text-[11px] text-on-surface-variant pt-1 border-t border-surface-container-high/40 mt-1">
                                <span>Anggota Terdaftar:</span>
                                <span class="font-bold text-on-surface">{{ $org->members_count ?? 0 }} mahasiswa</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
