@extends('layouts.sifora')
@section('title', 'Formulir '.$task->task_code.' - SIFORA')
@section('bodyClass', 'sf-public-page antialiased')
@push('head')
<meta name="robots" content="noindex,nofollow">
<meta name="referrer" content="no-referrer">
<link rel="stylesheet" href="{{ asset('assets/sifora/landing.css') }}">
<link rel="stylesheet" href="{{ asset('assets/sifora/public.css') }}">
<link rel="stylesheet" href="{{ asset('assets/sifora/guest.css') }}">
@endpush
@section('content')
<div class="sf-public-shell">
    @include('public.partials.header', ['active' => 'maintenance'])
    <main class="sf-guest-main">
        <div class="sf-guest-heading">
            <span class="sf-section-label">Formulir Maintenance Tanpa Login</span>
            <h1>{{ $task->task_code }}</h1>
            <p>{{ $task->facility?->name }} · Status tugas: <strong>{{ strtoupper($task->status) }}</strong></p>
        </div>

        @if (session('maintenance_submitted'))
            <div class="sf-guest-alert is-success" role="status">
                <strong>{{ session('maintenance_submitted') }}</strong>
                <p>Status fasilitas tetap menunggu verifikasi akhir dari Admin BAU.</p>
            </div>
        @endif

        @if ($errors->any())
            <div class="sf-guest-alert" role="alert">
                <strong>Periksa kembali input Anda</strong>
                <ul style="margin: 0.35rem 0 0 1rem;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- A. Informasi Tugas (Otomatis & Read-Only) --}}
        <div class="sf-guest-card" style="margin-bottom:1.25rem;">
            <h2 style="margin-top:0;">A. Informasi Tugas (Terverifikasi)</h2>
            <dl class="sf-guest-review">
                <div><dt>Kode Tugas</dt><dd>{{ $task->task_code }}</dd></div>
                <div><dt>Fasilitas</dt><dd>{{ $task->facility?->name }}</dd></div>
                <div><dt>Tanggal Maintenance</dt><dd>{{ $task->scheduled_start_at?->format('d M Y') }}</dd></div>
                <div><dt>Jam Maintenance</dt><dd>{{ $task->scheduled_start_at?->format('H:i') }} – {{ $task->scheduled_end_at?->format('H:i') }} WIB</dd></div>
                <div><dt>Petugas Terverifikasi</dt><dd>{{ $assignment->staff?->name }} ({{ $assignment->staff?->staff_code }})</dd></div>
                <div><dt>Peran Shift</dt><dd>{{ $assignment->slot_start_at?->format('H:i') }} – {{ $assignment->slot_end_at?->format('H:i') }} WIB</dd></div>
            </dl>
        </div>

        @if ($canSubmit)
            <div class="sf-guest-card">
                <form method="POST" action="{{ route('maintenance.public.submit', ['token' => $token]) }}" enctype="multipart/form-data" style="display:grid; gap:1.5rem;">
                    @csrf

                    {{-- B. Checklist Pemeriksaan --}}
                    <section>
                        <h2 style="margin-top:0;">B. Checklist Pemeriksaan</h2>
                        <div style="display:grid; gap:0.85rem;">
                            @foreach ($checklistItems as $item)
                                @php($itemKey = $item['key'] ?? 'item_'.$loop->index)
                                <div style="padding:0.9rem; border:1px solid #e2e8f0; border-radius:12px; background:#f8fafc;">
                                    <div style="font-weight:700; margin-bottom:0.45rem;">{{ $item['label'] ?? $itemKey }}</div>
                                    <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap:0.65rem;">
                                        <div>
                                            <label for="chk_status_{{ $itemKey }}" style="display:block; font-size:0.85rem; margin-bottom:0.25rem;">Kondisi *</label>
                                            <select id="chk_status_{{ $itemKey }}" name="checklist[{{ $itemKey }}][status]" required style="width:100%; min-height:42px; padding:0.45rem 0.65rem; border:1px solid #cbd5e1; border-radius:8px; background:#fff;">
                                                @foreach ($checklistStatuses as $val => $text)
                                                    <option value="{{ $val }}" @selected(old("checklist.{$itemKey}.status", 'baik') === $val)>{{ $text }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <label for="chk_note_{{ $itemKey }}" style="display:block; font-size:0.85rem; margin-bottom:0.25rem;">Catatan Singkat</label>
                                            <input id="chk_note_{{ $itemKey }}" name="checklist[{{ $itemKey }}][note]" type="text" value="{{ old("checklist.{$itemKey}.note") }}" placeholder="Opsional" style="width:100%; min-height:42px; padding:0.45rem 0.65rem; border:1px solid #cbd5e1; border-radius:8px; background:#fff;">
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </section>

                    {{-- C. Pelaporan Kerusakan --}}
                    <section>
                        <h2>C. Pelaporan Kerusakan / Temuan (Jika Ada)</h2>
                        <div style="display:grid; gap:0.85rem; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));">
                            <div>
                                <label for="damage_type" style="display:block; font-weight:600; margin-bottom:0.3rem;">Jenis Kerusakan</label>
                                <input id="damage_type" name="damage_type" type="text" value="{{ old('damage_type') }}" placeholder="Mis. Kebocoran, Listrik, Matras" style="width:100%; min-height:42px; padding:0.5rem 0.75rem; border:1px solid #cbd5e1; border-radius:8px;">
                            </div>
                            <div>
                                <label for="damage_location" style="display:block; font-weight:600; margin-bottom:0.3rem;">Lokasi Kerusakan</label>
                                <input id="damage_location" name="damage_location" type="text" value="{{ old('damage_location') }}" placeholder="Mis. Sisi Timur Panggung" style="width:100%; min-height:42px; padding:0.5rem 0.75rem; border:1px solid #cbd5e1; border-radius:8px;">
                            </div>
                            <div>
                                <label for="severity" style="display:block; font-weight:600; margin-bottom:0.3rem;">Tingkat Keparahan</label>
                                <select id="severity" name="severity" style="width:100%; min-height:42px; padding:0.5rem 0.75rem; border:1px solid #cbd5e1; border-radius:8px;">
                                    @foreach ($severityLevels as $val => $text)
                                        <option value="{{ $val }}" @selected(old('severity', 'low') === $val)>{{ $text }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div style="display:grid; gap:0.85rem; margin-top:0.85rem;">
                            <div>
                                <label for="damage_description" style="display:block; font-weight:600; margin-bottom:0.3rem;">Deskripsi Kerusakan / Temuan</label>
                                <textarea id="damage_description" name="damage_description" rows="3" placeholder="Jelaskan kondisi detail apabila ditemukan kerusakan (wajib jika perlu perbaikan/tidak aman)." style="width:100%; padding:0.65rem 0.75rem; border:1px solid #cbd5e1; border-radius:8px;">{{ old('damage_description') }}</textarea>
                            </div>
                            <div>
                                <label for="actions_taken" style="display:block; font-weight:600; margin-bottom:0.3rem;">Tindakan yang Telah Dilakukan</label>
                                <textarea id="actions_taken" name="actions_taken" rows="2" placeholder="Pembersihan, pengamanan awal, atau penggantian ringan yang sudah dikerjakan." style="width:100%; padding:0.65rem 0.75rem; border:1px solid #cbd5e1; border-radius:8px;">{{ old('actions_taken') }}</textarea>
                            </div>
                            <div>
                                <label for="follow_up_recommendation" style="display:block; font-weight:600; margin-bottom:0.3rem;">Rekomendasi Tindak Lanjut</label>
                                <textarea id="follow_up_recommendation" name="follow_up_recommendation" rows="2" placeholder="Saran pengadaan suku cadang, teknisi spesialis, atau blokir perbaikan." style="width:100%; padding:0.65rem 0.75rem; border:1px solid #cbd5e1; border-radius:8px;">{{ old('follow_up_recommendation') }}</textarea>
                            </div>
                            <label style="display:flex; align-items:center; gap:0.5rem; font-weight:600;">
                                <input type="checkbox" name="is_safety_risk" value="1" @checked(old('is_safety_risk'))>
                                Mengandung risiko keselamatan pengguna (fasilitas perlu pemeriksaan kelayakan teknis)
                            </label>
                            <div>
                                <label for="photos" style="display:block; font-weight:600; margin-bottom:0.3rem;">Foto Dokumentasi (Maks. {{ config('maintenance.photo_max_files', 6) }} file JPG/PNG/WEBP)</label>
                                <input id="photos" name="photos[]" type="file" multiple accept="image/jpeg,image/png,image/webp" style="width:100%;">
                            </div>
                        </div>
                    </section>

                    {{-- D. Hasil Pemeriksaan --}}
                    <section>
                        <h2>D. Hasil Pemeriksaan</h2>
                        <div style="display:grid; gap:0.6rem;">
                            @foreach ($inspectionResults as $val => $text)
                                <label style="display:flex; align-items:center; gap:0.6rem; padding:0.75rem; border:1px solid #cbd5e1; border-radius:10px; cursor:pointer;">
                                    <input type="radio" name="inspection_result" value="{{ $val }}" required @checked(old('inspection_result', 'no_issue') === $val)>
                                    <span style="font-weight:600;">{{ $text }}</span>
                                </label>
                            @endforeach
                        </div>
                        <div style="margin-top:0.85rem;">
                            <label for="summary_note" style="display:block; font-weight:600; margin-bottom:0.3rem;">Ringkasan Pemeriksaan</label>
                            <textarea id="summary_note" name="summary_note" rows="2" placeholder="Catatan umum untuk Admin BAU..." style="width:100%; padding:0.65rem 0.75rem; border:1px solid #cbd5e1; border-radius:8px;">{{ old('summary_note') }}</textarea>
                        </div>
                    </section>

                    <div>
                        <button type="submit" class="sf-button sf-button-primary" style="min-height:46px; width:100%;">Kirim Laporan ke Admin BAU</button>
                        <p style="font-size:0.82rem; color:#475569; margin-top:0.5rem;">Pengiriman laporan ini meneruskan hasil pemeriksaan ke antrean verifikasi Admin BAU. Status kesiapan final fasilitas hanya ditentukan oleh Admin BAU.</p>
                    </div>
                </form>
            </div>
        @else
            <div class="sf-guest-card">
                <h2>Status Pelaporan</h2>
                <p>Tugas <strong>{{ $task->task_code }}</strong> saat ini berstatus <strong>{{ $task->status }}</strong> dan tidak menerima pengisian formulir baru.</p>
                @if ($latest = $task->reports->first())
                    <p>Laporan terakhir dikirim pada {{ $latest->submitted_at?->format('d M Y H:i') }} WIB dengan hasil: <strong>{{ $inspectionResults[$latest->inspection_result] ?? $latest->inspection_result }}</strong> (Review BAU: <strong>{{ $latest->review_status }}</strong>).</p>
                @endif
            </div>
        @endif
    </main>
    @include('public.partials.footer')
</div>
@endsection

