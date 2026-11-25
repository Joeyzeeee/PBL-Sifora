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

    @isset($grahaCode)
        <div class="rounded-2xl border {{ $configuredGraha && $configuredGraha->status === 'available' && $configuredGraha->allow_external ? 'border-emerald-200 bg-emerald-50/70 text-emerald-950' : 'border-amber-200 bg-amber-50/80 text-amber-950' }} px-4 py-3.5 text-xs sm:text-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-start gap-2.5 min-w-0">
                <span class="material-symbols-outlined text-[20px] shrink-0 mt-0.5 {{ $configuredGraha && $configuredGraha->status === 'available' && $configuredGraha->allow_external ? 'text-emerald-600' : 'text-amber-600' }}">domain</span>
                <div class="min-w-0 space-y-0.5">
                    <p class="font-bold">
                        Konfigurasi Gedung Graha Eksternal: <code class="font-mono rounded bg-white/80 px-1.5 py-0.5 text-xs border border-black/10">{{ $grahaCode }}</code>
                    </p>
                    @if($configuredGraha && $configuredGraha->status === 'available' && $configuredGraha->allow_external)
                        <p class="text-xs opacity-90">Terhubung ke <strong>{{ $configuredGraha->name }}</strong>. Pemohon eksternal dapat mengajukan peminjaman Graha.</p>
                    @elseif($configuredGraha)
                        <p class="text-xs opacity-90">Fasilitas <strong>{{ $configuredGraha->name }}</strong> cocok dengan kode Graha, tetapi statusnya <strong>{{ $statusLabels[$configuredGraha->status] ?? $configuredGraha->status }}</strong> @if(!$configuredGraha->allow_external) dan peminjam eksternal belum diaktifkan @endif.</p>
                    @else
                        <p class="text-xs opacity-90">Belum ada fasilitas berkode <code>{{ $grahaCode }}</code>. Formulir peminjaman eksternal tidak dapat menemukan gedung Graha sampai kode fasilitas disamakan dengan <code>SIFORA_GRAHA_FACILITY_CODE</code>.</p>
                    @endif
                    @if(($mismatchedExternalFacilities ?? collect())->isNotEmpty())
                        <p class="text-xs font-semibold text-amber-900">
                            Perhatian kode tidak cocok: {{ $mismatchedExternalFacilities->map(fn ($f) => "{$f->name} ({$f->code})")->join(', ') }} mengizinkan eksternal tetapi tidak memakai kode Graha aktif ({{ $grahaCode }}).
                        </p>
                    @endif
                </div>
            </div>
            @if($configuredGraha && !$editFacility)
                <a href="{{ route('admin.fasilitas', ['edit' => $configuredGraha->code]) }}" class="inline-flex h-9 items-center justify-center rounded-xl border border-current/20 bg-white/90 px-3 text-xs font-semibold hover:bg-white shrink-0">
                    Kelola Graha
                </a>
            @endif
        </div>
    @endisset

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
                @php
                    $todayStr = now()->toDateString();
                    $activeOfficialRate = $editFacility->dailyRates
                        ->where('status', 'approved')
                        ->filter(fn ($r) => \Carbon\CarbonImmutable::parse($r->effective_date)->lte($todayStr))
                        ->sortByDesc('effective_date')
                        ->first();
                @endphp
                <section id="tarif-graha" class="mt-6 rounded-2xl border border-secondary/20 bg-surface-container-low p-5 shadow-sm" aria-labelledby="graha-rate-title">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-outline-variant/50 pb-4">
                        <div class="flex items-center gap-2.5">
                            <span class="grid h-10 w-10 place-items-center rounded-xl bg-secondary/10 text-secondary">
                                <span class="material-symbols-outlined text-2xl">payments</span>
                            </span>
                            <div>
                                <h3 id="graha-rate-title" class="text-base font-bold text-on-surface">Tarif Sewa Resmi Graha Polinema</h3>
                                <p class="text-xs text-on-surface-variant">Penetapan tarif komersial harian untuk penyewaan pihak eksternal. Invoice otomatis menggunakan tarif resmi yang berlaku.</p>
                            </div>
                        </div>
                        @if($activeOfficialRate)
                            <div class="flex items-center gap-2 rounded-xl border border-emerald-300 bg-emerald-50 px-3 py-1.5 text-xs text-emerald-900">
                                <span class="material-symbols-outlined text-sm text-emerald-600">verified</span>
                                <span>Tarif Aktif: <strong>Rp {{ number_format((float)$activeOfficialRate->daily_amount, 0, ',', '.') }}</strong> / hari (sejak {{ $activeOfficialRate->effective_date->format('d M Y') }})</span>
                            </div>
                        @else
                            <div class="flex items-center gap-2 rounded-xl border border-amber-300 bg-amber-50 px-3 py-1.5 text-xs text-amber-900">
                                <span class="material-symbols-outlined text-sm text-amber-600">warning</span>
                                <span>Belum ada tarif harian resmi aktif. Invoice eksternal tidak dapat diterbitkan.</span>
                            </div>
                        @endif
                    </div>

                    <div class="mt-5 grid gap-6 lg:grid-cols-5">
                        <div class="lg:col-span-2 rounded-xl border border-outline-variant/60 bg-white p-4">
                            <h4 class="text-sm font-bold text-on-surface">Usulkan Perubahan Tarif</h4>
                            <p class="mt-1 text-xs text-on-surface-variant">BAU mengajukan usulan tarif harian beserta dasar pertimbangan untuk disahkan oleh Wakil Direktur II.</p>
                            <form method="POST" action="{{ route('admin.graha.rates.store', $editFacility) }}" class="mt-4 space-y-3">
                                @csrf
                                <div>
                                    <label class="block text-xs font-semibold text-on-surface">Tarif per hari (Rp)</label>
                                    <input name="daily_amount" inputmode="numeric" required placeholder="Contoh: 15.000.000" data-rupiah-input class="mt-1 h-10 w-full rounded-xl border border-outline-variant bg-surface-container-low px-3 text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-on-surface">Berlaku mulai tanggal</label>
                                    <input type="date" name="effective_date" value="{{ now()->format('Y-m-d') }}" required class="mt-1 h-10 w-full rounded-xl border border-outline-variant bg-surface-container-low px-3 text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-on-surface">Dasar penetapan / SK Pimpinan</label>
                                    <textarea name="note" required rows="2" maxlength="1000" placeholder="SK Direktur / Keputusan tarif sewa" class="mt-1 w-full rounded-xl border border-outline-variant bg-surface-container-low p-2.5 text-xs"></textarea>
                                </div>
                                <button type="submit" class="w-full rounded-xl bg-secondary py-2.5 text-xs font-bold text-on-secondary hover:opacity-90">
                                    Ajukan Usulan ke Wadir II
                                </button>
                            </form>
                        </div>

                        <div class="lg:col-span-3 space-y-3">
                            <div class="flex items-center justify-between">
                                <h4 class="text-sm font-bold text-on-surface">Riwayat Tarif Resmi &amp; Usulan</h4>
                                <span class="text-xs text-on-surface-variant">{{ $editFacility->dailyRates->count() }} catatan</span>
                            </div>
                            <div class="overflow-x-auto rounded-xl border border-outline-variant/50 bg-white">
                                <table class="w-full text-left text-xs">
                                    <thead class="bg-surface-container-low uppercase text-[10px] tracking-wider text-on-surface-variant">
                                        <tr>
                                            <th class="p-3 font-semibold">Mulai Berlaku</th>
                                            <th class="p-3 font-semibold">Tarif / Hari</th>
                                            <th class="p-3 font-semibold">Status</th>
                                            <th class="p-3 font-semibold">Keterangan</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-outline-variant/40">
                                        @forelse($editFacility->dailyRates as $rate)
                                            <tr class="hover:bg-surface-container-low/50">
                                                <td class="p-3 font-medium">{{ $rate->effective_date->format('d M Y') }}</td>
                                                <td class="p-3 font-bold text-on-surface">Rp {{ number_format((float)$rate->daily_amount, 0, ',', '.') }}</td>
                                                <td class="p-3">
                                                    @if($rate->status === 'approved')
                                                        <span class="inline-flex items-center gap-1 rounded-md bg-emerald-100 px-2 py-0.5 text-[11px] font-semibold text-emerald-800">
                                                            <span class="material-symbols-outlined text-[13px]">check_circle</span> Disahkan
                                                        </span>
                                                    @elseif($rate->status === 'pending')
                                                        <span class="inline-flex items-center gap-1 rounded-md bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-800">
                                                            <span class="material-symbols-outlined text-[13px]">schedule</span> Menunggu
                                                        </span>
                                                    @else
                                                        <span class="inline-flex items-center gap-1 rounded-md bg-rose-100 px-2 py-0.5 text-[11px] font-semibold text-rose-800">
                                                            <span class="material-symbols-outlined text-[13px]">cancel</span> Ditolak
                                                        </span>
                                                    @endif
                                                </td>
                                                <td class="p-3 text-on-surface-variant">
                                                    <p class="truncate max-w-[200px]" title="{{ $rate->note }}">{{ $rate->note }}</p>
                                                    @if($rate->approved_at)
                                                        <span class="text-[10px] text-outline">Disahkan: {{ $rate->approved_at->format('d M Y H:i') }}</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="4" class="p-4 text-center text-on-surface-variant">Belum ada riwayat usulan tarif harian.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </section>
            @endif

            @if($editFacility)
                <div class="mt-6 grid gap-5 border-t border-outline-variant/50 pt-5 lg:grid-cols-2">
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <h3 class="font-bold text-on-surface">Kelola Foto Fasilitas</h3>
                            <span class="text-xs font-semibold px-2 py-0.5 rounded bg-surface-container text-secondary">Semua Format</span>
                        </div>
                        <p class="mb-3 text-xs text-on-surface-variant">Unggah JPG, PNG, WebP, GIF, SVG, BMP, atau AVIF hingga 15 MB per foto.</p>
                        <form action="{{ route('admin.fasilitas.images.store', $editFacility) }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                            @csrf
                            <input type="file" name="image" accept="image/*,.jpg,.jpeg,.png,.webp,.gif,.svg,.bmp,.avif" required class="block w-full rounded-xl border border-outline-variant p-2 text-sm">
                            <div class="flex items-center justify-between">
                                <label class="flex items-center gap-2 text-xs font-medium text-on-surface"><input type="checkbox" name="is_primary" value="1">Jadikan foto utama</label>
                                <button type="submit" class="rounded-xl bg-secondary px-4 py-2 text-xs font-semibold text-on-secondary shadow-xs hover:bg-secondary/90">Unggah Gambar</button>
                            </div>
                        </form>
                        @if($editFacility->images->isNotEmpty())
                            <div class="mt-4 pt-3 border-t border-outline-variant/30">
                                <span class="text-xs font-bold uppercase tracking-wider text-on-surface-variant block mb-2">Daftar Foto Terpasang ({{ $editFacility->images->count() }}):</span>
                                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                                    @foreach($editFacility->images as $image)
                                        <div class="relative group rounded-xl overflow-hidden border border-outline-variant/60 bg-surface-container-low shadow-2xs">
                                            <img src="{{ $image->url() }}" alt="Gambar {{ $editFacility->name }}" class="h-20 w-full object-cover">
                                            @if($image->is_primary)
                                                <span class="absolute top-1 left-1 px-1.5 py-0.5 rounded bg-secondary text-on-secondary text-[9px] font-bold shadow-xs">
                                                    Utama
                                                </span>
                                            @endif
                                            <div class="p-1.5 bg-surface-container-lowest flex items-center justify-between gap-1 border-t border-outline-variant/30">
                                                @if(! $image->is_primary)
                                                    <form method="POST" action="{{ route('admin.fasilitas.images.primary', [$editFacility, $image]) }}">
                                                        @csrf
                                                        <button type="submit" title="Jadikan foto utama" class="text-[11px] font-semibold text-secondary hover:underline flex items-center gap-0.5">
                                                            <span class="material-symbols-outlined text-[13px]">star</span>
                                                            <span>Utama</span>
                                                        </button>
                                                    </form>
                                                @else
                                                    <span class="text-[10px] text-secondary font-bold">Foto Utama</span>
                                                @endif
                                                <form method="POST" action="{{ route('admin.fasilitas.images.destroy', [$editFacility, $image]) }}" data-confirm="Hapus foto fasilitas ini?" data-confirm-title="Hapus Foto Fasilitas" data-confirm-variant="danger" data-confirm-ok="Ya, Hapus">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" title="Hapus foto" class="text-rose-600 hover:text-rose-800 p-0.5">
                                                        <span class="material-symbols-outlined text-[15px]">delete</span>
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                    <div class="rounded-xl border border-outline-variant/60 bg-surface-container-low p-5">
                        <div class="flex items-start gap-3">
                            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-secondary/10 text-secondary">
                                <span class="material-symbols-outlined text-2xl">event_busy</span>
                            </span>
                            <div class="space-y-3">
                                <div>
                                    <h3 class="font-bold text-on-surface text-sm">Blokir Jadwal Terpusat</h3>
                                    <p class="mt-1 text-xs text-on-surface-variant leading-relaxed">
                                        Pengecekan konflik dan penambahan blokir manual telah dipusatkan pada <strong>Kalender Fasilitas</strong>. Anda dapat melihat ketersediaan slot secara visual serta menambahkan atau melepas blokir langsung dari kalender.
                                    </p>
                                </div>
                                @if($editFacility->blocks->isNotEmpty())
                                    <div class="rounded-xl bg-white p-3 border border-outline-variant/50 space-y-2">
                                        <p class="text-xs font-semibold text-rose-700 flex items-center gap-1">
                                            <span class="material-symbols-outlined text-sm">lock</span>
                                            {{ $editFacility->blocks->count() }} slot blokir manual aktif saat ini
                                        </p>
                                        <div class="space-y-2 divide-y divide-outline-variant/30">
                                            @foreach($editFacility->blocks as $block)
                                                <div class="pt-2 first:pt-0 flex items-center justify-between gap-2 text-xs">
                                                    <div>
                                                        <span class="font-medium text-on-surface">{{ $block->reason }}</span>
                                                        <span class="block text-[11px] text-on-surface-variant">{{ $block->start_at->format('d M Y H:i') }} – {{ $block->end_at->format('H:i') }}</span>
                                                    </div>
                                                    <form action="{{ route('admin.fasilitas.blocks.release', [$editFacility, $block]) }}" method="POST" data-confirm="Lepas blokir jadwal manual ini?" data-confirm-title="Lepas Blokir Jadwal" data-confirm-variant="danger" data-confirm-ok="Ya, Lepas">
                                                        @csrf
                                                        <button type="submit" class="rounded-lg bg-rose-50 px-2.5 py-1 text-xs font-bold text-rose-700 hover:bg-rose-100">Lepas</button>
                                                    </form>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                                <div>
                                    <a href="{{ route('admin.maintenance.calendar', ['facility' => $editFacility->id]) }}" class="inline-flex items-center gap-1.5 rounded-xl bg-secondary px-4 py-2 text-xs font-semibold text-on-secondary hover:opacity-90">
                                        <span class="material-symbols-outlined text-sm">calendar_month</span>
                                        Kunci Slot di Kalender Fasilitas
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="mt-6 border-t border-outline-variant/50 pt-5">
                    <h3 class="font-bold text-red-800">Hapus fasilitas</h3>
                    <p class="mt-1 text-sm text-on-surface-variant">Hanya fasilitas tanpa riwayat pengajuan, tarif resmi, piket, tugas maintenance, blokir, atau alur approval yang dapat dihapus. Jika sudah dipakai, pilih status Nonaktif pada form di atas.</p>
                    <form action="{{ route('admin.fasilitas.destroy', $editFacility) }}" method="POST" class="mt-3" data-confirm="Hapus fasilitas ini? Tindakan ini tidak dapat dibatalkan." data-confirm-title="Hapus Fasilitas" data-confirm-variant="danger" data-confirm-ok="Ya, Hapus">@csrf @method('DELETE')<button type="submit" class="rounded-xl border border-red-300 px-4 py-2 text-sm font-semibold text-red-800 hover:bg-red-50">Hapus fasilitas ini</button></form>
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
                        <div class="space-y-2 p-4"><div class="flex flex-wrap items-center gap-1.5"><span class="rounded-md px-2 py-1 text-xs font-semibold {{ $statusColors[$facility->status] ?? 'bg-slate-100' }}">{{ $statusLabels[$facility->status] ?? $facility->status }}</span>@if($facility->isGraha())<span class="rounded-md bg-secondary/10 px-2 py-1 text-xs font-semibold text-secondary">Graha Eksternal</span>@elseif($facility->allow_external)<span class="rounded-md bg-amber-100 px-2 py-1 text-xs font-semibold text-amber-900">Kode Non-Graha</span>@endif</div><h3 class="text-lg font-bold">{{ $facility->name }}</h3><p class="text-sm text-on-surface-variant">{{ $facility->code }} · {{ $facility->category?->name ?? 'Tanpa kategori' }}</p><p class="text-sm">{{ $facility->location ?: 'Lokasi belum diisi' }} · {{ number_format($facility->capacity, 0, ',', '.') }} orang</p><p class="text-sm">{{ $facility->priceLabel() }}</p>@include('sifora.partials.facility-actions')</div>
                    </article>
                @endforeach
            </div>
        @else
            <div class="overflow-x-auto rounded-xl bg-surface-container-lowest shadow-sm"><table class="w-full min-w-[850px] text-left text-sm"><thead class="bg-surface-container-low text-xs uppercase text-on-surface-variant"><tr><th class="p-4">Fasilitas</th><th class="p-4">Kategori / Lokasi</th><th class="p-4">Kapasitas / Tarif</th><th class="p-4">Status</th><th class="p-4">Blokir Aktif</th><th class="p-4">Aksi</th></tr></thead><tbody class="divide-y divide-outline-variant/40">
                @foreach($facilities as $facility)
                    <tr><td class="p-4"><div class="flex items-center gap-3">@if($facility->primaryImageUrl())<img src="{{ $facility->primaryImageUrl() }}" alt="" class="h-12 w-16 rounded-lg object-cover">@else<span class="material-symbols-outlined rounded-lg bg-surface-container p-3 text-outline">apartment</span>@endif<div><strong class="block">{{ $facility->name }}</strong><span class="text-xs text-on-surface-variant">{{ $facility->code }}</span>@if($facility->isGraha())<span class="ml-1 inline-block rounded bg-secondary/10 px-1.5 py-0.5 text-[10px] font-bold text-secondary">Graha</span>@elseif($facility->allow_external)<span class="ml-1 inline-block rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-bold text-amber-900">Kode Tidak Cocok</span>@endif</div></div></td><td class="p-4">{{ $facility->category?->name ?? '—' }}<br><span class="text-xs text-on-surface-variant">{{ $facility->location ?: 'Lokasi belum diisi' }}</span></td><td class="p-4">{{ number_format($facility->capacity, 0, ',', '.') }} orang<br><span class="text-xs text-on-surface-variant">{{ $facility->priceLabel() }}</span></td><td class="p-4"><span class="rounded-md px-2 py-1 text-xs font-semibold {{ $statusColors[$facility->status] ?? 'bg-slate-100' }}">{{ $statusLabels[$facility->status] ?? $facility->status }}</span></td><td class="p-4">{{ $facility->blocks->count() }} slot</td><td class="p-4">@include('sifora.partials.facility-actions')</td></tr>
                @endforeach
            </tbody></table></div>
        @endif
        <div class="mt-4">{{ $facilities->links() }}</div>
    </section>
    @endunless
</div>
@endsection
