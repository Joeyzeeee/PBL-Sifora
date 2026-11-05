@props(['title' => null, 'description' => null])

<section {{ $attributes->class(['overflow-hidden rounded-2xl border border-outline-variant/40 bg-surface-container-lowest shadow-sm']) }}>
    @if($title || $description || isset($actions))
        <header class="flex flex-col gap-3 border-b border-outline-variant/40 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                @if($title)<h2 class="font-bold text-on-surface">{{ $title }}</h2>@endif
                @if($description)<p class="mt-1 text-sm text-on-surface-variant">{{ $description }}</p>@endif
            </div>
            @isset($actions)<div class="flex flex-wrap gap-2">{{ $actions }}</div>@endisset
        </header>
    @endif
    {{ $slot }}
</section>
