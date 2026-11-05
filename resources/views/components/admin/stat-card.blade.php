@props([
    'label',
    'value',
    'icon' => 'analytics',
    'hint' => null,
    'tone' => 'primary',
])

@php
    $tones = [
        'primary' => 'bg-secondary-fixed text-on-secondary-fixed',
        'success' => 'bg-emerald-50 text-emerald-700',
        'warning' => 'bg-amber-50 text-amber-700',
        'danger' => 'bg-red-50 text-red-700',
    ];
@endphp

<article {{ $attributes->class(['rounded-2xl border border-outline-variant/40 bg-surface-container-lowest p-4 shadow-sm']) }}>
    <div class="flex items-start justify-between gap-3">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-outline">{{ $label }}</p>
            <p class="mt-2 text-2xl font-bold text-on-surface">{{ $value }}</p>
            @if($hint)
                <p class="mt-1 text-xs text-on-surface-variant">{{ $hint }}</p>
            @endif
        </div>
        <span class="material-symbols-outlined grid size-10 place-items-center rounded-xl {{ $tones[$tone] ?? $tones['primary'] }}">{{ $icon }}</span>
    </div>
</article>
