@extends('layouts.dashboard')

@section('title', 'Tinjau '.$booking->booking_code.' - SIFORA')
@section('breadcrumb', 'Tinjau Pengajuan')

@section('content')
<x-admin.page-header :title="$booking->event_name" :eyebrow="$booking->booking_code" description="Periksa permohonan dan berkas sebelum memberikan keputusan." />
@if(app(\App\Support\StagingDemoMode::class)->isDemoBooking($booking))<div class="mb-5 rounded-xl border border-red-300 bg-red-50 p-4 text-sm font-bold text-red-900" role="alert">{{ \App\Support\StagingDemoMode::LABEL }}</div>@endif
@error('schedule')<div class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">{{ $message }}</div>@enderror
@error('invoice')<div class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">{{ $message }}</div>@enderror
@if($legacyWorkflow)<div class="mb-5 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900" role="alert">Workflow organisasi lama belum lengkap. Keputusan dan penerbitan izin ditahan sampai BAU merekonsiliasi seluruh tahap wajib.</div>@endif
@if($unresolvedAuthority)<div class="mb-5 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900" role="alert"><strong>Memerlukan verifikasi kewenangan.</strong> Informasi historis yang tersedia belum cukup untuk menentukan peninjau yang berwenang. BAU dapat memeriksa bukti yang ada, tetapi tidak dapat mengambil keputusan untuk pejabat organisasi atau BEM.</div>
@elseif($officerMissing)<div class="mb-5 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900" role="status">Menunggu penetapan pejabat oleh admin untuk tahap {{ $approval->step_name }}.</div>@endif
@if($conflicts && array_sum($conflicts) > 0)<div class="mb-5 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900" role="alert"><strong>Konflik jadwal:</strong> {{ $conflicts['pending'] }} pengajuan lain, {{ $conflicts['held'] }} hold pembayaran, {{ $conflicts['booked'] }} booking disetujui, {{ $conflicts['blocked'] }} blok fasilitas. Pemeriksaan ulang dilakukan saat keputusan disimpan.</div>@endif

<div class="grid gap-5 lg:grid-cols-3">
    <div class="space-y-5 lg:col-span-2">
        <x-admin.panel title="Ringkasan Permohonan">
            <dl class="grid gap-4 p-5 sm:grid-cols-2">
                <div><dt class="text-xs font-bold text-outline">Pemohon</dt><dd class="mt-1 font-semibold">{{ $booking->guestApplicant?->name ?? $booking->user?->name }}</dd></div>
                @if($booking->guestApplicant)<div><dt class="text-xs font-bold text-outline">Instansi</dt><dd class="mt-1 font-semibold">{{ $booking->guestApplicant->institution_name }}</dd></div><div><dt class="text-xs font-bold text-outline">Kontak PIC</dt><dd class="mt-1 font-semibold">{{ $booking->guestApplicant->email }} · {{ $booking->guestApplicant->phone }}</dd></div>@endif
                <div><dt class="text-xs font-bold text-outline">Fasilitas</dt><dd class="mt-1 font-semibold">{{ $booking->facility?->name }}</dd></div>
                <div><dt class="text-xs font-bold text-outline">Estimasi tarif</dt><dd class="mt-1 font-semibold">Rp {{ number_format((float) $booking->price_amount, 0, ',', '.') }}</dd></div>
                <div><dt class="text-xs font-bold text-outline">Mulai</dt><dd class="mt-1 font-semibold">{{ $booking->start_at?->format('d M Y H:i') }}</dd></div>
                <div><dt class="text-xs font-bold text-outline">Selesai</dt><dd class="mt-1 font-semibold">{{ $booking->end_at?->format('d M Y H:i') }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-xs font-bold text-outline">Tujuan</dt><dd class="mt-1">{{ $booking->purpose }}</dd></div>
                @if($booking->partnerOrganization)<div class="sm:col-span-2"><dt class="text-xs font-bold text-outline">Pendamping kampus</dt><dd class="mt-1">{{ $booking->partnerOrganization->name }}</dd></div>@endif
            </dl>
        </x-admin.panel>
        <x-admin.panel title="Berkas untuk peninjau" description="PDF permohonan dan lampiran hanya dapat diunduh oleh pemohon serta peninjau yang berwenang.">
            <div class="divide-y divide-outline-variant/40">
                @forelse($booking->documents as $document)
                    <div class="flex items-center justify-between gap-3 px-5 py-4">
                        <span class="min-w-0 truncate text-sm font-semibold">{{ $document->original_name }}</span>
                        @if($document->document_type === 'surat_izin' && $organizationWorkflow && ($booking->status !== 'approved' || ! $organizationWorkflow->isComplete($booking)))
                            <span class="text-xs font-semibold text-amber-800">Izin ditahan</span>
                        @else
                            <div class="flex items-center gap-2 shrink-0">
                                <a target="_blank" class="rounded-xl border border-secondary px-3 py-1.5 text-xs font-bold text-secondary hover:bg-secondary-fixed" href="{{ route('booking.documents.download', ['document' => $document, 'preview' => 1]) }}">Pratinjau</a>
                                <a class="rounded-xl bg-secondary-fixed px-3 py-1.5 text-xs font-bold text-on-secondary-fixed hover:bg-secondary hover:text-on-secondary" href="{{ route('booking.documents.download', $document) }}">Unduh</a>
                            </div>
                        @endif
                    </div>
                @empty
                    <p class="p-5 text-sm text-on-surface-variant">Belum ada dokumen.</p>
                @endforelse
            </div>
        </x-admin.panel>
    </div>
    <div class="space-y-5">
        <x-admin.panel title="Tahap Persetujuan">
            <div class="space-y-3 p-5">
                @if($booking->applicant_type === 'organization')<p class="text-xs text-on-surface-variant">Versi aktif: {{ $booking->document_version }}. Keputusan versi sebelumnya tetap tercatat sebagai riwayat.</p>@endif
                @foreach($booking->approvals as $item)
                    <div class="rounded-xl border border-outline-variant/40 p-3 text-sm"><div class="flex items-center justify-between gap-2"><span>{{ $item->step_order }}. {{ $item->step_name }} @if($booking->applicant_type === 'organization')<small>· Versi {{ $item->document_version ?? 'lama' }}</small>@endif</span><x-admin.status-badge :status="$item->status" /></div>@if($item->note)<p class="mt-2 text-xs text-on-surface-variant">Catatan: {{ $item->note }}</p>@endif@if($item->decided_at)<p class="mt-1 text-xs text-outline">{{ $item->approver?->name }} · {{ $item->position_snapshot ?? $item->role_name }} · {{ $item->decided_at->format('d M Y H:i') }}</p>@endif</div>
                @endforeach
            </div>
        </x-admin.panel>
        <x-admin.panel title="Riwayat status"><ol class="space-y-3 p-5 text-xs text-on-surface-variant">@foreach($booking->statusHistories as $history)<li>{{ $history->created_at?->format('d M Y H:i') }} · {{ $history->note }}</li>@endforeach</ol></x-admin.panel>
        @if($canDecide)
            <x-admin.panel title="Keputusan Anda">
                <form method="POST" action="{{ url('/approvals/'.$approval->id.'/process') }}" class="space-y-4 p-5" data-confirm="Simpan keputusan persetujuan ini? Keputusan akan dicatat dalam riwayat audit." data-confirm-title="Konfirmasi Keputusan" data-confirm-variant="confirm" data-confirm-ok="Ya, Simpan Keputusan">
                    @csrf
                    @if($approval->role_name === 'bau')
                        <label class="block text-sm font-semibold">Catatan (wajib untuk revisi/penolakan)
                            <textarea name="notes" rows="4" class="mt-2 w-full rounded-xl border border-outline-variant bg-surface-container p-3 text-sm">{{ old('notes') }}</textarea>
                        </label>
                        @error('notes')<p class="text-xs text-red-700">{{ $message }}</p>@enderror
                        <div class="space-y-2.5 pt-1">
                            <div class="grid grid-cols-2 gap-2.5">
                                <button type="submit" name="status" value="rejected" class="w-full rounded-full border border-rose-300 bg-rose-100 px-4 py-2.5 text-sm font-bold text-rose-800 transition-colors hover:bg-rose-200">Tolak</button>
                                <button type="submit" name="status" value="revision" class="w-full rounded-full border border-amber-300 bg-amber-100 px-4 py-2.5 text-sm font-bold text-amber-900 transition-colors hover:bg-amber-200">Revisi</button>
                            </div>
                            <button type="submit" name="status" value="approved" class="flex w-full items-center justify-center gap-1.5 rounded-full bg-secondary px-4 py-3 text-sm font-bold text-on-secondary shadow-sm transition-colors hover:bg-secondary/90">
                                <span>{{ $booking->guestApplicant ? 'Lanjutkan ke Wadir' : 'Setujui' }}</span>
                                <span aria-hidden="true">→</span>
                            </button>
                        </div>
                    @else
                        <label class="block text-sm font-semibold">Keputusan
                            <select name="status" required class="mt-2 w-full rounded-xl border border-outline-variant bg-surface-container p-3 text-sm">
                                <option value="approved">{{ $booking->guestApplicant ? 'Setujui dan terbitkan tagihan' : 'Setujui' }}</option>@if(!$booking->guestApplicant)<option value="revision">Minta revisi</option>@endif<option value="rejected">Tolak pengajuan</option>
                            </select>
                        </label>
                        <label class="block text-sm font-semibold">Catatan (wajib untuk revisi/penolakan)
                            <textarea name="notes" rows="4" class="mt-2 w-full rounded-xl border border-outline-variant bg-surface-container p-3 text-sm">{{ old('notes') }}</textarea>
                        </label>
                        @error('notes')<p class="text-xs text-red-700">{{ $message }}</p>@enderror
                        <button type="submit" class="w-full rounded-xl bg-secondary px-4 py-3 text-sm font-bold text-on-secondary">Simpan keputusan</button>
                    @endif
                    @if($booking->applicant_type === 'organization')<p class="text-xs text-on-surface-variant">Keputusan dicatat sebagai otorisasi internal SIFORA; bukan tanda tangan elektronik tersertifikasi.</p>@endif
                </form>
            </x-admin.panel>
        @else
            <x-admin.empty-state title="Tahap belum aktif atau sudah diputuskan" description="Keputusan hanya tersedia saat giliran persetujuan Anda aktif." />
        @endif
    </div>
</div>
@endsection
