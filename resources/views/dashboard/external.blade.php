@extends('layouts.dashboard')

@section('title', 'Portal Mitra Eksternal - SIFORA Polinema')
@section('breadcrumb', 'Portal Mitra Eksternal')

@section('content')
<div class="flex flex-col gap-6">

    <!-- Header Section -->
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 pb-4 border-b border-surface-container-high/60">
        <div class="flex flex-col gap-1.5">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-tertiary-fixed text-on-tertiary-fixed text-xs font-semibold">
                    <span class="material-symbols-outlined text-[14px]">handshake</span>
                    <span>Mitra Eksternal Resmi</span>
                </span>
                @if($profile?->institution_name)
                    <span class="text-xs text-on-surface-variant">• Instansi: <strong class="text-on-surface">{{ $profile->institution_name }}</strong></span>
                @endif
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-on-surface">Portal Sewa &amp; Kerjasama Sarana Polinema</h1>
            <p class="text-xs sm:text-sm text-on-surface-variant leading-relaxed">
                Kelola permohonan sewa sarana prasarana kampus (PNBP), pantau status pembayaran, dan unduh surat izin penggunaan resmi.
            </p>
        </div>

        <div class="flex items-center gap-2.5 flex-shrink-0">
            <a href="{{ route('fasilitas.index') }}" class="inline-flex items-center gap-1.5 h-10 px-4 rounded-xl bg-secondary text-on-secondary text-xs font-semibold hover:bg-secondary-container transition-all shadow-sm">
                <span class="material-symbols-outlined text-[18px]">search</span>
                <span>Katalog Sarana Sewa</span>
            </a>
            <a href="{{ route('peminjaman.create') }}" class="inline-flex items-center gap-1.5 h-10 px-4 rounded-xl border border-outline-variant/60 bg-surface-container-lowest text-on-surface text-xs font-semibold hover:bg-surface-container transition-all shadow-sm">
                <span class="material-symbols-outlined text-[18px]">add_circle</span>
                <span>Ajukan Sewa</span>
            </a>
        </div>
    </div>

    @if($dbError)
        <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-800 text-xs flex items-center gap-3">
            <span class="material-symbols-outlined text-[20px] text-amber-600">cloud_off</span>
            <span>Koneksi ke data portal mitra sedang lambat.</span>
        </div>
    @endif

    <!-- 4 Real KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- KPI 1: Pengajuan Aktif -->
        <div class="p-5 rounded-2xl bg-surface-container-lowest border border-outline-variant/40 shadow-sm flex flex-col justify-between gap-3">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Sewa Berjalan</span>
                <span class="w-8 h-8 rounded-xl bg-secondary-fixed/50 flex items-center justify-center text-secondary">
                    <span class="material-symbols-outlined text-[18px]">pending_actions</span>
                </span>
            </div>
            <div class="flex items-baseline justify-between">
                <div class="text-3xl font-extrabold tracking-tight text-on-surface leading-none">{{ $activeBookingsCount }}</div>
                <span class="text-[11px] font-medium text-secondary bg-surface-container px-2 py-0.5 rounded-lg">Proses</span>
            </div>
        </div>

        <!-- KPI 2: Menunggu Pembayaran -->
        <div class="p-5 rounded-2xl bg-surface-container-lowest border border-outline-variant/40 shadow-sm flex flex-col justify-between gap-3">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Menunggu Pembayaran</span>
                <span class="w-8 h-8 rounded-xl bg-amber-500/10 flex items-center justify-center text-amber-600">
                    <span class="material-symbols-outlined text-[18px]">payments</span>
                </span>
            </div>
            <div class="flex items-baseline justify-between">
                <div class="text-3xl font-extrabold tracking-tight text-amber-600 leading-none">{{ $awaitingPaymentCount }}</div>
                <span class="text-[11px] text-amber-700 bg-amber-50 px-2 py-0.5 rounded-lg font-medium">Tagihan PNBP</span>
            </div>
        </div>

        <!-- KPI 3: Izin Terbit -->
        <div class="p-5 rounded-2xl bg-surface-container-lowest border border-outline-variant/40 shadow-sm flex flex-col justify-between gap-3">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Izin Resmi Terbit</span>
                <span class="w-8 h-8 rounded-xl bg-emerald-500/10 flex items-center justify-center text-emerald-600">
                    <span class="material-symbols-outlined text-[18px]">verified</span>
                </span>
            </div>
            <div class="flex items-baseline justify-between">
                <div class="text-3xl font-extrabold tracking-tight text-emerald-600 leading-none">{{ $approvedCount }}</div>
                <span class="text-[11px] text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-lg font-medium">Siap Digunakan</span>
            </div>
        </div>

        <!-- KPI 4: Total Pengajuan Sewa -->
        <div class="p-5 rounded-2xl bg-surface-container-lowest border border-outline-variant/40 shadow-sm flex flex-col justify-between gap-3">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Total Riwayat</span>
                <span class="w-8 h-8 rounded-xl bg-surface-container-high flex items-center justify-center text-on-surface">
                    <span class="material-symbols-outlined text-[18px]">history</span>
                </span>
            </div>
            <div class="flex items-baseline justify-between">
                <div class="text-3xl font-extrabold tracking-tight text-on-surface leading-none">{{ $totalBookings }}</div>
                <span class="text-[11px] text-on-surface-variant bg-surface-container px-2 py-0.5 rounded-lg font-medium">Semua Waktu</span>
            </div>
        </div>
    </div>

    <!-- Main Grid: My Bookings & Profile Summary -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Column 1 & 2: My Bookings Table -->
        <div class="lg:col-span-2 bg-surface-container-lowest border border-outline-variant/40 rounded-2xl p-5 shadow-sm flex flex-col gap-4">
            <div class="flex items-center justify-between border-b border-surface-container-high/60 pb-3">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-[20px] text-secondary">receipt_long</span>
                    <h2 class="text-base font-bold text-on-surface">Permohonan Sewa Sarpras Saya</h2>
                </div>
                <a href="{{ route('mitra.track') }}" class="text-xs font-semibold text-secondary hover:underline">Lacak Status Detail</a>
            </div>

            @if($myBookings->isEmpty())
                <div class="py-12 px-4 flex flex-col items-center justify-center text-center gap-3">
                    <div class="w-12 h-12 rounded-2xl bg-surface-container text-on-surface-variant flex items-center justify-center">
                        <span class="material-symbols-outlined text-[28px]">domain_disabled</span>
                    </div>
                    <div class="flex flex-col gap-1 max-w-sm">
                        <h3 class="text-sm font-bold text-on-surface">Belum Ada Permohonan Sewa</h3>
                        <p class="text-xs text-on-surface-variant">Jelajahi aula, gedung olahraga, laboratorium, dan fasilitas komersial Polinema yang tersedia untuk umum.</p>
                    </div>
                    <a href="{{ route('fasilitas.index') }}" class="mt-2 inline-flex items-center gap-2 h-9 px-4 rounded-xl bg-secondary text-on-secondary text-xs font-semibold shadow hover:bg-secondary-container transition-all">
                        <span class="material-symbols-outlined text-[16px]">apartment</span>
                        <span>Lihat Fasilitas yang Tersedia</span>
                    </a>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="border-b border-surface-container-high/60 text-on-surface-variant font-semibold">
                                <th class="py-2.5 px-3">Kode Sewa</th>
                                <th class="py-2.5 px-3">Fasilitas</th>
                                <th class="py-2.5 px-3">Nama Acara</th>
                                <th class="py-2.5 px-3">Waktu Pelaksanaan</th>
                                <th class="py-2.5 px-3">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-surface-container-high/40">
                            @foreach($myBookings as $booking)
                                <tr class="hover:bg-surface-container-low/50 transition-colors">
                                    <td class="py-3 px-3 font-mono font-semibold text-secondary">{{ $booking->booking_code }}</td>
                                    <td class="py-3 px-3">
                                        <div class="font-bold text-on-surface">{{ $booking->facility?->name }}</div>
                                        <div class="text-[11px] text-on-surface-variant">{{ $booking->facility?->location }}</div>
                                    </td>
                                    <td class="py-3 px-3 font-medium text-on-surface">{{ $booking->event_name }}</td>
                                    <td class="py-3 px-3 text-[11px] text-on-surface-variant">
                                        {{ $booking->start_at?->translatedFormat('d M Y, H:i') }}
                                    </td>
                                    <td class="py-3 px-3">
                                        @php
                                            $badgeClass = match($booking->status) {
                                                'approved' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                                'awaiting_payment' => 'bg-amber-50 text-amber-700 border-amber-200',
                                                'rejected' => 'bg-rose-50 text-rose-700 border-rose-200',
                                                default => 'bg-blue-50 text-blue-700 border-blue-200'
                                            };
                                        @endphp
                                        <span class="inline-block px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider border {{ $badgeClass }}">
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

        <!-- Column 3: Mitra Legal Profile & Catalog Shortcuts -->
        <div class="flex flex-col gap-6">

            <!-- Profile Info Card -->
            <div class="bg-surface-container-lowest border border-outline-variant/40 rounded-2xl p-5 shadow-sm flex flex-col gap-3">
                <div class="flex items-center gap-2 border-b border-surface-container-high/60 pb-3">
                    <span class="material-symbols-outlined text-[20px] text-secondary">badge</span>
                    <h2 class="text-base font-bold text-on-surface">Data Identitas Mitra</h2>
                </div>

                <div class="flex flex-col gap-2.5 text-xs">
                    <div class="flex items-center justify-between py-1 border-b border-surface-container-high/30">
                        <span class="text-on-surface-variant">Nama PIC:</span>
                        <span class="font-semibold text-on-surface">{{ $user->name }}</span>
                    </div>
                    <div class="flex items-center justify-between py-1 border-b border-surface-container-high/30">
                        <span class="text-on-surface-variant">Email Terverifikasi:</span>
                        <span class="font-semibold text-on-surface truncate">{{ $user->email }}</span>
                    </div>
                    <div class="flex items-center justify-between py-1 border-b border-surface-container-high/30">
                        <span class="text-on-surface-variant">Jenis Identitas:</span>
                        <span class="font-semibold text-on-surface uppercase">{{ $profile?->identity_type ?? 'KTP' }}</span>
                    </div>
                    <div class="flex items-center justify-between py-1 border-b border-surface-container-high/30">
                        <span class="text-on-surface-variant">Nomor Identitas:</span>
                        <span class="font-mono text-on-surface">{{ $profile?->identity_number ?? '-' }}</span>
                    </div>
                    @if($profile?->institution_name)
                        <div class="flex items-center justify-between py-1 border-b border-surface-container-high/30">
                            <span class="text-on-surface-variant">Instansi / Perusahaan:</span>
                            <span class="font-semibold text-on-surface">{{ $profile->institution_name }}</span>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Public Facility Shortcuts -->
            <div class="bg-surface-container-lowest border border-outline-variant/40 rounded-2xl p-5 shadow-sm flex flex-col gap-3">
                <div class="flex items-center justify-between border-b border-surface-container-high/60 pb-3">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-[20px] text-secondary">domain</span>
                        <h2 class="text-base font-bold text-on-surface">Fasilitas Eksternal</h2>
                    </div>
                    <a href="{{ route('fasilitas.index') }}" class="text-xs font-semibold text-secondary hover:underline">Katalog</a>
                </div>

                <div class="flex flex-col gap-2">
                    @forelse($catalogShortcuts as $facility)
                        <a href="{{ route('fasilitas.show', $facility->code) }}" class="p-2.5 rounded-xl bg-surface-container-low/60 hover:bg-surface-container transition-all flex items-center justify-between group">
                            <div class="flex flex-col">
                                <span class="text-xs font-bold text-on-surface group-hover:text-secondary transition-colors">{{ $facility->name }}</span>
                                <span class="text-[11px] text-on-surface-variant">Tarif: Rp {{ number_format($facility->rental_price ?? 0, 0, ',', '.') }}</span>
                            </div>
                            <span class="material-symbols-outlined text-[16px] text-outline group-hover:text-secondary">arrow_forward</span>
                        </a>
                    @empty
                        <span class="text-xs text-on-surface-variant text-center py-4">Katalog sewa dapat dilihat pada menu Fasilitas.</span>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
