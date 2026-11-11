@extends('layouts.dashboard')

@section('title', 'Laporan & Verifikasi Maintenance - SIFORA')
@section('breadcrumb', 'Laporan & Verifikasi')

@section('content')
<x-admin.page-header
    eyebrow="Operasional & Maintenance"
    title="Laporan & Verifikasi Kesiapan Fasilitas"
    description="Setiap laporan petugas wajib diverifikasi oleh Admin BAU sebelum fasilitas dibuka kembali untuk peminjaman."
/>

@include('admin.maintenance.partials.alerts')

<div class="grid gap-3 sm:grid-cols-4">
    <x-admin.stat-card label="Menunggu Verifikasi" :value="$stats['pending_verification']" icon="pending_actions" tone="warning" />
    <x-admin.stat-card label="Perlu Perbaikan" :value="$stats['repair_required']" icon="build" tone="danger" />
    <x-admin.stat-card label="Safety Hold Aktif" :value="$stats['safety_hold']" icon="health_and_safety" tone="danger" />
    <x-admin.stat-card label="Terverifikasi Siap" :value="$stats['completed']" icon="verified" tone="success" />
</div>

<x-admin.filter-bar>
    <form method="GET" action="{{ route('admin.maintenance.reports') }}" class="contents">
        <label class="lg:col-span-5">
            <span class="sr-only">Cari laporan</span>
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari kode tugas..." class="h-11 w-full rounded-xl border-0 bg-surface-container px-3 text-sm ring-1 ring-inset ring-outline-variant">
        </label>
        <label class="lg:col-span-3">
            <span class="sr-only">Status</span>
            <select name="status" class="h-11 w-full rounded-xl border-0 bg-surface-container px-3 text-sm ring-1 ring-inset ring-outline-variant">
                <option value="">Semua Status</option>
                @foreach (['pending_verification' => 'Menunggu Verifikasi BAU', 'revision_required' => 'Perlu Revisi', 'repair_required' => 'Perlu Perbaikan', 'completed' => 'Selesai / Terverifikasi'] as $k => $v)
                    <option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>
                @endforeach
            </select>
        </label>
        <label class="lg:col-span-2">
            <span class="sr-only">Fasilitas</span>
            <select name="facility" class="h-11 w-full rounded-xl border-0 bg-surface-container px-3 text-sm ring-1 ring-inset ring-outline-variant">
                <option value="">Semua Fasilitas</option>
                @foreach ($facilities as $facility)
                    <option value="{{ $facility->id }}" @selected(request('facility') === $facility->id)>{{ $facility->name }}</option>
                @endforeach
            </select>
        </label>
        <button type="submit" class="lg:col-span-2 inline-flex h-11 items-center justify-center rounded-xl bg-secondary px-4 text-sm font-semibold text-on-secondary">Filter</button>
    </form>
</x-admin.filter-bar>

<x-admin.panel title="Antrean Laporan Maintenance" description="Pilih Detail untuk memeriksa checklist, temuan kerusakan, foto dokumentasi, dan memverifikasi kesiapan fasilitas.">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-outline-variant/40 bg-surface-container/50 text-xs uppercase text-on-surface-variant">
                <tr>
                    <th class="px-4 py-3">Kode &amp; Fasilitas</th>
                    <th class="px-4 py-3">Petugas Pengirim</th>
                    <th class="px-4 py-3">Hasil Pemeriksaan</th>
                    <th class="px-4 py-3">Status Verifikasi</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-outline-variant/40">
                @forelse ($tasks as $task)
                    @php($latest = $task->latestReport)
                    <tr class="hover:bg-surface-container/30">
                        <td class="px-4 py-3">
                            <p class="font-mono text-xs font-bold text-secondary">{{ $task->task_code }}</p>
                            <p class="font-semibold text-on-surface">{{ $task->facility?->name }}</p>
                            <p class="text-xs text-on-surface-variant">{{ $task->scheduled_start_at?->format('d M Y H:i') }}</p>
                        </td>
                        <td class="px-4 py-3 text-xs">
                            <p class="font-semibold">{{ $latest?->staff?->name ?? '-' }}</p>
                            <p class="text-on-surface-variant">{{ $latest?->submitted_at?->format('d M Y H:i') ?? 'Belum dikirim' }}</p>
                        </td>
                        <td class="px-4 py-3">
                            @if ($latest)
                                <x-admin.status-badge :status="$latest->inspection_result" />
                            @endif
                            @if ($task->safety_hold)
                                <span class="ml-1 inline-flex rounded-full bg-red-100 px-2 py-0.5 text-xs font-bold text-red-800">Safety Hold</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <x-admin.status-badge :status="$task->status" />
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.maintenance.reports.show', $task) }}" class="inline-flex rounded-lg bg-secondary px-3 py-1.5 text-xs font-semibold text-on-secondary">Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="p-6">
                            <x-admin.empty-state icon="fact_check" title="Belum ada laporan maintenance" description="Laporan yang dikirim oleh petugas tanpa login akan masuk ke daftar ini." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($tasks->hasPages())
        <div class="border-t border-outline-variant/40 px-4 py-3">{{ $tasks->links() }}</div>
    @endif
</x-admin.panel>
@endsection

