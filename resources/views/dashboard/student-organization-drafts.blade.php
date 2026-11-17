@extends('layouts.dashboard')
@section('title', 'Draf Pengajuan Organisasi - SIFORA')
@section('breadcrumb', 'Draf Pengajuan Organisasi')
@section('content')
<div class="mx-auto max-w-5xl space-y-6">
    <header class="flex flex-wrap items-start justify-between gap-4"><div><h1 class="text-2xl font-bold">Draf Pengajuan Organisasi</h1><p class="mt-1 text-sm text-on-surface-variant">Siapkan kegiatan melalui formulir lima langkah. Draf belum dikirim dan tidak menahan jadwal fasilitas.</p></div><a href="{{ route('peminjaman.create', ['type' => 'organization']) }}" class="rounded-xl bg-secondary px-5 py-3 text-sm font-semibold text-white">Buat draf baru</a></header>
    @if(session('status'))<div role="status" class="rounded-xl bg-emerald-50 p-4 text-emerald-800">{{ session('status') }}</div>@endif
    @unless($ready)<div class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-amber-900">Fitur draf belum tersedia sampai migration kewenangan organisasi diterapkan pada lingkungan ini.</div>
    @else
        @if($organizations->isEmpty())<div class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900">Anda belum terdaftar sebagai anggota organisasi aktif. Hubungi BAU untuk memastikan keanggotaan. Pengajuan pribadi tetap dapat dibuat.</div>@endif
        <section class="rounded-2xl border bg-white p-5"><h2 class="mb-3 font-bold">Draf saya</h2>
            @forelse($drafts as $draft)
                <div class="flex flex-wrap items-center justify-between gap-3 border-t py-4 text-sm"><div><strong>{{ $draft->booking_code }}</strong> · {{ $draft->event_name }} · {{ $draft->organization?->name }}<p class="mt-1 text-slate-600">ID draf untuk BAU: <code class="break-all">{{ $draft->id }}</code> · Mandat: {{ $draft->organizationMandate?->status ?? 'Belum diverifikasi' }}</p></div><a href="{{ route('peminjaman.create', ['draft' => $draft->id]) }}" class="rounded-xl border border-secondary px-4 py-2 font-semibold text-secondary">Lanjutkan draf</a></div>
            @empty<p class="border-t py-5 text-sm text-slate-500">Belum ada draf. Mulai dari formulir lima langkah, lalu pilih Simpan draf sebelum mengirim.</p>@endforelse
        </section>
    @endunless
</div>
@endsection
