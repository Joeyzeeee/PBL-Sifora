@extends('layouts.dashboard')

@section('title', 'Penugasan Maintenance - SIFORA')
@section('breadcrumb', 'Penugasan Maintenance')

@section('content')
<x-admin.page-header
    eyebrow="Operasional & Maintenance"
    title="Penugasan Tugas Maintenance"
    description="Pantau tugas yang belum memiliki petugas, sedang berlangsung, terlambat, menunggu laporan, dan menunggu verifikasi BAU."
/>

@include('admin.maintenance.partials.alerts')

@php
    $tabs = [
        'all' => ['Semua Tugas', $stats['all']],
        'unassigned' => ['Belum Ada Petugas', $stats['unassigned']],
        'in_progress' => ['Berlangsung', $stats['in_progress']],
        'overdue' => ['Terlambat', $stats['overdue']],
        'awaiting_report' => ['Menunggu Laporan', $stats['awaiting_report']],
        'pending_verification' => ['Menunggu Verifikasi', $stats['pending_verification']],
    ];
@endphp

<div class="flex flex-wrap gap-2">
    @foreach ($tabs as $key => [$label, $count])
        <a href="{{ route('admin.maintenance.tasks', array_merge(request()->except('page'), ['filter' => $key])) }}"
           class="inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-xs font-semibold transition {{ $filter === $key ? 'bg-secondary text-on-secondary' : 'bg-surface-container text-on-surface hover:bg-surface-container-high' }}">
            <span>{{ $label }}</span>
            <span class="rounded-full bg-black/10 px-2 py-0.5 text-[11px]">{{ $count }}</span>
        </a>
    @endforeach
</div>

<x-admin.filter-bar>
    <form method="GET" action="{{ route('admin.maintenance.tasks') }}" class="contents">
        <input type="hidden" name="filter" value="{{ $filter }}">
        <label class="lg:col-span-6">
            <span class="sr-only">Cari tugas</span>
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari kode tugas atau judul maintenance..." class="h-11 w-full rounded-xl border-0 bg-surface-container px-3 text-sm ring-1 ring-inset ring-outline-variant">
        </label>
        <label class="lg:col-span-4">
            <span class="sr-only">Fasilitas</span>
            <select name="facility" class="h-11 w-full rounded-xl border-0 bg-surface-container px-3 text-sm ring-1 ring-inset ring-outline-variant">
                <option value="">Semua Fasilitas</option>
                @foreach ($facilities as $facility)
                    <option value="{{ $facility->id }}" @selected(request('facility') === $facility->id)>{{ $facility->name }}</option>
                @endforeach
            </select>
        </label>
        <button type="submit" class="lg:col-span-2 inline-flex h-11 items-center justify-center rounded-xl bg-secondary px-4 text-sm font-semibold text-on-secondary">Cari</button>
    </form>
</x-admin.filter-bar>

<x-admin.panel title="Daftar Penugasan" description="Klik Kelola pada salah satu tugas untuk melihat petugas, mengganti penugasan, menyesuaikan durasi, atau menerbitkan tautan undangan privat.">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-outline-variant/40 bg-surface-container/50 text-xs uppercase text-on-surface-variant">
                <tr>
                    <th class="px-4 py-3">Kode &amp; Fasilitas</th>
                    <th class="px-4 py-3">Jadwal Maintenance</th>
                    <th class="px-4 py-3">Petugas</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-outline-variant/40">
                @forelse ($tasks as $task)
                    <tr class="hover:bg-surface-container/30">
                        <td class="px-4 py-3">
                            <p class="font-mono text-xs font-bold text-secondary">{{ $task->task_code }}</p>
                            <p class="font-semibold text-on-surface">{{ $task->facility?->name }}</p>
                            @if ($task->booking)
                                <p class="text-xs text-on-surface-variant">Booking {{ $task->booking->booking_code }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-xs">
                            <p>{{ $task->scheduled_start_at?->format('d M Y H:i') }} – {{ $task->scheduled_end_at?->format('H:i') }} WIB</p>
                            <p class="text-on-surface-variant">Durasi: {{ $task->duration_minutes }}m @if($task->isOverdue()) · <span class="font-bold text-red-700">TERLAMBAT</span> @endif</p>
                        </td>
                        <td class="px-4 py-3">
                            <x-admin.status-badge :status="$task->assignment_status" />
                            <p class="mt-1 text-xs text-on-surface-variant">{{ $task->activeAssignments->pluck('staff.name')->filter()->join(', ') ?: 'Perlu penugasan BAU' }}</p>
                        </td>
                        <td class="px-4 py-3">
                            <x-admin.status-badge :status="$task->status" />
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.maintenance.tasks.show', $task) }}" class="inline-flex rounded-lg bg-secondary px-3 py-1.5 text-xs font-semibold text-on-secondary">Kelola</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="p-6">
                            <x-admin.empty-state icon="assignment" title="Tidak ada tugas pada filter ini" description="Ubah filter di atas atau tunggu booking terkonfirmasi berikutnya." />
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

