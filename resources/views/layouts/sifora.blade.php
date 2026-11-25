<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0"/>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SIFORA Polinema')</title>

    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}"/>
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('assets/sifora/favicon-32x32.png') }}"/>
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('assets/sifora/apple-touch-icon.png') }}"/>

    <!-- Google Fonts & Material Symbols -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,300..800;1,300..800&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>

    <style>
        html, body {
            margin: 0;
            padding: 0;
            overflow-x: clip;
            max-width: 100vw;
        }
        body { overscroll-behavior-y: none; }
    </style>

    <!-- Local compiled Vite Assets -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('assets/sifora/theme.css') }}?v={{ filemtime(public_path('assets/sifora/theme.css')) }}"/>

    @stack('head')
</head>
<body class="@yield('bodyClass', 'bg-background font-body-md text-on-surface antialiased')">
    @if(\App\Support\ProductionDemo::enabled())
        <aside class="bg-amber-100 px-4 py-2 text-center font-semibold text-amber-950" role="note">{{ \App\Support\ProductionDemo::TRANSACTION_LABEL }}</aside>
    @endif
    @yield('content')
    @stack('scripts')
</body>
</html>
