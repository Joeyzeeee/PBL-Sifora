@extends('layouts.dashboard')

@section('title', 'Kelola Fasilitas - SIFORA Polinema')
@section('breadcrumb', 'Kelola Fasilitas')

@section('content')
@php
    $statusLabels = ['available' => 'Siap digunakan', 'maintenance' => 'Dalam pemeliharaan', 'inactive' => 'Nonaktif'];
    $statusColors = ['available' => 'bg-emerald-100 text-emerald-800', 'maintenance' => 'bg-amber-100 text-amber-800', 'inactive' => 'bg-slate-100 text-slate-700'];
    $viewMode = $filters['view'] ?? 'table';
@endphp
<div class="space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-secondary">Pengelolaan Fasilitas</p>
            <h1 class="mt-1 text-2xl font-bold text-on-surface">{{ $editFacility ? 'Edit '.$editFacility->name : 'Manajemen Fasilitas & Ruang Kampus' }}</h1>
            <p class="mt-1 text-sm text-on-surface-variant">{{ $editFacility ? 'Perbarui data dan pengaturan fasilitas ini.' : 'Kelola katalog, kapasitas, tarif, gambar, dan blokir manual berdasarkan data fasilitas yang tersimpan.' }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if($editFacility)
            <a href="{{ route('admin.fasilitas') }}" class="inline-flex h-10 items-center gap-2 rounded-xl border border-outline-variant bg-surface-container-lowest px-4 text-sm font-semibold text-on-surface hover:bg-surface-container"><span class="material-symbols-outlined text-lg">arrow_back</span>Kembali ke katalog</a>
            @else
            <a href="{{ route('admin.fasilitas.export') }}" class="inline-flex h-10 items-center gap-2 rounded-xl border border-outline-variant bg-surface-container-lowest px-4 text-sm font-semibold text-on-surface hover:bg-surface-container"><span class="material-symbols-outlined text-lg">file_download</span>Ekspor Inventaris CSV</a>
            <a href="{{ route('admin.fasilitas', ['form' => 'category']) }}#category-form" class="inline-flex h-10 items-center gap-2 rounded-xl border border-outline-variant bg-surface-container-lowest px-4 text-sm font-semibold text-on-surface hover:bg-surface-container"><span class="material-symbols-outlined text-lg">category</span>Tambah Kategori</a>
            <a href="{{ route('admin.fasilitas', ['form' => 'create']) }}#facility-form" class="inline-flex h-10 items-center gap-2 rounded-xl bg-secondary px-4 text-sm font-semibold text-on-secondary hover:opacity-90"><span class="material-symbols-outlined text-lg">add</span>Tambah Fasilitas Baru</a>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <p class="font-semibold">Periksa kembali data yang dikirim:</p>
            <ul class="mt-1 list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    @unless($editFacility)
    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-xl bg-surface-container-lowest p-4 shadow-sm"><p class="text-xs font-semibold uppercase text-outline">Total Fasilitas</p><p class="mt-2 text-3xl font-bold">{{ $total }}</p></div>
        <div class="rounded-xl bg-surface-container-lowest p-4 shadow-sm"><p class="text-xs font-semibold uppercase text-outline">Siap Digunakan</p><p class="mt-2 text-3xl font-bold text-emerald-700">{{ $counts['available'] ?? 0 }}</p></div>
        <div class="rounded-xl bg-surface-container-lowest p-4 shadow-sm"><p class="text-xs font-semibold uppercase text-outline">Dalam Pemeliharaan</p><p class="mt-2 text-3xl font-bold text-amber-700">{{ $counts['maintenance'] ?? 0 }}</p></div>
        <div class="rounded-xl bg-surface-container-lowest p-4 shadow-sm"><p class="text-xs font-semibold uppercase text-outline">Nonaktif</p><p class="mt-2 text-3xl font-bold text-slate-700">{{ $counts['inactive'] ?? 0 }}</p></div>
    </div>
    @endunless

    @if(!$editFacility && request('form') === 'category')
        <section id="category-form" class="rounded-xl bg-surface-container-lowest p-5 shadow-sm">
            <div class="mb-4 flex items-center justify-between"><h2 class="text-lg font-bold">Tambah kategori fasilitas</h2><a href="{{ route('admin.fasilitas') }}" class="text-sm text-secondary">Tutup</a></div>
            <form action="{{ route('admin.fasilitas.categories.store') }}" method="POST" class="grid gap-3 md:grid-cols-[1fr_2fr_auto] md:items-end">
                @csrf
                <label class="block text-sm font-semibold">Nama kategori<input name="name" value="{{ old('name') }}" maxlength="255" required class="mt-1 h-11 w-full rounded-xl border border-outline-variant bg-white px-3 font-normal"></label>
                <label class="block text-sm font-semibold">Deskripsi<input name="description" value="{{ old('description') }}" maxlength="2000" class="mt-1 h-11 w-full rounded-xl border border-outline-variant bg-white px-3 font-normal"></label>
                <button type="submit" class="h-11 rounded-xl bg-secondary px-5 font-semibold text-on-secondary">Simpan Kategori</button>
            </form>
        </section>
    @endif

    @if($editFacility || request('form') === 'create')
        <section id="facility-form" class="rounded-xl bg-surface-container-lowest p-5 shadow-sm">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2"><div><h2 class="text-lg font-bold">{{ $editFacility ? 'Edit fasilitas: '.$editFacility->name : 'Tambah fasilitas baru' }}</h2><p class="text-sm text-on-surface-variant">Kode fasilitas dipakai sebagai alamat detail publik. Pilih kategori dan lengkapi data utama.</p></div><a href="{{ route('admin.fasilitas') }}" class="text-sm font-semibold text-secondary">Tutup</a></div>
            @include('sifora.partials.facility-form', ['facility' => $editFacility])
            @if($editFacility && $editFacility->maintenance_duration_minutes === null)
                <p class="mt-3 rounded-xl bg-amber-50 p-3 text-sm font-semibold text-amber-900">Durasi maintenance belum diatur. Booking fasilitas ini belum dapat dikonfirmasi sampai durasinya diisi dan disimpan.</p>
            @endif

            @if($editFacility?->code === config('sifora.graha_facility_code'))
                <section class="mt-6 rounded-xl border border-outline-variant/50 bg-surface-container-low p-5" aria-labelledby="graha-rate-title">
                    <h3 id="graha-rate-title" class="font-bold">Tarif harian resmi Graha</h3>
                    <p class="mt-1 text-sm text-on-surface-variant">BAU mengusulkan tarif dan tanggal berlaku; Pimpinan mengesahkannya. Tarif pada formulir fasilitas hanya estimasi awal. Invoice memakai versi tarif resmi yang berlaku saat diterbitkan.</p>
                    <form method="POST" action="{{ route('admin.graha.rates.store', $editFacility) }}" class="mt-4 grid gap-3 md:grid-cols-3">@csrf
                        <label class="text-sm font-semibold">Tarif per hari (Rp)<input name="daily_amount" inputmode="numeric" required placeholder="1.000.000" class="mt-1 h-10 w-full rounded-xl border border-outline-variant px-3"></label>
                        <label class="text-sm font-semibold">Berlaku mulai<input type="date" name="effective_date" value="{{ now()->format('Y-m-d') }}" required class="mt-1 h-10 w-full rounded-xl border border-outline-variant px-3"></label>
                        <label class="text-sm font-semibold">Dasar penetapan<input name="note" required maxlength="1000" class="mt-1 h-10 w-full rounded-xl border border-outline-variant px-3"></label>
                        <button type="submit" class="rounded-xl bg-secondary px-4 py-2 text-sm font-semibold text-on-secondary md:col-span-3">Ajukan Tarif kepada Pimpinan</button>
                    </form>
                    <div class="mt-4 space-y-2">@forelse($editFacility->dailyRates as $rate)<p class="rounded-lg bg-white p-3 text-sm">{{ $rate->effective_date->format('d M Y') }} · Rp {{ number_format((float)$rate->daily_amount, 0, ',', '.') }}/hari · {{ $rate->status }} @if($rate->approved_at) · disahkan {{ $rate->approved_at->format('d M Y H:i') }} @endif</p>@empty<p class="text-sm text-amber-800">Belum ada tarif harian resmi yang disahkan. Invoice tidak dapat diterbitkan.</p>@endforelse</div>
                </section>
            @endif

            @if($editFacility)
                <div class="mt-6 grid gap-5 border-t border-outline-variant/50 pt-5 lg:grid-cols-2">
                    <div>
                        <h3 class="font-bold">Gambar fasilitas</h3>
                        <p class="mb-3 text-xs text-on-surface-variant">Unggah JPG, PNG, atau WebP hingga 4 MB. Gambar pertama otomatis menjadi utama.</p>
                        <form action="{{ route('admin.fasilitas.images.store', $editFacility) }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                            @csrf
                            <input type="file" name="image" accept="image/jpeg,image/png,image/webp" required class="block w-full rounded-xl border border-outline-variant p-2 text-sm">
                            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_primary" value="1">Jadikan gambar utama</label>
                            <button type="submit" class="rounded-xl bg-secondary px-4 py-2 text-sm font-semibold text-on-secondary">Unggah Gambar</button>
                        </form>
                        @if($editFacility->images->isNotEmpty())
                            <div class="mt-3 flex flex-wrap gap-2">@foreach($editFacility->images as $image)<img src="{{ $image->url() }}" alt="Gambar {{ $editFacility->name }}" class="h-16 w-20 rounded-lg object-cover {{ $image->is_primary ? 'ring-2 ring-secondary' : '' }}">@endforeach</div>
                        @endif
                    </div>
                    <div>
                        <h3 class="font-bold">Blokir slot manual</h3>
                        <p class="mb-3 text-xs text-on-surface-variant">Blokir hanya untuk waktu yang belum dimulai. Blokir maintenance otomatis dikelola dari modul Operasional & Maintenance.</p>
                        <form action="{{ route('admin.fasilitas.blocks.store', $editFacility) }}" method="POST" class="grid gap-3 sm:grid-cols-2">
                            @csrf
                            <label class="text-sm font-semibold">Mulai<input type="datetime-local" name="start_at" required class="mt-1 h-10 w-full rounded-xl border border-outline-variant px-3 font-normal"></label>
                            <label class="text-sm font-semibold">Selesai<input type="datetime-local" name="end_at" required class="mt-1 h-10 w-full rounded-xl border border-outline-variant px-3 font-normal"></label>
                            <label class="text-sm font-semibold sm:col-span-2">Alasan<input name="reason" maxlength="1000" required class="mt-1 h-10 w-full rounded-xl border border-outline-variant px-3 font-normal"></label>
                            <button type="submit" class="rounded-xl bg-secondary px-4 py-2 text-sm font-semibold text-on-secondary sm:col-span-2">Kunci Slot</button>
                        </form>
                        @foreach($editFacility->blocks as $block)
                            <div class="mt-3 flex items-center justify-between gap-3 rounded-lg bg-surface-container p-3 text-xs">
                                <span>{{ $block->start_at->format('d M Y H:i') }} – {{ $block->end_at->format('d M Y H:i') }}<br>{{ $block->reason }}</span>
                                <form action="{{ route('admin.fasilitas.blocks.release', [$editFacility, $block]) }}" method="POST">@csrf<button type="submit" class="font-semibold text-secondary">Lepas</button></form>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="mt-6 border-t border-outline-variant/50 pt-5">
                    <h3 class="font-bold text-red-800">Hapus fasilitas</h3>
                    <p class="mt-1 text-sm text-on-surface-variant">Hanya fasilitas tanpa riwayat pengajuan, tarif resmi, piket, tugas maintenance, blokir, atau alur approval yang dapat dihapus. Jika sudah dipakai, pilih status Nonaktif pada form di atas.</p>
                    <form action="{{ route('admin.fasilitas.destroy', $editFacility) }}" method="POST" class="mt-3" onsubmit="return confirm('Hapus fasilitas ini? Tindakan ini tidak dapat dibatalkan.')">@csrf @method('DELETE')<button type="submit" class="rounded-xl border border-red-300 px-4 py-2 text-sm font-semibold text-red-800 hover:bg-red-50">Hapus fasilitas ini</button></form>
                </div>
            @endif
        </section>
    @endif

    @unless($editFacility)
    <form method="GET" action="{{ route('admin.fasilitas') }}" class="rounded-xl bg-surface-container-lowest p-4 shadow-sm">
        <div class="grid gap-3 lg:grid-cols-[minmax(220px,2fr)_1fr_1fr_auto]">
            <label class="sr-only" for="facility-search">Cari fasilitas</label><input id="facility-search" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari nama, kode, atau lokasi..." class="h-11 w-full rounded-xl border border-outline-variant bg-surface-container-low px-3 text-sm">
            <label class="sr-only" for="facility-category">Kategori</label><select id="facility-category" name="category" class="h-11 rounded-xl border border-outline-variant bg-surface-container-low px-3 text-sm"><option value="">Semua Kategori</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(($filters['category'] ?? '') === $category->id)>{{ $category->name }}</option>@endforeach</select>
            <label class="sr-only" for="facility-status">Status</label><select id="facility-status" name="status" class="h-11 rounded-xl border border-outline-variant bg-surface-container-low px-3 text-sm"><option value="">Semua Status</option>@foreach($statusLabels as $value => $label)<option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>@endforeach</select>
            <button type="submit" class="h-11 rounded-xl bg-secondary px-5 text-sm font-semibold text-on-secondary">Cari / Filter</button>
        </div>
        <details class="mt-3" @if(isset($filters['external']) || isset($filters['min_capacity'])) open @endif><summary class="cursor-pointer text-sm font-semibold text-secondary">Filter lanjutan</summary><div class="mt-3 flex flex-wrap items-end gap-3"><label class="text-xs font-semibold">Peminjam eksternal<select name="external" class="mt-1 block h-10 rounded-xl border border-outline-variant px-3 font-normal"><option value="">Semua</option><option value="1" @selected(($filters['external'] ?? '') === '1')>Diizinkan</option><option value="0" @selected(($filters['external'] ?? '') === '0')>Tidak diizinkan</option></select></label><label class="text-xs font-semibold">Kapasitas minimum<input type="number" name="min_capacity" min="1" value="{{ $filters['min_capacity'] ?? '' }}" class="mt-1 block h-10 w-40 rounded-xl border border-outline-variant px-3 font-normal"></label></div></details>
        <div class="mt-3 flex flex-wrap items-center justify-between gap-2 text-sm"><a href="{{ route('admin.fasilitas') }}" class="font-semibold text-secondary">Bersihkan filter</a><div class="flex gap-1 rounded-lg bg-surface-container-low p-1"><a href="{{ route('admin.fasilitas', array_merge(request()->except('view', 'page'), ['view' => 'table'])) }}" class="rounded-md px-3 py-1.5 {{ $viewMode === 'table' ? 'bg-white font-bold text-secondary shadow-sm' : 'text-on-surface-variant' }}">Tabel</a><a href="{{ route('admin.fasilitas', array_merge(request()->except('view', 'page'), ['view' => 'grid'])) }}" class="rounded-md px-3 py-1.5 {{ $viewMode === 'grid' ? 'bg-white font-bold text-secondary shadow-sm' : 'text-on-surface-variant' }}">Grid Kartu</a></div></div>
    </form>

    <section id="facility-list" aria-label="Daftar fasilitas">
        <div class="mb-3 text-sm text-on-surface-variant">Menampilkan {{ $facilities->firstItem() ?? 0 }}–{{ $facilities->lastItem() ?? 0 }} dari {{ $facilities->total() }} fasilitas</div>
        @if($facilities->isEmpty())
            <div class="rounded-xl bg-surface-container-lowest p-8 text-center text-sm text-on-surface-variant">Belum ada fasilitas yang cocok. Ubah filter atau tambahkan fasilitas baru.</div>
        @elseif($viewMode === 'grid')
            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                @foreach($facilities as $facility)
                    <article class="overflow-hidden rounded-xl bg-surface-container-lowest shadow-sm">
                        @if($facility->primaryImageUrl())<img src="{{ $facility->primaryImageUrl() }}" alt="{{ $facility->name }}" class="h-40 w-full object-cover">@else<div class="flex h-40 items-center justify-center bg-surface-container text-outline"><span class="material-symbols-outlined text-5xl">apartment</span></div>@endif
                        <div class="space-y-2 p-4"><span class="rounded-md px-2 py-1 text-xs font-semibold {{ $statusColors[$facility->status] ?? 'bg-slate-100' }}">{{ $statusLabels[$facility->status] ?? $facility->status }}</span><h3 class="text-lg font-bold">{{ $facility->name }}</h3><p class="text-sm text-on-surface-variant">{{ $facility->code }} · {{ $facility->category?->name ?? 'Tanpa kategori' }}</p><p class="text-sm">{{ $facility->location ?: 'Lokasi belum diisi' }} · {{ number_format($facility->capacity, 0, ',', '.') }} orang</p><p class="text-sm">{{ $facility->priceLabel() }}</p>@include('sifora.partials.facility-actions')</div>
                    </article>
                @endforeach
            </div>
        @else
            <div class="overflow-x-auto rounded-xl bg-surface-container-lowest shadow-sm"><table class="w-full min-w-[850px] text-left text-sm"><thead class="bg-surface-container-low text-xs uppercase text-on-surface-variant"><tr><th class="p-4">Fasilitas</th><th class="p-4">Kategori / Lokasi</th><th class="p-4">Kapasitas / Tarif</th><th class="p-4">Status</th><th class="p-4">Blokir Aktif</th><th class="p-4">Aksi</th></tr></thead><tbody class="divide-y divide-outline-variant/40">
                @foreach($facilities as $facility)
                    <tr><td class="p-4"><div class="flex items-center gap-3">@if($facility->primaryImageUrl())<img src="{{ $facility->primaryImageUrl() }}" alt="" class="h-12 w-16 rounded-lg object-cover">@else<span class="material-symbols-outlined rounded-lg bg-surface-container p-3 text-outline">apartment</span>@endif<div><strong class="block">{{ $facility->name }}</strong><span class="text-xs text-on-surface-variant">{{ $facility->code }}</span></div></div></td><td class="p-4">{{ $facility->category?->name ?? '—' }}<br><span class="text-xs text-on-surface-variant">{{ $facility->location ?: 'Lokasi belum diisi' }}</span></td><td class="p-4">{{ number_format($facility->capacity, 0, ',', '.') }} orang<br><span class="text-xs text-on-surface-variant">{{ $facility->priceLabel() }}</span></td><td class="p-4"><span class="rounded-md px-2 py-1 text-xs font-semibold {{ $statusColors[$facility->status] ?? 'bg-slate-100' }}">{{ $statusLabels[$facility->status] ?? $facility->status }}</span></td><td class="p-4">{{ $facility->blocks->count() }} slot</td><td class="p-4">@include('sifora.partials.facility-actions')</td></tr>
                @endforeach
            </tbody></table></div>
        @endif
        <div class="mt-4">{{ $facilities->links() }}</div>
    </section>
    @endunless
</div>
@endsection
