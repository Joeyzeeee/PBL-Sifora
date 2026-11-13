@extends('layouts.sifora')
@section('title', 'Tagihan '.$invoice->invoice_number.' - SIFORA')
@section('bodyClass', 'sf-public-page antialiased')
@push('head')<meta name="robots" content="noindex,nofollow"><meta name="referrer" content="no-referrer"><link rel="stylesheet" href="{{ asset('assets/sifora/landing.css') }}"><link rel="stylesheet" href="{{ asset('assets/sifora/public.css') }}"><link rel="stylesheet" href="{{ asset('assets/sifora/guest.css') }}">@endpush
@section('content')
<div class="sf-public-shell">@include('public.partials.header', ['active'=>'lacak'])
<main class="sf-guest-main">
    <div class="sf-guest-heading"><span class="sf-section-label">Akses tagihan pribadi</span><h1>{{ $invoice->invoice_number }}</h1><p>{{ $invoice->booking->booking_code }} · {{ $invoice->booking->facility?->name }}</p></div>
    <div class="sf-guest-card">@include('public.partials.invoice-card')</div>
</main>@include('public.partials.footer')</div>
@endsection
