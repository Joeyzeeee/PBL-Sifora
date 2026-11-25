@php
    $isGraha = ($facility?->code === config('sifora.graha_facility_code'));
    $grahaApprovedRate = null;
    if ($isGraha && $facility) {
        $grahaApprovedRate = $facility->dailyRates
            ?->where('status', 'approved')
            ?->filter(fn ($r) => \Carbon\CarbonImmutable::parse($r->effective_date)->lte(now()->toDateString()))
            ?->sortByDesc('effective_date')
            ?->first();
    }
    $derivedGrahaPrice = $grahaApprovedRate ? (int) $grahaApprovedRate->daily_amount : (int) ($facility?->rental_price ?? 0);
    $oldPrice = old('rental_price');
    $priceDisplay = $oldPrice !== null
        ? $oldPrice
        : ((float) ($isGraha ? $derivedGrahaPrice : ($facility?->rental_price ?? 0)) > 0 ? number_format((float) ($isGraha ? $derivedGrahaPrice : $facility->rental_price), 0, ',', '.') : '');
@endphp
<form method="POST" action="{{ $facility ? route('admin.fasilitas.update', $facility) : route('admin.fasilitas.store') }}" enctype="multipart/form-data" class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
    @csrf
    @if($facility) @method('PATCH') @endif
    <label class="text-sm font-semibold">Kode fasilitas
        <input name="code" value="{{ old('code', $facility?->code) }}" maxlength="40" pattern="[A-Za-z0-9._-]+" required class="mt-1 h-11 w-full rounded-xl border border-outline-variant px-3 font-normal">
        <span class="mt-1 block text-xs font-normal text-on-surface-variant">Kode Graha eksternal sistem saat ini: <code>{{ \App\Models\Facility::grahaCode() }}</code>.</span>
    </label>
    <label class="text-sm font-semibold">Nama fasilitas<input name="name" value="{{ old('name', $facility?->name) }}" maxlength="255" required class="mt-1 h-11 w-full rounded-xl border border-outline-variant px-3 font-normal"></label>
    <label class="text-sm font-semibold">Kategori<select name="facility_category_id" required class="mt-1 h-11 w-full rounded-xl border border-outline-variant px-3 font-normal"><option value="">Pilih kategori</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('facility_category_id', $facility?->facility_category_id) === $category->id)>{{ $category->name }}</option>@endforeach</select></label>
    <label class="text-sm font-semibold">Lokasi<input name="location" value="{{ old('location', $facility?->location) }}" maxlength="255" class="mt-1 h-11 w-full rounded-xl border border-outline-variant px-3 font-normal"></label>
    <label class="text-sm font-semibold">Kapasitas orang<input type="number" name="capacity" value="{{ old('capacity', $facility?->capacity) }}" min="1" max="100000" required class="mt-1 h-11 w-full rounded-xl border border-outline-variant px-3 font-normal"></label>
    <label class="text-sm font-semibold">Status<select name="status" required class="mt-1 h-11 w-full rounded-xl border border-outline-variant px-3 font-normal">@foreach(['available' => 'Siap digunakan', 'maintenance' => 'Dalam pemeliharaan', 'inactive' => 'Nonaktif'] as $value => $label)<option value="{{ $value }}" @selected(old('status', $facility?->status ?? 'available') === $value)>{{ $label }}</option>@endforeach</select></label>
    <label class="text-sm font-semibold">Jam buka<input type="time" name="opening_time" value="{{ old('opening_time', $facility?->opening_time ? substr($facility->opening_time, 0, 5) : '07:00') }}" required class="mt-1 h-11 w-full rounded-xl border border-outline-variant px-3 font-normal"></label>
    <label class="text-sm font-semibold">Jam tutup<input type="time" name="closing_time" value="{{ old('closing_time', $facility?->closing_time ? substr($facility->closing_time, 0, 5) : '17:00') }}" required class="mt-1 h-11 w-full rounded-xl border border-outline-variant px-3 font-normal"></label>
    <label class="text-sm font-semibold">Durasi maintenance setelah peminjaman (menit)
        <input type="number" name="maintenance_duration_minutes" value="{{ old('maintenance_duration_minutes', $facility?->maintenance_duration_minutes) }}" min="15" max="1440" placeholder="Isi 15–1440 menit" class="mt-1 h-11 w-full rounded-xl border border-outline-variant px-3 font-normal">
        <span class="mt-1 block text-xs font-normal text-on-surface-variant">Wajib diatur sebelum booking dapat dikonfirmasi. Perubahan hanya berlaku untuk booking berikutnya.</span>
    </label>
    <label class="text-sm font-semibold">Jeda serah terima (menit)
        <input type="number" name="handover_minutes" value="{{ old('handover_minutes', $facility?->handover_minutes) }}" min="0" max="240" placeholder="0 jika tidak diperlukan" class="mt-1 h-11 w-full rounded-xl border border-outline-variant px-3 font-normal">
        <span class="mt-1 block text-xs font-normal text-on-surface-variant">Jeda dimulai saat acara selesai, lalu maintenance dimulai setelahnya. Kosong berarti tanpa jeda.</span>
    </label>
    @if($isGraha)
    <div class="space-y-1">
        <label class="text-sm font-semibold text-on-surface">Tarif sewa harian resmi (Rp)</label>
        <div class="relative">
            <input type="text" readonly disabled value="{{ $derivedGrahaPrice > 0 ? 'Rp '.number_format($derivedGrahaPrice, 0, ',', '.').' / hari' : 'Belum ditetapkan' }}" class="mt-1 h-11 w-full rounded-xl border border-outline-variant bg-surface-container px-3 font-semibold text-secondary cursor-not-allowed">
            <input type="hidden" name="rental_price" value="{{ $derivedGrahaPrice }}">
        </div>
        <span class="mt-1 block text-xs text-on-surface-variant">
            Tarif sewa Graha disinkronkan langsung dari <strong>Tarif Harian Resmi</strong> yang disahkan Pimpinan. Perubahan tarif diajukan melalui kartu tarif resmi di bawah form.
        </span>
    </div>
    @else
    <label class="text-sm font-semibold">Tarif sewa (Rp)
        <input type="text" inputmode="numeric" name="rental_price" value="{{ $priceDisplay }}" placeholder="0" maxlength="17" data-rupiah-input aria-describedby="rental-price-help" class="mt-1 h-11 w-full rounded-xl border border-outline-variant px-3 font-normal">
        <span id="rental-price-help" class="mt-1 block text-xs font-normal text-on-surface-variant">Peminjaman mahasiswa/organisasi internal selalu <strong>Gratis (Rp 0)</strong>. Isi tarif hanya jika fasilitas ini diizinkan untuk disewa pihak eksternal.</span>
    </label>
    @endif
    <div class="flex flex-wrap items-center gap-5 text-sm md:col-span-2 xl:col-span-3"><label class="flex items-center gap-2"><input type="checkbox" name="allow_external" value="1" @checked(old('allow_external', $facility?->allow_external ?? false))>Boleh dipinjam pihak eksternal</label></div>

    <!-- Upload Foto & Gambar Fasilitas (Mendukung Segala Format Gambar) -->
    <div class="md:col-span-2 xl:col-span-3 space-y-2 rounded-2xl border border-outline-variant/60 bg-surface-container-low/30 p-4 sm:p-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-2 border-b border-outline-variant/40">
            <div>
                <label class="block text-sm font-bold text-on-surface">Foto &amp; Gambar Fasilitas</label>
                <p class="text-xs text-on-surface-variant mt-0.5">
                    Mendukung semua format gambar: <strong>JPG, PNG, WebP, GIF, SVG, BMP, AVIF</strong> (maksimal 15 MB per foto).
                    Foto pertama otomatis menjadi foto utama.
                </p>
            </div>
            <span class="inline-flex items-center gap-1 text-[11px] font-semibold px-2.5 py-1 rounded-lg bg-secondary/10 text-secondary w-fit">
                <span class="material-symbols-outlined text-[15px]">photo_library</span>
                <span>Format Gambar Bebas</span>
            </span>
        </div>

        <div class="pt-2">
            <div id="facility-dropzone" class="border-2 border-dashed border-outline-variant/80 hover:border-secondary/70 rounded-2xl p-6 bg-surface-container-lowest hover:bg-surface-container-low transition-all text-center cursor-pointer flex flex-col items-center justify-center gap-2 group">
                <div class="w-12 h-12 rounded-2xl bg-secondary/10 text-secondary flex items-center justify-center group-hover:scale-105 transition-transform shadow-2xs">
                    <span class="material-symbols-outlined text-[28px]">add_photo_alternate</span>
                </div>
                <div>
                    <span class="text-sm font-bold text-on-surface block">Pilih atau seret foto fasilitas ke sini</span>
                    <span class="text-xs text-on-surface-variant mt-0.5 block">Bisa mengunggah satu atau beberapa foto sekaligus</span>
                </div>
                <input type="file" name="images[]" id="facility-images-input" multiple accept="image/*,.jpg,.jpeg,.png,.webp,.gif,.svg,.bmp,.avif" class="hidden">
            </div>

            @error('image')
                <p class="text-xs font-medium text-rose-600 mt-1.5 flex items-center gap-1">
                    <span class="material-symbols-outlined text-[14px]">error</span>
                    <span>{{ $message }}</span>
                </p>
            @enderror
            @error('images')
                <p class="text-xs font-medium text-rose-600 mt-1.5 flex items-center gap-1">
                    <span class="material-symbols-outlined text-[14px]">error</span>
                    <span>{{ $message }}</span>
                </p>
            @enderror
            @error('images.*')
                <p class="text-xs font-medium text-rose-600 mt-1.5 flex items-center gap-1">
                    <span class="material-symbols-outlined text-[14px]">error</span>
                    <span>{{ $message }}</span>
                </p>
            @enderror

            <!-- Pratinjau Foto Baru yang Dipilih -->
            <div id="image-preview-wrapper" class="hidden mt-4 space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-secondary flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[16px]">visibility</span>
                        <span>Pratinjau Foto Baru (<span id="preview-count">0</span> foto):</span>
                    </span>
                    <button type="button" id="clear-images-btn" class="text-xs font-semibold text-rose-600 hover:underline">Hapus Pilihan</button>
                </div>
                <div id="image-preview-container" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-3"></div>
            </div>
        </div>

        @if($facility && $facility->images->isNotEmpty())
            <!-- Galeri Foto Terpasang (Mode Edit) -->
            <div class="mt-4 pt-3 border-t border-outline-variant/40 space-y-2">
                <span class="text-xs font-bold uppercase tracking-wider text-on-surface-variant flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[16px]">image</span>
                    <span>Foto Fasilitas Saat Ini ({{ $facility->images->count() }} foto):</span>
                </span>
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-3">
                    @foreach($facility->images as $img)
                        <div class="relative group rounded-xl overflow-hidden border border-outline-variant/60 bg-surface-container-lowest shadow-2xs">
                            <img src="{{ $img->url() }}" alt="Foto {{ $facility->name }}" class="h-24 w-full object-cover">
                            @if($img->is_primary)
                                <span class="absolute top-1 left-1 px-1.5 py-0.5 rounded bg-secondary text-on-secondary text-[10px] font-bold shadow-xs">
                                    Utama
                                </span>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    <label class="text-sm font-semibold md:col-span-2 xl:col-span-3">Deskripsi<textarea name="description" rows="3" maxlength="5000" class="mt-1 w-full rounded-xl border border-outline-variant p-3 font-normal">{{ old('description', $facility?->description) }}</textarea></label>
    <label class="text-sm font-semibold md:col-span-2 xl:col-span-3">Ketentuan peminjaman<textarea name="terms" rows="3" maxlength="5000" class="mt-1 w-full rounded-xl border border-outline-variant p-3 font-normal">{{ old('terms', $facility?->terms) }}</textarea></label>
    <div class="md:col-span-2 xl:col-span-3"><button type="submit" class="rounded-xl bg-secondary px-5 py-2.5 text-sm font-semibold text-on-secondary">{{ $facility ? 'Simpan Perubahan' : 'Simpan Fasilitas' }}</button></div>
</form>
@push('scripts')
<script>
    document.querySelectorAll('[data-rupiah-input]').forEach((input) => {
        const formatRupiah = () => {
            const digits = input.value.replace(/\D/g, '').replace(/^0+(?=\d)/, '').slice(0, 13);
            input.value = digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        };
        input.addEventListener('input', formatRupiah);
        formatRupiah();
    });

    // Preview Upload Gambar Fasilitas
    const dropzone = document.getElementById('facility-dropzone');
    const fileInput = document.getElementById('facility-images-input');
    const previewWrapper = document.getElementById('image-preview-wrapper');
    const previewContainer = document.getElementById('image-preview-container');
    const previewCount = document.getElementById('preview-count');
    const clearBtn = document.getElementById('clear-images-btn');

    if (dropzone && fileInput) {
        dropzone.addEventListener('click', () => fileInput.click());

        dropzone.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropzone.classList.add('border-secondary', 'bg-surface-container');
        });

        ['dragleave', 'dragend'].forEach(type => {
            dropzone.addEventListener(type, () => {
                dropzone.classList.remove('border-secondary', 'bg-surface-container');
            });
        });

        dropzone.addEventListener('drop', (e) => {
            e.preventDefault();
            dropzone.classList.remove('border-secondary', 'bg-surface-container');
            if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length > 0) {
                fileInput.files = e.dataTransfer.files;
                renderPreviews(fileInput.files);
            }
        });

        fileInput.addEventListener('change', () => {
            renderPreviews(fileInput.files);
        });

        if (clearBtn) {
            clearBtn.addEventListener('click', (e) => {
                e.preventDefault();
                fileInput.value = '';
                previewContainer.innerHTML = '';
                previewWrapper.classList.add('hidden');
            });
        }

        function formatBytes(bytes) {
            if (bytes === 0) return '0 B';
            const k = 1024;
            const sizes = ['B', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
        }

        function renderPreviews(files) {
            previewContainer.innerHTML = '';
            if (!files || files.length === 0) {
                previewWrapper.classList.add('hidden');
                return;
            }
            previewWrapper.classList.remove('hidden');
            previewCount.textContent = files.length;

            Array.from(files).forEach((file, idx) => {
                const card = document.createElement('div');
                card.className = 'relative rounded-xl overflow-hidden border border-outline-variant/60 bg-surface-container-lowest shadow-2xs flex flex-col justify-between';

                const isImage = file.type.startsWith('image/') || /\.(jpe?g|png|webp|gif|svg|bmp|avif|heic|heif)$/i.test(file.name);

                if (isImage) {
                    const reader = new FileReader();
                    reader.onload = (e) => {
                        card.innerHTML = `
                            <div class="h-24 w-full bg-slate-100 flex items-center justify-center overflow-hidden">
                                <img src="${e.target.result}" alt="${file.name}" class="h-full w-full object-cover">
                            </div>
                            <div class="p-1.5 bg-surface-container-lowest text-[10px] text-on-surface truncate" title="${file.name}">
                                <div class="font-semibold truncate">${file.name}</div>
                                <div class="text-[9px] text-on-surface-variant">${formatBytes(file.size)}</div>
                            </div>
                            ${idx === 0 ? '<span class="absolute top-1 left-1 px-1.5 py-0.5 rounded bg-secondary text-on-secondary text-[9px] font-bold shadow-xs">Foto Utama</span>' : ''}
                        `;
                    };
                    reader.readAsDataURL(file);
                } else {
                    card.innerHTML = `
                        <div class="h-24 w-full bg-slate-100 flex items-center justify-center text-slate-400">
                            <span class="material-symbols-outlined text-3xl">image</span>
                        </div>
                        <div class="p-1.5 bg-surface-container-lowest text-[10px] text-on-surface truncate" title="${file.name}">
                            <div class="font-semibold truncate">${file.name}</div>
                            <div class="text-[9px] text-on-surface-variant">${formatBytes(file.size)}</div>
                        </div>
                    `;
                }

                previewContainer.appendChild(card);
            });
        }
    }
</script>
@endpush
