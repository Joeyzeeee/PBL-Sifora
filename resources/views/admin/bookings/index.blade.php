@extends('layouts.dashboard')

@section('title', $meta['title'].' - SIFORA Polinema')
@section('breadcrumb', $meta['title'])

@section('content')
<x-admin.page-header
    eyebrow="Pengajuan Peminjaman"
    :title="$meta['title']"
    :description="$meta['description']"
>
    <x-slot:actions>
        <a href="{{ route('peminjaman.create') }}" class="inline-flex h-10 items-center gap-2 rounded-xl bg-secondary px-4 text-sm font-semibold text-on-secondary shadow-sm hover:opacity-90">
            <span class="material-symbols-outlined text-lg">add</span>
            Input Pengajuan
        </a>
    </x-slot:actions>
</x-admin.page-header>

<div class="grid gap-3 sm:grid-cols-3">
    <x-admin.stat-card label="Total Pengajuan" :value="$stats['total']" icon="description" />
    <x-admin.stat-card label="Perlu Perhatian" :value="$stats['needs_attention']" icon="pending_actions" tone="warning" />
    <x-admin.stat-card label="Disetujui" :value="$stats['approved']" icon="verified" tone="success" />
</div>

<x-admin.filter-bar>
    <form method="GET" action="{{ url()->current() }}" class="contents">
        @if($invoiceMode)<input type="hidden" name="invoice" value="1">@endif
        <label class="relative lg:col-span-5">
            <span class="sr-only">Cari pengajuan</span>
            <span class="material-symbols-outlined pointer-events-none absolute left-3 top-2.5 text-xl text-outline">search</span>
            <input name="q" value="{{ request('q') }}" class="h-11 w-full rounded-xl border-0 bg-surface-container pl-10 pr-3 text-sm text-on-surface ring-1 ring-inset ring-outline-variant focus:ring-2 focus:ring-secondary" placeholder="Cari nomor, kegiatan, pemohon, atau organisasi">
        </label>
        <label class="lg:col-span-3">
            <span class="sr-only">Status</span>
            <select name="status" class="h-11 w-full rounded-xl border-0 bg-surface-container px-3 text-sm ring-1 ring-inset ring-outline-variant focus:ring-2 focus:ring-secondary">
                <option value="">Semua status</option>
                @foreach(['submitted' => 'Menunggu Review', 'under_review' => 'Sedang Direview', 'revision_required' => 'Perlu Revisi', 'awaiting_payment' => 'Menunggu Pembayaran', 'payment_expired' => 'Dibatalkan: pembayaran kedaluwarsa', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan', 'completed' => 'Selesai'] as $value => $label)
                    <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label class="lg:col-span-3">
            <span class="sr-only">Fasilitas</span>
            <select name="facility" class="h-11 w-full rounded-xl border-0 bg-surface-container px-3 text-sm ring-1 ring-inset ring-outline-variant focus:ring-2 focus:ring-secondary">
                <option value="">Semua fasilitas</option>
                @foreach($facilities as $facility)
                    <option value="{{ $facility->id }}" @selected(request('facility') === $facility->id)>{{ $facility->name }}</option>
                @endforeach
            </select>
        </label>
        <div class="flex gap-2 lg:col-span-1">
            <button class="grid h-11 flex-1 place-items-center rounded-xl bg-secondary text-on-secondary" title="Terapkan filter">
                <span class="material-symbols-outlined">filter_alt</span>
            </button>
            @if(request()->hasAny(['q', 'status', 'facility']))
                <a href="{{ $invoiceMode ? route('admin.pengajuan', ['invoice' => 1]) : url()->current() }}" class="grid h-11 flex-1 place-items-center rounded-xl bg-surface-container text-on-surface-variant" title="Bersihkan filter">
                    <span class="material-symbols-outlined">restart_alt</span>
                </a>
            @endif
        </div>
    </form>
</x-admin.filter-bar>

@if($bookings->isEmpty())
    <x-admin.empty-state title="{{ $meta['empty'] }}" description="Coba ubah filter atau periksa kembali setelah ada pengajuan baru.">
        @if(request()->hasAny(['q', 'status', 'facility']))
            <x-slot:action><a class="font-semibold text-secondary" href="{{ url()->current() }}">Bersihkan semua filter</a></x-slot:action>
        @endif
    </x-admin.empty-state>
@else
    <x-admin.panel :title="$meta['title']" :description="$bookings->total().' pengajuan ditemukan'">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[900px] text-left text-sm">
                <thead class="bg-surface-container-low text-xs uppercase tracking-wide text-on-surface-variant">
                    <tr>
                        <th class="px-5 py-3 font-semibold">No. &amp; waktu masuk</th>
                        <th class="px-5 py-3 font-semibold">Pemohon</th>
                        <th class="px-5 py-3 font-semibold">Fasilitas &amp; jadwal</th>
                        <th class="px-5 py-3 font-semibold">Kegiatan</th>
                        <th class="px-5 py-3 font-semibold">Status</th>
                        <th class="px-5 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant/40">
                    @foreach($bookings as $booking)
                        <tr class="hover:bg-surface-container-low/60">
                            <td class="px-5 py-4">
                                <p class="font-bold text-secondary">{{ $booking->booking_code }}</p>
                                <p class="mt-1 text-xs text-outline">{{ optional($booking->submitted_at ?? $booking->created_at)->format('d M Y · H.i') }} WIB</p>
                            </td>
                            <td class="px-5 py-4">
                                <p class="font-semibold text-on-surface">{{ $booking->guestApplicant?->institution_name ?? $booking->organization?->name ?? $booking->user?->name ?? '—' }}</p>
                                <p class="mt-1 text-xs text-on-surface-variant">{{ $booking->guestApplicant?->name ?? $booking->user?->name ?? 'Pemohon tidak tersedia' }}</p>
                            </td>
                            <td class="px-5 py-4">
                                <p class="font-semibold text-on-surface">{{ $booking->facility?->name ?? '—' }}</p>
                                <p class="mt-1 text-xs text-on-surface-variant">{{ $booking->start_at?->format('d M Y · H.i') }}–{{ $booking->end_at?->format('H.i') }}</p>
                                @if($booking->schedule_conflicts && array_sum($booking->schedule_conflicts) > 0)
                                    <p class="mt-1 text-xs font-bold text-amber-700">⚠ {{ array_sum($booking->schedule_conflicts) }} konflik jadwal</p>
                                @endif
                            </td>
                            <td class="max-w-xs px-5 py-4">
                                <p class="truncate font-medium text-on-surface">{{ $booking->event_name }}</p>
                                <p class="mt-1 text-xs text-outline">{{ $booking->documents_count }} berkas · {{ $booking->approvals_count }} tahap</p>
                            </td>
                            <td class="px-5 py-4"><x-admin.status-badge :status="$booking->status" /></td>
                            <td class="px-5 py-4 text-right">
                                <a href="{{ route('admin.pengajuan.show', $booking) }}" class="inline-flex h-9 items-center gap-1 rounded-xl bg-secondary-fixed px-3 text-xs font-bold text-on-secondary-fixed hover:bg-secondary hover:text-on-secondary">
                                    Lihat detail <span class="material-symbols-outlined text-base">arrow_forward</span>
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="border-t border-outline-variant/40 px-5 py-4">{{ $bookings->links() }}</div>
    </x-admin.panel>
@endif
@endsection
