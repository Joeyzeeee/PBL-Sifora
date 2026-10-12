{{-- Kartu fasilitas publik. Variabel: $facility, $query (opsional: tanggal/mulai/selesai untuk dibawa ke detail) --}}
@php $imageUrl = $facility->primaryImageUrl(); @endphp
<article class="group bg-surface-container-lowest rounded-xl shadow-sm hover:shadow-md transition-all flex flex-col overflow-hidden">
    <a href="{{ route('fasilitas.show', ['facility' => $facility->code] + ($query ?? [])) }}" class="relative block h-52 w-full overflow-hidden bg-surface-container" aria-label="Lihat detail {{ $facility->name }}">
        <div class="absolute inset-0 flex items-center justify-center bg-gradient-to-br from-surface-container-low to-surface-container-high text-secondary/40">
            <span class="material-symbols-outlined text-[64px]">domain</span>
        </div>
        @if ($imageUrl)
            <img src="{{ $imageUrl }}" alt="{{ $facility->name }}" loading="lazy" onerror="this.remove()" class="absolute inset-0 w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"/>
        @endif
        <div class="absolute top-3 left-3">
            <span class="px-2.5 py-1 rounded-md bg-primary-container text-on-primary text-label-sm font-label-sm shadow-sm">{{ $facility->category?->name ?? 'Fasilitas' }}</span>
        </div>
        <div class="absolute top-3 right-3">
            @if ($facility->allow_external)
                <span class="px-2.5 py-1 rounded-md bg-secondary text-on-secondary text-label-sm font-label-sm shadow-sm">Terbuka untuk eksternal</span>
            @else
                <span class="px-2.5 py-1 rounded-md bg-surface-container-lowest text-on-surface-variant text-label-sm font-label-sm shadow-sm">Internal Polinema</span>
            @endif
        </div>
    </a>
    <div class="p-space-lg flex flex-col flex-1 gap-space-md">
        <div class="flex flex-col gap-space-xs">
            @if ($facility->location)
                <div class="flex items-center gap-1 text-on-surface-variant text-label-sm font-label-sm">
                    <span class="material-symbols-outlined text-[16px] text-secondary">pin_drop</span>
                    <span>{{ $facility->location }}</span>
                </div>
            @endif
            <h3 class="font-headline-md text-headline-md text-on-surface font-bold">
                <a href="{{ route('fasilitas.show', ['facility' => $facility->code] + ($query ?? [])) }}" class="hover:text-secondary transition-colors">{{ $facility->name }}</a>
            </h3>
            @if ($facility->description)
                <p class="font-body-sm text-body-sm text-on-surface-variant line-clamp-2">{{ $facility->description }}</p>
            @endif
        </div>
        <div class="grid grid-cols-2 gap-2 text-body-sm text-on-surface-variant">
            <div class="flex items-center gap-1.5"><span class="material-symbols-outlined text-[16px] text-secondary">groups</span><span>{{ number_format($facility->capacity, 0, ',', '.') }} orang</span></div>
            <div class="flex items-center gap-1.5"><span class="material-symbols-outlined text-[16px] text-secondary">payments</span><span>{{ $facility->priceLabel() }}</span></div>
            <div class="flex items-center gap-1.5 col-span-2"><span class="material-symbols-outlined text-[16px] text-secondary">schedule</span><span>{{ $facility->hoursLabel() }}</span></div>
        </div>
        @if (filled($facility->terms))
            <details class="text-body-sm text-on-surface-variant">
                <summary class="cursor-pointer font-label-md text-label-md text-secondary">Ketentuan penggunaan</summary>
                <p class="mt-1 leading-relaxed">{{ \Illuminate\Support\Str::limit($facility->terms, 220) }}</p>
            </details>
        @endif
        <div class="mt-auto pt-space-xs">
            <a href="{{ route('fasilitas.show', ['facility' => $facility->code] + ($query ?? [])) }}" class="inline-flex items-center justify-center gap-space-xs w-full h-10 rounded-lg bg-surface-container-low text-secondary font-label-lg text-label-lg hover:bg-surface-container transition-colors">
                <span>Lihat detail &amp; jadwal</span>
            </a>
        </div>
    </div>
</article>