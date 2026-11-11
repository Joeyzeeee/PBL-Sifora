@extends('layouts.sifora')
@section('title', 'Verifikasi Petugas Maintenance - SIFORA')
@section('bodyClass', 'sf-public-page antialiased')
@push('head')
<meta name="robots" content="noindex,nofollow">
<meta name="referrer" content="no-referrer">
<link rel="stylesheet" href="{{ asset('assets/sifora/landing.css') }}">
<link rel="stylesheet" href="{{ asset('assets/sifora/public.css') }}">
<link rel="stylesheet" href="{{ asset('assets/sifora/guest.css') }}">
@endpush
@section('content')
<div class="sf-public-shell">
    @include('public.partials.header', ['active' => 'maintenance'])
    <main class="sf-guest-main">
        <div class="sf-guest-heading">
            <span class="sf-section-label">Verifikasi Identitas Petugas</span>
            <h1>Konfirmasi Tugas Maintenance</h1>
            <p>Untuk melindungi data operasional, konfirmasikan identitas petugas terdaftar sebelum membuka detail jadwal dan formulir laporan.</p>
        </div>

        <div class="sf-guest-card">
            @if ($errors->any())
                <div class="sf-guest-alert" role="alert">
                    <strong>Verifikasi gagal</strong>
                    <ul style="margin: 0.35rem 0 0 1rem;">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('maintenance.public.verify', ['token' => $token]) }}" style="display:grid; gap:1rem;">
                @csrf
                <div>
                    <label for="staff_code" style="display:block; font-weight:700; margin-bottom:0.35rem;">Kode Petugas Terdaftar *</label>
                    <input id="staff_code" name="staff_code" type="text" required value="{{ old('staff_code') }}" placeholder="Contoh: PTG-001" autocomplete="off" style="width:100%; min-height:44px; padding:0.65rem 0.85rem; border:1px solid #cbd5e1; border-radius:10px;">
                </div>

                @if ($requiresPhoneDigits)
                    <div>
                        <label for="phone_verification" style="display:block; font-weight:700; margin-bottom:0.35rem;">4 Digit Terakhir / No. HP Terdaftar *</label>
                        <input id="phone_verification" name="phone_verification" type="text" required value="{{ old('phone_verification') }}" placeholder="Contoh: 7890" autocomplete="off" style="width:100%; min-height:44px; padding:0.65rem 0.85rem; border:1px solid #cbd5e1; border-radius:10px;">
                    </div>
                @endif

                <div style="display:flex; gap:0.75rem; flex-wrap:wrap;">
                    <button type="submit" class="sf-button sf-button-primary" style="min-height:44px;">Verifikasi &amp; Lanjutkan</button>
                    <a href="{{ route('maintenance.public.index') }}" class="sf-button sf-button-light" style="min-height:44px;">Kembali</a>
                </div>
            </form>
        </div>
    </main>
    @include('public.partials.footer')
</div>
@endsection

