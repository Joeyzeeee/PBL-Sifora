@extends('layouts.dashboard')

@section('title', 'Verifikasi '.$task->task_code.' - SIFORA')
@section('breadcrumb', 'Verifikasi '.$task->task_code)

@section('content')
<x-admin.page-header
    eyebrow="Laporan & Verifikasi"
    :title="$task->task_code.' — '.($task->facility?->name ?? '-')"
    description="Tinjau hasil pemeriksaan, dokumentasi foto privat, dan temuan kerusakan sebelum membuka kembali fasilitas."
>
    <x-slot:actions>
        <a href="{{ route('admin.maintenance.tasks.show', $task) }}" class="inline-flex h-10 items-center rounded-xl border border-outline-variant bg-surface px-4 text-sm font-semibold text-on-surface">Detail Penugasan</a>
        <a href="{{ route('admin.maintenance.reports') }}" class="inline-flex h-10 items-center rounded-xl bg-surface-container px-4 text-sm font-semibold text-on-surface">Kembali</a>
    </x-slot:actions>
</x-admin.page-header>

@include('admin.maintenance.partials.alerts')

@php($latest = $task->reports->first())

<div class="grid gap-5 lg:grid-cols-3">
    <div class="space-y-5 lg:col-span-2">
        <x-admin.panel title="Status Kesiapan & Blokir Aktif" description="Fasilitas tetap terblokir sampai Admin BAU melakukan verifikasi selesai.">
            <dl class="grid gap-4 p-5 text-sm sm:grid-cols-3">
                <div><dt class="text-xs font-bold text-on-surface-variant">Status Tugas</dt><dd class="mt-1"><x-admin.status-badge :status="$task->status" /></dd></div>
                <div><dt class="text-xs font-bold text-on-surface-variant">Safety Hold</dt><dd class="mt-1 font-semibold">{{ $task->safety_hold ? 'Aktif (Wajib Kelayakan Teknis)' : 'Tidak' }}</dd></div>
                <div><dt class="text-xs font-bold text-on-surface-variant">Diverifikasi BAU</dt><dd class="mt-1">{{ $task->verifier?->name ? $task->verifier->name.' ('.$task->verified_at?->format('d M Y H:i').')' : 'Belum diverifikasi' }}</dd></div>
            </dl>
            @if ($task->blocks->isNotEmpty())
                <div class="border-t border-outline-variant/40 px-5 py-3 text-xs">
                    <p class="font-bold uppercase tracking-wider text-on-surface-variant">Blokir Terkait</p>
                    <ul class="mt-2 space-y-1.5">
                        @foreach ($task->blocks as $block)
                            <li class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-surface-container/60 px-3 py-2">
                                <span><strong>{{ strtoupper($block->block_type) }}</strong> · {{ $block->start_at?->format('d M Y H:i') }} – {{ $block->end_at?->format('d M Y H:i') }} WIB · {{ $block->reason }}</span>
                                <span class="rounded-full px-2 py-0.5 font-semibold {{ $block->is_active ? 'bg-rose-100 text-rose-800' : 'bg-slate-200 text-slate-700' }}">{{ $block->is_active ? 'Aktif' : 'Dilepas' }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </x-admin.panel>

        @forelse ($task->reports as $report)
            <x-admin.panel :title="'Laporan oleh '.($report->staff?->name ?? '-').' ('.$report->submitted_at?->format('d M Y H:i').' WIB)'" :description="'Hasil pemeriksaan: '.($inspectionResults[$report->inspection_result] ?? $report->inspection_result).' · Review: '.$report->review_status">
                <div class="space-y-4 p-5 text-sm">
                    @if ($report->summary_note)
                        <p class="rounded-xl bg-surface-container/70 p-3"><strong>Ringkasan:</strong> {{ $report->summary_note }}</p>
                    @endif

                    @if (is_array($report->checklist) && count($report->checklist) > 0)
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs">
                                <thead class="border-b border-outline-variant/40 text-on-surface-variant">
                                    <tr>
                                        <th class="py-2 pr-3">Item Pemeriksaan</th>
                                        <th class="py-2 pr-3">Kondisi</th>
                                        <th class="py-2">Catatan</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-outline-variant/40">
                                    @foreach ($report->checklist as $key => $entry)
                                        <tr>
                                            <td class="py-2 pr-3 font-semibold">{{ $key }}</td>
                                            <td class="py-2 pr-3"><x-admin.status-badge :status="$entry['status'] ?? '-'" /></td>
                                            <td class="py-2 text-on-surface-variant">{{ $entry['note'] ?? '-' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif

                    @if ($report->findings->isNotEmpty())
                        <div class="space-y-2">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-red-700">Riwayat &amp; Temuan Kerusakan</h3>
                            @foreach ($report->findings as $finding)
                                <div class="rounded-xl border border-red-200 bg-red-50/70 p-3 text-xs">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-bold text-red-900">{{ $finding->damage_type }}</span>
                                        <x-admin.status-badge :status="$finding->severity" />
                                        @if ($finding->is_safety_risk)
                                            <span class="rounded bg-red-700 px-1.5 py-0.5 font-bold text-white">Risiko Keselamatan</span>
                                        @endif
                                    </div>
                                    <p class="mt-1 text-red-950">{{ $finding->description }}</p>
                                    @if ($finding->location)<p class="mt-0.5 text-red-900">Lokasi: {{ $finding->location }}</p>@endif
                                    @if ($finding->follow_up_recommendation)<p class="mt-0.5 text-red-900">Rekomendasi: {{ $finding->follow_up_recommendation }}</p>@endif
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if ($report->photos->isNotEmpty())
                        <div>
                            <h3 class="text-xs font-bold uppercase tracking-wider text-on-surface-variant">Dokumentasi Foto Privat</h3>
                            <div class="mt-2 grid grid-cols-2 gap-3 sm:grid-cols-3">
                                @foreach ($report->photos as $photo)
                                    <a href="{{ route('maintenance.public.photo', $photo) }}" target="_blank" class="block overflow-hidden rounded-xl border border-outline-variant/40 bg-surface-container p-2 text-xs">
                                        <img src="{{ route('maintenance.public.photo', $photo) }}" alt="{{ $photo->original_name }}" class="h-28 w-full rounded-lg object-cover">
                                        <p class="mt-1 truncate">{{ $photo->original_name }}</p>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </x-admin.panel>
        @empty
            <x-admin.empty-state icon="hourglass_empty" title="Belum ada laporan dari petugas" description="Fasilitas tetap tidak dapat diverifikasi selesai hingga laporan pemeriksaan masuk." />
        @endforelse
    </div>

    <div class="space-y-5">
        @if ($task->isOpen())
            @if ($latest)
                <x-admin.panel title="Verifikasi & Buka Kembali Fasilitas" description="Menyatakan fasilitas layak dan otomatis melepas blokir maintenance terkait.">
                    <form method="POST" action="{{ route('admin.maintenance.reports.verify', $task) }}" class="space-y-3 p-5 text-sm">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold">Catatan Verifikasi BAU</label>
                            <textarea name="verification_note" rows="2" placeholder="Opsional" class="mt-1 w-full rounded-xl bg-surface-container p-2.5 ring-1 ring-outline-variant"></textarea>
                        </div>
                        <label class="flex items-start gap-2 text-xs">
                            <input type="checkbox" name="technical_clearance_confirmed" value="1" class="mt-0.5">
                            <span>Konfirmasi kelayakan teknis telah diperiksa (wajib dicentang bila terdapat temuan keselamatan atau status perbaikan).</span>
                        </label>
                        <button type="submit" class="h-10 w-full rounded-xl bg-emerald-700 font-semibold text-white hover:bg-emerald-800">Verifikasi &amp; Fasilitas Siap Digunakan</button>
                    </form>
                </x-admin.panel>
            @endif

            <x-admin.panel title="Minta Revisi Laporan" description="Kembalikan laporan ke petugas tanpa membuka blokir fasilitas.">
                <form method="POST" action="{{ route('admin.maintenance.reports.revision', $task) }}" class="space-y-3 p-5 text-sm">
                    @csrf
                    <textarea name="reason" rows="2" required placeholder="Alasan / bagian yang perlu dilengkapi petugas..." class="w-full rounded-xl bg-surface-container p-2.5 ring-1 ring-outline-variant"></textarea>
                    <button type="submit" class="h-10 w-full rounded-xl border border-amber-500 font-semibold text-amber-800 hover:bg-amber-50">Minta Revisi Laporan</button>
                </form>
            </x-admin.panel>

            <x-admin.panel title="Tandai Perlu Perbaikan" description="Blokir fasilitas untuk perbaikan dan tahan pembukaan hingga kelayakan teknis terverifikasi.">
                <form method="POST" action="{{ route('admin.maintenance.reports.repair', $task) }}" class="space-y-3 p-5 text-sm">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold">Blokir Perbaikan Hingga *</label>
                        <input type="datetime-local" name="block_until" required class="mt-1 h-10 w-full rounded-xl bg-surface-container px-3 ring-1 ring-outline-variant">
                    </div>
                    <div>
                        <label class="block text-xs font-bold">Catatan Perbaikan *</label>
                        <textarea name="reason" rows="2" required placeholder="Rincian kerusakan dan estimasi perbaikan..." class="mt-1 w-full rounded-xl bg-surface-container p-2.5 ring-1 ring-outline-variant"></textarea>
                    </div>
                    <label class="flex items-center gap-2 text-xs">
                        <input type="checkbox" name="safety_hold" value="1" checked>
                        Aktifkan Safety Hold (tahan hingga kelayakan teknis selesai)
                    </label>
                    <button type="submit" class="h-10 w-full rounded-xl bg-red-700 font-semibold text-white hover:bg-red-800">Tandai Perlu Perbaikan</button>
                </form>
            </x-admin.panel>

            <x-admin.panel title="Perpanjang Blokir Fasilitas" description="Tambah waktu penutupan operasional untuk tugas ini.">
                <form method="POST" action="{{ route('admin.maintenance.reports.extend_block', $task) }}" class="space-y-3 p-5 text-sm">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold">Jenis Blokir</label>
                        <select name="block_type" class="mt-1 h-10 w-full rounded-xl bg-surface-container px-3 ring-1 ring-outline-variant">
                            <option value="repair">Perbaikan</option>
                            <option value="cleaning">Pembersihan</option>
                            <option value="maintenance">Maintenance</option>
                            <option value="manual">Blokir Manual BAU</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold">Perpanjang Hingga *</label>
                        <input type="datetime-local" name="new_end_at" required class="mt-1 h-10 w-full rounded-xl bg-surface-container px-3 ring-1 ring-outline-variant">
                    </div>
                    <div>
                        <label class="block text-xs font-bold">Alasan *</label>
                        <input type="text" name="reason" required placeholder="Alasan perpanjangan blokir..." class="mt-1 h-10 w-full rounded-xl bg-surface-container px-3 ring-1 ring-outline-variant">
                    </div>
                    <button type="submit" class="h-10 w-full rounded-xl border border-outline-variant font-semibold text-on-surface hover:bg-surface-container">Perpanjang Blokir</button>
                </form>
            </x-admin.panel>
        @endif
    </div>
</div>
@endsection

