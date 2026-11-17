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
<form method="POST" action="{{ $facility ? route('admin.fasilitas.update', $facility) : route('admin.fasilitas.store') }}" class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
    @csrf
    @if($facility) @method('PATCH') @endif
    <label class="text-sm font-semibold">Kode fasilitas<input name="code" value="{{ old('code', $facility?->code) }}" maxlength="40" pattern="[A-Za-z0-9._-]+" required class="mt-1 h-11 w-full rounded-xl border border-outline-variant px-3 font-normal"></label>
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
</script>
@endpush
