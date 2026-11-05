@props([
    'eyebrow' => null,
    'title',
    'description' => null,
])

<header {{ $attributes->class(['flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between']) }}>
    <div class="min-w-0 max-w-4xl">
        @if($eyebrow)
            <p class="mb-1 text-xs font-bold uppercase tracking-[0.12em] text-secondary">{{ $eyebrow }}</p>
        @endif
        <h1 class="text-2xl font-bold tracking-tight text-on-surface md:text-3xl">{{ $title }}</h1>
        @if($description)
            <p class="mt-2 max-w-3xl text-sm leading-6 text-on-surface-variant">{{ $description }}</p>
        @endif
    </div>

    @isset($actions)
        <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
    @endisset
</header>
