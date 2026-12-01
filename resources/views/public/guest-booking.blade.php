@extends('layouts.sifora')

@section('title', 'Ajukan Peminjaman Eksternal - SIFORA')
@section('bodyClass', 'sf-public-page antialiased')

@push('head')
<link rel="stylesheet" href="{{ asset('assets/sifora/landing.css') }}">
<link rel="stylesheet" href="{{ asset('assets/sifora/public.css') }}">
<link rel="stylesheet" href="{{ asset('assets/sifora/guest.css') }}?v={{ filemtime(public_path('assets/sifora/guest.css')) }}">
@endpush

@section('content')
@php
    $revisionBooking = $revisionBooking ?? null;
    $graha = $graha ?? null;
    $isGrahaReady = ($graha && $graha->status === 'available' && $graha->allow_external);

    $initialStep = 1;
    if ($errors->hasAny(['name', 'email', 'phone', 'institution_name', 'identity_type', 'identity_number', 'address', 'facility_id'])) {
        $initialStep = 1;
    } elseif ($errors->hasAny(['event_name', 'purpose', 'participant_count', 'event_description'])) {
        $initialStep = 2;
    } elseif ($errors->hasAny(['booking_date', 'end_date', 'start_time', 'end_time'])) {
        $initialStep = 3;
    } elseif ($errors->has('terms_accepted')) {
        $initialStep = 4;
    }
@endphp
<a href="#main-content" class="sf-skip-link">Lewati ke konten utama</a>
<div class="sf-public-shell">
    @include('public.partials.header', ['active' => 'fasilitas'])
    <main id="main-content" class="sf-guest-main">
        @if($stagingDemo ?? false)
            <div class="sf-guest-alert" role="alert"><strong>{{ \App\Support\StagingDemoMode::LABEL }}</strong><br>Form ini hanya untuk pengujian terbatas Midtrans Sandbox.</div>
        @endif
        <div class="sf-guest-heading">
            <span class="sf-section-label">Peminjaman eksternal tanpa akun</span>
            <h1>{{ $revisionBooking ? 'Perbaiki pengajuan' : 'Ajukan peminjaman fasilitas' }}</h1>
            <p>Isi identitas, kegiatan, dan jadwal. Setelah dikirim, sistem langsung membuat PDF Form Permohonan dari data Anda. Anda belum perlu membayar saat mengirim permohonan.</p>
        </div>

        @if(! $isGrahaReady)
            <div class="sf-guest-alert" role="alert">
                @if(($grahaIssueReason ?? null) === 'not_configured')
                    <strong>Pemberitahuan:</strong> Gedung Graha saat ini belum dibuka untuk pengajuan eksternal karena belum terkonfigurasi di katalog (kode target: <code>{{ $grahaCode ?? 'GRH-01' }}</code>). Silakan hubungi admin BAU.
                @elseif(($grahaIssueReason ?? null) === 'maintenance')
                    <strong>Pemberitahuan:</strong> Gedung Graha saat ini belum dibuka untuk pengajuan eksternal karena {{ $graha?->name ?? 'Graha' }} sedang dalam pemeliharaan (maintenance). Silakan hubungi admin BAU.
                @else
                    <strong>Pemberitahuan:</strong> Gedung Graha saat ini belum dibuka untuk pengajuan eksternal. Silakan hubungi admin BAU.
                @endif
            </div>
        @endif

        <form id="guest-booking-form" method="POST" enctype="multipart/form-data" action="{{ $revisionBooking ? route('guest.revision.update', $revisionToken) : route('guest.booking.store') }}" class="sf-guest-card" data-availability-url="{{ route('guest.booking.availability') }}">
            @csrf
            <input type="hidden" name="submission_key" value="{{ $submissionKey }}">
            <div aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden;">
                <label for="booking_website_url">Situs web</label>
                <input type="text" id="booking_website_url" name="website_url" value="" tabindex="-1" autocomplete="off">
            </div>
            @if($errors->any())
                <div class="sf-guest-alert" role="alert">
                    <strong class="block font-bold">Periksa kembali data formulir:</strong>
                    <ul class="mt-1 list-disc pl-5 text-xs space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <ol class="sf-guest-progress" aria-label="Tahapan formulir">
                @foreach(['Identitas', 'Kegiatan', 'Jadwal', 'Konfirmasi'] as $index => $label)
                    <li data-progress="{{ $index + 1 }}"><span>{{ $index + 1 }}</span>{{ $label }}</li>
                @endforeach
            </ol>
            <p class="sf-guest-step-count" aria-live="polite">Langkah 1 dari 4</p>

            <!-- Langkah 1: Identitas & Fasilitas -->
            <section data-step="1" class="sf-guest-step">
                <h2>Identitas pemohon &amp; fasilitas</h2>
                <p>Peminjaman eksternal berlaku khusus untuk gedung Graha. Lengkapi data PIC yang dapat dihubungi oleh admin BAU.</p>
                <div class="sf-guest-fields">
                    @if($isGrahaReady)
                        <div class="sf-guest-wide space-y-2">
                            <span class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant">Fasilitas yang Dipinjam</span>
                            <div class="rounded-2xl border border-secondary/25 bg-gradient-to-br from-secondary/5 via-surface-container-lowest to-surface-container-low p-4 sm:p-5 shadow-xs">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                    <div class="flex items-start sm:items-center gap-3.5">
                                        @if($graha->primaryImageUrl())
                                            <img src="{{ $graha->primaryImageUrl() }}" alt="{{ $graha->name }}" class="h-14 w-14 sm:h-16 sm:w-16 rounded-xl object-cover border border-outline-variant/60 shadow-2xs shrink-0">
                                        @else
                                            <div class="h-14 w-14 sm:h-16 sm:w-16 rounded-xl bg-secondary/10 text-secondary flex items-center justify-center shrink-0 shadow-2xs">
                                                <span class="material-symbols-outlined text-[32px]">domain</span>
                                            </div>
                                        @endif
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <h3 class="text-base sm:text-lg font-bold text-on-surface tracking-tight">{{ $graha->name }}</h3>
                                                <span class="inline-flex items-center gap-1 rounded-full bg-secondary/15 px-2.5 py-0.5 text-[11px] font-bold text-secondary">
                                                    <span class="material-symbols-outlined text-[13px]">check_circle</span>
                                                    <span>Terpilih Otomatis</span>
                                                </span>
                                            </div>
                                            <p class="text-xs text-on-surface-variant mt-1 flex flex-wrap items-center gap-x-4 gap-y-1">
                                                <span class="inline-flex items-center gap-1">
                                                    <span class="material-symbols-outlined text-[15px] text-outline">location_on</span>
                                                    {{ $graha->location ?? 'Kampus Polinema' }}
                                                </span>
                                                <span class="inline-flex items-center gap-1">
                                                    <span class="material-symbols-outlined text-[15px] text-outline">group</span>
                                                    Kapasitas {{ number_format($graha->capacity, 0, ',', '.') }} orang
                                                </span>
                                                <span class="inline-flex items-center gap-1">
                                                    <span class="material-symbols-outlined text-[15px] text-outline">schedule</span>
                                                    {{ $graha->hoursLabel() }}
                                                </span>
                                            </p>
                                        </div>
                                    </div>
                                    <div class="flex sm:flex-col sm:items-end justify-between border-t sm:border-t-0 pt-3 sm:pt-0 border-outline-variant/40">
                                        <span class="text-[11px] uppercase tracking-wider font-semibold text-on-surface-variant">Tarif Sewa</span>
                                        <span class="text-base sm:text-lg font-extrabold text-secondary">{{ $graha->priceLabel() }} <span class="text-xs font-normal text-on-surface-variant">/ hari</span></span>
                                    </div>
                                </div>
                                <div class="mt-3 pt-2.5 border-t border-outline-variant/30 flex flex-wrap items-center justify-between gap-2 text-xs text-on-surface-variant">
                                    <span class="flex items-center gap-1 text-secondary font-medium text-[11px] sm:text-xs">
                                        <span class="material-symbols-outlined text-[14px]">info</span>
                                        <span>Pihak eksternal hanya dapat meminjam gedung Graha (otomatis terpilih).</span>
                                    </span>
                                    <span class="text-[11px] font-mono text-outline font-semibold">Kode: {{ $graha->code }}</span>
                                </div>
                            </div>
                            <input type="hidden" name="facility_id" id="guest-facility-id" value="{{ old('facility_id', $revisionBooking?->facility_id ?? $graha->id) }}" data-facility-name="{{ $graha->name }} · {{ $graha->priceLabel() }}">
                            @error('facility_id')<span class="text-xs text-rose-600 font-semibold block mt-1">{{ $message }}</span>@enderror
                        </div>
                    @else
                        <div class="sf-guest-wide rounded-2xl border border-amber-300 bg-amber-50 p-4 text-amber-900 text-xs">
                            <div class="flex items-center gap-2 font-bold mb-1">
                                <span class="material-symbols-outlined text-amber-600 text-[18px]">warning</span>
                                <span>Gedung Graha Belum Tersedia</span>
                            </div>
                            <p>
                                @if(($grahaIssueReason ?? null) === 'not_configured')
                                    Fasilitas berkode <code>{{ $grahaCode ?? 'GRH-01' }}</code> belum terkonfigurasi di katalog SIFORA. Silakan hubungi admin BAU.
                                @elseif(($grahaIssueReason ?? null) === 'maintenance')
                                    Fasilitas {{ $graha?->name ?? 'Graha' }} sedang dalam pemeliharaan (maintenance). Silakan hubungi admin BAU.
                                @else
                                    Fasilitas Graha belum diaktifkan untuk pengajuan eksternal. Silakan hubungi admin BAU.
                                @endif
                            </p>
                            <input type="hidden" name="facility_id" id="guest-facility-id" value="{{ old('facility_id', $graha?->id ?? '') }}" data-facility-name="{{ $graha?->name ?? 'Graha' }}">
                            @error('facility_id')<span class="text-xs text-rose-600 font-semibold block mt-1">{{ $message }}</span>@enderror
                        </div>
                    @endif

                    <label>
                        Nama lengkap / PIC
                        <input name="name" value="{{ old('name', $revisionBooking?->guestApplicant?->name) }}" required minlength="3" maxlength="150" autocomplete="name">
                        @error('name')<span class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</span>@enderror
                    </label>
                    <label>
                        Email
                        <input type="email" name="email" value="{{ old('email', $revisionBooking?->guestApplicant?->email) }}" required autocomplete="email">
                        @error('email')<span class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</span>@enderror
                    </label>
                    <label>
                        Nomor telepon / WhatsApp
                        <input type="tel" name="phone" value="{{ old('phone', $revisionBooking?->guestApplicant?->phone) }}" required maxlength="30" autocomplete="tel">
                        @error('phone')<span class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</span>@enderror
                    </label>
                    <label>
                        Nama instansi
                        <input name="institution_name" value="{{ old('institution_name', $revisionBooking?->guestApplicant?->institution_name) }}" required maxlength="255">
                        @error('institution_name')<span class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</span>@enderror
                    </label>
                    <label>
                        Jenis identitas
                        <select name="identity_type" required>
                            <option value="">Pilih jenis</option>
                            @foreach(['ktp'=>'KTP','passport'=>'Paspor','sim'=>'SIM','lainnya'=>'Lainnya'] as $value=>$label)
                                <option value="{{ $value }}" @selected(old('identity_type', $revisionBooking?->guestApplicant?->identity_type)===$value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('identity_type')<span class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</span>@enderror
                    </label>
                    <label>
                        Nomor identitas
                        <input name="identity_number" value="{{ old('identity_number', $revisionBooking?->guestApplicant?->identity_number) }}" required minlength="3" maxlength="80">
                        @error('identity_number')<span class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</span>@enderror
                    </label>
                    <label class="sf-guest-wide">
                        Alamat instansi (opsional)
                        <textarea name="address" rows="2" maxlength="1000">{{ old('address', $revisionBooking?->guestApplicant?->address) }}</textarea>
                        @error('address')<span class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</span>@enderror
                    </label>
                </div>
            </section>

            <!-- Langkah 2: Kegiatan -->
            <section data-step="2" class="sf-guest-step" hidden>
                <h2>Informasi kegiatan</h2>
                <p>Lengkapi detail kegiatan yang akan dilaksanakan pada fasilitas Graha.</p>
                <div class="sf-guest-fields">
                    <label class="sf-guest-wide">
                        Nama kegiatan
                        <input name="event_name" value="{{ old('event_name', $revisionBooking?->event_name) }}" required minlength="3" maxlength="255">
                        @error('event_name')<span class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</span>@enderror
                    </label>
                    <label class="sf-guest-wide">
                        Tujuan penggunaan
                        <textarea name="purpose" rows="2" required minlength="5" maxlength="1000">{{ old('purpose', $revisionBooking?->purpose) }}</textarea>
                        @error('purpose')<span class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</span>@enderror
                    </label>
                    <label>
                        Jumlah peserta
                        <input type="number" name="participant_count" value="{{ old('participant_count', $revisionBooking?->participant_count) }}" min="1" max="{{ $graha?->capacity ?? 100000 }}" required>
                        @error('participant_count')<span class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</span>@enderror
                    </label>
                    <label class="sf-guest-wide">
                        Deskripsi kegiatan (opsional)
                        <textarea name="event_description" rows="3" maxlength="2000">{{ old('event_description', $revisionBooking?->event_description) }}</textarea>
                        @error('event_description')<span class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</span>@enderror
                    </label>
                </div>
            </section>

            <!-- Langkah 3: Jadwal -->
            <section data-step="3" class="sf-guest-step" hidden>
                <h2>Jadwal penggunaan</h2>
                <p>Pengajuan eksternal harus dilakukan minimal H-7 sebelum tanggal mulai kegiatan. Pilih satu atau beberapa hari berturut-turut; jam yang sama berlaku pada setiap hari.</p>
                <div class="sf-guest-fields">
                    <label>
                        Tanggal mulai
                        <input type="date" name="booking_date" value="{{ old('booking_date', $revisionBooking?->start_at?->format('Y-m-d') ?? request('tanggal')) }}" min="{{ \App\Support\GuestBookingWindows::minimumBookingDate() }}" required>
                        @error('booking_date')<span class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</span>@enderror
                    </label>
                    <label>
                        Tanggal selesai
                        <input type="date" name="end_date" value="{{ old('end_date', $revisionBooking?->end_at?->format('Y-m-d') ?? old('booking_date', request('tanggal'))) }}" min="{{ \App\Support\GuestBookingWindows::minimumBookingDate() }}" required>
                        @error('end_date')<span class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</span>@enderror
                    </label>
                    <label>
                        Jam mulai
                        <input type="time" name="start_time" value="{{ old('start_time', $revisionBooking?->start_at?->format('H:i') ?? request('mulai')) }}" required>
                        @error('start_time')<span class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</span>@enderror
                    </label>
                    <label>
                        Jam selesai
                        <input type="time" name="end_time" value="{{ old('end_time', $revisionBooking?->end_at?->format('H:i') ?? request('selesai')) }}" required>
                        @error('end_time')<span class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</span>@enderror
                    </label>
                </div>
                <p id="guest-availability" class="sf-guest-availability" role="status" aria-live="polite">Lengkapi tanggal dan jam kegiatan untuk memeriksa ketersediaan jadwal Graha.</p>
            </section>

            <!-- Langkah 4: Konfirmasi -->
            <section data-step="4" class="sf-guest-step" hidden>
                <h2>Periksa dan kirim</h2>
                <p>Pastikan data berikut benar. Sistem membuat PDF Form Permohonan otomatis. Jika ada surat pendukung, unggah di bawah ini.</p>
                <label class="sf-guest-wide">Dokumen pendukung (opsional, PDF/JPG/PNG, maksimal 5 MB)
                    <input type="file" name="supporting_document" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png">
                </label>
                @error('supporting_document')<span class="text-xs text-rose-600 font-semibold block mt-1">{{ $message }}</span>@enderror
                <dl id="guest-review" class="sf-guest-review"></dl>
                <label class="sf-guest-agreement">
                    <input type="checkbox" name="terms_accepted" value="1" required> Saya menyatakan data yang saya isi benar dan menyetujui ketentuan penggunaan fasilitas Graha.
                </label>
                @error('terms_accepted')<span class="text-xs text-rose-600 font-semibold block mt-1">{{ $message }}</span>@enderror
            </section>

            <div class="sf-guest-controls">
                <button type="button" id="guest-back" class="sf-button sf-button-light" hidden>Kembali</button>
                <button type="button" id="guest-next" class="sf-button sf-button-primary">Lanjut</button>
                <button type="submit" id="guest-submit" class="sf-button sf-button-primary" hidden>{{ $revisionBooking ? 'Kirim Revisi' : 'Kirim Pengajuan' }}</button>
            </div>
        </form>
    </main>
    @include('public.partials.footer')
</div>
@endsection

@push('scripts')
<script>
(() => {
    const form = document.getElementById('guest-booking-form');
    const steps = [...form.querySelectorAll('[data-step]')];
    const progress = [...form.querySelectorAll('[data-progress]')];
    const back = document.getElementById('guest-back');
    const next = document.getElementById('guest-next');
    const submit = document.getElementById('guest-submit');
    const availability = document.getElementById('guest-availability');
    let current = 1;
    let allowed = false;
    const field = name => form.elements.namedItem(name);
    const show = step => {
        current = step;
        steps.forEach((section, index) => section.hidden = index + 1 !== step);
        progress.forEach((item, index) => item.classList.toggle('is-current', index + 1 === step));
        form.querySelector('.sf-guest-step-count').textContent = `Langkah ${step} dari 4`;
        back.hidden = step === 1; next.hidden = step === 4; submit.hidden = step !== 4;
        if (step === 4) review();
    };
    const valid = () => {
        for (const input of steps[current - 1].querySelectorAll('input:not([type="hidden"]),select,textarea')) {
            if (!input.checkValidity()) { input.reportValidity(); return false; }
        }
        if (current === 1) {
            const fac = field('facility_id');
            if (!fac || !fac.value) {
                window.SiforaUI?.alert('Gedung Graha belum siap dipinjam. Silakan hubungi admin BAU.', {
                    title: 'Fasilitas Belum Tersedia',
                    variant: 'warning',
                });
                return false;
            }
        }
        return true;
    };
    const review = () => {
        const facElem = field('facility_id');
        const facText = facElem?.dataset?.facilityName || facElem?.value || 'Graha Polinema';
        const values = [
            ['Pemohon', field('name').value], ['Instansi', field('institution_name').value],
            ['Email', field('email').value], ['Telepon', field('phone').value],
            ['Jenis identitas', field('identity_type').selectedOptions?.[0]?.textContent || field('identity_type').value || ''], ['Nomor identitas', field('identity_number').value],
            ['Kegiatan', field('event_name').value], ['Deskripsi', field('event_description').value || '-'], ['Fasilitas', facText],
            ['Jadwal', `${field('booking_date').value}–${field('end_date').value} ${field('start_time').value}–${field('end_time').value}`],
            ['Peserta', field('participant_count').value],
            ['Tujuan', field('purpose').value],
        ];
        const list = document.getElementById('guest-review'); list.replaceChildren();
        values.forEach(([label, value]) => { const row = document.createElement('div'); const dt = document.createElement('dt'); const dd = document.createElement('dd'); dt.textContent = label; dd.textContent = value; row.append(dt, dd); list.append(row); });
    };
    const checkAvailability = async () => {
        const names = ['facility_id','booking_date','end_date','start_time','end_time'];
        if (names.some(name => !field(name)?.value)) { availability.textContent = 'Lengkapi tanggal dan jam kegiatan terlebih dahulu.'; allowed = false; return; }
        const query = new URLSearchParams(names.map(name => [name, field(name).value]));
        availability.textContent = 'Memeriksa ketersediaan jadwal Graha...'; allowed = false;
        try {
            const response = await fetch(`${form.dataset.availabilityUrl}?${query}`, {headers: {'Accept':'application/json'}});
            const data = await response.json();
            availability.textContent = data.message || 'Jadwal tidak valid.';
            availability.dataset.status = data.status || 'invalid';
            allowed = response.ok && ['available','pending'].includes(data.status);
        } catch { availability.textContent = 'Pemeriksaan jadwal gagal. Coba lagi.'; availability.dataset.status = 'invalid'; }
    };
    next.addEventListener('click', async () => { if (!valid()) return; if (current === 3) { await checkAvailability(); if (!allowed) return; } show(Math.min(4, current + 1)); });
    back.addEventListener('click', () => show(Math.max(1, current - 1)));
    ['facility_id','booking_date','end_date','start_time','end_time'].forEach(name => {
        const el = field(name);
        if (el) {
            el.addEventListener('change', () => { allowed = false; if (current === 3) checkAvailability(); });
        }
    });
    form.addEventListener('submit', event => { if (current !== 4 || !valid()) { event.preventDefault(); return; } submit.disabled = true; submit.textContent = 'Membuat PDF dan mengirim...'; });
    show({{ $initialStep }});
})();
</script>
@endpush
