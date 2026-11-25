@extends('layouts.dashboard')

@section('title', 'Jadwal Piket Petugas - SIFORA')
@section('breadcrumb', 'Jadwal Piket')

@section('content')
<x-admin.page-header
    eyebrow="Operasional & Maintenance"
    title="Jadwal Piket & Rotasi Petugas"
    description="Susun rotasi fasilitas bulanan atau mingguan, pantau bentrokan, dan lihat riwayat perubahan."
/>

@include('admin.maintenance.partials.alerts')

<nav aria-label="Petugas dan piket" class="mb-5 flex flex-wrap gap-2 text-sm font-semibold">
    <a href="{{ route('admin.maintenance.staff') }}" class="rounded-lg px-4 py-2 text-on-surface-variant hover:bg-white">Daftar Petugas</a>
    <a href="{{ route('admin.maintenance.shifts') }}" aria-current="page" class="rounded-lg bg-secondary px-4 py-2 text-on-secondary">Jadwal Piket</a>
</nav>

<div class="grid gap-3 sm:grid-cols-3">
    <x-admin.stat-card label="Petugas Aktif" :value="$staffList->where('is_active', true)->count()" icon="engineering" />
    <x-admin.stat-card label="Shift Periode Ini" :value="$shifts->count()" icon="calendar_view_week" tone="info" />
    <x-admin.stat-card label="Indikasi Bentrokan" :value="count($conflictShiftIds)" icon="warning" :tone="count($conflictShiftIds) > 0 ? 'danger' : 'success'" />
</div>

<x-admin.filter-bar>
    <form method="GET" action="{{ route('admin.maintenance.shifts') }}" class="contents">
        <label class="lg:col-span-3">
            <span class="sr-only">Bulan</span>
            <input type="month" name="month" value="{{ $monthParam }}" class="h-11 w-full rounded-xl border-0 bg-surface-container px-3 text-sm ring-1 ring-inset ring-outline-variant">
        </label>
        <label class="lg:col-span-2">
            <span class="sr-only">Mode</span>
            <select name="view" class="h-11 w-full rounded-xl border-0 bg-surface-container px-3 text-sm ring-1 ring-inset ring-outline-variant">
                <option value="month" @selected($viewMode === 'month')>Bulanan</option>
                <option value="week" @selected($viewMode === 'week')>Mingguan</option>
            </select>
        </label>
        <label class="lg:col-span-2">
            <span class="sr-only">Tanggal acuan minggu</span>
            <input type="date" name="ref_date" value="{{ $refDate }}" title="Tanggal acuan tampilan mingguan" class="h-11 w-full rounded-xl border-0 bg-surface-container px-3 text-sm ring-1 ring-inset ring-outline-variant">
        </label>
        <label class="lg:col-span-3">
            <span class="sr-only">Fasilitas</span>
            <select name="facility" class="h-11 w-full rounded-xl border-0 bg-surface-container px-3 text-sm ring-1 ring-inset ring-outline-variant">
                <option value="">Semua Fasilitas</option>
                @foreach ($facilities as $facility)
                    <option value="{{ $facility->id }}" @selected($selectedFacilityId === $facility->id)>{{ $facility->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="lg:col-span-2">
            <span class="sr-only">Petugas</span>
            <select name="staff" class="h-11 w-full rounded-xl border-0 bg-surface-container px-3 text-sm ring-1 ring-inset ring-outline-variant">
                <option value="">Semua Petugas</option>
                @foreach ($staffList as $staff)
                    <option value="{{ $staff->id }}" @selected($selectedStaffId === $staff->id)>{{ $staff->name }}</option>
                @endforeach
            </select>
        </label>
        <button type="submit" class="lg:col-span-2 inline-flex h-11 items-center justify-center rounded-xl bg-secondary px-4 text-sm font-semibold text-on-secondary">Filter</button>
    </form>
</x-admin.filter-bar>

<div class="grid gap-5 lg:grid-cols-3">
    <div class="space-y-5 lg:col-span-2">
        <x-admin.panel title="Daftar Jadwal Piket ({{ $rangeStart->format('d M') }} – {{ $rangeEnd->format('d M Y') }})" description="Satu petugas dapat berpindah fasilitas per hari/shift; sistem menolak bentrokan jam pada petugas yang sama.">
            <div class="divide-y divide-outline-variant/40">
                @forelse ($shifts as $shift)
                    <div class="p-4 text-sm">
                        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-bold text-on-surface">{{ $shift->shift_date->format('D, d M Y') }}</span>
                                    <span class="font-mono text-xs">{{ substr($shift->start_time, 0, 5) }}–{{ substr($shift->end_time, 0, 5) }}</span>
                                    <x-admin.status-badge :status="$shift->status" />
                                    @if (isset($conflictShiftIds[$shift->id]))
                                        <span class="rounded-full bg-red-100 px-2 py-0.5 text-xs font-bold text-red-800">Konflik Jadwal</span>
                                    @endif
                                </div>
                                <p class="mt-1 text-on-surface-variant">
                                    Petugas: <strong>{{ $shift->staff?->name }}</strong> ({{ $shift->staff?->staff_code }}) · Fasilitas: <strong>{{ $shift->facility?->name }}</strong>
                                    @if ($shift->shift_name) · {{ $shift->shift_name }} @endif
                                </p>
                            </div>
                        </div>

                        @if ($shift->status === 'scheduled')
                            <details class="mt-3 rounded-xl bg-surface-container/60 p-3 text-xs">
                                <summary class="cursor-pointer font-semibold text-secondary">Edit / Pindahkan Fasilitas / Ganti Petugas Shift Ini</summary>
                                <form method="POST" action="{{ route('admin.maintenance.shifts.update', $shift) }}" class="mt-3 grid gap-2 sm:grid-cols-2">
                                    @csrf
                                    @method('PATCH')
                                    <select name="maintenance_staff_id" required class="h-9 rounded-lg bg-surface px-2.5 ring-1 ring-outline-variant">
                                        @foreach ($staffList->where('is_active', true) as $st)
                                            <option value="{{ $st->id }}" @selected($shift->maintenance_staff_id === $st->id)>{{ $st->name }} ({{ $st->staff_code }})</option>
                                        @endforeach
                                    </select>
                                    <select name="facility_id" required class="h-9 rounded-lg bg-surface px-2.5 ring-1 ring-outline-variant">
                                        @foreach ($facilities as $fac)
                                            <option value="{{ $fac->id }}" @selected($shift->facility_id === $fac->id)>{{ $fac->name }}</option>
                                        @endforeach
                                    </select>
                                    <input type="date" name="shift_date" value="{{ $shift->shift_date->toDateString() }}" required class="h-9 rounded-lg bg-surface px-2.5 ring-1 ring-outline-variant">
                                    <div class="grid grid-cols-2 gap-1.5">
                                        <input type="time" name="start_time" value="{{ substr($shift->start_time, 0, 5) }}" required class="h-9 rounded-lg bg-surface px-2 ring-1 ring-outline-variant">
                                        <input type="time" name="end_time" value="{{ substr($shift->end_time, 0, 5) }}" required class="h-9 rounded-lg bg-surface px-2 ring-1 ring-outline-variant">
                                    </div>
                                    <input type="text" name="reason" required placeholder="Alasan perubahan jadwal piket *" class="sm:col-span-2 h-9 rounded-lg bg-surface px-2.5 ring-1 ring-outline-variant">
                                    <div class="flex flex-wrap gap-2 sm:col-span-2">
                                        <button type="submit" class="rounded-lg bg-secondary px-3 py-1.5 font-semibold text-on-secondary">Simpan Perubahan</button>
                                    </div>
                                </form>
                                <form method="POST" action="{{ route('admin.maintenance.shifts.cancel', $shift) }}" data-confirm="Batalkan jadwal piket petugas ini?" data-confirm-title="Batalkan Shift Piket" data-confirm-variant="danger" data-confirm-ok="Ya, Batalkan Shift" class="mt-2 flex gap-2 border-t border-outline-variant/40 pt-2">
                                    @csrf
                                    <input type="text" name="reason" required placeholder="Alasan pembatalan shift..." class="h-8 flex-1 rounded-lg bg-surface px-2.5 ring-1 ring-outline-variant">
                                    <button type="submit" class="rounded-lg bg-red-600 px-3 py-1 font-semibold text-white">Batalkan Shift</button>
                                </form>
                            </details>
                        @endif
                    </div>
                @empty
                    <div class="p-5">
                        <x-admin.empty-state icon="badge" title="Belum ada jadwal piket" description="Tambahkan jadwal piket petugas agar penugasan maintenance pasca-booking dapat dicocokkan otomatis." />
                    </div>
                @endforelse
            </div>
        </x-admin.panel>

        <x-admin.panel title="Riwayat Perubahan Jadwal Piket" description="Catatan audit penambahan, pemindahan fasilitas, dan penggantian shift.">
            <div class="divide-y divide-outline-variant/40 text-xs">
                @forelse ($histories as $hist)
                    <div class="px-5 py-3">
                        <p class="font-semibold text-on-surface">{{ strtoupper($hist->action) }} · {{ $hist->shift?->facility?->name ?? '-' }} ({{ $hist->shift?->staff?->name ?? '-' }})</p>
                        <p class="text-on-surface-variant">{{ $hist->reason }} — oleh {{ $hist->changedByUser?->name ?? 'Sistem' }} pada {{ $hist->created_at?->format('d M Y H:i') }}</p>
                    </div>
                @empty
                    <p class="px-5 py-4 text-on-surface-variant">Belum ada riwayat perubahan jadwal piket.</p>
                @endforelse
            </div>
        </x-admin.panel>
    </div>

    <div class="space-y-5">
        <x-admin.panel title="Tambah Jadwal Piket" description="Assign petugas ke fasilitas pada tanggal dan jam shift tertentu.">
            <form method="POST" action="{{ route('admin.maintenance.shifts.store') }}" class="space-y-3 p-5 text-sm">
                @csrf
                <div>
                    <label class="block text-xs font-bold">Petugas *</label>
                    <select name="maintenance_staff_id" required class="mt-1 h-10 w-full rounded-xl bg-surface-container px-3 ring-1 ring-outline-variant">
                        <option value="">Pilih petugas aktif</option>
                        @foreach ($staffList->where('is_active', true) as $st)
                            <option value="{{ $st->id }}">{{ $st->name }} ({{ $st->staff_code }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold">Fasilitas *</label>
                    <select name="facility_id" required class="mt-1 h-10 w-full rounded-xl bg-surface-container px-3 ring-1 ring-outline-variant">
                        @foreach ($facilities as $fac)
                            <option value="{{ $fac->id }}">{{ $fac->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold">Tanggal Piket *</label>
                    <input type="date" name="shift_date" required value="{{ old('shift_date', now()->toDateString()) }}" class="mt-1 h-10 w-full rounded-xl bg-surface-container px-3 ring-1 ring-outline-variant">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-bold">Jam Mulai *</label>
                        <input type="time" name="start_time" required value="{{ old('start_time', '14:00') }}" class="mt-1 h-10 w-full rounded-xl bg-surface-container px-2.5 ring-1 ring-outline-variant">
                    </div>
                    <div>
                        <label class="block text-xs font-bold">Jam Selesai *</label>
                        <input type="time" name="end_time" required value="{{ old('end_time', '21:00') }}" class="mt-1 h-10 w-full rounded-xl bg-surface-container px-2.5 ring-1 ring-outline-variant">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold">Label Shift</label>
                    <input type="text" name="shift_name" placeholder="Mis. Shift Sore / Siang" class="mt-1 h-10 w-full rounded-xl bg-surface-container px-3 ring-1 ring-outline-variant">
                </div>
                @if ($staffList->where('is_active', true)->isEmpty())
                    <p class="rounded-lg bg-amber-50 p-3 text-amber-800">Belum ada petugas aktif. <a class="font-bold underline" href="{{ route('admin.maintenance.staff') }}">Tambah Petugas</a> terlebih dahulu.</p>
                @endif
                <button type="submit" @disabled($staffList->where('is_active', true)->isEmpty()) class="h-10 w-full rounded-xl bg-secondary font-semibold text-on-secondary disabled:cursor-not-allowed disabled:opacity-50">Simpan Jadwal Piket</button>
            </form>
        </x-admin.panel>


    </div>
</div>
@endsection

