<div class="sf-catalog-content">
    <section class="sf-filter-panel" aria-label="Filter fasilitas">
        <div class="sf-filter-heading"><div><span class="sf-section-label">Temukan yang sesuai</span><h2>Filter fasilitas</h2></div><button type="button" wire:click="resetFilters" class="sf-reset-button">Atur ulang filter</button></div>
        <div class="sf-filter-grid {{ ! $showExternalOption ? 'sf-no-external' : '' }}">
            <label><span>Nama fasilitas</span><input id="f-q" type="search" wire:model.live.debounce.400ms="search" placeholder="Cari nama fasilitas…" autocomplete="off"></label>
            <label><span>Kategori</span><select id="f-cat" wire:model.live="category"><option value="">Semua kategori</option>@foreach ($categories as $cat)<option value="{{ $cat->id }}">{{ $cat->name }}</option>@endforeach</select></label>
            <label><span>Kapasitas minimum</span><select id="f-cap" wire:model.live="minCapacity"><option value="">Berapa pun</option>@foreach ($capacityOptions as $cap)<option value="{{ $cap }}">≥ {{ number_format($cap, 0, ',', '.') }} orang</option>@endforeach</select></label>
            @if ($showExternalOption)
            <label class="sf-check-label"><input type="checkbox" wire:model.live="external"><span>Saya pemohon eksternal</span></label>
            @endif
            <label><span>Tanggal penggunaan</span><input id="f-date" type="date" wire:model.live="date" min="{{ now()->format('Y-m-d') }}">@isset($filterErrors['date'])<small role="alert">{{ $filterErrors['date'] }}</small>@endisset</label>
            <label><span>Jam mulai</span><input id="f-start" type="time" wire:model.live="startTime">@isset($filterErrors['start'])<small role="alert">{{ $filterErrors['start'] }}</small>@endisset</label>
            <label><span>Jam selesai</span><input id="f-end" type="time" wire:model.live="endTime">@isset($filterErrors['end'])<small role="alert">{{ $filterErrors['end'] }}</small>@endisset</label>
        </div>
        @if ($window)<p class="sf-filter-summary">Menampilkan fasilitas yang tersedia pada <strong>{{ $window['start']->translatedFormat('l, d F Y') }}</strong>, pukul {{ $window['start']->format('H.i') }}–{{ $window['end']->format('H.i') }} WIB.</p>@endif
    </section>

    <section class="sf-results" wire:loading.class="is-loading" wire:target="search,category,minCapacity,date,startTime,endTime,external,resetFilters,gotoPage,previousPage,nextPage">
        <div wire:loading.delay wire:target="search,category,minCapacity,date,startTime,endTime,external,resetFilters,gotoPage,previousPage,nextPage" class="sf-loading" role="status">Memuat…</div>
        @if ($loadError)
            <div class="sf-message sf-message-error" role="alert"><strong>Katalog belum dapat dimuat</strong><p>Terjadi kendala saat mengambil data fasilitas. Silakan muat ulang halaman beberapa saat lagi.</p></div>
        @elseif ($facilities->isEmpty())
            <div class="sf-empty-state"><span class="sf-empty-icon" aria-hidden="true">⌕</span><h2>Tidak ada fasilitas yang cocok</h2><p>Coba ubah kata kunci, kategori, kapasitas, atau pilih waktu lain.</p><button type="button" wire:click="resetFilters" class="sf-button sf-button-primary">Atur ulang filter</button></div>
        @else
            <div class="sf-result-heading"><span>{{ $facilities->total() }} fasilitas ditemukan</span><span class="sf-live-dot"><i></i> Data aktif</span></div>
            <div class="sf-catalog-grid">@foreach ($facilities as $facility)@include('public.partials.facility-card', ['facility' => $facility, 'query' => $detailQuery, 'isStudent' => $isStudent])@endforeach</div>
            @if ($facilities->hasPages())
                <div class="sf-pagination">{{ $facilities->links() }}</div>
            @endif
        @endif
    </section>
</div>
