@extends('layouts.dashboard')

@section('title', 'Setup Database Maintenance Diperlukan - SIFORA')
@section('breadcrumb', 'Operasional & Maintenance')

@section('content')
<div class="mx-auto max-w-4xl space-y-6">
    <div class="rounded-2xl border border-amber-300 bg-amber-50 p-6 text-amber-950 shadow-sm">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-800">
                <span class="material-symbols-outlined text-[26px]">database</span>
            </div>
            <div class="space-y-2">
                <p class="text-xs font-bold uppercase tracking-wider text-amber-800">Migrasi Database Belum Dijalankan</p>
                <h1 class="text-xl font-bold text-amber-950">Tabel modul Operasional &amp; Maintenance belum tersedia di database aktif</h1>
                <p class="text-sm leading-relaxed text-amber-900">
                    Koneksi database aktif (<code class="rounded bg-amber-100 px-1.5 py-0.5 font-mono text-xs">{{ config('database.default') }}</code>) belum memiliki tabel/kolom yang dibutuhkan oleh modul Operasional &amp; Maintenance, sehingga halaman kalender, jadwal piket, penugasan, dan laporan belum dapat dimuat.
                </p>
            </div>
        </div>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-5">
        <div>
            <h2 class="text-base font-bold text-slate-900">Langkah Perbaikan di Terminal PowerShell</h2>
            <p class="mt-1 text-sm text-slate-600">Jalankan perintah berikut pada direktori proyek Laravel untuk membuat tabel maintenance dan mengisi data awal petugas piket:</p>
            <pre class="mt-3 overflow-x-auto rounded-xl bg-slate-900 p-4 font-mono text-xs leading-relaxed text-slate-100">cd D:\PBL-Sifora\sifora
php artisan migrate
php artisan db:seed --class=MaintenanceSeeder
php artisan optimize:clear</pre>
        </div>

        @if (!empty($missingItems))
            <div class="border-t border-slate-100 pt-4">
                <h3 class="text-sm font-semibold text-slate-800">Objek database yang belum ditemukan ({{ count($missingItems) }}):</h3>
                <ul class="mt-2 grid grid-cols-1 gap-1.5 text-xs text-slate-700 sm:grid-cols-2">
                    @foreach ($missingItems as $item)
                        <li class="flex items-center gap-2 rounded-lg bg-slate-50 px-3 py-1.5 font-mono">
                            <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                            <span>{{ $item }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
            <a href="{{ route('admin.dashboard') }}" class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                <span class="material-symbols-outlined text-[18px]">arrow_back</span>
                <span>Kembali ke Dashboard BAU</span>
            </a>
            <button type="button" onclick="window.location.reload()" class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                <span class="material-symbols-outlined text-[18px]">refresh</span>
                <span>Muat Ulang Halaman</span>
            </button>
        </div>
    </div>
</div>
@endsection

