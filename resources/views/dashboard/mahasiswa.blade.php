@extends('layouts.dashboard')

@section('title', 'Dashboard Mahasiswa - SIFORA Polinema')
@section('breadcrumb', 'Dashboard Mahasiswa')

@section('content')
<div class="flex flex-col gap-6">

    <!-- Header Section -->
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 pb-4 border-b border-surface-container-high/60">
        <div class="flex flex-col gap-1.5">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-secondary-fixed text-on-secondary-fixed text-xs font-semibold">
                    <span class="material-symbols-outlined text-[14px]">school</span>
                    <span>Mahasiswa Aktif</span>
                </span>
                @if($isLeader)
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-tertiary-fixed text-on-tertiary-fixed text-xs font-semibold" title="Hak ketua/penanggung jawab ormawa aktif">
                        <span class="material-symbols-outlined text-[14px]">verified</span>
                        <span>Ketua / Penanggung Jawab Ormawa</span>
                    </span>
                @endif
                <span class="text-xs text-on-surface-variant">• NIM: <strong class="text-on-surface">{{ $user->login_id }}</strong></span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-on-surface">Pusat Layanan Peminjaman Sarpras</h1>
            <p class="text-xs sm:text-sm text-on-surface-variant leading-relaxed">
                Pantau proses verifikasi reservasi gedung, surat izin kegiatan, dan status ormawa Anda secara transparan.
            </p>
        </div>

        <div class="flex items-center gap-2.5 flex-shrink-0">
            <a href="{{ route('fasilitas.index') }}" class="inline-flex items-center gap-1.5 h-10 px-4 rounded-xl border border-outline-variant/60 bg-surface-container-lowest text-on-surface text-xs font-semibold hover:bg-surface-container transition-all shadow-sm">
                <span class="material-symbols-outlined text-[18px]">search</span>
                <span>Katalog Fasilitas</span>
            </a>
            <a href="{{ route('peminjaman.create') }}" class="inline-flex items-center gap-1.5 h-10 px-4 rounded-xl bg-secondary text-on-secondary text-xs font-semibold hover:bg-secondary-container transition-all shadow-sm">
                <span class="material-symbols-outlined text-[18px]">add_circle</span>
                <span>Buat Pengajuan</span>
            </a>
            <a href="{{ route('student.organization-drafts.index') }}" class="inline-flex items-center h-10 rounded-xl border border-outline-variant/60 bg-surface-container-lowest px-4 text-xs font-semibold text-on-surface hover:bg-surface-container">Draf Mandat Organisasi</a>
        </div>
    </div>

    @if($canApproveOrganization || $canApproveBem)
        <div class="flex flex-wrap gap-3">
            @if($canApproveOrganization)<a href="{{ route('organization.approvals.index') }}" class="rounded-xl border border-secondary/40 bg-surface-container-lowest px-4 py-2.5 text-sm font-semibold text-secondary">Persetujuan Organisasi</a>@endif
            @if($canApproveBem)<a href="{{ route('organization.approvals.index') }}" class="rounded-xl border border-secondary/40 bg-surface-container-lowest px-4 py-2.5 text-sm font-semibold text-secondary">Persetujuan BEM</a>@endif
        </div>
    @endif
    @if($dbError)
        <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-800 text-xs flex items-center gap-3">
            <span class="material-symbols-outlined text-[20px] text-amber-600">cloud_off</span>
            <span>Koneksi ringkasan data sedang lambat. Beberapa indikator mungkin menampilkan data sementara.</span>
        </div>
    @endif

    <!-- 4 Real KPI Metric Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Metric 1: Aktif -->
        <div class="p-5 rounded-2xl bg-surface-container-lowest border border-outline-variant/40 shadow-sm flex flex-col justify-between gap-3">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Pengajuan Aktif</span>
                <span class="w-8 h-8 rounded-xl bg-secondary-fixed/50 flex items-center justify-center text-secondary">
                    <span class="material-symbols-outlined text-[18px]">pending_actions</span>
                </span>
            </div>
            <div class="flex items-baseline justify-between">
                <div class="text-3xl font-extrabold tracking-tight text-on-surface leading-none">{{ $activeBookingsCount }}</div>
                <span class="text-[11px] font-medium text-secondary bg-surface-container px-2 py-0.5 rounded-lg">Proses</span>
            </div>
        </div>

        <!-- Metric 2: Menunggu Review -->
        <div class="p-5 rounded-2xl bg-surface-container-lowest border border-outline-variant/40 shadow-sm flex flex-col justify-between gap-3">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Menunggu Review</span>
                <span class="w-8 h-8 rounded-xl bg-amber-500/10 flex items-center justify-center text-amber-600">
                    <span class="material-symbols-outlined text-[18px]">hourglass_top</span>
                </span>
            </div>
            <div class="flex items-baseline justify-between">
                <div class="text-3xl font-extrabold tracking-tight text-on-surface leading-none">{{ $underReviewCount }}</div>
                <span class="text-[11px] text-on-surface-variant">Tahap Verifikasi</span>
            </div>
        </div>

        <!-- Metric 3: Disetujui -->
        <div class="p-5 rounded-2xl bg-surface-container-lowest border border-outline-variant/40 shadow-sm flex flex-col justify-between gap-3">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Izin Terbit</span>
                <span class="w-8 h-8 rounded-xl bg-emerald-500/10 flex items-center justify-center text-emerald-600">
                    <span class="material-symbols-outlined text-[18px]">verified</span>
                </span>
            </div>
            <div class="flex items-baseline justify-between">
                <div class="text-3xl font-extrabold tracking-tight text-emerald-600 leading-none">{{ $approvedCount }}</div>
                <span class="text-[11px] text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-lg font-medium">Siap Digunakan</span>
            </div>
        </div>

        <!-- Metric 4: Revisi -->
        <div class="p-5 rounded-2xl bg-surface-container-lowest border border-outline-variant/40 shadow-sm flex flex-col justify-between gap-3">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Perlu Revisi</span>
                <span class="w-8 h-8 rounded-xl bg-rose-500/10 flex items-center justify-center text-rose-600">
                    <span class="material-symbols-outlined text-[18px]">edit_note</span>
                </span>
            </div>
            <div class="flex items-baseline justify-between">
                <div class="text-3xl font-extrabold tracking-tight text-rose-600 leading-none">{{ $revisionCount }}</div>
                <span class="text-[11px] text-rose-700 bg-rose-50 px-2 py-0.5 rounded-lg font-medium">Tindakan Diperlukan</span>
            </div>
        </div>
    </div>

    <!-- Main Grid: Recent Bookings & Organizations -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Column 1 & 2: Recent Bookings Table -->
        <div class="lg:col-span-2 bg-surface-container-lowest border border-outline-variant/40 rounded-2xl p-5 shadow-sm flex flex-col gap-4">
            <div class="flex items-center justify-between border-b border-surface-container-high/60 pb-3">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-[20px] text-secondary">history</span>
                    <h2 class="text-base font-bold text-on-surface">Riwayat & Status Pengajuan Saya</h2>
                </div>
                <a href="{{ route('peminjaman.track') }}" class="text-xs font-semibold text-secondary hover:underline">Lihat Semua</a>
            </div>

            @if($recentBookings->isEmpty())
                <!-- Empty State -->
                <div class="py-12 px-4 flex flex-col items-center justify-center text-center gap-3">
                    <div class="w-12 h-12 rounded-2xl bg-surface-container text-on-surface-variant flex items-center justify-center">
                        <span class="material-symbols-outlined text-[28px]">calendar_today</span>
                    </div>
                    <div class="flex flex-col gap-1 max-w-sm">
                        <h3 class="text-sm font-bold text-on-surface">Belum Ada Pengajuan Peminjaman</h3>
                        <p class="text-xs text-on-surface-variant">Anda belum pernah mengajukan reservasi sarana atau prasarana kampus. Klik tombol di bawah untuk memulai.</p>
                    </div>
                    <a href="{{ route('peminjaman.create') }}" class="mt-2 inline-flex items-center gap-2 h-9 px-4 rounded-xl bg-secondary text-on-secondary text-xs font-semibold shadow hover:bg-secondary-container transition-all">
                        <span class="material-symbols-outlined text-[16px]">add</span>
                        <span>Buat Pengajuan Sekarang</span>
                    </a>
                </div>
            @else
                <!-- Bookings Table -->
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="border-b border-surface-container-high/60 text-on-surface-variant font-semibold">
                                <th class="py-2.5 px-3">Kode Booking</th>
                                <th class="py-2.5 px-3">Fasilitas / Ruang</th>
                                <th class="py-2.5 px-3">Kegiatan</th>
                                <th class="py-2.5 px-3">Jadwal</th>
                                <th class="py-2.5 px-3">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-surface-container-high/40">
                            @foreach($recentBookings as $booking)
                                <tr class="hover:bg-surface-container-low/50 transition-colors">
                                    <td class="py-3 px-3 font-mono font-semibold text-secondary">{{ $booking->booking_code }}</td>
                                    <td class="py-3 px-3">
                                        <div class="font-bold text-on-surface">{{ $booking->facility?->name ?? 'Fasilitas Kampus' }}</div>
                                        <div class="text-[11px] text-on-surface-variant">{{ $booking->facility?->location ?? 'Polinema' }}</div>
                                    </td>
                                    <td class="py-3 px-3 font-medium text-on-surface">{{ $booking->event_name }}</td>
                                    <td class="py-3 px-3 text-[11px] text-on-surface-variant">
                                        {{ $booking->start_at?->translatedFormat('d M Y, H:i') }}
                                    </td>
                                    <td class="py-3 px-3">
                                        @php
                                            $statusClasses = match($booking->status) {
                                                'approved' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                                'rejected' => 'bg-rose-50 text-rose-700 border-rose-200',
                                                'under_review' => 'bg-amber-50 text-amber-700 border-amber-200',
                                                'submitted' => 'bg-blue-50 text-blue-700 border-blue-200',
                                                'revision_requested' => 'bg-purple-50 text-purple-700 border-purple-200',
                                                default => 'bg-slate-50 text-slate-700 border-slate-200'
                                            };
                                        @endphp
                                        <span class="inline-block px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider border {{ $statusClasses }}">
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

        <!-- Column 3: Ormawa & Shortcuts -->
        <div class="flex flex-col gap-6">

            <!-- Organization Card -->
            <div class="bg-surface-container-lowest border border-outline-variant/40 rounded-2xl p-5 shadow-sm flex flex-col gap-3">
                <div class="flex items-center gap-2 border-b border-surface-container-high/60 pb-3">
                    <span class="material-symbols-outlined text-[20px] text-secondary">groups</span>
                    <h2 class="text-base font-bold text-on-surface">Keanggotaan Ormawa</h2>
                </div>

                @if($memberships->isEmpty())
                    <div class="py-6 text-center text-xs text-on-surface-variant flex flex-col items-center gap-2">
                        <span class="material-symbols-outlined text-[24px] text-outline">group_off</span>
                        <span>Anda belum terhubung dengan Ormawa atau UKM terdaftar di sistem Sarpras.</span>
                    </div>
                @else
                    <div class="flex flex-col gap-2">
                        @foreach($memberships as $member)
                            <div class="p-3 rounded-xl bg-surface-container-low border border-outline-variant/40 flex items-center justify-between">
                                <div class="flex flex-col">
                                    <span class="text-xs font-bold text-on-surface">{{ $member->organization?->name }}</span>
                                    <span class="text-[11px] text-secondary font-medium">Jabatan: {{ $member->position ?? 'Anggota' }}</span>
                                </div>
                                <span class="material-symbols-outlined text-[18px] text-emerald-600" title="Keanggotaan Aktif">check_circle</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Facility Catalog Shortcuts -->
            <div class="bg-surface-container-lowest border border-outline-variant/40 rounded-2xl p-5 shadow-sm flex flex-col gap-3">
                <div class="flex items-center justify-between border-b border-surface-container-high/60 pb-3">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-[20px] text-secondary">apartment</span>
                        <h2 class="text-base font-bold text-on-surface">Fasilitas Populer</h2>
                    </div>
                    <a href="{{ route('fasilitas.index') }}" class="text-xs font-semibold text-secondary hover:underline">Semua</a>
                </div>

                <div class="flex flex-col gap-2">
                    @forelse($catalogShortcuts as $facility)
                        <a href="{{ route('fasilitas.show', $facility->code) }}" class="p-2.5 rounded-xl bg-surface-container-low/60 hover:bg-surface-container transition-all flex items-center justify-between group">
                            <div class="flex flex-col">
                                <span class="text-xs font-bold text-on-surface group-hover:text-secondary transition-colors">{{ $facility->name }}</span>
                                <span class="text-[11px] text-on-surface-variant">{{ $facility->location }} • Kapasitas {{ $facility->capacity }} orang</span>
                            </div>
                            <span class="material-symbols-outlined text-[16px] text-outline group-hover:text-secondary">arrow_forward</span>
                        </a>
                    @empty
                        <span class="text-xs text-on-surface-variant text-center py-4">Data katalog fasilitas siap dijelajahi.</span>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
