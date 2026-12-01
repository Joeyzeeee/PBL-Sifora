@extends('layouts.sifora')

@section('title', 'Kalender Fasilitas - SIFORA Polinema')
@section('bodyClass', 'sf-public-page antialiased')

@push('head')
    <meta name="description" content="Kalender jadwal peminjaman fasilitas Polinema yang telah disetujui (read-only).">
    <link rel="stylesheet" href="{{ asset('assets/sifora/landing.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/sifora/public.css') }}">
@endpush

@section('content')
<a href="#main-content" class="sf-skip-link">Lewati ke konten utama</a>
<div id="top" class="sf-public-shell">
    @include('public.partials.header', ['active' => 'kalender'])

    <main id="main-content" class="sf-public-main flex flex-col gap-6">
        <!-- Hero Header -->
        <section class="sf-public-hero">
            <div>
                <span class="sf-section-label">Jadwal Terverifikasi</span>
                <h1>Kalender Peminjaman Fasilitas</h1>
                <p>jadwal peminjaman fasilitas yang telah disetujui.</p>
            </div>
            <div class="sf-public-hero-art" aria-hidden="true">
                <span class="material-symbols-outlined">calendar_month</span>
                <small>Kalender SIFORA</small>
            </div>
        </section>

        <!-- Panel Utama Kalender -->
        <section class="sf-guide-panel flex flex-col gap-5" aria-label="Kalender jadwal peminjaman">
            <!-- Controls Bar: Filter, Navigasi Tanggal & View Mode -->
            <div class="bg-white border border-slate-200/80 rounded-2xl p-4 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <!-- Filter Form -->
                <form method="GET" action="{{ route('kalender') }}" class="flex flex-wrap items-center gap-2.5">
                    <input type="hidden" name="view" value="{{ $viewMode }}">
                    @if($viewMode === 'week')
                        <input type="hidden" name="ref_date" value="{{ $refDate }}">
                    @else
                        <input type="hidden" name="month" value="{{ $monthParam }}">
                    @endif

                    <label class="sr-only" for="public-calendar-facility">Pilih Fasilitas</label>
                    <select id="public-calendar-facility" name="facility" onchange="this.form.submit()" class="h-10 rounded-xl border border-slate-200 bg-slate-50/80 px-3 text-xs font-semibold text-slate-800 focus:ring-2 focus:ring-blue-500">
                        <option value="">Semua Fasilitas ({{ $facilities->count() }})</option>
                        @foreach ($facilities as $facility)
                            <option value="{{ $facility->id }}" @selected($selectedFacilityId === $facility->id)>{{ $facility->name }}</option>
                        @endforeach
                    </select>

                    @if($selectedFacilityId)
                        <a href="{{ route('kalender', ['view' => $viewMode]) }}" class="inline-flex items-center gap-1 h-10 px-2.5 rounded-xl text-xs font-semibold text-slate-600 hover:text-slate-900 hover:bg-slate-100 transition-colors" title="Reset filter">
                            <span class="material-symbols-outlined text-[16px]">restart_alt</span>
                            <span>Reset</span>
                        </a>
                    @endif
                </form>

                <!-- Navigasi Periode & View Mode Switcher -->
                <div class="flex flex-wrap items-center justify-between sm:justify-end gap-3 w-full lg:w-auto">
                    <div class="flex items-center gap-1.5 bg-slate-50 border border-slate-200/80 rounded-xl p-1">
                        @if($viewMode === 'week')
                            <a href="{{ route('kalender', array_merge(request()->query(), ['view' => 'week', 'ref_date' => $prevWeek])) }}" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-600 hover:text-slate-900 hover:bg-white transition-colors" title="Minggu Sebelumnya">
                                <span class="material-symbols-outlined text-[18px]">chevron_left</span>
                            </a>
                            <span class="px-2 text-xs font-bold text-slate-800 whitespace-nowrap">{{ $currentPeriodLabel }}</span>
                            <a href="{{ route('kalender', array_merge(request()->query(), ['view' => 'week', 'ref_date' => $nextWeek])) }}" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-600 hover:text-slate-900 hover:bg-white transition-colors" title="Minggu Selanjutnya">
                                <span class="material-symbols-outlined text-[18px]">chevron_right</span>
                            </a>
                        @else
                            <a href="{{ route('kalender', array_merge(request()->query(), ['view' => 'month', 'month' => $prevMonth])) }}" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-600 hover:text-slate-900 hover:bg-white transition-colors" title="Bulan Sebelumnya">
                                <span class="material-symbols-outlined text-[18px]">chevron_left</span>
                            </a>
                            <span class="px-2 text-xs font-bold text-slate-800 whitespace-nowrap">{{ $currentPeriodLabel }}</span>
                            <a href="{{ route('kalender', array_merge(request()->query(), ['view' => 'month', 'month' => $nextMonth])) }}" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-600 hover:text-slate-900 hover:bg-white transition-colors" title="Bulan Selanjutnya">
                                <span class="material-symbols-outlined text-[18px]">chevron_right</span>
                            </a>
                        @endif
                    </div>

                    <div class="flex items-center gap-1 bg-slate-50 border border-slate-200/80 rounded-xl p-1 text-xs font-semibold">
                        <a href="{{ route('kalender', array_merge(request()->query(), ['view' => 'month'])) }}" class="px-3 py-1.5 rounded-lg transition-all {{ $viewMode === 'month' ? 'bg-white text-blue-600 shadow-sm font-bold' : 'text-slate-600 hover:text-slate-900' }}">
                            Bulan
                        </a>
                        <a href="{{ route('kalender', array_merge(request()->query(), ['view' => 'week'])) }}" class="px-3 py-1.5 rounded-lg transition-all {{ $viewMode === 'week' ? 'bg-white text-blue-600 shadow-sm font-bold' : 'text-slate-600 hover:text-slate-900' }}">
                            Minggu
                        </a>
                        <a href="{{ route('kalender', array_merge(request()->query(), ['view' => 'list'])) }}" class="px-3 py-1.5 rounded-lg transition-all {{ $viewMode === 'list' ? 'bg-white text-blue-600 shadow-sm font-bold' : 'text-slate-600 hover:text-slate-900' }}">
                            Daftar
                        </a>
                    </div>
                </div>
            </div>

            <!-- Legenda -->
            <div class="flex flex-wrap items-center gap-4 text-xs font-semibold px-1">
                <span class="flex items-center gap-1.5">
                    <span class="w-3 h-3 rounded-full bg-blue-600 inline-block"></span>
                    <span class="text-slate-700">Peminjaman Disetujui</span>
                </span>
            </div>

        <!-- TAMPILAN 1: Kalender Bulanan (Month Grid) -->
        @if($viewMode === 'month')
            <div class="bg-white border border-slate-200/80 rounded-2xl shadow-sm overflow-hidden hidden md:block">
                <div class="grid grid-cols-7 border-b border-slate-200/80 bg-slate-50 text-center text-xs font-bold text-slate-600 py-2.5">
                    <div>Senin</div>
                    <div>Selasa</div>
                    <div>Rabu</div>
                    <div>Kamis</div>
                    <div>Jumat</div>
                    <div>Sabtu</div>
                    <div>Minggu</div>
                </div>

                <div class="grid grid-cols-7 divide-x divide-y divide-slate-200/70 text-xs">
                    @foreach($gridDays as $day)
                        <div class="min-h-[110px] p-2 flex flex-col justify-between transition-colors {{ $day['is_current_month'] ? 'bg-white' : 'bg-slate-50/70 text-slate-400' }} {{ $day['is_today'] ? 'ring-2 ring-inset ring-blue-500/50' : '' }}">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-xs {{ $day['is_today'] ? 'w-6 h-6 rounded-full bg-blue-600 text-white flex items-center justify-center font-extrabold' : ($day['is_current_month'] ? 'text-slate-800' : 'text-slate-400') }}">
                                    {{ $day['day_num'] }}
                                </span>
                                @if(count($day['events']) > 0)
                                    <span class="text-[10px] text-slate-500 font-mono">{{ count($day['events']) }} agenda</span>
                                @endif
                            </div>

                            <div class="flex flex-col gap-1 mt-1.5 flex-1">
                                @foreach(array_slice($day['events'], 0, 3) as $ev)
                                    <button type="button" data-calendar-event="{{ json_encode($ev, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}" class="w-full text-left truncate px-2 py-1 rounded-md text-[11px] font-semibold border transition-all hover:opacity-80 bg-blue-50 text-blue-900 border-blue-200">
                                        <span class="font-bold">[{{ substr($ev['time_str'], 0, 5) }}]</span> {{ $ev['title'] }}
                                    </button>
                                @endforeach

                                @if(count($day['events']) > 3)
                                    <button type="button" data-calendar-event="{{ json_encode($day['events'][0], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}" class="text-[10px] text-blue-600 font-bold text-left hover:underline px-1">
                                        +{{ count($day['events']) - 3 }} agenda lainnya
                                    </button>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Mobile Fallback for Month View -->
            <div class="md:hidden">
                <div class="bg-white border border-slate-200/80 rounded-2xl p-4 shadow-sm flex flex-col gap-3">
                    <div class="flex items-center justify-between pb-2 border-b border-slate-200/80 text-xs">
                        <span class="font-bold text-slate-800">Agenda Bulan {{ $currentPeriodLabel }}</span>
                        <span class="text-slate-500 font-mono">{{ count($unifiedList) }} Jadwal</span>
                    </div>
                    @forelse($unifiedList as $ev)
                        <button type="button" data-calendar-event="{{ json_encode($ev, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}" class="w-full text-left p-3 rounded-xl border border-slate-200/80 bg-slate-50/70 flex flex-col gap-1 text-xs cursor-pointer hover:border-blue-300">
                            <div class="flex items-center justify-between">
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-blue-100 text-blue-800">{{ $ev['kind_label'] }}</span>
                                <span class="text-[11px] text-slate-500 font-medium">{{ $ev['time_str'] }}</span>
                            </div>
                            <h4 class="font-bold text-slate-900 mt-1">{{ $ev['title'] }}</h4>
                            <p class="text-slate-600 text-[11px]">{{ $ev['facility_name'] }} · {{ $ev['date_str'] }}</p>
                        </button>
                    @empty
                        <div class="py-8 text-center text-xs text-slate-500">Tidak ada peminjaman disetujui pada bulan ini.</div>
                    @endforelse
                </div>
            </div>
        @endif

        <!-- TAMPILAN 2: Kalender Mingguan (Week Grid) -->
        @if($viewMode === 'week')
            <div class="bg-white border border-slate-200/80 rounded-2xl shadow-sm overflow-hidden hidden md:block">
                <div class="grid grid-cols-7 border-b border-slate-200/80 bg-slate-50 text-center text-xs font-bold text-slate-600 py-2.5">
                    @foreach($gridDays as $day)
                        <div class="{{ $day['is_today'] ? 'text-blue-600 font-extrabold' : '' }}">
                            {{ $day['day_name'] }}, {{ $day['date']->format('d M') }}
                        </div>
                    @endforeach
                </div>

                <div class="grid grid-cols-7 divide-x divide-slate-200/70 text-xs min-h-[360px]">
                    @foreach($gridDays as $day)
                        <div class="p-2.5 flex flex-col gap-2 {{ $day['is_today'] ? 'bg-blue-50/30' : 'bg-white' }}">
                            @forelse($day['events'] as $ev)
                                <button type="button" data-calendar-event="{{ json_encode($ev, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}" class="w-full text-left p-2.5 rounded-xl border transition-all cursor-pointer hover:shadow-sm flex flex-col gap-1 bg-blue-50 text-blue-900 border-blue-200">
                                    <span class="text-[10px] font-bold uppercase tracking-wider">{{ $ev['kind_label'] }}</span>
                                    <h4 class="font-bold text-xs line-clamp-2 leading-tight">{{ $ev['title'] }}</h4>
                                    <span class="text-[11px] font-medium opacity-80 mt-1">{{ $ev['time_str'] }}</span>
                                    <span class="text-[11px] opacity-90 truncate font-semibold">{{ $ev['facility_name'] }}</span>
                                </button>
                            @empty
                                <div class="py-12 text-center text-[11px] text-slate-400">Tidak ada agenda</div>
                            @endforelse
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Mobile Fallback for Week View -->
            <div class="md:hidden">
                <div class="bg-white border border-slate-200/80 rounded-2xl p-4 shadow-sm flex flex-col gap-3">
                    <span class="font-bold text-xs text-slate-800 pb-2 border-b border-slate-200/80">Agenda Mingguan: {{ $currentPeriodLabel }}</span>
                    @forelse($unifiedList as $ev)
                        <button type="button" data-calendar-event="{{ json_encode($ev, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}" class="w-full text-left p-3 rounded-xl border border-slate-200/80 bg-slate-50/70 flex flex-col gap-1 text-xs cursor-pointer hover:border-blue-300">
                            <div class="flex items-center justify-between">
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-blue-100 text-blue-800">{{ $ev['kind_label'] }}</span>
                                <span class="text-[11px] text-slate-500 font-medium">{{ $ev['time_str'] }}</span>
                            </div>
                            <h4 class="font-bold text-slate-900 mt-1">{{ $ev['title'] }}</h4>
                            <p class="text-slate-600 text-[11px]">{{ $ev['facility_name'] }} · {{ $ev['date_str'] }}</p>
                        </button>
                    @empty
                        <div class="py-8 text-center text-xs text-slate-500">Tidak ada peminjaman disetujui pada minggu ini.</div>
                    @endforelse
                </div>
            </div>
        @endif

        <!-- TAMPILAN 3: Daftar / Agenda (List View) -->
        @if($viewMode === 'list')
            <div class="bg-white border border-slate-200/80 rounded-2xl p-5 shadow-sm flex flex-col gap-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-200/80">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Daftar Peminjaman Disetujui</h2>
                        <p class="text-xs text-slate-600">Menampilkan jadwal peminjaman yang sudah disetujui secara kronologis.</p>
                    </div>
                    <span class="text-xs font-semibold text-slate-600">{{ count($unifiedList) }} Total Agenda</span>
                </div>

                @if(empty($unifiedList))
                    <div class="py-12 flex flex-col items-center justify-center text-center gap-2 text-slate-500">
                        <span class="material-symbols-outlined text-[36px] text-slate-400">event_busy</span>
                        <p class="text-xs">Tidak ada jadwal peminjaman disetujui pada periode ini.</p>
                    </div>
                @else
                    <div class="divide-y divide-slate-200/70">
                        @foreach($unifiedList as $ev)
                            <div class="py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-slate-50/80 px-2 rounded-xl transition-colors">
                                <div class="flex items-start gap-3">
                                    <span class="px-2.5 py-1 rounded-lg text-[10px] font-bold uppercase tracking-wider border bg-blue-50 text-blue-900 border-blue-200 flex-shrink-0 mt-0.5">
                                        {{ $ev['kind_label'] }}
                                    </span>
                                    <div class="flex flex-col">
                                        <h3 class="text-xs font-bold text-slate-900">{{ $ev['title'] }}</h3>
                                        <p class="text-[11px] text-slate-600 mt-0.5">
                                            <strong class="text-slate-900">{{ $ev['facility_name'] }}</strong>@if($ev['location']) ({{ $ev['location'] }})@endif · {{ $ev['date_str'] }}, <strong class="text-blue-600">{{ $ev['time_str'] }}</strong>
                                        </p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2 flex-shrink-0 self-start sm:self-auto">
                                    <button type="button" data-calendar-event="{{ json_encode($ev, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}" class="h-8 px-3 rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-800 hover:bg-slate-50 transition-all">
                                        Detail
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif
        </section>
    </main>

    @include('public.partials.footer')
</div>

<!-- Modal Detail Jadwal (Read-Only) -->
<div id="sf-calendar-detail-modal" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm" role="dialog" aria-modal="true" aria-labelledby="sf-cal-modal-title">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xl max-w-md w-full p-5 flex flex-col gap-3">
        <div class="flex items-start justify-between gap-2 border-b border-slate-200/80 pb-2.5">
            <div>
                <span id="sf-cal-modal-kind" class="inline-block px-2.5 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider mb-1 bg-blue-100 text-blue-800"></span>
                <h3 id="sf-cal-modal-title" class="text-sm font-bold text-slate-900"></h3>
            </div>
            <button type="button" id="sf-cal-modal-close-icon" class="text-slate-500 hover:text-slate-800" aria-label="Tutup detail">
                <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
        </div>

        <div class="divide-y divide-slate-200/70 text-xs">
            <div class="py-2 flex justify-between gap-2">
                <span class="text-slate-500 font-medium">Fasilitas</span>
                <span id="sf-cal-modal-facility" class="font-bold text-slate-900 text-right"></span>
            </div>
            <div class="py-2 flex justify-between gap-2">
                <span class="text-slate-500 font-medium">Waktu &amp; Jam</span>
                <span id="sf-cal-modal-time" class="font-bold text-blue-600 text-right"></span>
            </div>
        </div>

        <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-200/80 mt-1">
            <button type="button" id="sf-cal-modal-close-btn" class="h-8 px-3 rounded-lg border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                Tutup
            </button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const modal = document.getElementById('sf-calendar-detail-modal');
        if (!modal) return;

        const kindEl = document.getElementById('sf-cal-modal-kind');
        const titleEl = document.getElementById('sf-cal-modal-title');
        const facilityEl = document.getElementById('sf-cal-modal-facility');
        const timeEl = document.getElementById('sf-cal-modal-time');
        const closeIcon = document.getElementById('sf-cal-modal-close-icon');
        const closeBtn = document.getElementById('sf-cal-modal-close-btn');

        function openModal(data) {
            kindEl.textContent = data.kind_label || 'Peminjaman Disetujui';
            titleEl.textContent = data.title || '-';
            facilityEl.textContent = data.facility_name + (data.location ? ' (' + data.location + ')' : '');
            timeEl.textContent = (data.date_str || '') + ' · ' + (data.time_str || '');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeModal() {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        document.addEventListener('click', function (e) {
            const trigger = e.target.closest('[data-calendar-event]');
            if (trigger) {
                try {
                    const data = JSON.parse(trigger.getAttribute('data-calendar-event'));
                    openModal(data);
                } catch (_) {}
                return;
            }
            if (e.target === modal) {
                closeModal();
            }
        });

        closeIcon?.addEventListener('click', closeModal);
        closeBtn?.addEventListener('click', closeModal);
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
                closeModal();
            }
        });
    })();
</script>
@endpush
