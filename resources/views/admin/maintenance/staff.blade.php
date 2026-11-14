@extends('layouts.dashboard')
@section('title', 'Petugas & Piket - SIFORA')
@section('breadcrumb', 'Petugas & Piket')
@section('content')
<x-admin.page-header eyebrow="Fasilitas" title="Petugas & Piket" description="Daftarkan petugas tanpa akun login, lalu susun rotasi piket menurut fasilitas dan hari." />
@include('admin.maintenance.partials.alerts')

<nav aria-label="Bagian petugas dan piket" class="mb-5 flex flex-wrap gap-2 rounded-xl bg-surface-container p-2 text-sm font-semibold">
    <a href="{{ route('admin.maintenance.staff') }}" aria-current="page" class="rounded-lg bg-secondary px-4 py-2 text-on-secondary">Daftar Petugas</a>
    <a href="{{ route('admin.maintenance.shifts') }}" class="rounded-lg px-4 py-2 text-on-surface-variant hover:bg-white">Jadwal Piket</a>
</nav>

<div class="grid gap-5 lg:grid-cols-[minmax(0,2fr)_minmax(280px,1fr)]">
    <div class="space-y-5">
        <x-admin.panel title="Daftar Petugas" description="{{ $staffList->count() }} petugas terdaftar. Petugas nonaktif tetap tercatat dalam riwayat, tetapi tidak bisa dipilih untuk tugas baru.">
            <div class="divide-y divide-outline-variant/40">
                @forelse($staffList as $staff)
                    <div class="flex flex-wrap items-center justify-between gap-3 p-4 text-sm">
                        <div><p class="font-bold">{{ $staff->name }} <span class="font-mono text-xs text-on-surface-variant">{{ $staff->staff_code }}</span></p><p class="text-xs text-on-surface-variant">{{ $staff->specialty ?: 'Keahlian belum diisi' }} · {{ $staff->shifts_count }} piket · {{ $staff->assignments_count }} penugasan</p></div>
                        <div class="flex items-center gap-3"><span class="rounded-full px-2 py-1 text-xs font-semibold {{ $staff->is_active ? 'bg-emerald-50 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">{{ $staff->is_active ? 'Aktif' : 'Nonaktif' }}</span><a href="{{ route('admin.maintenance.staff', ['detail' => $staff->id]) }}" class="font-semibold text-secondary">Detail / Edit</a></div>
                    </div>
                @empty
                    <div class="p-6 text-sm text-on-surface-variant"><p class="font-semibold">Belum ada petugas maintenance.</p><p class="mt-1">Gunakan form Tambah Petugas di halaman ini. Petugas tidak memerlukan akun Laravel.</p></div>
                @endforelse
            </div>
        </x-admin.panel>

        @if($selectedStaff)
            <x-admin.panel title="Detail {{ $selectedStaff->name }}" description="Kontak, status, dan riwayat penugasan petugas.">
                <div class="space-y-5 p-5 text-sm">
                    <form method="POST" action="{{ route('admin.maintenance.staff.update', $selectedStaff) }}" class="grid gap-3 sm:grid-cols-2">@csrf @method('PATCH')
                        <label>Kode petugas<input name="staff_code" required maxlength="30" value="{{ old('staff_code', $selectedStaff->staff_code) }}" class="mt-1 h-11 w-full rounded-xl border border-outline-variant px-3"></label>
                        <label>Nama lengkap<input name="name" required maxlength="120" value="{{ old('name', $selectedStaff->name) }}" class="mt-1 h-11 w-full rounded-xl border border-outline-variant px-3"></label>
                        <label>Nomor HP<input name="phone" maxlength="30" value="{{ old('phone', $selectedStaff->phone) }}" class="mt-1 h-11 w-full rounded-xl border border-outline-variant px-3"></label>
                        <label>Email<input name="email" type="email" maxlength="150" value="{{ old('email', $selectedStaff->email) }}" class="mt-1 h-11 w-full rounded-xl border border-outline-variant px-3"></label>
                        <label>Keahlian<input name="specialty" maxlength="100" value="{{ old('specialty', $selectedStaff->specialty) }}" class="mt-1 h-11 w-full rounded-xl border border-outline-variant px-3"></label>
                        <label>Status<select name="is_active" class="mt-1 h-11 w-full rounded-xl border border-outline-variant px-3"><option value="1" @selected($selectedStaff->is_active)>Aktif</option><option value="0" @selected(!$selectedStaff->is_active)>Nonaktif</option></select></label>
                        <label class="sm:col-span-2">Catatan<textarea name="notes" rows="2" maxlength="500" class="mt-1 w-full rounded-xl border border-outline-variant p-3">{{ old('notes', $selectedStaff->notes) }}</textarea></label>
                        <div class="sm:col-span-2"><button class="rounded-xl bg-secondary px-5 py-2.5 font-semibold text-on-secondary">Simpan Perubahan</button></div>
                    </form>
                    <div class="border-t pt-4"><h3 class="font-bold">Riwayat Penugasan</h3>@forelse($selectedStaff->assignments->sortByDesc('created_at')->take(20) as $assignment)<p class="border-b py-2">@if($assignment->task)<a class="font-semibold text-secondary" href="{{ route('admin.maintenance.tasks.show', $assignment->task) }}">{{ $assignment->task->task_code }}</a>@else Tugas tidak tersedia @endif · {{ $assignment->task?->facility?->name }} · {{ $assignment->status }} · {{ $assignment->slot_start_at?->format('d M Y H:i') }}</p>@empty<p class="mt-2 text-on-surface-variant">Belum ada riwayat penugasan.</p>@endforelse</div>
                </div>
            </x-admin.panel>
        @endif
    </div>

    <x-admin.panel title="Tambah Petugas" description="Masukkan identitas petugas satu per satu. Tidak ada akun login yang dibuat.">
        <form method="POST" action="{{ route('admin.maintenance.staff.store') }}" class="space-y-3 p-5 text-sm">@csrf
            <label class="block font-semibold">Kode petugas *<input name="staff_code" value="{{ old('staff_code') }}" required maxlength="30" placeholder="Misalnya kode pegawai resmi" class="mt-1 h-11 w-full rounded-xl border border-outline-variant px-3 font-normal"></label>
            <label class="block font-semibold">Nama lengkap *<input name="name" value="{{ old('name') }}" required maxlength="120" class="mt-1 h-11 w-full rounded-xl border border-outline-variant px-3 font-normal"></label>
            <label class="block font-semibold">Nomor HP<input name="phone" value="{{ old('phone') }}" maxlength="30" class="mt-1 h-11 w-full rounded-xl border border-outline-variant px-3 font-normal"></label>
            <label class="block font-semibold">Email<input name="email" type="email" value="{{ old('email') }}" maxlength="150" class="mt-1 h-11 w-full rounded-xl border border-outline-variant px-3 font-normal"></label>
            <label class="block font-semibold">Keahlian<input name="specialty" value="{{ old('specialty') }}" maxlength="100" class="mt-1 h-11 w-full rounded-xl border border-outline-variant px-3 font-normal"></label>
            <label class="block font-semibold">Status<select name="is_active" class="mt-1 h-11 w-full rounded-xl border border-outline-variant px-3 font-normal"><option value="1">Aktif</option><option value="0">Nonaktif</option></select></label>
            <label class="block font-semibold">Catatan<textarea name="notes" rows="2" maxlength="500" class="mt-1 w-full rounded-xl border border-outline-variant p-3 font-normal">{{ old('notes') }}</textarea></label>
            <button class="w-full rounded-xl bg-secondary px-4 py-3 font-semibold text-on-secondary">Tambah Petugas</button>
        </form>
    </x-admin.panel>
</div>
@endsection
