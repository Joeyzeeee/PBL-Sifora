@extends('layouts.dashboard')

@section('title', 'Kalender Fasilitas - SIFORA')
@section('breadcrumb', 'Kalender Fasilitas')

@section('content')
<x-admin.page-header
    eyebrow="Operasional & Maintenance"
    title="Kalender Fasilitas"
    description="Pantau jadwal peminjaman, maintenance pasca acara, blokir pembersihan/perbaikan, dan status kesiapan fasilitas secara real-time."
>
    <x-slot:actions>
        <a href="{{ route('admin.maintenance.automatic') }}" class="inline-flex h-10 items-center gap-2 rounded-xl border border-outline-variant bg-surface px-4 text-sm font-semibold text-on-surface hover:bg-surface-container">
            <span class="material-symbols-outlined text-lg">engineering</span>
            Pemeriksaan BAU
        </a>
    </x-slot:actions>
</x-admin.page-header>

@include('admin.maintenance.partials.alerts')

<div class="grid gap-3 sm:grid-cols-4">
    <x-admin.stat-card label="Kegiatan Fasilitas" :value="$bookings->count()" icon="event_available" />
    <x-admin.stat-card label="Maintenance Terjadwal" :value="$tasks->count()" icon="engineering" tone="info" />
    <x-admin.stat-card label="Blokir Jadwal Aktif" :value="$blocks->count()" icon="block" tone="warning" />
    <x-admin.stat-card label="Fasilitas Tertahan Verifikasi" :value="$heldFacilities->count()" icon="gpp_maybe" tone="danger" />
</div>

<x-admin.filter-bar>
    <form method="GET" action="{{ route('admin.maintenance.calendar') }}" class="contents">
        <label class="lg:col-span-3">
            <span class="sr-only">Bulan</span>
            <input type="month" name="month" value="{{ $monthParam }}" class="h-11 w-full rounded-xl border-0 bg-surface-container px-3 text-sm ring-1 ring-inset ring-outline-variant">
        </label>
        <label class="lg:col-span-2">
            <span class="sr-only">Tampilan</span>
            <select name="view" class="h-11 w-full rounded-xl border-0 bg-surface-container px-3 text-sm ring-1 ring-inset ring-outline-variant">
                <option value="month" @selected($viewMode === 'month')>Bulanan</option>
                <option value="week" @selected($viewMode === 'week')>Mingguan</option>
            </select>
        </label>
        <label class="lg:col-span-2">
            <span class="sr-only">Tanggal acuan minggu</span>
            <input type="date" name="ref_date" value="{{ $refDate }}" title="Tanggal acuan untuk tampilan mingguan" class="h-11 w-full rounded-xl border-0 bg-surface-container px-3 text-sm ring-1 ring-inset ring-outline-variant">
        </label>
        <label class="lg:col-span-4">
            <span class="sr-only">Fasilitas</span>
            <select name="facility" class="h-11 w-full rounded-xl border-0 bg-surface-container px-3 text-sm ring-1 ring-inset ring-outline-variant">
                <option value="">Semua Fasilitas</option>
                @foreach ($facilities as $facility)
                    <option value="{{ $facility->id }}" @selected($selectedFacilityId === $facility->id)>{{ $facility->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="lg:col-span-3">
            <span class="sr-only">Jenis aktivitas</span>
            <select name="activity" class="h-11 w-full rounded-xl border-0 bg-surface-container px-3 text-sm ring-1 ring-inset ring-outline-variant">
                <option value="">Semua Aktivitas</option>
                <option value="booking" @selected($activity === 'booking')>Peminjaman &amp; Hold</option>
                <option value="maintenance" @selected($activity === 'maintenance')>Maintenance</option>
                <option value="block" @selected($activity === 'block')>Blokir</option>
            </select>
        </label>
        <button type="submit" class="lg:col-span-2 inline-flex h-11 items-center justify-center rounded-xl bg-secondary px-4 text-sm font-semibold text-on-secondary">Terapkan</button>
    </form>
</x-admin.filter-bar>

<div class="mb-5 flex flex-wrap gap-3 text-xs font-semibold" aria-label="Legenda kalender">
    <span class="rounded-full bg-blue-50 px-3 py-1 text-blue-800">Peminjaman disetujui</span>
    <span class="rounded-full bg-amber-50 px-3 py-1 text-amber-800">Pengajuan / hold pembayaran</span>
    <span class="rounded-full bg-violet-50 px-3 py-1 text-violet-800">Maintenance</span>
    <span class="rounded-full bg-rose-50 px-3 py-1 text-rose-800">Blokir</span>
</div>

@if ($heldFacilities->isNotEmpty())
    <x-admin.panel title="Fasilitas Belum Dibuka Kembali (Menunggu Verifikasi / Perbaikan)" description="Sesuai aturan operasional, fasilitas tetap terblokir sampai Admin BAU menyelesaikan verifikasi.">
        <div class="divide-y divide-outline-variant/40">
            @foreach ($heldFacilities as $held)
                <div class="flex flex-col gap-2 px-5 py-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="text-sm font-bold text-on-surface">{{ $held->facility?->name }} — {{ $held->task_code }}</p>
                        <p class="text-xs text-on-surface-variant">Jadwal selesai: {{ $held->scheduled_end_at?->format('d M Y H:i') }} WIB @if($held->safety_hold) · <span class="font-semibold text-red-700">Safety Hold</span> @endif</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <x-admin.status-badge :status="$held->status" />
                        <a href="{{ route('admin.maintenance.automatic', ['facility' => $held->facility_id]) }}" class="rounded-lg bg-secondary px-3 py-1.5 text-xs font-semibold text-on-secondary">Periksa</a>
                    </div>
                </div>
            @endforeach
        </div>
    </x-admin.panel>
@endif

<details class="mb-5 rounded-2xl border border-outline-variant/50 bg-white p-4" id="tinjau-blokir">
    <summary class="cursor-pointer text-base font-bold text-on-surface">Tinjau Blokir Aktif ({{ $reviewBlocks->total() }})</summary>
    <p class="mt-2 text-sm text-on-surface-variant">Blokir aktif tetap ditinjau satu per satu. Tugas maintenance sah diperiksa melalui menu Maintenance. Pemulihan historis tersedia bila booking batal atau tenggat pembayarannya lewat, tanpa pembayaran lunas, laporan, atau temuan keselamatan. Penugasan lama yang sudah melewati jadwal akan dicabut saat dipulihkan.</p>
    <div class="mt-4 divide-y divide-outline-variant/40">
        @forelse($reviewBlocks as $block)
            @php($candidate = $block->maintenanceTask && in_array($block->maintenanceTask->id, $legacyReviewIds, true))
            <div class="flex flex-wrap items-start justify-between gap-3 py-3 text-sm">
                <div>
                    <p class="font-semibold">{{ $block->facility?->name }} · {{ $blockTypes[$block->block_type] ?? $block->block_type }} @if($block->end_at?->isPast())<span class="rounded bg-amber-50 px-2 py-0.5 text-xs text-amber-800">Lewat waktu</span>@endif</p>
                    <p class="text-xs text-on-surface-variant">{{ $block->start_at?->format('d M Y H:i') }}–{{ $block->end_at?->format('d M Y H:i') }} WIB · {{ $block->reason }}</p>
                    <p class="text-xs text-on-surface-variant">Tugas: {{ $block->maintenanceTask?->task_code ?? 'Tidak ada' }} · Booking: {{ $block->maintenanceTask?->booking?->booking_code ?? 'Tidak ada' }} · Status: {{ $block->maintenanceTask?->booking?->status ?? '-' }}</p>
                    @if($candidate)<p class="mt-1 text-xs font-semibold text-amber-800">Kandidat pemulihan: booking tidak efektif; validasi ulang dilakukan saat disimpan. @if($block->maintenanceTask->assignments->isNotEmpty()) Penugasan lama akan dibatalkan dan akses petugas dicabut. @endif</p>@endif
                </div>
                @if($candidate)
                    <form method="POST" action="{{ route('admin.maintenance.tasks.dismiss_invalid_legacy', $block->maintenanceTask) }}" class="flex flex-wrap gap-2">@csrf
                        <input name="reason" required minlength="10" maxlength="500" placeholder="Alasan pemulihan *" class="h-9 rounded-lg border border-outline-variant px-2 text-xs">
                        <button type="submit" onclick="return confirm('Batalkan tugas historis dan lepas blokir terkait? Booking tetap tersimpan.')" class="rounded-lg border border-amber-300 px-3 py-1.5 text-xs font-semibold text-amber-900">Pulihkan tugas ini</button>
                    </form>
                @elseif($block->maintenanceTask?->isOpen())
                    <a href="{{ route('admin.maintenance.automatic', ['facility' => $block->facility_id]) }}" class="text-xs font-semibold text-secondary">Lihat pemeriksaan BAU</a>
                @endif
            </div>
        @empty
            <p class="py-4 text-sm text-on-surface-variant">Tidak ada blokir aktif.</p>
        @endforelse
    </div>
    <div class="mt-3">{{ $reviewBlocks->links() }}</div>
</details>

<div class="grid gap-5 lg:grid-cols-3">
    <x-admin.panel class="lg:col-span-2" title="Timeline Jadwal & Blokir ({{ $rangeStart->format('d M') }} – {{ $rangeEnd->format('d M Y') }})" description="Jadwal booking, tugas maintenance, blokir pembersihan, dan perbaikan pada periode terpilih.">
        @if($bookings->isNotEmpty())
            <div class="border-b border-outline-variant/40 px-5 py-3 text-xs font-bold uppercase tracking-wide text-on-surface-variant">Peminjaman &amp; Hold ({{ $bookings->count() }})</div>
            <div class="divide-y divide-outline-variant/40">
                @foreach($bookings as $booking)
                    <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-3 text-sm">
                        <div><p class="font-semibold">{{ $booking->facility?->name }} · {{ $booking->booking_code }}</p><p class="text-xs text-on-surface-variant">{{ $booking->event_name }}</p>
                            @forelse($booking->sessions as $session)
                                @if($session->start_at <= $rangeEnd && $session->end_at >= $rangeStart)
                                    <p class="text-xs text-on-surface-variant">{{ $session->start_at?->format('d M Y H:i') }}–{{ $session->end_at?->format('d M Y H:i') }} WIB</p>
                                @endif
                            @empty
                                <p class="text-xs text-on-surface-variant">{{ $booking->start_at?->format('d M Y H:i') }}–{{ $booking->end_at?->format('d M Y H:i') }} WIB</p>
                            @endforelse
                        </div>
                        <div class="flex items-center gap-2"><x-admin.status-badge :status="$booking->status" /><a class="font-semibold text-secondary" href="{{ route('admin.pengajuan.show', $booking) }}">Detail</a></div>
                    </div>
                @endforeach
            </div>
        @endif
        <div class="divide-y divide-outline-variant/40">
            @forelse ($tasks as $task)
                <div class="flex flex-col gap-2 px-5 py-3.5 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-mono text-xs font-bold text-secondary">{{ $task->task_code }}</span>
                            <x-admin.status-badge :status="$task->status" />
                            <x-admin.status-badge :status="$task->assignment_status" />
                        </div>
                        <p class="mt-1 text-sm font-semibold text-on-surface">{{ $task->facility?->name }} — {{ $task->title }}</p>
                        <p class="text-xs text-on-surface-variant">
                            Maintenance: {{ $task->scheduled_start_at?->format('d M Y H:i') }} – {{ $task->scheduled_end_at?->format('H:i') }} WIB
                            @if ($task->handover_minutes > 0)
                                · Pengosongan: {{ $task->handover_minutes }} menit
                            @endif
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <a href="{{ route('admin.maintenance.automatic', ['facility' => $task->facility_id]) }}" class="rounded-lg border border-outline-variant px-3 py-1.5 text-xs font-semibold text-on-surface hover:bg-surface-container">Periksa Maintenance</a>
                    </div>
                </div>
            @empty
                @if($activity === 'maintenance' || $activity === '')
                <div class="p-5">
                    <x-admin.empty-state icon="event_busy" title="Belum ada jadwal maintenance pada periode ini" description="Maintenance otomatis akan muncul ketika pengajuan peminjaman dikonfirmasi, atau tambahkan blokir manual di panel kanan." />
                </div>
                @endif
            @endforelse
        </div>

        @if ($blocks->isNotEmpty())
            <div class="border-t border-outline-variant/40 bg-surface-container/40 px-5 py-3">
                <h3 class="text-xs font-bold uppercase tracking-wider text-on-surface-variant">Blokir Aktif ({{ $blocks->count() }})</h3>
                <div class="mt-2 space-y-2">
                    @foreach ($blocks as $block)
                        <div class="flex flex-col gap-2 rounded-xl bg-surface p-3 text-xs ring-1 ring-outline-variant/40 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <span class="font-bold">{{ $block->facility?->name }}</span>
                                <span class="rounded bg-slate-100 px-1.5 py-0.5 font-semibold">{{ $blockTypes[$block->block_type] ?? $block->block_type }}</span>
                                <p class="mt-0.5 text-on-surface-variant">{{ $block->start_at?->format('d M Y H:i') }} – {{ $block->end_at?->format('d M Y H:i') }} WIB · {{ $block->reason }}</p>
                            </div>
                            @if (! $block->maintenanceTask || ! $block->maintenanceTask->isOpen())
                                <form method="POST" action="{{ route('admin.maintenance.blocks.release', $block) }}" class="flex flex-wrap items-center gap-2">
                                    @csrf
                                    <input name="reason" required minlength="10" maxlength="500" placeholder="Alasan pelepasan *" class="h-9 rounded-lg border border-outline-variant px-2 text-xs">
                                    <button type="submit" class="rounded-lg border border-outline-variant px-2.5 py-1 font-semibold hover:bg-surface-container">Lepas Blokir</button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </x-admin.panel>

    <div class="space-y-5">
        <x-admin.panel title="Tambah Blokir / Pemeliharaan" description="Blokir pembersihan, perbaikan, atau maintenance preventif oleh BAU.">
            <form method="POST" action="{{ route('admin.maintenance.blocks.store') }}" class="space-y-3 p-5 text-sm">
                @csrf
                <div>
                    <label class="block text-xs font-bold">Fasilitas *</label>
                    <select name="facility_id" required class="mt-1 h-10 w-full rounded-xl border-0 bg-surface-container px-3 ring-1 ring-inset ring-outline-variant">
                        @foreach ($facilities as $facility)
                            <option value="{{ $facility->id }}">{{ $facility->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold">Jenis Blokir *</label>
                    <select name="block_type" required class="mt-1 h-10 w-full rounded-xl border-0 bg-surface-container px-3 ring-1 ring-inset ring-outline-variant">
                        @foreach ($blockTypes as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid gap-2 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs font-bold">Mulai *</label>
                        <input type="datetime-local" name="start_at" required class="mt-1 h-10 w-full rounded-xl border-0 bg-surface-container px-2.5 text-xs ring-1 ring-inset ring-outline-variant">
                    </div>
                    <div>
                        <label class="block text-xs font-bold">Selesai *</label>
                        <input type="datetime-local" name="end_at" required class="mt-1 h-10 w-full rounded-xl border-0 bg-surface-container px-2.5 text-xs ring-1 ring-inset ring-outline-variant">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold">Alasan / Kebutuhan *</label>
                    <textarea name="reason" rows="2" required placeholder="Alasan pemeliharaan atau perbaikan..." class="mt-1 w-full rounded-xl border-0 bg-surface-container p-2.5 text-sm ring-1 ring-inset ring-outline-variant"></textarea>
                </div>
                <input type="hidden" name="create_task" value="0">
                <button type="submit" class="h-10 w-full rounded-xl bg-secondary font-semibold text-on-secondary">Simpan Blokir Jadwal</button>
            </form>
        </x-admin.panel>

        <x-admin.panel title="Status Kesiapan Fasilitas Saat Ini" description="Status real-time memperhitungkan booking, blokir, dan tugas maintenance aktif.">
            <div class="divide-y divide-outline-variant/40 text-xs">
                @foreach ($facilities as $facility)
                    @php($st = $statusMap[$facility->id] ?? 'open')
                    <div class="px-4 py-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-on-surface">{{ $facility->name }}</span>
                            <span class="rounded-full px-2 py-0.5 font-semibold {{ match($st) { 'open' => 'bg-emerald-50 text-emerald-800', 'in_use' => 'bg-blue-50 text-blue-800', 'blocked' => 'bg-rose-50 text-rose-800', default => 'bg-slate-100 text-slate-700' } }}">
                                {{ match($st) { 'open' => 'Siap / Terbuka', 'in_use' => 'Sedang Dipakai', 'blocked' => 'Terblokir / Maintenance', 'inactive' => 'Nonaktif', default => 'Di Luar Jam Operasional' } }}
                            </span>
                        </div>
                        <form method="POST" action="{{ route('admin.maintenance.facilities.config', $facility) }}" class="mt-2 flex flex-wrap items-center gap-1.5">
                            @csrf
                            @method('PATCH')
                            <span class="text-[11px] text-on-surface-variant">Serah terima:</span>
                            <input type="number" name="handover_minutes" min="0" max="240" value="{{ $facility->handover_minutes ?? 0 }}" class="h-7 w-14 rounded-lg bg-surface-container px-1.5 text-xs ring-1 ring-outline-variant" title="Menit handover">
                            <span class="text-[11px] text-on-surface-variant">Maint:</span>
                            <input type="number" name="maintenance_duration_minutes" min="15" max="1440" required value="{{ $facility->maintenance_duration_minutes }}" placeholder="Wajib" class="h-7 w-16 rounded-lg bg-surface-container px-1.5 text-xs ring-1 ring-outline-variant" title="Menit maintenance">
                            <label class="flex items-center gap-1 text-[11px]">
                                <input type="hidden" name="requires_technical_clearance" value="0">
                                <input type="checkbox" name="requires_technical_clearance" value="1" @checked($facility->requires_technical_clearance)>
                                Kelayakan Teknis
                            </label>
                            <button type="submit" class="rounded-lg bg-surface-container px-2 py-1 font-semibold hover:bg-secondary hover:text-on-secondary">Simpan</button>
                            <details class="w-full pt-1">
                                <summary class="cursor-pointer text-[11px] font-semibold text-secondary">Item checklist khusus ({{ is_array($facility->checklist_template) ? count($facility->checklist_template) : 'Standar' }})</summary>
                                <textarea name="checklist_lines" rows="3" placeholder="Kosongkan untuk checklist standar. Tulis 1 item per baris untuk custom fasilitas ini." class="mt-1.5 w-full rounded-lg bg-surface-container p-2 text-[11px] ring-1 ring-outline-variant">{{ is_array($facility->checklist_template) ? collect($facility->checklist_template)->pluck('label')->join("\n") : '' }}</textarea>
                            </details>
                        </form>
                    </div>
                @endforeach
            </div>
        </x-admin.panel>
    </div>
</div>
@endsection

