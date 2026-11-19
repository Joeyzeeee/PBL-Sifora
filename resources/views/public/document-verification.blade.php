@extends('layouts.sifora')
@section('title', 'Verifikasi Surat Izin - SIFORA')
@section('content')
<main class="min-h-screen max-w-2xl mx-auto px-6 py-20"><a href="{{ route('home') }}" class="text-secondary font-semibold">Kembali ke Beranda</a><div class="rounded-2xl bg-white border p-8 mt-6"><h1 class="text-2xl font-bold mb-2">Verifikasi Surat Izin</h1><p class="text-sm text-slate-600 mb-6">Masukkan kode verifikasi dari dokumen. Sistem menampilkan status dokumen resmi yang tersimpan, tanpa membuka data pribadi pemohon.</p><form method="get" action="{{ route('verifikasi') }}"><label for="token">Kode verifikasi</label><input id="token" name="token" required pattern="[A-Za-z0-9]{32,64}" minlength="32" maxlength="64" class="block w-full rounded-xl border p-3 mt-2 mb-4"><button class="rounded-xl bg-blue-600 px-5 py-3 text-white">Periksa dokumen</button></form></div></main>
@endsection
