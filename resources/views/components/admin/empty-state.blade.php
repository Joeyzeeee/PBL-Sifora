@props([
    'icon' => 'inbox',
    'title' => 'Belum ada data',
    'description' => 'Data akan muncul di sini ketika tersedia.',
])

<div {{ $attributes->class(['flex flex-col items-center justify-center rounded-2xl border border-dashed border-outline-variant bg-surface-container-lowest px-6 py-12 text-center']) }}>
    <div class="flex size-14 shrink-0 items-center justify-center rounded-2xl bg-secondary-fixed text-secondary mb-1">
        <span class="material-symbols-outlined text-[28px] leading-none">{{ $icon }}</span>
    </div>
    <h2 class="mt-4 text-base font-bold text-on-surface">{{ $title }}</h2>
    <p class="mt-1 max-w-md text-sm leading-6 text-on-surface-variant">{{ $description }}</p>
    @isset($action)
        <div class="mt-5">{{ $action }}</div>
    @endisset
</div>
