@props([
    'variant' => 'pill',
    'booking' => null,
])

@php
    $isDemo = $booking ? \App\Support\ProductionDemo::marked($booking) : \App\Support\ProductionDemo::enabled();
@endphp

@if($isDemo)
    @if($variant === 'pill')
        <span
            {{ $attributes->merge([
                'class' => 'inline-flex items-center gap-1.5 rounded-full border border-amber-300/80 bg-amber-50/90 px-2.5 py-1 text-[11px] font-semibold text-amber-900 shadow-2xs',
                'title' => \App\Support\ProductionDemo::TRANSACTION_LABEL,
            ]) }}
            role="note"
            aria-label="{{ \App\Support\ProductionDemo::TRANSACTION_LABEL }}"
        >
            <span class="h-1.5 w-1.5 rounded-full bg-amber-500 shrink-0" aria-hidden="true"></span>
            <span class="whitespace-nowrap">Mode Demonstrasi · Sandbox</span>
        </span>
    @elseif($variant === 'footer')
        <span
            {{ $attributes->merge([
                'class' => 'sf-footer-demo-pill',
                'title' => \App\Support\ProductionDemo::TRANSACTION_LABEL,
            ]) }}
            style="background: #fef3c7; border: 1px solid #fcd34d; color: #78350f;"
            role="note"
        >
            Mode Demonstrasi · Midtrans Sandbox · Tanpa Transaksi Nyata
        </span>
    @endif
@endif
