@extends('layouts.dashboard')

@section('title', 'Dashboard - SIFORA Polinema')
@section('breadcrumb', 'Dashboard')

@section('content')
<div class="flex flex-col gap-6">

    <!-- Header Section (Minimalis & Konsisten dengan Admin BAU) -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-surface-container-high/60">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-on-surface">Dashboard</h1>
            <p class="mt-1 text-xs sm:text-sm text-on-surface-variant">Ringkasan pengajuan dan aktivitas Anda.</p>
        </div>

        <div class="flex items-center gap-3">
            <a href="{{ route('peminjaman.create') }}" class="inline-flex items-center gap-2 h-10 px-4 rounded-xl bg-secondary text-on-secondary text-xs sm:text-sm font-semibold hover:opacity-90 transition-all shadow-sm">
                <span class="material-symbols-outlined text-[18px]">add</span>
                <span>Buat Pengajuan</span>
            </a>
        </div>
    </div>

    @if($canApproveOrganization || $canApproveBem)
        <!-- Banner Otoritas Pejabat Mahasiswa -->
        <div class="rounded-xl border border-secondary/20 bg-secondary/5 p-3.5 flex flex-wrap items-center justify-between gap-3 text-xs">
            <div class="flex items-center gap-2.5 text-on-surface">
                <span class="material-symbols-outlined text-secondary text-[20px]">verified_user</span>
                <span>Anda memiliki mandat aktif untuk meninjau persetujuan kegiatan organisasi / BEM.</span>
            </div>
            <div class="flex items-center gap-2">
                @if($canApproveOrganization)
                    <a href="{{ route('organization.approvals.index') }}" class="rounded-lg bg-secondary px-3 py-1.5 text-xs font-semibold text-on-secondary hover:opacity-90">Persetujuan Organisasi &rarr;</a>
                @endif
                @if($canApproveBem)
                    <a href="{{ route('organization.approvals.index') }}" class="rounded-lg bg-secondary px-3 py-1.5 text-xs font-semibold text-on-secondary hover:opacity-90">Persetujuan BEM &rarr;</a>
                @endif
            </div>
        </div>
    @endif

    @if($dbError)
        <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs flex items-center gap-3">
            <span class="material-symbols-outlined text-[20px] text-amber-600">cloud_off</span>
            <span>Koneksi data operasional sedang lambat. Silakan muat ulang halaman.</span>
        </div>
    @endif

    <!-- 4 Kartu Statistik Utama (Gaya Konsisten dengan Admin BAU) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- 1. Pengajuan Aktif -->
        <a href="{{ route('peminjaman.track') }}" class="p-5 rounded-2xl bg-surface-container-lowest border border-outline-variant/40 shadow-sm flex flex-col justify-between gap-3 hover:border-secondary/40 transition-colors group">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Pengajuan Aktif</span>
                <span class="w-9 h-9 rounded-xl bg-secondary-fixed/50 flex items-center justify-center text-secondary group-hover:bg-secondary group-hover:text-on-secondary transition-colors">
                    <span class="material-symbols-outlined text-[20px]">assignment</span>
                </span>
            </div>
            <div class="flex items-baseline justify-between mt-1">
                <div class="text-3xl font-extrabold tracking-tight text-on-surface leading-none">{{ $activeBookingsCount }}</div>
                <span class="text-[11px] font-medium text-secondary bg-surface-container px-2 py-0.5 rounded-lg">Dalam Proses</span>
            </div>
        </a>

        <!-- 2. Menunggu Persetujuan -->
        <a href="{{ route('peminjaman.track') }}" class="p-5 rounded-2xl bg-surface-container-lowest border border-outline-variant/40 shadow-sm flex flex-col justify-between gap-3 hover:border-amber-300 transition-colors group">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Menunggu Persetujuan</span>
                <span class="w-9 h-9 rounded-xl bg-amber-500/10 flex items-center justify-center text-amber-600 group-hover:bg-amber-500 group-hover:text-white transition-colors">
                    <span class="material-symbols-outlined text-[20px]">hourglass_top</span>
                </span>
            </div>
            <div class="flex items-baseline justify-between mt-1">
                <div class="text-3xl font-extrabold tracking-tight text-amber-600 leading-none">{{ $underReviewCount }}</div>
                <span class="text-[11px] font-medium text-amber-800 bg-amber-50 border border-amber-200/60 px-2 py-0.5 rounded-lg">Tahap Review</span>
            </div>
        </a>

        <!-- 3. Izin Terbit -->
        <a href="{{ route('peminjaman.track') }}" class="p-5 rounded-2xl bg-surface-container-lowest border border-outline-variant/40 shadow-sm flex flex-col justify-between gap-3 hover:border-emerald-300 transition-colors group">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Izin Terbit</span>
                <span class="w-9 h-9 rounded-xl bg-emerald-500/10 flex items-center justify-center text-emerald-600 group-hover:bg-emerald-500 group-hover:text-white transition-colors">
                    <span class="material-symbols-outlined text-[20px]">verified</span>
                </span>
            </div>
            <div class="flex items-baseline justify-between mt-1">
                <div class="text-3xl font-extrabold tracking-tight text-emerald-600 leading-none">{{ $approvedCount }}</div>
                <span class="text-[11px] font-medium text-emerald-800 bg-emerald-50 border border-emerald-200/60 px-2 py-0.5 rounded-lg">Siap Digunakan</span>
            </div>
        </a>

        <!-- 4. Perlu Revisi -->
        <a href="{{ route('peminjaman.track') }}" class="p-5 rounded-2xl bg-surface-container-lowest border border-outline-variant/40 shadow-sm flex flex-col justify-between gap-3 hover:border-rose-300 transition-colors group">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Perlu Revisi</span>
                <span class="w-9 h-9 rounded-xl bg-rose-500/10 flex items-center justify-center text-rose-600 group-hover:bg-rose-500 group-hover:text-white transition-colors">
                    <span class="material-symbols-outlined text-[20px]">edit_note</span>
                </span>
            </div>
            <div class="flex items-baseline justify-between mt-1">
                <div class="text-3xl font-extrabold tracking-tight {{ $revisionCount > 0 ? 'text-rose-600' : 'text-slate-600' }} leading-none">{{ $revisionCount }}</div>
                <span class="text-[11px] font-medium {{ $revisionCount > 0 ? 'text-rose-800 bg-rose-50 border border-rose-200/60' : 'text-slate-600 bg-slate-100' }} px-2 py-0.5 rounded-lg">
                    {{ $revisionCount > 0 ? 'Tindakan Diperlukan' : 'Tertangani' }}
                </span>
            </div>
        </a>
    </div>

    @if($canApproveBem)
        <!-- Section Otoritas & Persetujuan Presiden BEM -->
        <div class="rounded-2xl border border-blue-200 bg-surface-container-lowest p-5 shadow-xs flex flex-col gap-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-surface-container-high/60">
                <div class="flex items-center gap-3">
                    <span class="w-10 h-10 rounded-xl bg-blue-50 text-blue-700 flex items-center justify-center font-bold">
                        <span class="material-symbols-outlined text-[24px]">how_to_vote</span>
                    </span>
                    <div>
                        <div class="flex items-center gap-2">
                            <h2 class="text-base font-bold text-on-surface">Persetujuan BEM</h2>
                            <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-blue-100 text-blue-800">Presiden BEM</span>
                        </div>
                        <p class="text-xs text-on-surface-variant mt-0.5">Penelaahan permohonan fasilitas dari seluruh UKM dan Ormawa sebelum diajukan ke Wakil Direktur III.</p>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <span class="text-xs font-semibold px-2.5 py-1 rounded-lg bg-amber-50 text-amber-800 border border-amber-200/60">
                        {{ $bemPendingCount }} menunggu keputusan
                    </span>
                    <a href="{{ route('organization.approvals.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-secondary text-on-secondary text-xs font-semibold hover:bg-secondary/90 transition-colors shadow-xs">
                        <span>Buka Antrean BEM</span>
                        <span class="material-symbols-outlined text-[14px]">arrow_forward</span>
                    </a>
                </div>
            </div>

            <!-- Daftar Pengajuan UKM/Ormawa Tahap BEM -->
            @if($bemPendingApprovals->isEmpty())
                <div class="py-6 text-center text-xs text-on-surface-variant">
                    <span class="material-symbols-outlined text-2xl text-slate-400 block mb-1">task_alt</span>
                    <p class="font-medium text-slate-700">Tidak ada pengajuan UKM/Ormawa yang menunggu keputusan BEM saat ini.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="border-b border-surface-container-high/60 text-on-surface-variant uppercase text-[10px] tracking-wider font-semibold">
                                <th class="py-2.5 px-3">Kode / Ormawa</th>
                                <th class="py-2.5 px-3">Kegiatan &amp; Fasilitas</th>
                                <th class="py-2.5 px-3">Jadwal</th>
                                <th class="py-2.5 px-3">Pengaju</th>
                                <th class="py-2.5 px-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-surface-container-high/40">
                            @foreach($bemPendingApprovals as $approval)
                                @php($booking = $approval->booking)
                                <tr class="hover:bg-surface-container-low/50 transition-colors">
                                    <td class="py-3 px-3">
                                        <div class="font-mono font-bold text-secondary">{{ $booking->booking_code }}</div>
                                        <div class="text-[11px] text-on-surface font-medium mt-0.5">{{ $booking->organization?->name ?? 'Ormawa' }}</div>
                                    </td>
                                    <td class="py-3 px-3">
                                        <div class="font-semibold text-on-surface">{{ $booking->event_name }}</div>
                                        <div class="text-[11px] text-on-surface-variant mt-0.5">{{ $booking->facility?->name }}</div>
                                    </td>
                                    <td class="py-3 px-3 whitespace-nowrap text-on-surface-variant">
                                        {{ $booking->start_at?->format('d M Y · H:i') }}
                                    </td>
                                    <td class="py-3 px-3 text-on-surface-variant">
                                        {{ $booking->user?->name }}
                                    </td>
                                    <td class="py-3 px-3 text-right">
                                        <a href="{{ route('approval.review', $approval) }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-secondary text-on-secondary text-xs font-semibold hover:bg-secondary/90 transition-colors shadow-xs">
                                            <span>Tinjau Pengajuan</span>
                                            <span class="material-symbols-outlined text-[14px]">arrow_forward</span>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            @if($bemRecentDecisions->isNotEmpty())
                <div class="pt-3 border-t border-surface-container-high/60">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-on-surface-variant">Riwayat Keputusan BEM Terakhir</span>
                    <div class="mt-2 divide-y divide-surface-container-high/40">
                        @foreach($bemRecentDecisions as $dec)
                            <div class="py-2 flex items-center justify-between text-xs">
                                <div>
                                    <a href="{{ route('approval.review', $dec) }}" class="font-mono font-bold text-secondary hover:underline">{{ $dec->booking?->booking_code }}</a>
                                    <span class="text-on-surface ml-1">{{ $dec->booking?->event_name }} ({{ $dec->booking?->organization?->name }})</span>
                                    <span class="text-[11px] text-on-surface-variant ml-2">{{ $dec->decided_at?->format('d M Y H:i') }}</span>
                                </div>
                                <x-admin.status-badge :status="$dec->status" />
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    @endif

    <!-- Main Content Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Kolom Kiri (2 Kolom): Pengajuan Terbaru -->
        <div class="lg:col-span-2 bg-surface-container-lowest border border-outline-variant/40 rounded-2xl p-5 shadow-sm flex flex-col gap-4">
            <div class="flex items-center justify-between border-b border-surface-container-high/60 pb-3">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-[20px] text-secondary">history</span>
                    <h2 class="text-base font-bold text-on-surface">Pengajuan Terbaru</h2>
                </div>
                <a href="{{ route('peminjaman.track') }}" class="text-xs font-semibold text-secondary hover:underline flex items-center gap-1">
                    <span>Lihat Semua</span>
                    <span class="material-symbols-outlined text-[14px]">arrow_forward</span>
                </a>
            </div>

            @if($recentBookings->isEmpty())
                <!-- Empty State Ringkas & Minimalis -->
                <div class="py-10 px-4 flex flex-col items-center justify-center text-center gap-2.5">
                    <div class="w-10 h-10 rounded-xl bg-surface-container text-on-surface-variant flex items-center justify-center">
                        <span class="material-symbols-outlined text-[22px]">calendar_today</span>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-on-surface">Belum Ada Pengajuan Peminjaman</h3>
                        <p class="text-xs text-on-surface-variant mt-0.5">Anda belum memiliki permohonan reservasi sarana atau prasarana kampus.</p>
                    </div>
                    <div class="mt-2">
                        <a href="{{ route('peminjaman.create') }}" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg bg-secondary text-on-secondary text-xs font-semibold hover:opacity-90 transition-all shadow-sm">
                            <span class="material-symbols-outlined text-[16px]">add</span>
                            <span>Mulai Pengajuan</span>
                        </a>
                    </div>
                </div>
            @else
                <!-- Tabel Pengajuan Terbaru Ringkas -->
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="border-b border-surface-container-high/60 text-on-surface-variant uppercase text-[10px] tracking-wider font-semibold">
                                <th class="py-2.5 px-3">Kode &amp; Tanggal</th>
                                <th class="py-2.5 px-3">Kegiatan</th>
                                <th class="py-2.5 px-3">Fasilitas</th>
                                <th class="py-2.5 px-3">Status</th>
                                <th class="py-2.5 px-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-surface-container-high/40">
                            @foreach($recentBookings as $booking)
                                <tr class="hover:bg-surface-container-low/50 transition-colors">
                                    <td class="py-3 px-3">
                                        <div class="font-mono font-bold text-secondary">{{ $booking->booking_code }}</div>
                                        <div class="text-[11px] text-outline mt-0.5">{{ $booking->created_at?->format('d M Y') }}</div>
                                    </td>
                                    <td class="py-3 px-3 max-w-[200px]">
                                        <div class="font-semibold text-on-surface truncate" title="{{ $booking->event_name }}">{{ $booking->event_name }}</div>
                                        <div class="text-[11px] text-on-surface-variant truncate">{{ $booking->organization?->name ?? 'Peminjaman Pribadi' }}</div>
                                    </td>
                                    <td class="py-3 px-3">
                                        <div class="font-semibold text-on-surface">{{ $booking->facility?->name ?? 'Fasilitas Kampus' }}</div>
                                        <div class="text-[11px] text-on-surface-variant">{{ $booking->start_at?->format('d M Y · H:i') }}</div>
                                    </td>
                                    <td class="py-3 px-3">
                                        <x-admin.status-badge :status="$booking->status" />
                                    </td>
                                    <td class="py-3 px-3 text-right">
                                        <a href="{{ route('peminjaman.track') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-secondary hover:underline">
                                            <span>Detail</span>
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

        <!-- Kolom Kanan (1 Kolom): Organisasi & Fasilitas Populer -->
        <div class="flex flex-col gap-6">

            <!-- Card Keanggotaan Organisasi -->
            <div class="bg-surface-container-lowest border border-outline-variant/40 rounded-2xl p-5 shadow-sm flex flex-col gap-3">
                <div class="flex items-center justify-between border-b border-surface-container-high/60 pb-3">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-[20px] text-secondary">groups</span>
                        <h2 class="text-base font-bold text-on-surface">Keanggotaan Organisasi</h2>
                    </div>
                </div>

                @if($memberships->isEmpty())
                    <div class="py-6 text-center text-xs text-on-surface-variant flex flex-col items-center gap-2">
                        <span class="material-symbols-outlined text-[24px] text-outline">group_off</span>
                        <p class="leading-relaxed">Belum terdaftar dalam kepengurusan Ormawa/UKM.</p>
                        <p class="text-[11px] text-outline">Pengajuan mandiri mahasiswa tetap dapat dilakukan secara bebas biaya.</p>
                    </div>
                @else
                    <div class="flex flex-col gap-2">
                        @foreach($memberships as $member)
                            <div class="p-3 rounded-xl bg-surface-container-low border border-outline-variant/40 flex items-center justify-between gap-2">
                                <div class="flex flex-col min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="text-xs font-bold text-on-surface truncate">{{ $member->organization?->name }}</span>
                                        @if(in_array(strtolower($member->position ?? ''), ['ketua', 'penanggung jawab', 'pj'], true))
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                                                Ketua / Penanggung Jawab Ormawa
                                            </span>
                                        @endif
                                    </div>
                                    <span class="text-[11px] text-secondary font-medium mt-0.5">Jabatan: {{ ucfirst($member->position ?? 'Anggota') }}</span>
                                </div>
                                <span class="material-symbols-outlined text-[18px] text-emerald-600 flex-shrink-0" title="Keanggotaan Aktif">check_circle</span>
                            </div>
                        @endforeach
                    </div>

                    <!-- Akses Draf Mandat Organisasi -->
                    <div class="pt-3 border-t border-outline-variant/40 flex items-center justify-between text-xs">
                        <span class="text-on-surface-variant">Draf tersimpan: <strong>{{ $draftsCount ?? 0 }}</strong></span>
                        <a href="{{ route('student.organization-drafts.index') }}" class="font-semibold text-secondary hover:underline flex items-center gap-1">
                            <span>Buka Draf Mandat</span>
                            <span class="material-symbols-outlined text-[14px]">arrow_forward</span>
                        </a>
                    </div>
                @endif
            </div>

            <!-- Card Fasilitas Populer (Maksimal 3) -->
            <div class="bg-surface-container-lowest border border-outline-variant/40 rounded-2xl p-5 shadow-sm flex flex-col gap-3">
                <div class="flex items-center justify-between border-b border-surface-container-high/60 pb-3">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-[20px] text-secondary">apartment</span>
                        <h2 class="text-base font-bold text-on-surface">Fasilitas Kampus</h2>
                    </div>
                    <a href="{{ route('fasilitas.index') }}" class="text-xs font-semibold text-secondary hover:underline flex items-center gap-1">
                        <span>Katalog</span>
                        <span class="material-symbols-outlined text-[14px]">arrow_forward</span>
                    </a>
                </div>

                <div class="flex flex-col gap-2">
                    @forelse($catalogShortcuts as $facility)
                        @php($img = $facility->primaryImageUrl())
                        <a href="{{ route('fasilitas.show', $facility->code) }}" class="p-2.5 rounded-xl bg-surface-container-low hover:bg-surface-container transition-all flex items-center justify-between group">
                            <div class="flex items-center gap-3 min-w-0">
                                @if($img)
                                    <img src="{{ $img }}" alt="{{ $facility->name }}" class="w-10 h-10 rounded-lg object-cover flex-shrink-0" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                    <div class="w-10 h-10 rounded-lg bg-surface-container-high text-secondary items-center justify-center flex-shrink-0" style="display: none;">
                                        <span class="material-symbols-outlined text-[20px]">apartment</span>
                                    </div>
                                @else
                                    <div class="w-10 h-10 rounded-lg bg-surface-container-high text-secondary flex items-center justify-center flex-shrink-0">
                                        <span class="material-symbols-outlined text-[20px]">apartment</span>
                                    </div>
                                @endif
                                <div class="flex flex-col min-w-0">
                                    <span class="text-xs font-bold text-on-surface group-hover:text-secondary transition-colors truncate">{{ $facility->name }}</span>
                                    <span class="text-[11px] text-on-surface-variant truncate">{{ $facility->location ?: 'Politeknik Negeri Malang' }} · Kapasitas {{ number_format($facility->capacity, 0, ',', '.') }}</span>
                                </div>
                            </div>
                            <span class="material-symbols-outlined text-[16px] text-outline group-hover:text-secondary flex-shrink-0 ml-2">arrow_forward</span>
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
