@extends('layouts.dashboard')

@section('title', 'Kalender Fasilitas - SIFORA Polinema')
@section('breadcrumb', 'Kalender Fasilitas')

@section('content')
<div class="flex flex-col gap-6" x-data="{
    showAddBlockModal: false,
    selectedEvent: null,
    showDetailModal: false,
    releaseBlockId: null,
    releaseBlockAction: '',
    showReleaseModal: false,
    openEventDetail(event) {
        this.selectedEvent = event;
        this.showDetailModal = true;
    },
    openReleaseModal(blockId, releaseUrl) {
        this.releaseBlockId = blockId;
        this.releaseBlockAction = releaseUrl;
        this.showReleaseModal = true;
    }
}">

    <!-- Top Header & Primary Action -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-3 border-b border-surface-container-high/60">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-on-surface">Kalender Fasilitas</h1>
            <p class="text-sm text-on-surface-variant mt-0.5">Jadwal terpadu peminjaman, maintenance, dan blokir fasilitas kampus.</p>
        </div>

        <div class="flex items-center gap-2.5">
            <button type="button" @click="showAddBlockModal = true" class="inline-flex items-center gap-2 h-10 px-4 rounded-xl bg-secondary text-on-secondary text-xs font-semibold hover:bg-secondary-container transition-all shadow-sm">
                <span class="material-symbols-outlined text-[18px]">lock</span>
                <span>Tambah Blokir</span>
            </button>
        </div>
    </div>

    @include('admin.maintenance.partials.alerts')

    @if ($heldFacilities->isNotEmpty())
        <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-xs sm:text-sm text-rose-900 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-sm" role="alert">
            <div class="flex items-start gap-2.5">
                <span class="material-symbols-outlined text-rose-600 text-[20px] flex-shrink-0 mt-0.5">warning</span>
                <div>
                    <span class="font-bold">{{ $heldFacilities->count() }} Fasilitas Belum Siap Digunakan.</span>
                    <p class="mt-0.5 text-xs text-rose-800">Terdapat pemeliharaan yang telah melewati jadwal atau memerlukan perbaikan teknis sebelum dapat disewakan kembali.</p>
                </div>
            </div>
            <a href="{{ route('admin.maintenance.automatic') }}" class="px-3 py-1.5 rounded-lg bg-rose-600 text-white text-xs font-semibold hover:bg-rose-700 flex-shrink-0 shadow-sm self-start sm:self-auto">
                Pemeriksaan Kesiapan BAU
            </a>
        </div>
    @endif

    <!-- Controls Bar: Filter, Navigasi Tanggal & View Mode -->
    <div class="bg-surface-container-lowest border border-outline-variant/40 rounded-2xl p-4 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        
        <!-- Filter Form -->
        <form method="GET" action="{{ route('admin.maintenance.calendar') }}" class="flex flex-wrap items-center gap-2.5">
            <input type="hidden" name="view" value="{{ $viewMode }}">
            @if($viewMode === 'week')
                <input type="hidden" name="ref_date" value="{{ $refDate }}">
            @else
                <input type="hidden" name="month" value="{{ $monthParam }}">
            @endif

            <!-- Filter Fasilitas -->
            <label class="sr-only" for="calendar-facility">Pilih Fasilitas</label>
            <select id="calendar-facility" name="facility" onchange="this.form.submit()" class="h-10 rounded-xl border border-outline-variant/60 bg-surface-container-low px-3 text-xs font-semibold text-on-surface focus:ring-2 focus:ring-secondary">
                <option value="">Semua Fasilitas ({{ $facilities->count() }})</option>
                @foreach ($facilities as $facility)
                    <option value="{{ $facility->id }}" @selected($selectedFacilityId === $facility->id)>{{ $facility->name }}</option>
                @endforeach
            </select>

            <!-- Filter Jenis Jadwal -->
            <label class="sr-only" for="calendar-activity">Jenis Jadwal</label>
            <select id="calendar-activity" name="activity" onchange="this.form.submit()" class="h-10 rounded-xl border border-outline-variant/60 bg-surface-container-low px-3 text-xs font-semibold text-on-surface focus:ring-2 focus:ring-secondary">
                <option value="">Semua Aktivitas</option>
                <option value="booking" @selected($activity === 'booking')>Peminjaman &amp; Hold</option>
                <option value="maintenance" @selected($activity === 'maintenance')>Maintenance Otomatis</option>
                <option value="block" @selected($activity === 'block')>Blokir Manual BAU</option>
            </select>

            @if($selectedFacilityId || $activity)
                <a href="{{ route('admin.maintenance.calendar', ['view' => $viewMode]) }}" class="inline-flex items-center gap-1 h-10 px-2.5 rounded-xl text-xs font-semibold text-on-surface-variant hover:text-on-surface hover:bg-surface-container transition-colors" title="Reset filter">
                    <span class="material-symbols-outlined text-[16px]">restart_alt</span>
                    <span>Reset</span>
                </a>
            @endif
        </form>

        <!-- Navigasi Periode & View Mode Switcher -->
        <div class="flex flex-wrap items-center justify-between sm:justify-end gap-3 w-full lg:w-auto">
            <!-- Prev / Next Periode -->
            <div class="flex items-center gap-1.5 bg-surface-container-low border border-outline-variant/50 rounded-xl p-1">
                @if($viewMode === 'week')
                    <a href="{{ route('admin.maintenance.calendar', array_merge(request()->query(), ['view' => 'week', 'ref_date' => $prevWeek])) }}" class="w-8 h-8 rounded-lg flex items-center justify-center text-on-surface-variant hover:text-on-surface hover:bg-surface-container transition-colors" title="Minggu Sebelumnya">
                        <span class="material-symbols-outlined text-[18px]">chevron_left</span>
                    </a>
                    <span class="px-2 text-xs font-bold text-on-surface whitespace-nowrap">{{ $currentPeriodLabel }}</span>
                    <a href="{{ route('admin.maintenance.calendar', array_merge(request()->query(), ['view' => 'week', 'ref_date' => $nextWeek])) }}" class="w-8 h-8 rounded-lg flex items-center justify-center text-on-surface-variant hover:text-on-surface hover:bg-surface-container transition-colors" title="Minggu Selanjutnya">
                        <span class="material-symbols-outlined text-[18px]">chevron_right</span>
                    </a>
                @else
                    <a href="{{ route('admin.maintenance.calendar', array_merge(request()->query(), ['view' => 'month', 'month' => $prevMonth])) }}" class="w-8 h-8 rounded-lg flex items-center justify-center text-on-surface-variant hover:text-on-surface hover:bg-surface-container transition-colors" title="Bulan Sebelumnya">
                        <span class="material-symbols-outlined text-[18px]">chevron_left</span>
                    </a>
                    <span class="px-2 text-xs font-bold text-on-surface whitespace-nowrap">{{ $currentPeriodLabel }}</span>
                    <a href="{{ route('admin.maintenance.calendar', array_merge(request()->query(), ['view' => 'month', 'month' => $nextMonth])) }}" class="w-8 h-8 rounded-lg flex items-center justify-center text-on-surface-variant hover:text-on-surface hover:bg-surface-container transition-colors" title="Bulan Selanjutnya">
                        <span class="material-symbols-outlined text-[18px]">chevron_right</span>
                    </a>
                @endif
            </div>

            <!-- View Mode Switch: Bulan, Minggu, Daftar -->
            <div class="flex items-center gap-1 bg-surface-container-low border border-outline-variant/50 rounded-xl p-1 text-xs font-semibold">
                <a href="{{ route('admin.maintenance.calendar', array_merge(request()->query(), ['view' => 'month'])) }}" class="px-3 py-1.5 rounded-lg transition-all {{ $viewMode === 'month' ? 'bg-surface-container-lowest text-secondary shadow-sm font-bold' : 'text-on-surface-variant hover:text-on-surface' }}">
                    Bulan
                </a>
                <a href="{{ route('admin.maintenance.calendar', array_merge(request()->query(), ['view' => 'week'])) }}" class="px-3 py-1.5 rounded-lg transition-all {{ $viewMode === 'week' ? 'bg-surface-container-lowest text-secondary shadow-sm font-bold' : 'text-on-surface-variant hover:text-on-surface' }}">
                    Minggu
                </a>
                <a href="{{ route('admin.maintenance.calendar', array_merge(request()->query(), ['view' => 'list'])) }}" class="px-3 py-1.5 rounded-lg transition-all {{ $viewMode === 'list' ? 'bg-surface-container-lowest text-secondary shadow-sm font-bold' : 'text-on-surface-variant hover:text-on-surface' }}">
                    Daftar
                </a>
            </div>
        </div>
    </div>

    <!-- Legenda Jadwal Ringkas -->
    <div class="flex flex-wrap items-center gap-4 text-xs font-semibold px-1">
        <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-blue-600 inline-block"></span><span class="text-on-surface-variant">Peminjaman Disetujui</span></span>
        <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-amber-500 inline-block"></span><span class="text-on-surface-variant">Pengajuan / Hold</span></span>
        <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-violet-600 inline-block"></span><span class="text-on-surface-variant">Maintenance Pasca Acara</span></span>
        <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-rose-600 inline-block"></span><span class="text-on-surface-variant">Blokir Manual BAU</span></span>
    </div>

    <!-- TAMPILAN 1: Kalender Bulanan (Month Grid) -->
    @if($viewMode === 'month')
        <div class="bg-surface-container-lowest border border-outline-variant/40 rounded-2xl shadow-sm overflow-hidden hidden md:block">
            <!-- Header Hari (Senin s.d. Minggu) -->
            <div class="grid grid-cols-7 border-b border-outline-variant/40 bg-surface-container-low text-center text-xs font-bold text-on-surface-variant py-2.5">
                <div>Senin</div>
                <div>Selasa</div>
                <div>Rabu</div>
                <div>Kamis</div>
                <div>Jumat</div>
                <div>Sabtu</div>
                <div>Minggu</div>
            </div>

            <!-- Grid Sel Hari -->
            <div class="grid grid-cols-7 divide-x divide-y divide-outline-variant/30 text-xs">
                @foreach($gridDays as $day)
                    <div class="min-h-[110px] p-2 flex flex-col justify-between transition-colors {{ $day['is_current_month'] ? 'bg-surface-container-lowest' : 'bg-surface-container-low/40 text-outline' }} {{ $day['is_today'] ? 'ring-2 ring-inset ring-secondary/50' : '' }}">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-xs {{ $day['is_today'] ? 'w-6 h-6 rounded-full bg-secondary text-on-secondary flex items-center justify-center font-extrabold' : ($day['is_current_month'] ? 'text-on-surface' : 'text-outline') }}">
                                {{ $day['day_num'] }}
                            </span>
                            @if(count($day['events']) > 0)
                                <span class="text-[10px] text-on-surface-variant font-mono">{{ count($day['events']) }} agenda</span>
                            @endif
                        </div>

                        <!-- Daftar Badge Event Hari Tersebut -->
                        <div class="flex flex-col gap-1 mt-1.5 flex-1">
                            @foreach(array_slice($day['events'], 0, 3) as $ev)
                                <button type="button" @click="openEventDetail({{ json_encode($ev) }})" class="w-full text-left truncate px-2 py-1 rounded-md text-[11px] font-semibold border transition-all hover:opacity-80 {{ $ev['bg_class'] }}">
                                    <span class="font-bold">[{{ substr($ev['time_str'], 0, 5) }}]</span> {{ $ev['title'] }}
                                </button>
                            @endforeach

                            @if(count($day['events']) > 3)
                                <button type="button" @click="openEventDetail({{ json_encode($day['events'][0]) }})" class="text-[10px] text-secondary font-bold text-left hover:underline px-1">
                                    +{{ count($day['events']) - 3 }} agenda lainnya
                                </button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Mobile Fallback for Month View (Renders Agenda on Mobile) -->
        <div class="md:hidden">
            <div class="bg-surface-container-lowest border border-outline-variant/40 rounded-2xl p-4 shadow-sm flex flex-col gap-3">
                <div class="flex items-center justify-between pb-2 border-b border-outline-variant/40 text-xs">
                    <span class="font-bold text-on-surface">Agenda Bulan {{ $currentPeriodLabel }}</span>
                    <span class="text-on-surface-variant font-mono">{{ count($unifiedList) }} Jadwal</span>
                </div>
                @forelse($unifiedList as $ev)
                    <div @click="openEventDetail({{ json_encode($ev) }})" class="p-3 rounded-xl border border-outline-variant/40 bg-surface-container-low/40 flex flex-col gap-1 text-xs cursor-pointer hover:border-secondary/40">
                        <div class="flex items-center justify-between">
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider {{ $ev['badge_pill'] }}">{{ $ev['kind_label'] }}</span>
                            <span class="text-[11px] text-on-surface-variant font-medium">{{ $ev['time_str'] }}</span>
                        </div>
                        <h4 class="font-bold text-on-surface mt-1">{{ $ev['title'] }}</h4>
                        <p class="text-on-surface-variant text-[11px]">{{ $ev['facility_name'] }} · {{ $ev['date_str'] }}</p>
                    </div>
                @empty
                    <div class="py-8 text-center text-xs text-on-surface-variant">Tidak ada agenda pada bulan ini.</div>
                @endforelse
            </div>
        </div>
    @endif

    <!-- TAMPILAN 2: Kalender Mingguan (Week Grid) -->
    @if($viewMode === 'week')
        <div class="bg-surface-container-lowest border border-outline-variant/40 rounded-2xl shadow-sm overflow-hidden hidden md:block">
            <div class="grid grid-cols-7 border-b border-outline-variant/40 bg-surface-container-low text-center text-xs font-bold text-on-surface-variant py-2.5">
                @foreach($gridDays as $day)
                    <div class="{{ $day['is_today'] ? 'text-secondary font-extrabold' : '' }}">
                        {{ $day['day_name'] }}, {{ $day['date']->format('d M') }}
                    </div>
                @endforeach
            </div>

            <div class="grid grid-cols-7 divide-x divide-outline-variant/30 text-xs min-h-[360px]">
                @foreach($gridDays as $day)
                    <div class="p-2.5 flex flex-col gap-2 {{ $day['is_today'] ? 'bg-secondary-fixed/10' : 'bg-surface-container-lowest' }}">
                        @forelse($day['events'] as $ev)
                            <div @click="openEventDetail({{ json_encode($ev) }})" class="p-2.5 rounded-xl border transition-all cursor-pointer hover:shadow-sm flex flex-col gap-1 {{ $ev['bg_class'] }}">
                                <span class="text-[10px] font-bold uppercase tracking-wider">{{ $ev['kind_label'] }}</span>
                                <h4 class="font-bold text-xs line-clamp-2 leading-tight">{{ $ev['title'] }}</h4>
                                <span class="text-[11px] font-medium opacity-80 mt-1">{{ $ev['time_str'] }}</span>
                                <span class="text-[11px] opacity-90 truncate font-semibold">{{ $ev['facility_name'] }}</span>
                            </div>
                        @empty
                            <div class="py-12 text-center text-[11px] text-on-surface-variant/60">Tidak ada agenda</div>
                        @endforelse
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Mobile Fallback for Week View -->
        <div class="md:hidden">
            <div class="bg-surface-container-lowest border border-outline-variant/40 rounded-2xl p-4 shadow-sm flex flex-col gap-3">
                <span class="font-bold text-xs text-on-surface pb-2 border-b border-outline-variant/40">Agenda Mingguan: {{ $currentPeriodLabel }}</span>
                @forelse($unifiedList as $ev)
                    <div @click="openEventDetail({{ json_encode($ev) }})" class="p-3 rounded-xl border border-outline-variant/40 bg-surface-container-low/40 flex flex-col gap-1 text-xs cursor-pointer hover:border-secondary/40">
                        <div class="flex items-center justify-between">
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider {{ $ev['badge_pill'] }}">{{ $ev['kind_label'] }}</span>
                            <span class="text-[11px] text-on-surface-variant font-medium">{{ $ev['time_str'] }}</span>
                        </div>
                        <h4 class="font-bold text-on-surface mt-1">{{ $ev['title'] }}</h4>
                        <p class="text-on-surface-variant text-[11px]">{{ $ev['facility_name'] }} · {{ $ev['date_str'] }}</p>
                    </div>
                @empty
                    <div class="py-8 text-center text-xs text-on-surface-variant">Tidak ada agenda pada minggu ini.</div>
                @endforelse
            </div>
        </div>
    @endif

    <!-- TAMPILAN 3: Daftar / Agenda (List View) -->
    @if($viewMode === 'list')
        <div class="bg-surface-container-lowest border border-outline-variant/40 rounded-2xl p-5 shadow-sm flex flex-col gap-4">
            <div class="flex items-center justify-between pb-3 border-b border-surface-container-high/60">
                <div>
                    <h2 class="text-base font-bold text-on-surface">Daftar Jadwal &amp; Agenda Terpadu</h2>
                    <p class="text-xs text-on-surface-variant">Menampilkan seluruh permohonan, pemeliharaan, dan blokir jadwal secara kronologis.</p>
                </div>
                <span class="text-xs font-semibold text-on-surface-variant">{{ count($unifiedList) }} Total Agenda</span>
            </div>

            @if(empty($unifiedList))
                <div class="py-12 flex flex-col items-center justify-center text-center gap-2 text-on-surface-variant">
                    <span class="material-symbols-outlined text-[36px] text-outline">event_busy</span>
                    <p class="text-xs">Tidak ada jadwal peminjaman atau blokir pada periode ini.</p>
                </div>
            @else
                <div class="divide-y divide-outline-variant/30">
                    @foreach($unifiedList as $ev)
                        <div class="py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-surface-container-low/40 px-2 rounded-xl transition-colors">
                            <div class="flex items-start gap-3">
                                <span class="px-2.5 py-1 rounded-lg text-[10px] font-bold uppercase tracking-wider border {{ $ev['bg_class'] }} flex-shrink-0 mt-0.5">
                                    {{ $ev['kind_label'] }}
                                </span>
                                <div class="flex flex-col">
                                    <h3 class="text-xs font-bold text-on-surface">{{ $ev['title'] }}</h3>
                                    <p class="text-[11px] text-on-surface-variant mt-0.5">
                                        <strong class="text-on-surface">{{ $ev['facility_name'] }}</strong> ({{ $ev['location'] }}) · {{ $ev['date_str'] }}, <strong class="text-secondary">{{ $ev['time_str'] }}</strong>
                                    </p>
                                    <span class="text-[10px] text-on-surface-variant/80 mt-0.5">Pemohon: {{ $ev['applicant'] }} ({{ $ev['institution'] }}) · Kode: {{ $ev['code'] }}</span>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 flex-shrink-0 self-start sm:self-auto">
                                <button type="button" @click="openEventDetail({{ json_encode($ev) }})" class="h-8 px-3 rounded-lg border border-outline-variant/60 bg-surface-container-lowest text-xs font-semibold text-on-surface hover:bg-surface-container transition-all">
                                    Detail
                                </button>
                                @if($ev['detail_url'])
                                    <a href="{{ $ev['detail_url'] }}" class="h-8 px-3 rounded-lg bg-secondary text-on-secondary text-xs font-semibold hover:bg-secondary-container transition-all flex items-center justify-center">
                                        Tinjau
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endif

    <!-- Collapsible: Tinjau Blokir Aktif (Audit & Histori Blokir) -->
    <details class="bg-surface-container-lowest border border-outline-variant/40 rounded-2xl p-4 shadow-sm" id="tinjau-blokir">
        <summary class="cursor-pointer text-sm font-bold text-on-surface flex items-center justify-between">
            <span class="flex items-center gap-2">
                <span class="material-symbols-outlined text-[18px] text-secondary">history</span>
                <span>Tinjau Blokir &amp; Histori Jadwal ({{ $reviewBlocks->total() }})</span>
            </span>
            <span class="text-xs text-secondary font-semibold hover:underline">Buka Audit Blokir</span>
        </summary>
        <div class="mt-4 pt-3 border-t border-outline-variant/40 divide-y divide-outline-variant/30 text-xs">
            @forelse($reviewBlocks as $block)
                <div class="py-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <span class="font-bold text-on-surface">{{ $block->facility?->name }}</span> · <span class="font-semibold text-secondary">{{ $blockTypes[$block->block_type] ?? $block->block_type }}</span>
                        <p class="text-[11px] text-on-surface-variant">{{ $block->start_at?->translatedFormat('d M Y, H:i') }} – {{ $block->end_at?->translatedFormat('d M Y, H:i') }} WIB · {{ $block->reason }}</p>
                        @if($block->maintenanceTask && in_array($block->maintenanceTask->id, $legacyReviewIds, true))
                            <p class="mt-1 font-semibold text-amber-800">{{ $block->maintenanceTask->task_code }} · Kandidat pemulihan</p>
                            @if($block->maintenanceTask->assignments->isNotEmpty())
                                <p class="text-amber-800">Penugasan lama akan dibatalkan dan token petugas dicabut.</p>
                            @endif
                            <form method="POST" action="{{ route('admin.maintenance.tasks.dismiss_invalid_legacy', $block->maintenanceTask) }}" class="mt-2 flex flex-wrap items-end gap-2">
                                @csrf
                                <label class="font-medium">Alasan pemulihan
                                    <input name="reason" required minlength="10" maxlength="500" class="mt-1 block rounded-lg border border-outline-variant px-2 py-1 text-xs" placeholder="Tulis alasan pemeriksaan BAU">
                                </label>
                                <button type="submit" class="rounded-lg border border-amber-400 px-2 py-1 font-semibold text-amber-900 hover:bg-amber-50">Lepas tugas dan blokir historis</button>
                            </form>
                        @endif
                    </div>
                    @if($block->is_active && (! $block->maintenanceTask || (! $block->maintenanceTask->isOpen() && ! in_array($block->maintenanceTask->id, $legacyReviewIds, true))))
                        <button type="button" @click="openReleaseModal('{{ $block->id }}', '{{ route('admin.maintenance.blocks.release', $block) }}')" class="px-2.5 py-1 rounded-lg border border-rose-300 text-rose-700 hover:bg-rose-50 text-[11px] font-semibold self-start sm:self-auto">
                            Lepas Blokir
                        </button>
                    @endif
                </div>
            @empty
                <p class="py-3 text-xs text-on-surface-variant">Tidak ada blokir aktif yang tersimpan.</p>
            @endforelse
            <div class="mt-2">{{ $reviewBlocks->links() }}</div>
        </div>
    </details>

    <!-- MODAL 1: Tambah Blokir Manual BAU -->
    <div x-show="showAddBlockModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm" @keydown.escape.window="showAddBlockModal = false">
        <div class="bg-surface-container-lowest rounded-2xl border border-outline-variant/50 shadow-xl max-w-lg w-full p-6 flex flex-col gap-4" @click.outside="showAddBlockModal = false">
            <div class="flex items-center justify-between border-b border-surface-container-high/60 pb-3">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-secondary text-[22px]">lock</span>
                    <h3 class="text-base font-bold text-on-surface">Tambah Blokir Jadwal Fasilitas</h3>
                </div>
                <button type="button" @click="showAddBlockModal = false" class="text-on-surface-variant hover:text-on-surface">
                    <span class="material-symbols-outlined text-[20px]">close</span>
                </button>
            </div>

            <form method="POST" action="{{ route('admin.maintenance.blocks.store') }}" class="flex flex-col gap-3.5 text-xs">
                @csrf
                <div>
                    <label class="block font-bold text-on-surface mb-1">Fasilitas Kampus *</label>
                    <select name="facility_id" required class="h-10 w-full rounded-xl border border-outline-variant/60 bg-surface-container-low px-3 text-xs font-semibold text-on-surface">
                        <option value="">Pilih Fasilitas</option>
                        @foreach ($facilities as $facility)
                            <option value="{{ $facility->id }}">{{ $facility->name }} ({{ $facility->location }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-on-surface mb-1">Jenis Blokir *</label>
                    <select name="block_type" required class="h-10 w-full rounded-xl border border-outline-variant/60 bg-surface-container-low px-3 text-xs font-semibold text-on-surface">
                        <option value="manual">Blokir Sementara BAU (Kegiatan Kampus / Penutupan Khusus)</option>
                        <option value="cleaning">Pembersihan Rutin Pasca Acara</option>
                        <option value="repair">Perbaikan / Renovasi Sarpras Rusak</option>
                        <option value="maintenance">Pemeliharaan Teknis Sarana Prasarana</option>
                    </select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-on-surface mb-1">Waktu Mulai *</label>
                        <input type="datetime-local" name="start_at" required class="h-10 w-full rounded-xl border border-outline-variant/60 bg-surface-container-low px-2.5 text-xs text-on-surface">
                    </div>
                    <div>
                        <label class="block font-bold text-on-surface mb-1">Waktu Selesai *</label>
                        <input type="datetime-local" name="end_at" required class="h-10 w-full rounded-xl border border-outline-variant/60 bg-surface-container-low px-2.5 text-xs text-on-surface">
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-on-surface mb-1">Alasan Pemblokiran / Kebutuhan *</label>
                    <textarea name="reason" rows="3" required minlength="5" maxlength="500" placeholder="Jelaskan kebutuhan pemeliharaan, perbaikan darurat, atau dasar penutupan sementara fasilitas..." class="w-full rounded-xl border border-outline-variant/60 bg-surface-container-low p-2.5 text-xs text-on-surface"></textarea>
                </div>

                <input type="hidden" name="create_task" value="0">

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-surface-container-high/60 mt-1">
                    <button type="button" @click="showAddBlockModal = false" class="h-9 px-4 rounded-xl border border-outline-variant/60 text-xs font-semibold text-on-surface-variant hover:bg-surface-container">
                        Batal
                    </button>
                    <button type="submit" class="h-9 px-5 rounded-xl bg-secondary text-on-secondary text-xs font-semibold hover:bg-secondary-container shadow-sm">
                        Simpan Blokir
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 2: Detail Ringkas Event (Saat Jadwal Diklik) -->
    <div x-show="showDetailModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm" @keydown.escape.window="showDetailModal = false">
        <div class="bg-surface-container-lowest rounded-2xl border border-outline-variant/50 shadow-xl max-w-md w-full p-5 flex flex-col gap-3" @click.outside="showDetailModal = false">
            <template x-if="selectedEvent">
                <div class="flex flex-col gap-3">
                    <div class="flex items-start justify-between gap-2 border-b border-surface-container-high/60 pb-2.5">
                        <div>
                            <span class="inline-block px-2.5 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider mb-1" :class="selectedEvent.badge_pill" x-text="selectedEvent.kind_label"></span>
                            <h3 class="text-sm font-bold text-on-surface" x-text="selectedEvent.title"></h3>
                        </div>
                        <button type="button" @click="showDetailModal = false" class="text-on-surface-variant hover:text-on-surface">
                            <span class="material-symbols-outlined text-[18px]">close</span>
                        </button>
                    </div>

                    <div class="divide-y divide-outline-variant/30 text-xs">
                        <div class="py-2 flex justify-between gap-2">
                            <span class="text-on-surface-variant font-medium">Fasilitas</span>
                            <span class="font-bold text-on-surface text-right" x-text="selectedEvent.facility_name + (selectedEvent.location ? ' (' + selectedEvent.location + ')' : '')"></span>
                        </div>
                        <div class="py-2 flex justify-between gap-2">
                            <span class="text-on-surface-variant font-medium">Waktu &amp; Jam</span>
                            <span class="font-bold text-secondary text-right" x-text="selectedEvent.date_str + ' · ' + selectedEvent.time_str"></span>
                        </div>
                        <div class="py-2 flex justify-between gap-2">
                            <span class="text-on-surface-variant font-medium">Pemohon / Pihak</span>
                            <span class="font-bold text-on-surface text-right" x-text="selectedEvent.applicant + ' (' + selectedEvent.institution + ')'"></span>
                        </div>
                        <div class="py-2 flex justify-between gap-2">
                            <span class="text-on-surface-variant font-medium">Kode Referensi</span>
                            <span class="font-mono text-on-surface text-right font-semibold" x-text="selectedEvent.code"></span>
                        </div>
                        <template x-if="selectedEvent.notes">
                            <div class="py-2 flex flex-col gap-1">
                                <span class="text-on-surface-variant font-medium">Keterangan / Keperluan</span>
                                <p class="text-on-surface bg-surface-container-low p-2 rounded-lg text-[11px]" x-text="selectedEvent.notes"></p>
                            </div>
                        </template>
                    </div>

                    <!-- Actions -->
                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-surface-container-high/60 mt-1">
                        <button type="button" @click="showDetailModal = false" class="h-8 px-3 rounded-lg border border-outline-variant/60 text-xs font-semibold text-on-surface-variant hover:bg-surface-container">
                            Tutup
                        </button>
                        <template x-if="selectedEvent.detail_url">
                            <a :href="selectedEvent.detail_url" class="h-8 px-4 rounded-lg bg-secondary text-on-secondary text-xs font-semibold hover:bg-secondary-container flex items-center justify-center">
                                Tinjau Lengkap
                            </a>
                        </template>
                        <template x-if="selectedEvent.can_release">
                            <button type="button" @click="showDetailModal = false; openReleaseModal(selectedEvent.id, selectedEvent.release_url)" class="h-8 px-3 rounded-lg bg-rose-600 text-white text-xs font-semibold hover:bg-rose-700">
                                Lepas Blokir
                            </button>
                        </template>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <!-- MODAL 3: Lepas Blokir Manual -->
    <div x-show="showReleaseModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm" @keydown.escape.window="showReleaseModal = false">
        <div class="bg-surface-container-lowest rounded-2xl border border-outline-variant/50 shadow-xl max-w-sm w-full p-5 flex flex-col gap-3" @click.outside="showReleaseModal = false">
            <h3 class="text-sm font-bold text-on-surface">Konfirmasi Pelepasan Blokir</h3>
            <p class="text-xs text-on-surface-variant">Slot fasilitas akan kembali terbuka untuk jadwal peminjaman berikutnya.</p>
            <form method="POST" :action="releaseBlockAction" class="flex flex-col gap-3 text-xs mt-1">
                @csrf
                <textarea name="reason" rows="2" required minlength="10" maxlength="500" placeholder="Alasan pelepasan blokir (wajib diisi)..." class="w-full rounded-xl border border-outline-variant/60 bg-surface-container-low p-2.5 text-xs text-on-surface"></textarea>
                <div class="flex items-center justify-end gap-2 pt-2 border-t border-surface-container-high/60">
                    <button type="button" @click="showReleaseModal = false" class="h-8 px-3 rounded-lg border border-outline-variant/60 text-xs font-semibold text-on-surface-variant hover:bg-surface-container">
                        Batal
                    </button>
                    <button type="submit" class="h-8 px-4 rounded-lg bg-rose-600 text-white text-xs font-semibold hover:bg-rose-700 shadow-sm">
                        Lepas Sekarang
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
