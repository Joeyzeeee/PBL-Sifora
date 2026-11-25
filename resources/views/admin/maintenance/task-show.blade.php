@extends('layouts.dashboard')

@section('title', 'Detail Tugas '.$task->task_code.' - SIFORA')
@section('breadcrumb', $task->task_code)

@section('content')
<x-admin.page-header
    eyebrow="Penugasan Maintenance"
    :title="$task->task_code.' — '.($task->facility?->name ?? '-')"
    :description="$task->title"
>
    <x-slot:actions>
        <a href="{{ route('admin.maintenance.reports.show', $task) }}" class="inline-flex h-10 items-center gap-2 rounded-xl border border-outline-variant bg-surface px-4 text-sm font-semibold text-on-surface">Buka Laporan &amp; Verifikasi</a>
        <a href="{{ route('admin.maintenance.tasks') }}" class="inline-flex h-10 items-center rounded-xl bg-surface-container px-4 text-sm font-semibold text-on-surface">Kembali</a>
    </x-slot:actions>
</x-admin.page-header>

@include('admin.maintenance.partials.alerts')

<div class="grid gap-5 lg:grid-cols-3">
    <div class="space-y-5 lg:col-span-2">
        <x-admin.panel title="Ringkasan Jadwal & Blokir" description="Informasi jadwal pemeliharaan, sesi booking terkait, serta blokir fasilitas yang terhubung.">
            <dl class="grid gap-4 p-5 text-sm sm:grid-cols-2">
                <div><dt class="text-xs font-bold text-on-surface-variant">Status Tugas</dt><dd class="mt-1"><x-admin.status-badge :status="$task->status" /></dd></div>
                <div><dt class="text-xs font-bold text-on-surface-variant">Status Penugasan</dt><dd class="mt-1"><x-admin.status-badge :status="$task->assignment_status" /></dd></div>
                <div><dt class="text-xs font-bold text-on-surface-variant">Waktu Serah Terima / Pengosongan</dt><dd class="mt-1">{{ $task->handover_start_at ? $task->handover_start_at->format('d M Y H:i').' – '.$task->handover_end_at?->format('H:i').' WIB ('.$task->handover_minutes.'m)' : 'Tidak ada jeda serah terima' }}</dd></div>
                <div><dt class="text-xs font-bold text-on-surface-variant">Jadwal Maintenance</dt><dd class="mt-1">{{ $task->scheduled_start_at?->format('d M Y H:i') }} – {{ $task->scheduled_end_at?->format('H:i') }} WIB ({{ $task->duration_minutes }}m)</dd></div>
                @if ($task->booking)
                    <div class="sm:col-span-2"><dt class="text-xs font-bold text-on-surface-variant">Peminjaman Terkait</dt><dd class="mt-1">{{ $task->booking->booking_code }} — {{ $task->booking->event_name }}</dd></div>
                @endif
                @if ($task->duration_adjustment_reason)
                    <div class="sm:col-span-2"><dt class="text-xs font-bold text-on-surface-variant">Alasan Penyesuaian Durasi Terakhir</dt><dd class="mt-1">{{ $task->duration_adjustment_reason }}</dd></div>
                @endif
            </dl>
        </x-admin.panel>

        <x-admin.panel title="Penugasan Petugas & Token Akses" description="Kelola petugas aktif, ganti petugas dengan alasan tercatat, atau buat ulang/cabut tautan akses petugas.">
            <div class="divide-y divide-outline-variant/40 text-sm">
                @forelse ($task->assignments as $assignment)
                    <div class="space-y-3 p-5">
                        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-bold text-on-surface">{{ $assignment->staff?->name }} ({{ $assignment->staff?->staff_code }})</span>
                                    <x-admin.status-badge :status="$assignment->status" />
                                    <span class="rounded bg-slate-100 px-2 py-0.5 text-xs">{{ $assignment->role_label }}</span>
                                </div>
                                <p class="text-xs text-on-surface-variant">Slot tugas: {{ $assignment->slot_start_at?->format('d M Y H:i') }} – {{ $assignment->slot_end_at?->format('H:i') }} WIB</p>
                                @if ($assignment->status === 'reassigned')
                                    <p class="mt-1 text-xs text-rose-700">Diganti ke {{ $assignment->replacedByStaff?->name }} pada {{ $assignment->changed_at?->format('d M Y H:i') }} oleh {{ $assignment->changedByUser?->name }} · Alasan: {{ $assignment->change_reason }}</p>
                                @endif
                            </div>

                            @if ($assignment->status === 'active')
                                <div class="flex flex-wrap gap-2">
                                    <form method="POST" action="{{ route('admin.maintenance.assignments.token_regenerate', $assignment) }}">
                                        @csrf
                                        <button type="submit" class="rounded-lg bg-secondary px-3 py-1.5 text-xs font-semibold text-on-secondary">Buat Tautan Baru</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.maintenance.assignments.token_revoke', $assignment) }}" data-confirm="Cabut token akses petugas ini? Tautan yang sudah dibagikan tidak dapat dipakai lagi." data-confirm-title="Cabut Token Petugas" data-confirm-variant="danger" data-confirm-ok="Ya, Cabut Token">
                                        @csrf
                                        <button type="submit" class="rounded-lg border border-red-300 px-3 py-1.5 text-xs font-semibold text-red-700">Cabut Token</button>
                                    </form>
                                </div>
                            @endif
                        </div>

                        @if ($assignment->status === 'active' && $task->isOpen())
                            <details class="rounded-xl bg-surface-container/60 p-3 text-xs">
                                <summary class="cursor-pointer font-semibold text-secondary">Ganti Petugas Penugasan Ini</summary>
                                <form method="POST" action="{{ route('admin.maintenance.tasks.reassign', $task) }}" class="mt-3 grid gap-2">
                                    @csrf
                                    <input type="hidden" name="assignment_id" value="{{ $assignment->id }}">
                                    <select name="maintenance_staff_id" required class="h-11 w-full rounded-xl border border-outline-variant bg-white px-3 text-on-surface">
                                        <option value="">Pilih petugas pengganti</option>
                                        @foreach ($staffChoices as $choice)
                                            @if ($choice['staff']->id !== $assignment->maintenance_staff_id)
                                                <option value="{{ $choice['staff']->id }}" @disabled($choice['conflict'])>{{ $choice['staff']->name }} ({{ $choice['staff']->staff_code }}) — {{ $choice['conflict'] ?: ($choice['on_shift'] ? 'piket sesuai tugas' : 'di luar piket, perlu izin BAU') }}</option>
                                            @endif
                                        @endforeach
                                    </select>
                                    <input type="text" name="reason" required placeholder="Alasan penggantian petugas (wajib dicatat) *" class="h-9 rounded-lg bg-surface px-2.5 ring-1 ring-outline-variant">
                                    <label class="flex items-center gap-1.5">
                                        <input type="checkbox" name="allow_off_shift" value="1">
                                        Izinkan penugasan darurat di luar jadwal piket normal (tetap mengecek bentrokan tugas)
                                    </label>
                                    <div>
                                        <button type="submit" class="rounded-lg bg-secondary px-3 py-1.5 font-semibold text-on-secondary">Simpan Penggantian &amp; Cabut Token Lama</button>
                                    </div>
                                </form>
                            </details>
                        @endif
                    </div>
                @empty
                    <div class="p-5 text-on-surface-variant">Belum ada petugas yang ditugaskan. Gunakan panel Tetapkan Petugas di sebelah kanan.</div>
                @endforelse
            </div>
        </x-admin.panel>

        <x-admin.panel title="Riwayat Status & Audit Tugas" description="Kronologi perubahan status, penugasan, dan durasi.">
            <div class="divide-y divide-outline-variant/40 text-xs">
                @foreach ($task->statusHistories as $hist)
                    <div class="px-5 py-3">
                        <span class="font-bold">{{ strtoupper($hist->new_status) }}</span>
                        <span class="text-on-surface-variant"> · {{ $hist->created_at?->format('d M Y H:i') }} WIB · {{ $hist->actorUser?->name ?? $hist->actorStaff?->name ?? 'Sistem' }}</span>
                        <p class="mt-0.5 text-on-surface">{{ $hist->note }}</p>
                    </div>
                @endforeach
            </div>
        </x-admin.panel>
    </div>

    <div class="space-y-5">
        @if ($task->isOpen())
            <x-admin.panel title="Tetapkan Petugas" description="Petugas sesuai piket ditampilkan lebih dulu. Penugasan di luar piket memerlukan alasan dan izin BAU.">
                <form method="POST" action="{{ route('admin.maintenance.tasks.assign', $task) }}" class="space-y-3 p-5 text-sm">
                    @csrf
                    @if ($staffList->isEmpty())
                        <p class="rounded-lg bg-amber-50 p-3 text-amber-900">Belum ada petugas terdaftar. <a href="{{ route('admin.maintenance.staff') }}" class="font-bold underline">Tambah Petugas</a> terlebih dahulu.</p>
                    @elseif ($staffChoices->every(fn ($choice) => $choice['conflict']))
                        <p class="rounded-lg bg-amber-50 p-3 text-amber-900">Semua petugas aktif bentrok dengan jadwal piket atau tugas lain. Periksa <a href="{{ route('admin.maintenance.shifts') }}" class="font-bold underline">Jadwal Piket</a>.</p>
                    @endif
                    <div>
                        <label class="block text-xs font-bold">Petugas *</label>
                        <select name="maintenance_staff_id" required class="mt-1 h-11 w-full rounded-xl border border-outline-variant bg-white px-3 text-on-surface focus:border-secondary focus:outline-none" aria-describedby="staff-help">
                            <option value="">Pilih petugas aktif</option>
                            @foreach ($staffChoices as $choice)
                                <option value="{{ $choice['staff']->id }}" @disabled($choice['conflict']) @selected(old('maintenance_staff_id') === $choice['staff']->id)>{{ $choice['staff']->name }} ({{ $choice['staff']->staff_code }}) — {{ $choice['conflict'] ?: ($choice['on_shift'] ? 'piket sesuai tugas' : 'di luar piket, perlu izin BAU') }}</option>
                            @endforeach
                        </select>
                        <p id="staff-help" class="mt-1 text-xs text-on-surface-variant">Petugas dengan konflik tidak dapat dipilih. <a href="{{ route('admin.maintenance.staff') }}" class="font-semibold text-secondary">Kelola Petugas</a></p>
                        @error('maintenance_staff_id')<p class="mt-1 text-xs text-red-700">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold">Catatan Penugasan</label>
                        <input type="text" name="reason" value="{{ old('reason') }}" placeholder="Wajib bila di luar jadwal piket" class="mt-1 h-10 w-full rounded-xl bg-surface-container px-3 ring-1 ring-outline-variant">
                        @error('reason')<p class="mt-1 text-xs text-red-700">{{ $message }}</p>@enderror
                    </div>
                    <label class="flex items-center gap-2 text-xs">
                        <input type="checkbox" name="allow_off_shift" value="1" @checked(old('allow_off_shift'))>
                        Izinkan penugasan manual di luar piket; alasan wajib diisi
                    </label>
                    <button type="submit" @disabled($staffChoices->every(fn ($choice) => $choice['conflict'])) class="h-10 w-full rounded-xl bg-secondary font-semibold text-on-secondary disabled:cursor-not-allowed disabled:opacity-50">Tetapkan &amp; Buat Token</button>
                </form>
            </x-admin.panel>

            <x-admin.panel title="Sesuaikan Durasi Maintenance" description="Mengubah blokir jadwal fasilitas dan mencatat alasan BAU.">
                <form method="POST" action="{{ route('admin.maintenance.tasks.duration', $task) }}" class="space-y-3 p-5 text-sm">
                    @csrf
                    @method('PATCH')
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-bold">Handover (menit)</label>
                            <input type="number" name="handover_minutes" min="0" max="240" value="{{ $task->handover_minutes }}" class="mt-1 h-10 w-full rounded-xl bg-surface-container px-3 ring-1 ring-outline-variant">
                        </div>
                        <div>
                            <label class="block text-xs font-bold">Maintenance (menit) *</label>
                            <input type="number" name="duration_minutes" min="15" max="1440" required value="{{ $task->duration_minutes }}" class="mt-1 h-10 w-full rounded-xl bg-surface-container px-3 ring-1 ring-outline-variant">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold">Alasan Penyesuaian *</label>
                        <textarea name="reason" rows="2" required placeholder="Contoh: Acara memakai panggung besar dan sound eksternal" class="mt-1 w-full rounded-xl bg-surface-container p-2.5 ring-1 ring-outline-variant"></textarea>
                    </div>
                    <button type="submit" class="h-10 w-full rounded-xl border border-secondary font-semibold text-secondary hover:bg-secondary hover:text-on-secondary">Perbarui Durasi</button>
                </form>
            </x-admin.panel>
        @endif
    </div>
</div>
@endsection

