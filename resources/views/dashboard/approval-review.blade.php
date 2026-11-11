@extends('layouts.dashboard')

@section('title', 'Tinjau '.$booking->booking_code.' - SIFORA')
@section('breadcrumb', 'Tinjau Pengajuan')

@section('content')
<x-admin.page-header :title="$booking->event_name" :eyebrow="$booking->booking_code" description="Periksa permohonan dan berkas sebelum memberikan keputusan." />
@error('schedule')<div class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">{{ $message }}</div>@enderror
@if($conflicts && array_sum($conflicts) > 0)<div class="mb-5 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900" role="alert"><strong>Konflik jadwal:</strong> {{ $conflicts['pending'] }} pengajuan lain, {{ $conflicts['held'] }} hold pembayaran, {{ $conflicts['booked'] }} booking disetujui, {{ $conflicts['blocked'] }} blok fasilitas. Pemeriksaan ulang dilakukan saat keputusan disimpan.</div>@endif

<div class="grid gap-5 lg:grid-cols-3">
    <div class="space-y-5 lg:col-span-2">
        <x-admin.panel title="Ringkasan Permohonan">
            <dl class="grid gap-4 p-5 sm:grid-cols-2">
                <div><dt class="text-xs font-bold text-outline">Pemohon</dt><dd class="mt-1 font-semibold">{{ $booking->guestApplicant?->name ?? $booking->user?->name }}</dd></div>
                @if($booking->guestApplicant)<div><dt class="text-xs font-bold text-outline">Instansi</dt><dd class="mt-1 font-semibold">{{ $booking->guestApplicant->institution_name }}</dd></div><div><dt class="text-xs font-bold text-outline">Kontak PIC</dt><dd class="mt-1 font-semibold">{{ $booking->guestApplicant->email }} · {{ $booking->guestApplicant->phone }}</dd></div>@endif
                <div><dt class="text-xs font-bold text-outline">Fasilitas</dt><dd class="mt-1 font-semibold">{{ $booking->facility?->name }}</dd></div>
                <div><dt class="text-xs font-bold text-outline">Mulai</dt><dd class="mt-1 font-semibold">{{ $booking->start_at?->format('d M Y H:i') }}</dd></div>
                <div><dt class="text-xs font-bold text-outline">Selesai</dt><dd class="mt-1 font-semibold">{{ $booking->end_at?->format('d M Y H:i') }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-xs font-bold text-outline">Tujuan</dt><dd class="mt-1">{{ $booking->purpose }}</dd></div>
                @if($booking->partnerOrganization)<div class="sm:col-span-2"><dt class="text-xs font-bold text-outline">Pendamping kampus</dt><dd class="mt-1">{{ $booking->partnerOrganization->name }}</dd></div>@endif
            </dl>
        </x-admin.panel>
        <x-admin.panel title="Berkas untuk peninjau" description="PDF permohonan dan lampiran hanya dapat diunduh oleh pemohon serta peninjau yang berwenang.">
            <div class="divide-y divide-outline-variant/40">
                @forelse($booking->documents as $document)
                    <div class="flex items-center justify-between gap-3 px-5 py-4"><span class="min-w-0 truncate text-sm font-semibold">{{ $document->original_name }}</span><a class="rounded-xl bg-secondary-fixed px-3 py-2 text-xs font-bold text-on-secondary-fixed" href="{{ route('booking.documents.download', $document) }}">Unduh</a></div>
                @empty
                    <p class="p-5 text-sm text-on-surface-variant">Belum ada dokumen.</p>
                @endforelse
            </div>
        </x-admin.panel>
    </div>
    <div class="space-y-5">
        <x-admin.panel title="Tahap Persetujuan">
            <div class="space-y-3 p-5">
                @foreach($booking->approvals as $item)
                    <div class="flex items-center justify-between gap-2 text-sm"><span>{{ $item->step_order }}. {{ $item->step_name }}</span><x-admin.status-badge :status="$item->status" /></div>
                @endforeach
            </div>
        </x-admin.panel>
        @if($approval->status === 'pending' && $approval->assigned_at)
            <x-admin.panel title="Keputusan Anda">
                <form method="POST" action="{{ url('/approvals/'.$approval->id.'/process') }}" class="space-y-4 p-5">
                    @csrf
                    <label class="block text-sm font-semibold">Keputusan
                        <select name="status" required class="mt-2 w-full rounded-xl border border-outline-variant bg-surface-container p-3 text-sm">
                            <option value="approved">{{ $booking->guestApplicant ? ((float)$booking->price_amount > 0 ? 'Setujui untuk pembayaran' : 'Setujui pengajuan') : 'Setujui' }}</option>@unless($booking->guestApplicant)<option value="revision">Minta revisi</option>@endunless<option value="rejected">Tolak pengajuan</option>
                        </select>
                    </label>
                    <label class="block text-sm font-semibold">Catatan (wajib untuk revisi/penolakan)
                        <textarea name="notes" rows="4" class="mt-2 w-full rounded-xl border border-outline-variant bg-surface-container p-3 text-sm">{{ old('notes') }}</textarea>
                    </label>
                    @error('notes')<p class="text-xs text-red-700">{{ $message }}</p>@enderror
                    <button type="submit" class="w-full rounded-xl bg-secondary px-4 py-3 text-sm font-bold text-on-secondary">Simpan keputusan</button>
                </form>
            </x-admin.panel>
        @else
            <x-admin.empty-state title="Tahap belum aktif atau sudah diputuskan" description="Keputusan hanya tersedia saat giliran persetujuan Anda aktif." />
        @endif
    </div>
</div>
@endsection
