<div class="flex flex-col gap-space-lg">
    {{-- Filter --}}
    <section class="bg-surface-container-lowest rounded-xl p-space-md lg:p-space-lg shadow-sm flex flex-col gap-space-md" aria-label="Filter fasilitas">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-space-md">
            <div class="flex flex-col gap-1.5">
                <label for="f-q" class="font-label-md text-label-md text-on-surface-variant">Nama fasilitas</label>
                <input id="f-q" type="search" wire:model.live.debounce.400ms="search" placeholder="Cari nama fasilitas…" autocomplete="off"
                       class="w-full h-11 px-3 bg-surface-container-low text-on-surface font-body-md text-body-md rounded-lg focus:outline-none focus:ring-2 focus:ring-secondary/30"/>
            </div>
            <div class="flex flex-col gap-1.5">
                <label for="f-cat" class="font-label-md text-label-md text-on-surface-variant">Kategori</label>
                <select id="f-cat" wire:model.live="category" class="w-full h-11 px-3 bg-surface-container-low text-on-surface font-body-md text-body-md rounded-lg focus:outline-none focus:ring-2 focus:ring-secondary/30">
                    <option value="">Semua kategori</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex flex-col gap-1.5">
                <label for="f-cap" class="font-label-md text-label-md text-on-surface-variant">Kapasitas minimum</label>
                <select id="f-cap" wire:model.live="minCapacity" class="w-full h-11 px-3 bg-surface-container-low text-on-surface font-body-md text-body-md rounded-lg focus:outline-none focus:ring-2 focus:ring-secondary/30">
                    <option value="">Berapa pun</option>
                    @foreach ($capacityOptions as $cap)
                        <option value="{{ $cap }}">≥ {{ number_format($cap, 0, ',', '.') }} orang</option>
                    @endforeach
                </select>
            </div>
            <div class="flex flex-col justify-end gap-1.5">
                <label class="inline-flex items-center gap-2 h-11 px-3 bg-surface-container-low rounded-lg cursor-pointer font-body-md text-body-md text-on-surface">
                    <input type="checkbox" wire:model.live="external" class="h-4 w-4 accent-[#4338ca]"/>
                    <span>Saya pemohon eksternal</span>
                </label>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-4 gap-space-md items-start">
            <div class="flex flex-col gap-1.5">
                <label for="f-date" class="font-label-md text-label-md text-on-surface-variant">Tanggal penggunaan</label>
                <input id="f-date" type="date" wire:model.live="date" min="{{ now()->format('Y-m-d') }}"
                       class="w-full h-11 px-3 bg-surface-container-low text-on-surface font-body-md text-body-md rounded-lg focus:outline-none focus:ring-2 focus:ring-secondary/30"/>
                @isset($filterErrors['date'])<p class="text-label-sm font-label-sm text-error" role="alert">{{ $filterErrors['date'] }}</p>@endisset
            </div>
            <div class="flex flex-col gap-1.5">
                <label for="f-start" class="font-label-md text-label-md text-on-surface-variant">Jam mulai</label>
                <input id="f-start" type="time" wire:model.live="startTime"
                       class="w-full h-11 px-3 bg-surface-container-low text-on-surface font-body-md text-body-md rounded-lg focus:outline-none focus:ring-2 focus:ring-secondary/30"/>
                @isset($filterErrors['start'])<p class="text-label-sm font-label-sm text-error" role="alert">{{ $filterErrors['start'] }}</p>@endisset
            </div>
            <div class="flex flex-col gap-1.5">
                <label for="f-end" class="font-label-md text-label-md text-on-surface-variant">Jam selesai</label>
                <input id="f-end" type="time" wire:model.live="endTime"
                       class="w-full h-11 px-3 bg-surface-container-low text-on-surface font-body-md text-body-md rounded-lg focus:outline-none focus:ring-2 focus:ring-secondary/30"/>
                @isset($filterErrors['end'])<p class="text-label-sm font-label-sm text-error" role="alert">{{ $filterErrors['end'] }}</p>@endisset
            </div>
            <div class="flex flex-col gap-1.5 sm:col-span-3 lg:col-span-1 lg:self-end">
                <button type="button" wire:click="resetFilters" class="h-11 px-4 rounded-lg bg-surface-container text-on-surface font-label-lg text-label-lg hover:bg-surface-container-high transition-colors">Atur ulang filter</button>
            </div>
        </div>
        @if ($window)
            <p class="text-body-sm font-body-sm text-on-surface-variant">
                Menampilkan fasilitas yang tersedia pada <strong>{{ $window['start']->translatedFormat('l, d F Y') }}</strong>,
                pukul {{ $window['start']->format('H.i') }}–{{ $window['end']->format('H.i') }} WIB.
            </p>
        @endif
    </section>

    {{-- Hasil --}}
    <div class="relative" wire:loading.class="opacity-60" wire:target="search,category,minCapacity,date,startTime,endTime,external,resetFilters,gotoPage,previousPage,nextPage">
        <div wire:loading.delay wire:target="search,category,minCapacity,date,startTime,endTime,external,resetFilters,gotoPage,previousPage,nextPage"
             class="absolute right-0 -top-7 flex items-center gap-1 text-label-md font-label-md text-secondary" role="status">
            <span class="material-symbols-outlined text-[18px] animate-spin">progress_activity</span> Memuat…
        </div>

        @if ($loadError)
            <div class="bg-error-container text-on-error-container rounded-xl p-space-lg flex items-start gap-space-sm" role="alert">
                <span class="material-symbols-outlined">error</span>
                <div>
                    <p class="font-headline-sm text-headline-sm">Katalog belum dapat dimuat</p>
                    <p class="font-body-md text-body-md">Terjadi kendala saat mengambil data fasilitas. Silakan muat ulang halaman beberapa saat lagi.</p>
                </div>
            </div>
        @elseif ($facilities->isEmpty())
            <div class="bg-surface-container-lowest rounded-xl p-space-xl text-center flex flex-col items-center gap-space-sm shadow-sm">
                <span class="material-symbols-outlined text-[48px] text-secondary/50">search_off</span>
                <p class="font-headline-sm text-headline-sm text-on-surface">Tidak ada fasilitas yang cocok</p>
                <p class="font-body-md text-body-md text-on-surface-variant max-w-md">Coba ubah kata kunci, kategori, kapasitas, atau pilih waktu lain.</p>
                <button type="button" wire:click="resetFilters" class="mt-space-xs h-10 px-4 rounded-lg bg-secondary text-on-secondary font-label-lg text-label-lg">Atur ulang filter</button>
            </div>
        @else
            <p class="mb-space-sm text-body-sm font-body-sm text-on-surface-variant">{{ $facilities->total() }} fasilitas ditemukan</p>
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-space-lg">
                @foreach ($facilities as $facility)
                    @include('public.partials.facility-card', ['facility' => $facility, 'query' => $detailQuery])
                @endforeach
            </div>
            <div class="mt-space-lg">{{ $facilities->links() }}</div>
        @endif
    </div>
</div>