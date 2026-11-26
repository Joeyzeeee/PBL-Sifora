{{ (($isProductionDemo ?? false) || \App\Support\ProductionDemo::enabled()) ? '[DEMONSTRASI] ' : '' }}SIFORA{{ app()->environment('production') ? '' : ' — LINGKUNGAN PENGUJIAN' }}
@if(($isProductionDemo ?? false) || \App\Support\ProductionDemo::enabled())
{{ \App\Support\SiforaMail::DEMO_NOTICE }}
@endif

{{ $title }}

Yth. {{ $recipientName ?? 'Pemohon' }},
@foreach($paragraphs as $paragraph)
{{ $paragraph }}
@endforeach
@foreach($rows as $label => $value)
{{ $label }}: {{ $value }}
@endforeach
@foreach($actions as $action)
{{ $action['label'] }}: {{ $action['url'] }}
@endforeach
@if(!empty($note))
{{ $note }}
@endif

SIFORA · Politeknik Negeri Malang
