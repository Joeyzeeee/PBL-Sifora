@extends('layouts.sifora')

@section('title', 'Hasil Verifikasi Dokumen - SIFORA Polinema')

@section('content')
<main class="min-h-screen max-w-2xl mx-auto px-6 py-16">
    <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-secondary hover:underline mb-6">
        <span>Kembali ke Beranda</span>
    </a>

    @if($status === 'simulation')
        <div class="rounded-2xl bg-white border-2 border-rose-400 shadow-sm p-6 sm:p-8 space-y-6">
            <div class="rounded-xl bg-rose-700 text-white px-5 py-4">
                <h1 class="text-xl font-bold">Dokumen Simulasi Terverifikasi</h1>
                <p class="mt-2 font-semibold">{{ $demo_label ?? 'SIMULASI - TIDAK BERLAKU SEBAGAI SURAT IZIN RESMI' }}</p>
            </div>
            <p class="text-sm text-rose-900">Dokumen ini merupakan hasil pengujian SIFORA dan bukan Surat Izin resmi. Token QR hanya memvalidasi keberadaan dan integritas catatan pengujian. Kegiatan atau peminjaman belum memperoleh izin operasional kampus dari dokumen ini.</p>
            <dl class="divide-y divide-slate-100 text-xs">
                <div class="py-2.5 grid grid-cols-3 gap-2"><dt class="font-semibold text-slate-500">Nomor uji</dt><dd class="col-span-2 font-mono font-bold">{{ $document_number }}</dd></div>
                <div class="py-2.5 grid grid-cols-3 gap-2"><dt class="font-semibold text-slate-500">Jenis catatan</dt><dd class="col-span-2">{{ $document_type }}</dd></div>
                <div class="py-2.5 grid grid-cols-3 gap-2"><dt class="font-semibold text-slate-500">Fasilitas uji</dt><dd class="col-span-2">{{ $activity_info['facility_name'] }}</dd></div>
            </dl>
        </div>
    @elseif($status === 'valid')
        <div class="rounded-2xl bg-white border border-emerald-200 shadow-sm p-6 sm:p-8 space-y-6">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[28px]">verified</span>
                </div>
                <div>
                    <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 uppercase tracking-wide">
                        Dokumen Sah &amp; Terverifikasi
                    </span>
                    <h1 class="text-lg sm:text-xl font-bold text-slate-900 mt-1">SIFORA Politeknik Negeri Malang</h1>
                </div>
            </div>

            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-700 space-y-2">
                <p>Dokumen ini terdaftar resmi dalam sistem SIFORA Politeknik Negeri Malang dengan rincian berikut:</p>
            </div>

            <dl class="divide-y divide-slate-100 text-xs">
                <div class="py-2.5 grid grid-cols-3 gap-2">
                    <dt class="font-semibold text-slate-500">Nomor Dokumen</dt>
                    <dd class="col-span-2 font-mono font-bold text-slate-900">{{ $document_number }}</dd>
                </div>
                <div class="py-2.5 grid grid-cols-3 gap-2">
                    <dt class="font-semibold text-slate-500">Jenis Dokumen</dt>
                    <dd class="col-span-2 font-semibold text-slate-900">{{ $document_type }}</dd>
                </div>
                <div class="py-2.5 grid grid-cols-3 gap-2">
                    <dt class="font-semibold text-slate-500">Fasilitas Diizinkan</dt>
                    <dd class="col-span-2 font-bold text-secondary">{{ $activity_info['facility_name'] }}</dd>
                </div>
                <div class="py-2.5 grid grid-cols-3 gap-2">
                    <dt class="font-semibold text-slate-500">Waktu Mulai</dt>
                    <dd class="col-span-2 text-slate-800">{{ \Carbon\Carbon::parse($activity_info['start_time'])->translatedFormat('d F Y, H:i') }} WIB</dd>
                </div>
                <div class="py-2.5 grid grid-cols-3 gap-2">
                    <dt class="font-semibold text-slate-500">Waktu Selesai</dt>
                    <dd class="col-span-2 text-slate-800">{{ \Carbon\Carbon::parse($activity_info['end_time'])->translatedFormat('d F Y, H:i') }} WIB</dd>
                </div>
                <div class="py-2.5 grid grid-cols-3 gap-2">
                    <dt class="font-semibold text-slate-500">Tanggal Terbit</dt>
                    <dd class="col-span-2 text-slate-800">{{ \Carbon\Carbon::parse($valid_from)->translatedFormat('d F Y') }}</dd>
                </div>
            </dl>

            <div class="pt-4 border-t border-slate-100 text-[11px] text-slate-500 flex items-center justify-between">
                <span>Keabsahan: Resmi Sistem SIFORA</span>
                <span>Bagian Administrasi Umum</span>
            </div>
        </div>
    @elseif($status === 'revoked')
        @if($demo_label ?? null)<p class="font-semibold">{{ $demo_label }}</p>@endif
        <div class="rounded-2xl bg-white border border-rose-200 shadow-sm p-6 sm:p-8 space-y-4">
            <h1 class="text-lg font-bold text-rose-700">{{ $is_simulation ? 'Catatan Simulasi Tidak Berlaku' : 'Surat Izin Telah Dicabut' }}</h1>
            <p class="text-sm text-slate-600">Catatan ini sudah tidak berlaku. Hubungi Bagian Administrasi Umum untuk informasi lebih lanjut.</p>
        </div>
    @else
        <div class="rounded-2xl bg-white border border-rose-200 shadow-sm p-6 sm:p-8 space-y-4">
            <div class="flex items-center gap-3 text-rose-700">
                <span class="material-symbols-outlined text-[32px]">error</span>
                <h1 class="text-lg font-bold">Dokumen Tidak Valid atau Belum Lengkap</h1>
            </div>
            <p class="text-xs text-slate-600 leading-relaxed">
                Kode verifikasi tidak cocok dengan catatan yang berlaku, atau pengajuan belum memenuhi seluruh persetujuan dan pembayaran yang disyaratkan.
            </p>
            <div class="pt-2">
                <a href="{{ route('verifikasi') }}" class="inline-block px-4 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-semibold hover:bg-slate-200">
                    Coba Verifikasi Ulang
                </a>
            </div>
        </div>
    @endif
</main>
@endsection
