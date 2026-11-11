@extends('layouts.dashboard')

@section('title', 'Jadwal Piket Petugas - SIFORA')
@section('breadcrumb', 'Jadwal Piket')

@section('content')
<x-admin.page-header
    eyebrow="Operasional & Maintenance"
    title="Jadwal Piket & Rotasi Petugas"
    description="Kelola daftar petugas (tanpa mewajibkan akun Laravel), susun rotasi fasilitas bulanan/mingguan, pantau konflik jadwal, dan lihat riwayat perubahan."
/>

@include('admin.maintenance.partials.alerts')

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
                                <form method="POST" action="{{ route('admin.maintenance.shifts.cancel', $shift) }}" class="mt-2 flex gap-2 border-t border-outline-variant/40 pt-2">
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
                <button type="submit" class="h-10 w-full rounded-xl bg-secondary font-semibold text-on-secondary">Simpan Jadwal Piket</button>
            </form>
        </x-admin.panel>

        <x-admin.panel title="Daftar Petugas Maintenance" description="Daftarkan petugas baru tanpa memerlukan akun login Laravel.">
            <form method="POST" action="{{ route('admin.maintenance.staff.store') }}" class="space-y-2.5 border-b border-outline-variant/40 p-5 text-sm">
                @csrf
                <div class="grid grid-cols-3 gap-2">
                    <input type="text" name="staff_code" required placeholder="Kode (PTG-01)" class="h-9 rounded-xl bg-surface-container px-2.5 text-xs ring-1 ring-outline-variant">
                    <input type="text" name="name" required placeholder="Nama Lengkap *" class="col-span-2 h-9 rounded-xl bg-surface-container px-2.5 text-xs ring-1 ring-outline-variant">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <input type="text" name="phone" placeholder="No. HP (verifikasi)" class="h-9 rounded-xl bg-surface-container px-2.5 text-xs ring-1 ring-outline-variant">
                    <input type="text" name="specialty" placeholder="Keahlian (Listrik/Umum)" class="h-9 rounded-xl bg-surface-container px-2.5 text-xs ring-1 ring-outline-variant">
                </div>
                <button type="submit" class="h-9 w-full rounded-xl border border-secondary font-semibold text-secondary hover:bg-secondary hover:text-on-secondary">Tambah Petugas</button>
            </form>
            <div class="divide-y divide-outline-variant/40 text-xs">
                @foreach ($staffList as $staff)
                    <div class="px-5 py-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <p class="font-bold text-on-surface">{{ $staff->name }} <span class="font-mono text-on-surface-variant">({{ $staff->staff_code }})</span></p>
                                <p class="text-on-surface-variant">{{ $staff->specialty ?: 'Umum' }} · HP: {{ $staff->maskedPhone() ?: '-' }}</p>
                            </div>
                            <span class="rounded-full px-2 py-0.5 font-semibold {{ $staff->is_active ? 'bg-emerald-50 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">{{ $staff->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                        </div>
                        <details class="mt-1.5">
                            <summary class="cursor-pointer text-[11px] font-semibold text-secondary">Edit Kontak / Status</summary>
                            <form method="POST" action="{{ route('admin.maintenance.staff.update', $staff) }}" class="mt-2 grid gap-1.5 rounded-xl bg-surface-container/60 p-2.5">
                                @csrf
                                @method('PATCH')
                                <input type="text" name="name" value="{{ $staff->name }}" required class="h-8 rounded-lg bg-surface px-2 text-xs ring-1 ring-outline-variant" placeholder="Nama lengkap">
                                <div class="grid grid-cols-2 gap-1.5">
                                    <input type="text" name="phone" value="{{ $staff->phone }}" class="h-8 rounded-lg bg-surface px-2 text-xs ring-1 ring-outline-variant" placeholder="No. HP">
                                    <input type="text" name="specialty" value="{{ $staff->specialty }}" class="h-8 rounded-lg bg-surface px-2 text-xs ring-1 ring-outline-variant" placeholder="Keahlian">
                                </div>
                                <div class="flex items-center justify-between pt-0.5">
                                    <label class="flex items-center gap-1.5 text-[11px]">
                                        <input type="hidden" name="is_active" value="0">
                                        <input type="checkbox" name="is_active" value="1" @checked($staff->is_active)>
                                        <span>Petugas Aktif</span>
                                    </label>
                                    <button type="submit" class="rounded-lg bg-secondary px-2.5 py-1 text-[11px] font-semibold text-on-secondary">Simpan</button>
                                </div>
                            </form>
                        </details>
                    </div>
                @endforeach
            </div>
        </x-admin.panel>
    </div>
</div>
@endsection

