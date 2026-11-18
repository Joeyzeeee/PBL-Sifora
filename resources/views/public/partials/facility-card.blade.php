@php
    $imageUrl = $facility->primaryImageUrl();
    $detailUrl = route('fasilitas.show', ['facility' => $facility->code] + ($query ?? []));
    $isStudentUser = $isStudent ?? (auth()->check() && auth()->user()->hasRole('student'));
@endphp
<article class="sf-catalog-card">
    <a class="sf-catalog-card-image" href="{{ $detailUrl }}" aria-label="Lihat detail {{ $facility->name }}">
        @if ($imageUrl)
            <img src="{{ $imageUrl }}" alt="{{ $facility->name }}" loading="lazy" onerror="this.style.display='none'; if(this.nextElementSibling) this.nextElementSibling.style.display='flex';">
            <span class="sf-building-placeholder" style="display: none;" aria-hidden="true">▦</span>
        @else
            <span class="sf-building-placeholder" aria-hidden="true">▦</span>
        @endif
        <span class="sf-card-category">{{ $facility->category?->name ?? 'Fasilitas' }}</span>
        <span class="sf-card-audience">{{ $isStudentUser ? 'Bebas Biaya Mahasiswa' : ($facility->allow_external ? 'Terbuka untuk eksternal' : 'Internal Polinema') }}</span>
    </a>
    <div class="sf-catalog-card-body">
        <p class="sf-card-location"><span aria-hidden="true">●</span>{{ $facility->location ?: 'Kampus Utama Polinema' }}</p>
        <h2><a href="{{ $detailUrl }}">{{ $facility->name }}</a></h2>
        @if ($facility->description)<p class="sf-card-description">{{ \Illuminate\Support\Str::limit($facility->description, 110) }}</p>@endif
        <div class="sf-card-facts">
            <span><b>Kapasitas</b>{{ number_format($facility->capacity, 0, ',', '.') }} orang</span>
            <span><b>Tarif</b>{{ $isStudentUser ? 'Gratis' : $facility->priceLabel() }}</span>
            <span><b>Jam</b>{{ $facility->hoursLabel() }}</span>
        </div>
        <a class="sf-card-action" href="{{ $detailUrl }}">Lihat detail &amp; jadwal <span aria-hidden="true">→</span></a>
    </div>
</article>
