@extends('layouts.sifora')

@section('title', 'Katalog Fasilitas - SIFORA Polinema')
@section('bodyClass', 'bg-surface font-body-md text-on-surface antialiased')

@section('content')
@include('public.partials.header', ['active' => 'fasilitas'])
<main class="w-full pt-[72px] bg-surface">
    <div class="w-full bg-gradient-to-b from-surface-container-low to-surface">
        <div class="max-w-[1440px] mx-auto px-margin-mobile lg:px-margin py-space-xl flex flex-col gap-space-xs">
            <h1 class="font-headline-lg text-headline-lg text-on-surface tracking-tight">Katalog Fasilitas Kampus</h1>
            <p class="font-body-md text-body-md text-on-surface-variant max-w-2xl">
                Cari ruang dan sarana Polinema, lalu periksa ketersediaannya pada tanggal dan jam yang Anda inginkan.
            </p>
        </div>
    </div>
    <div class="max-w-[1440px] mx-auto px-margin-mobile lg:px-margin pb-space-xl">
        <livewire:facilities.facility-catalog />
    </div>
    <div class="max-w-[1440px] mx-auto px-margin-mobile lg:px-margin pb-space-xl">
        <aside class="bg-surface-container-high rounded-xl p-space-md flex flex-col md:flex-row items-start md:items-center justify-between gap-space-md shadow-sm">
            <div class="flex items-center gap-space-md">
                <div class="w-10 h-10 rounded-xl bg-secondary/10 flex items-center justify-center text-secondary shrink-0">
                    <span class="material-symbols-outlined text-[24px]">contact_support</span>
                </div>
                <div class="flex flex-col">
                    <span class="font-label-lg text-label-lg text-on-surface">Butuh fasilitas khusus atau laboratorium teknik bersama?</span>
                    <span class="font-body-sm text-body-sm text-on-surface-variant">Hubungi Tim Layanan Rumah Tangga &amp; Sarpras Gedung Pusat Polinema di jam operasional (07.30 - 16.00 WIB).</span>
                </div>
            </div>
        </aside>
    </div>
</main>
@include('public.partials.footer')
@endsection