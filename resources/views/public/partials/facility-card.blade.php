@php
    $imageUrl = $facility->primaryImageUrl();
    $detailUrl = route('fasilitas.show', ['facility' => $facility->code] + ($query ?? []));
@endphp
<article class="sf-catalog-card">
    <a class="sf-catalog-card-image" href="{{ $detailUrl }}" aria-label="Lihat detail {{ $facility->name }}">
        @if ($imageUrl)
            <img src="{{ $imageUrl }}" alt="{{ $facility->name }}" loading="lazy" onerror="this.remove()">
        @else
            <span class="sf-building-placeholder" aria-hidden="true">▦</span>
        @endif
        <span class="sf-card-category">{{ $facility->category?->name ?? 'Fasilitas' }}</span>
        <span class="sf-card-audience">{{ $facility->allow_external ? 'Terbuka untuk eksternal' : 'Internal Polinema' }}</span>
    </a>
    <div class="sf-catalog-card-body">
        <p class="sf-card-location"><span aria-hidden="true">●</span>{{ $facility->location ?: 'Kampus Utama Polinema' }}</p>
        <h2><a href="{{ $detailUrl }}">{{ $facility->name }}</a></h2>
        @if ($facility->description)<p class="sf-card-description">{{ \Illuminate\Support\Str::limit($facility->description, 110) }}</p>@endif
        <div class="sf-card-facts">
            <span><b>Kapasitas</b>{{ number_format($facility->capacity, 0, ',', '.') }} orang</span>
            <span><b>Tarif</b>{{ $facility->priceLabel() }}</span>
            <span><b>Jam</b>{{ $facility->hoursLabel() }}</span>
        </div>
        <a class="sf-card-action" href="{{ $detailUrl }}">Lihat detail &amp; jadwal <span aria-hidden="true">→</span></a>
    </div>
</article>
