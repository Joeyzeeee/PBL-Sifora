@extends('layouts.dashboard')
@section('title', 'Dashboard Pimpinan - SIFORA Polinema')
@section('breadcrumb', 'Portal Pimpinan Kampus')
@section('content')
<div class="space-y-6">
    <x-admin.page-header eyebrow="Pimpinan Kampus · {{ $user->login_id }}" title="Persetujuan & Otorisasi Tahap Pimpinan" description="Tinjau berkas yang telah mencapai tahap persetujuan pimpinan. Keputusan dan riwayat di bawah ini mengikuti akun Anda.">
        <x-slot:actions><a href="{{ route('fasilitas.index') }}" class="inline-flex items-center gap-2 rounded-xl border border-outline-variant bg-surface-container-lowest px-4 py-2 text-sm font-semibold shadow-sm"><span class="material-symbols-outlined text-lg">apartment</span>Katalog Fasilitas</a></x-slot:actions>
    </x-admin.page-header>
    @if($canApproveWadirIII || $canApproveWadirII)<div class="flex flex-wrap gap-3">@if($canApproveWadirIII)<a href="{{ route('organization.approvals.index') }}" class="rounded-xl border border-secondary/40 bg-surface-container-lowest px-4 py-2.5 text-sm font-semibold text-secondary">Antrean Wadir III</a>@endif @if($canApproveWadirII)<a href="{{ route('organization.approvals.index') }}" class="rounded-xl border border-secondary/40 bg-surface-container-lowest px-4 py-2.5 text-sm font-semibold text-secondary">Antrean Wadir II</a>@endif</div>@endif
    @if($dbError)<p class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800" role="alert">Data belum dapat dimuat. Coba muat ulang halaman.</p>@endif
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-admin.stat-card label="Menunggu Persetujuan" :value="$pendingLeadershipCount" icon="pending_actions" tone="warning" hint="Tahap pimpinan aktif" />
        <x-admin.stat-card label="Disetujui Bulan Ini" :value="$decidedCount" icon="verified" tone="success" hint="Keputusan Anda" />
        <x-admin.stat-card label="Ditolak Bulan Ini" :value="$rejectedCount ?? 0" icon="cancel" tone="danger" hint="Keputusan Anda" />
        <x-admin.stat-card label="Total Booking Kampus" :value="$totalCampusBookings" icon="monitoring" hint="Seluruh kegiatan terdaftar" />
    </div>
    <x-admin.panel title="Antrean Persetujuan Pimpinan" description="Hanya tahap yang telah diaktifkan untuk pimpinan yang tampil.">
        @if($pendingApprovals->isEmpty())
            <x-admin.empty-state class="m-5" icon="task_alt" title="Tidak ada antrean menunggu" description="Berkas yang memerlukan keputusan pimpinan akan muncul di sini setelah tahap sebelumnya selesai." />
        @else
            <div class="overflow-x-auto"><table class="w-full min-w-[760px] text-left text-sm">
                <thead class="bg-surface-container-low text-xs uppercase text-on-surface-variant"><tr><th class="p-4">Kode</th><th class="p-4">Kegiatan / Pemohon</th><th class="p-4">Fasilitas</th><th class="p-4">Jadwal</th><th class="p-4">Status</th><th class="p-4">Aksi</th></tr></thead>
                <tbody class="divide-y divide-outline-variant/40">
                    @foreach($pendingApprovals as $approval)
                        @php($booking = $approval->booking)
                        <tr><td class="p-4 font-mono font-semibold text-secondary">{{ $booking->booking_code }}</td><td class="p-4"><strong>{{ $booking->event_name }}</strong><p class="text-xs text-on-surface-variant">{{ $booking->guestApplicant?->name ?? $booking->organization?->name ?? $booking->user?->name }}</p></td><td class="p-4">{{ $booking->facility?->name }}</td><td class="p-4 whitespace-nowrap">{{ $booking->start_at?->format('d M Y H:i') }}</td><td class="p-4"><x-admin.status-badge status="pending" /></td><td class="p-4"><a href="{{ route('approval.review', $approval) }}" class="font-bold text-secondary hover:underline">Tinjau berkas</a></td></tr>
                    @endforeach
                </tbody>
            </table></div>
        @endif
    </x-admin.panel>
    <x-admin.panel title="Pengesahan Tarif Harian Graha" description="Usulan BAU baru menjadi tarif resmi setelah disahkan pimpinan.">
        @if($pendingGrahaRates->isEmpty())
            <x-admin.empty-state class="m-5" icon="price_check" title="Tidak ada usulan tarif" description="Usulan tarif dari BAU akan tampil di sini." />
        @else
            <div class="divide-y divide-outline-variant/40">@foreach($pendingGrahaRates as $rate)<div class="flex flex-wrap items-center justify-between gap-3 p-4"><div><strong>{{ $rate->facility?->name }} · Rp {{ number_format((float)$rate->daily_amount, 0, ',', '.') }}/hari</strong><p class="text-xs text-on-surface-variant">Berlaku {{ $rate->effective_date->format('d M Y') }} · Diusulkan {{ $rate->proposer?->name }} · {{ $rate->note }}</p></div><div class="flex gap-2"><form method="POST" action="{{ route('leadership.graha.rates.decide', $rate) }}" onsubmit="return confirm('Sahkan tarif harian ini?')">@csrf<input type="hidden" name="decision" value="approved"><button class="rounded-xl bg-secondary px-3 py-2 text-xs font-bold text-on-secondary">Sahkan</button></form><form method="POST" action="{{ route('leadership.graha.rates.decide', $rate) }}" onsubmit="return confirm('Tolak usulan tarif ini?')">@csrf<input type="hidden" name="decision" value="rejected"><button class="rounded-xl border border-outline-variant px-3 py-2 text-xs font-bold">Tolak</button></form></div></div>@endforeach</div>
        @endif
    </x-admin.panel>
    <x-admin.panel title="Riwayat Keputusan Anda" description="Persetujuan dan penolakan yang Anda putuskan sendiri.">
        @if($recentDecisions->isEmpty())
            <x-admin.empty-state class="m-5" icon="history" title="Belum ada keputusan" description="Riwayat akan tampil setelah Anda memproses berkas." />
        @else
            <div class="divide-y divide-outline-variant/40">
                @foreach($recentDecisions as $decision)
                    <div class="flex flex-wrap items-center justify-between gap-3 p-4"><div><a href="{{ route('approval.review', $decision) }}" class="font-semibold text-secondary hover:underline">{{ $decision->booking?->booking_code }}</a><p class="text-sm">{{ $decision->booking?->event_name }} · {{ $decision->booking?->facility?->name }}</p><p class="text-xs text-on-surface-variant">{{ $decision->decided_at?->format('d M Y H:i') }} @if($decision->note) · {{ $decision->note }} @endif</p></div><x-admin.status-badge :status="$decision->status" /></div>
                @endforeach
            </div>
        @endif
    </x-admin.panel>
</div>
@endsection
