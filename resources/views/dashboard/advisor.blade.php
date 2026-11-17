@extends('layouts.dashboard')
@section('title', 'Dashboard Dosen Pembina - SIFORA Polinema')
@section('breadcrumb', 'Portal Dosen Pembina')
@section('content')
<div class="space-y-6">
    <x-admin.page-header eyebrow="Dosen Pembina Ormawa · {{ $user->login_id }}" title="Antrean Otorisasi Organisasi Binaan" description="Tinjau kegiatan dan permohonan fasilitas dari organisasi yang berada di bawah pembinaan Anda.">
        <x-slot:actions><a href="{{ route('fasilitas.index') }}" class="inline-flex items-center gap-2 rounded-xl border border-outline-variant bg-surface-container-lowest px-4 py-2 text-sm font-semibold shadow-sm"><span class="material-symbols-outlined text-lg">apartment</span>Katalog Fasilitas</a></x-slot:actions>
    </x-admin.page-header>
    @if($canApproveOrganization)<a href="{{ route('organization.approvals.index') }}" class="inline-flex rounded-xl border border-secondary/40 bg-surface-container-lowest px-4 py-2.5 text-sm font-semibold text-secondary">Antrean persetujuan organisasi binaan</a>@endif
    @if($dbError)<p class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800" role="alert">Data belum dapat dimuat. Coba muat ulang halaman.</p>@endif
    <div class="grid gap-4 sm:grid-cols-3">
        <x-admin.stat-card label="Menunggu Otorisasi" :value="$pendingReviewsCount" icon="pending_actions" tone="warning" hint="Tahap dosen aktif" />
        <x-admin.stat-card label="Kegiatan Disetujui" :value="$approvedBookingsCount" icon="verified" tone="success" hint="Organisasi binaan" />
        <x-admin.stat-card label="Organisasi Binaan" :value="$advisedOrganizations->count()" icon="groups" hint="Ormawa / UKM" />
    </div>
    <div class="grid gap-5 lg:grid-cols-3">
        <div class="lg:col-span-2"><x-admin.panel title="Antrean Pengajuan Ormawa Binaan" description="Permohonan internal yang sedang menunggu otorisasi Anda.">
            @if($pendingBookings->isEmpty())
                <x-admin.empty-state class="m-5" icon="task_alt" title="Tidak ada antrean menunggu" description="Permohonan baru dari organisasi binaan akan muncul saat giliran Anda aktif." />
            @else
                <div class="overflow-x-auto"><table class="w-full min-w-[680px] text-left text-sm">
                    <thead class="bg-surface-container-low text-xs uppercase text-on-surface-variant"><tr><th class="p-4">Organisasi / Kode</th><th class="p-4">Kegiatan / Fasilitas</th><th class="p-4">Jadwal</th><th class="p-4">Status</th><th class="p-4">Aksi</th></tr></thead>
                    <tbody class="divide-y divide-outline-variant/40">
                        @foreach($pendingBookings as $booking)
                            @php($review = $booking->approvals->first(fn ($item) => $item->role_name === 'advisor' && $item->status === 'pending' && $item->assigned_at))
                            <tr><td class="p-4"><strong>{{ $booking->organization?->name ?? $booking->partnerOrganization?->name }}</strong><p class="font-mono text-xs text-secondary">{{ $booking->booking_code }}</p></td><td class="p-4">{{ $booking->event_name }}<p class="text-xs text-on-surface-variant">{{ $booking->facility?->name }}</p></td><td class="p-4 whitespace-nowrap">{{ $booking->start_at?->format('d M Y H:i') }}</td><td class="p-4"><x-admin.status-badge :status="$booking->status" /></td><td class="p-4">@if($review)<a href="{{ route('approval.review', $review) }}" class="font-bold text-secondary hover:underline">Tinjau berkas</a>@endif</td></tr>
                        @endforeach
                    </tbody>
                </table></div>
            @endif
        </x-admin.panel></div>
        <x-admin.panel title="Daftar Ormawa Binaan">
            @if($advisedOrganizations->isEmpty())
                <x-admin.empty-state class="m-5" icon="group_off" title="Belum ada organisasi binaan" description="Organisasi akan tampil setelah dosen pembina ditetapkan." />
            @else
                <div class="space-y-3 p-5">@foreach($advisedOrganizations as $org)<div class="rounded-xl border border-outline-variant/40 bg-surface-container-low p-4"><strong class="text-sm">{{ $org->name }}</strong><p class="mt-1 text-xs text-on-surface-variant">{{ $org->abbreviation }} · {{ $org->members_count ?? 0 }} anggota</p></div>@endforeach</div>
            @endif
        </x-admin.panel>
    </div>
    <x-admin.panel title="Pengajuan Terbaru Organisasi Binaan">
        @if($recentBookings->isEmpty())
            <x-admin.empty-state class="m-5" icon="history" title="Belum ada pengajuan" description="Riwayat pengajuan organisasi binaan akan muncul di sini." />
        @else
            <div class="divide-y divide-outline-variant/40">@foreach($recentBookings as $booking)<div class="flex flex-wrap items-center justify-between gap-3 p-4"><div><strong class="text-sm">{{ $booking->event_name }}</strong><p class="text-xs text-on-surface-variant">{{ $booking->organization?->name }} · {{ $booking->facility?->name }} · {{ $booking->start_at?->format('d M Y H:i') }}</p></div><x-admin.status-badge :status="$booking->status" /></div>@endforeach</div>
        @endif
    </x-admin.panel>
    <x-admin.panel title="Riwayat Keputusan Anda">
        @if($recentDecisions->isEmpty())
            <x-admin.empty-state class="m-5" icon="history" title="Belum ada keputusan" description="Otorisasi yang Anda putuskan akan tampil di sini." />
        @else
            <div class="divide-y divide-outline-variant/40">@foreach($recentDecisions as $decision)<div class="flex flex-wrap items-center justify-between gap-3 p-4"><div><a href="{{ route('approval.review', $decision) }}" class="font-semibold text-secondary hover:underline">{{ $decision->booking?->booking_code }}</a><p class="text-sm">{{ $decision->booking?->event_name }} · {{ $decision->booking?->organization?->name }}</p><p class="text-xs text-on-surface-variant">{{ $decision->decided_at?->format('d M Y H:i') }} @if($decision->note) · {{ $decision->note }} @endif</p></div><x-admin.status-badge :status="$decision->status" /></div>@endforeach</div>
        @endif
    </x-admin.panel>
</div>
@endsection
