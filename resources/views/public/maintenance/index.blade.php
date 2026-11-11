@extends('layouts.sifora')
@section('title', 'Laporan Maintenance - SIFORA')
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
            <span class="sf-section-label">Operasional Petugas Lapangan</span>
            <h1>Laporan Maintenance Fasilitas</h1>
            <p>Akses pelaporan resmi hanya dibuka melalui kode tugas dan token undangan privat dari Admin BAU yang terverifikasi pada identitas petugas terdaftar.</p>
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

            <form method="POST" action="{{ route('maintenance.public.lookup') }}" style="display:grid; gap:1rem;">
                @csrf
                <div>
                    <label for="task_code" style="display:block; font-weight:700; margin-bottom:0.35rem;">Kode Tugas Maintenance *</label>
                    <input id="task_code" name="task_code" type="text" required value="{{ old('task_code', $prefillCode) }}" placeholder="Contoh: MNT-20261111-AB12C" autocomplete="off" style="width:100%; min-height:44px; padding:0.65rem 0.85rem; border:1px solid #cbd5e1; border-radius:10px;">
                </div>

                <div>
                    <label for="access_token" style="display:block; font-weight:700; margin-bottom:0.35rem;">Token Akses Privat *</label>
                    <input id="access_token" name="access_token" type="password" required placeholder="Masukkan token dari tautan undangan BAU" autocomplete="off" style="width:100%; min-height:44px; padding:0.65rem 0.85rem; border:1px solid #cbd5e1; border-radius:10px;">
                </div>

                <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap:1rem;">
                    <div>
                        <label for="staff_code" style="display:block; font-weight:700; margin-bottom:0.35rem;">Kode Petugas Terdaftar *</label>
                        <input id="staff_code" name="staff_code" type="text" required value="{{ old('staff_code') }}" placeholder="Contoh: PTG-001" autocomplete="off" style="width:100%; min-height:44px; padding:0.65rem 0.85rem; border:1px solid #cbd5e1; border-radius:10px;">
                    </div>
                    <div>
                        <label for="phone_verification" style="display:block; font-weight:700; margin-bottom:0.35rem;">4 Digit Terakhir / No. HP Terdaftar</label>
                        <input id="phone_verification" name="phone_verification" type="text" value="{{ old('phone_verification') }}" placeholder="Contoh: 7890" autocomplete="off" style="width:100%; min-height:44px; padding:0.65rem 0.85rem; border:1px solid #cbd5e1; border-radius:10px;">
                    </div>
                </div>

                <div>
                    <button type="submit" class="sf-button sf-button-primary" style="min-height:44px;">Verifikasi &amp; Buka Formulir Tugas</button>
                </div>
            </form>
        </div>
    </main>
    @include('public.partials.footer')
</div>
@endsection

