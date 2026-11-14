@extends('layouts.sifora')

@section('title', 'Ajukan Peminjaman Eksternal - SIFORA')
@section('bodyClass', 'sf-public-page antialiased')

@push('head')
<link rel="stylesheet" href="{{ asset('assets/sifora/landing.css') }}">
<link rel="stylesheet" href="{{ asset('assets/sifora/public.css') }}">
<link rel="stylesheet" href="{{ asset('assets/sifora/guest.css') }}">
@endpush

@section('content')
@php($revisionBooking = $revisionBooking ?? null)
<a href="#main-content" class="sf-skip-link">Lewati ke konten utama</a>
<div class="sf-public-shell">
    @include('public.partials.header', ['active' => 'fasilitas'])
    <main id="main-content" class="sf-guest-main">
        <div class="sf-guest-heading"><span class="sf-section-label">Peminjaman eksternal tanpa akun</span><h1>{{ $revisionBooking ? 'Perbaiki pengajuan' : 'Ajukan peminjaman fasilitas' }}</h1><p>Isi identitas, kegiatan, dan jadwal. Setelah dikirim, sistem langsung membuat PDF Form Permohonan dari data Anda. Anda belum perlu membayar saat mengirim permohonan.</p></div>
        @if($facilities->isEmpty())<div class="sf-guest-alert" role="alert">Graha belum tersedia untuk pengajuan eksternal. Hubungi admin BAU.</div>@endif
        <form id="guest-booking-form" method="POST" action="{{ $revisionBooking ? route('guest.revision.update', $revisionToken) : route('guest.booking.store') }}" class="sf-guest-card" data-availability-url="{{ route('guest.booking.availability') }}">
            @csrf
            <input type="hidden" name="submission_key" value="{{ $submissionKey }}">
            @if($errors->any())<div class="sf-guest-alert" role="alert"><strong>Periksa kembali formulir.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
            <ol class="sf-guest-progress" aria-label="Tahapan formulir">
                @foreach(['Identitas', 'Kegiatan', 'Jadwal', 'Konfirmasi'] as $index => $label)
                    <li data-progress="{{ $index + 1 }}"><span>{{ $index + 1 }}</span>{{ $label }}</li>
                @endforeach
            </ol>
            <p class="sf-guest-step-count" aria-live="polite">Langkah 1 dari 4</p>

            <section data-step="1" class="sf-guest-step">
                <h2>Identitas pemohon</h2><p>Gunakan data PIC yang dapat dihubungi oleh admin BAU.</p>
                <div class="sf-guest-fields">
                    <label>Nama lengkap / PIC <input name="name" value="{{ old('name', $revisionBooking?->guestApplicant?->name) }}" required maxlength="150" autocomplete="name"></label>
                    <label>Email <input type="email" name="email" value="{{ old('email', $revisionBooking?->guestApplicant?->email) }}" required autocomplete="email"></label>
                    <label>Nomor telepon / WhatsApp <input type="tel" name="phone" value="{{ old('phone', $revisionBooking?->guestApplicant?->phone) }}" required maxlength="30" autocomplete="tel"></label>
                    <label>Nama instansi <input name="institution_name" value="{{ old('institution_name', $revisionBooking?->guestApplicant?->institution_name) }}" required maxlength="255"></label>
                    <label>Jenis identitas <select name="identity_type" required><option value="">Pilih jenis</option>@foreach(['ktp'=>'KTP','passport'=>'Paspor','sim'=>'SIM','lainnya'=>'Lainnya'] as $value=>$label)<option value="{{ $value }}" @selected(old('identity_type', $revisionBooking?->guestApplicant?->identity_type)===$value)>{{ $label }}</option>@endforeach</select></label>
                    <label>Nomor identitas <input name="identity_number" value="{{ old('identity_number', $revisionBooking?->guestApplicant?->identity_number) }}" required maxlength="80"></label>
                    <label class="sf-guest-wide">Alamat instansi (opsional) <textarea name="address" rows="2" maxlength="1000">{{ old('address', $revisionBooking?->guestApplicant?->address) }}</textarea></label>
                </div>
            </section>

            <section data-step="2" class="sf-guest-step" hidden>
                <h2>Informasi kegiatan</h2><p>Peminjaman eksternal melalui formulir ini hanya untuk Graha.</p>
                <div class="sf-guest-fields">
                    <label class="sf-guest-wide">Fasilitas <select name="facility_id" required><option value="">Pilih fasilitas</option>@foreach($facilities as $facility)<option value="{{ $facility->id }}" @selected(old('facility_id', $revisionBooking?->facility_id ?? request('fasilitas'))===$facility->id || request('fasilitas')===$facility->code)>{{ $facility->name }} · {{ $facility->priceLabel() }}</option>@endforeach</select></label>
                    <label class="sf-guest-wide">Nama kegiatan <input name="event_name" value="{{ old('event_name', $revisionBooking?->event_name) }}" required maxlength="255"></label>
                    <label class="sf-guest-wide">Tujuan penggunaan <textarea name="purpose" rows="2" required maxlength="1000">{{ old('purpose', $revisionBooking?->purpose) }}</textarea></label>
                    <label>Jumlah peserta <input type="number" name="participant_count" value="{{ old('participant_count', $revisionBooking?->participant_count) }}" min="1" required></label>
                    <label class="sf-guest-wide">Deskripsi kegiatan (opsional) <textarea name="event_description" rows="3" maxlength="2000">{{ old('event_description', $revisionBooking?->event_description) }}</textarea></label>
                </div>
            </section>

            <section data-step="3" class="sf-guest-step" hidden>
                <h2>Jadwal penggunaan</h2><p>Pengajuan eksternal harus dilakukan minimal H-7 sebelum tanggal mulai kegiatan. Pilih satu atau beberapa hari berturut-turut; jam yang sama berlaku pada setiap hari.</p>
                <div class="sf-guest-fields">
                    <label>Tanggal mulai <input type="date" name="booking_date" value="{{ old('booking_date', $revisionBooking?->start_at?->format('Y-m-d') ?? request('tanggal')) }}" min="{{ \App\Support\GuestBookingWindows::minimumBookingDate() }}" required></label>
                    <label>Tanggal selesai <input type="date" name="end_date" value="{{ old('end_date', $revisionBooking?->end_at?->format('Y-m-d') ?? old('booking_date', request('tanggal'))) }}" min="{{ \App\Support\GuestBookingWindows::minimumBookingDate() }}" required></label>
                    <label>Jam mulai <input type="time" name="start_time" value="{{ old('start_time', $revisionBooking?->start_at?->format('H:i') ?? request('mulai')) }}" required></label>
                    <label>Jam selesai <input type="time" name="end_time" value="{{ old('end_time', $revisionBooking?->end_at?->format('H:i') ?? request('selesai')) }}" required></label>
                </div>
                <p id="guest-availability" class="sf-guest-availability" role="status" aria-live="polite">Pilih fasilitas dan jadwal untuk memeriksa ketersediaan.</p>
            </section>

            <section data-step="4" class="sf-guest-step" hidden>
                <h2>Periksa dan kirim</h2><p>Pastikan data berikut benar. Saat Anda menekan Kirim Pengajuan, sistem membuat PDF Form Permohonan secara otomatis; Anda tidak perlu mengunggah PDF.</p>
                <dl id="guest-review" class="sf-guest-review"></dl>
                <label class="sf-guest-agreement"><input type="checkbox" name="terms_accepted" value="1" required> Saya menyatakan data yang saya isi benar dan menyetujui ketentuan penggunaan fasilitas.</label>
            </section>

            <div class="sf-guest-controls"><button type="button" id="guest-back" class="sf-button sf-button-light" hidden>Kembali</button><button type="button" id="guest-next" class="sf-button sf-button-primary">Lanjut</button><button type="submit" id="guest-submit" class="sf-button sf-button-primary" hidden>{{ $revisionBooking ? 'Kirim Revisi' : 'Kirim Pengajuan' }}</button></div>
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
        for (const input of steps[current - 1].querySelectorAll('input,select,textarea')) {
            if (!input.checkValidity()) { input.reportValidity(); return false; }
        }
        return true;
    };
    const review = () => {
        const values = [
            ['Pemohon', field('name').value], ['Instansi', field('institution_name').value],
            ['Email', field('email').value], ['Telepon', field('phone').value],
            ['Jenis identitas', field('identity_type').selectedOptions[0]?.textContent || ''], ['Nomor identitas', field('identity_number').value],
            ['Kegiatan', field('event_name').value], ['Deskripsi', field('event_description').value || '-'], ['Fasilitas', field('facility_id').selectedOptions[0]?.textContent || ''],
            ['Jadwal', `${field('booking_date').value}–${field('end_date').value} ${field('start_time').value}–${field('end_time').value}`],
            ['Peserta', field('participant_count').value],
            ['Tujuan', field('purpose').value],
        ];
        const list = document.getElementById('guest-review'); list.replaceChildren();
        values.forEach(([label, value]) => { const row = document.createElement('div'); const dt = document.createElement('dt'); const dd = document.createElement('dd'); dt.textContent = label; dd.textContent = value; row.append(dt, dd); list.append(row); });
    };
    const checkAvailability = async () => {
        const names = ['facility_id','booking_date','end_date','start_time','end_time'];
        if (names.some(name => !field(name).value)) { availability.textContent = 'Lengkapi fasilitas dan jadwal terlebih dahulu.'; allowed = false; return; }
        const query = new URLSearchParams(names.map(name => [name, field(name).value]));
        availability.textContent = 'Memeriksa jadwal...'; allowed = false;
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
    ['facility_id','booking_date','end_date','start_time','end_time'].forEach(name => field(name).addEventListener('change', () => { allowed = false; if (current === 3) checkAvailability(); }));
    form.addEventListener('submit', event => { if (current !== 4 || !valid()) { event.preventDefault(); return; } submit.disabled = true; submit.textContent = 'Membuat PDF dan mengirim...'; });
    show(1);
})();
</script>
@endpush
