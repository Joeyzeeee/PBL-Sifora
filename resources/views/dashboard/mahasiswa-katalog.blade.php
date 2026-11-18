@extends('layouts.dashboard')

@section('title', 'Katalog Fasilitas - SIFORA Polinema')
@section('breadcrumb', 'Katalog Fasilitas')

@push('head')
    <link rel="stylesheet" href="{{ asset('assets/sifora/public.css') }}">
@endpush

@section('content')
<div class="flex flex-col gap-6">

    <!-- Header Section Minimalis -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-3 border-b border-surface-container-high/60">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-on-surface">Katalog Fasilitas</h1>
            <p class="text-sm text-on-surface-variant mt-0.5">Eksplorasi ruang dan fasilitas kampus Polinema serta periksa jadwal ketersediaannya.</p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('peminjaman.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-secondary text-on-secondary font-semibold text-xs shadow-sm hover:bg-secondary/90 transition-all">
                <span class="material-symbols-outlined text-[18px]">add_circle</span>
                <span>Buat Pengajuan</span>
            </a>
        </div>
    </div>

    <!-- Alert Bebas Biaya Mahasiswa -->
    <div class="rounded-xl border border-blue-200 bg-blue-50/70 p-4 text-xs text-blue-900 flex items-start gap-3">
        <span class="material-symbols-outlined text-[20px] text-blue-600 flex-shrink-0 mt-0.5">info</span>
        <div class="leading-relaxed">
            <strong class="font-bold text-blue-950">Peminjaman Bebas Biaya untuk Mahasiswa Polinema:</strong>
            Seluruh sarana dan prasarana kampus (termasuk Graha Polinema dan fasilitas umum lainnya) dapat dipinjam oleh mahasiswa tanpa dikenakan biaya sewa (Rp 0) untuk kegiatan akademik, kepanitiaan, maupun kegiatan organisasi mahasiswa yang sah.
        </div>
    </div>

    <!-- Livewire Katalog Fasilitas (Dengan konteks mahasiswa tanpa opsi eksternal) -->
    <livewire:facilities.facility-catalog :show-external-option="false" />

</div>
@endsection
