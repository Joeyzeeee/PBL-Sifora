@extends('layouts.dashboard')

@section('title', 'Maintenance Otomatis - SIFORA')
@section('breadcrumb', 'Maintenance')

@section('content')
<x-admin.page-header eyebrow="Fasilitas" title="Maintenance Otomatis" description="Setiap sesi peminjaman yang dikonfirmasi mendapat blokir setelah kegiatan. BAU memeriksa kesiapan tanpa akun atau laporan petugas.">
    <x-slot:actions><a href="{{ route('admin.maintenance.calendar') }}" class="inline-flex h-10 items-center rounded-xl border border-outline-variant bg-white px-4 text-sm font-semibold">Kalender Fasilitas</a></x-slot:actions>
</x-admin.page-header>
@include('admin.maintenance.partials.alerts')

@if($missingDuration->isNotEmpty())
    <div class="mb-5 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-950" role="alert">
        <p class="font-bold">Durasi maintenance belum diatur pada {{ $missingDuration->count() }} fasilitas aktif.</p>
        <p class="mt-1">Booking fasilitas tersebut belum dapat dikonfirmasi. Isi durasi dalam form edit fasilitas sebelum mengambil keputusan approval.</p>
        <div class="mt-2 flex flex-wrap gap-2">@foreach($missingDuration as $facility)<a class="rounded-lg bg-white px-3 py-1.5 font-semibold underline" href="{{ route('admin.fasilitas', ['edit' => $facility->code]) }}">Atur {{ $facility->name }}</a>@endforeach</div>
    </div>
@endif

<x-admin.filter-bar>
    <form method="GET" action="{{ route('admin.maintenance.automatic') }}" class="contents">
        <label class="lg:col-span-4"><span class="sr-only">Status maintenance</span><select name="status" class="h-11 w-full rounded-xl bg-surface-container px-3 text-sm ring-1 ring-outline-variant"><option value="open" @selected($status === 'open')>Perlu tindakan BAU</option><option value="repair_required" @selected($status === 'repair_required')>Perlu perbaikan</option><option value="completed" @selected($status === 'completed')>Sudah siap</option><option value="all" @selected($status === 'all')>Semua riwayat</option></select></label>
        <label class="lg:col-span-5"><span class="sr-only">Fasilitas</span><select name="facility" class="h-11 w-full rounded-xl bg-surface-container px-3 text-sm ring-1 ring-outline-variant"><option value="">Semua fasilitas</option>@foreach($facilities as $facility)<option value="{{ $facility->id }}" @selected($selectedFacilityId === $facility->id)>{{ $facility->name }}</option>@endforeach</select></label>
        <button class="lg:col-span-3 h-11 rounded-xl bg-secondary px-4 text-sm font-semibold text-on-secondary">Terapkan filter</button>
    </form>
</x-admin.filter-bar>

<div class="space-y-4">
    @forelse($tasks as $task)
        @php
            $bookingUnconfirmed = $task->task_type === 'post_booking' && !in_array($task->booking?->status, ['approved', 'completed'], true);
            $activeBlocks = $task->blocks->where('is_active', true);
        @endphp
        <article class="rounded-2xl border border-outline-variant/50 bg-white p-5 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="font-mono text-xs font-bold text-secondary">{{ $task->task_code }}</p>
                    <h2 class="mt-1 text-lg font-bold">{{ $task->facility?->name ?? 'Fasilitas tidak tersedia' }}</h2>
                    <p class="text-sm text-on-surface-variant">{{ $task->title }}</p>
                    @if($task->booking)<a class="mt-1 inline-block text-sm font-semibold text-secondary" href="{{ route('admin.pengajuan.show', $task->booking) }}">Booking {{ $task->booking->booking_code }} · {{ $task->booking->status }}</a>@endif
                </div>
                <x-admin.status-badge :status="$task->status" />
            </div>
            <dl class="mt-4 grid gap-3 rounded-xl bg-surface-container/60 p-4 text-sm sm:grid-cols-3">
                <div><dt class="text-xs font-semibold text-on-surface-variant">Serah terima</dt><dd>{{ $task->handover_start_at ? $task->handover_start_at->format('d M Y H:i').'–'.$task->handover_end_at?->format('H:i').' WIB' : 'Tanpa jeda' }}</dd></div>
                <div><dt class="text-xs font-semibold text-on-surface-variant">Maintenance</dt><dd>{{ $task->scheduled_start_at?->format('d M Y H:i') }}–{{ $task->scheduled_end_at?->format('H:i') }} WIB</dd></div>
                <div><dt class="text-xs font-semibold text-on-surface-variant">Durasi saat dijadwalkan</dt><dd>{{ $task->duration_minutes }} menit</dd></div>
            </dl>
            @if($activeBlocks->isNotEmpty())
                <div class="mt-3 text-xs text-on-surface-variant">@foreach($activeBlocks as $block)<p>{{ ucfirst($block->block_type) }}: {{ $block->start_at?->format('d M Y H:i') }}–{{ $block->end_at?->format('d M Y H:i') }} WIB</p>@endforeach</div>
            @endif
            @if($task->verified_at)<p class="mt-3 text-xs text-emerald-800">Dinyatakan siap oleh {{ $task->verifier?->name ?? 'BAU' }} pada {{ $task->verified_at->format('d M Y H:i') }} WIB. {{ $task->verification_note }}</p>@endif

            @if($bookingUnconfirmed && $task->isOpen())
                <p class="mt-4 rounded-lg bg-amber-50 p-3 text-sm text-amber-900">Booking terkait belum terkonfirmasi. Tinjau blokir historis di <a class="font-bold underline" href="{{ route('admin.maintenance.calendar') }}#tinjau-blokir">Kalender Fasilitas</a>; tugas ini tidak dapat ditandai siap melalui alur normal.</p>
            @elseif($task->isOpen())
                <div class="mt-4 grid gap-3 lg:grid-cols-3">
                    <details class="rounded-xl border border-emerald-200 p-3 text-sm"><summary class="cursor-pointer font-bold text-emerald-800">Tandai Siap</summary>
                        <form method="POST" action="{{ route('admin.maintenance.automatic.ready', $task) }}" class="mt-3 space-y-2">@csrf
                            <p class="text-xs text-on-surface-variant">Dapat diputuskan setelah jadwal maintenance selesai. Blokir yang waktunya belum berakhir tetap berlaku.</p>
                            <textarea name="reason" required minlength="5" maxlength="500" rows="2" placeholder="Hasil pemeriksaan BAU *" class="w-full rounded-lg border border-outline-variant p-2"></textarea>
                            @if($task->safety_hold || $task->status === 'repair_required')<label class="flex gap-2 text-xs"><input type="checkbox" name="technical_clearance_confirmed" value="1" required><span>Saya memastikan kelayakan teknis fasilitas.</span></label>@endif
                            <button class="rounded-lg bg-emerald-700 px-3 py-2 font-semibold text-white">Simpan kesiapan</button>
                        </form>
                    </details>
                    <details class="rounded-xl border border-amber-200 p-3 text-sm"><summary class="cursor-pointer font-bold text-amber-900">Perpanjang Maintenance</summary>
                        <form method="POST" action="{{ route('admin.maintenance.automatic.extend', $task) }}" class="mt-3 space-y-2">@csrf
                            <label class="block text-xs">Blokir hingga<input type="datetime-local" name="new_end_at" required class="mt-1 h-10 w-full rounded-lg border border-outline-variant px-2"></label>
                            <textarea name="reason" required minlength="5" maxlength="500" rows="2" placeholder="Alasan perpanjangan *" class="w-full rounded-lg border border-outline-variant p-2"></textarea>
                            <button class="rounded-lg bg-amber-700 px-3 py-2 font-semibold text-white">Perpanjang</button>
                        </form>
                    </details>
                    <details class="rounded-xl border border-rose-200 p-3 text-sm"><summary class="cursor-pointer font-bold text-rose-800">Tandai Perlu Perbaikan</summary>
                        <form method="POST" action="{{ route('admin.maintenance.automatic.repair', $task) }}" class="mt-3 space-y-2">@csrf
                            <label class="block text-xs">Blokir perbaikan hingga<input type="datetime-local" name="block_until" required class="mt-1 h-10 w-full rounded-lg border border-outline-variant px-2"></label>
                            <textarea name="reason" required minlength="5" maxlength="1000" rows="2" placeholder="Kerusakan dan tindak lanjut *" class="w-full rounded-lg border border-outline-variant p-2"></textarea>
                            <button class="rounded-lg bg-rose-700 px-3 py-2 font-semibold text-white">Simpan perbaikan</button>
                        </form>
                    </details>
                </div>
            @endif
        </article>
    @empty
        <x-admin.empty-state icon="event_available" title="Belum ada maintenance pada filter ini" description="Blokir otomatis akan muncul setelah peminjaman dikonfirmasi dan durasi fasilitas sudah diatur." />
    @endforelse
</div>
@if($tasks->hasPages())<div class="mt-5">{{ $tasks->links() }}</div>@endif
@endsection
