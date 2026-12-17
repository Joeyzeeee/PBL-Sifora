@extends('layouts.dashboard')
@section('title', 'Kewenangan Organisasi - SIFORA')
@section('breadcrumb', 'Periode, Jabatan dan Mandat')
@section('content')
@php($positionLabels = ['chair' => 'Ketua Umum', 'vice_chair' => 'Wakil Ketua Umum', 'advisor' => 'Dosen Pembina', 'bem_president' => 'Presiden BEM', 'bem_vice_president' => 'Wakil Presiden BEM', 'wadir_iii' => 'Wadir III', 'wadir_ii' => 'Wadir II'])
@php($positionStatusLabels = ['active' => 'Aktif dan berwenang', 'membership_inactive' => 'Keanggotaan tidak aktif — kewenangan tidak tersedia', 'account_inactive' => 'Akun tidak aktif', 'expired' => 'Kedaluwarsa', 'revoked' => 'Dicabut', 'not_yet_effective' => 'Belum berlaku', 'authority_unavailable' => 'Kewenangan tidak tersedia'])
<div class="w-full max-w-6xl mx-auto space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="min-w-0">
            <a href="{{ route('admin.organizations.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-secondary hover:underline">
                <span class="material-symbols-outlined text-[18px]">arrow_back</span>
                <span>Kembali ke organisasi</span>
            </a>
            <h1 class="mt-2 text-2xl font-bold text-on-surface">Kewenangan Organisasi</h1>
            <p class="mt-1 text-sm text-on-surface-variant">Penugasan dan mandat berlaku hanya pada rentang tanggal yang dicatat. Setiap pencabutan memiliki riwayat audit.</p>
        </div>
    </div>

    <nav class="flex gap-1 overflow-x-auto rounded-2xl border border-outline-variant/40 bg-surface-container-lowest p-1.5 shadow-sm" aria-label="Bagian kewenangan organisasi">
        @foreach(['summary' => ['Ringkasan', 'dashboard'], 'terms' => ['Periode Kepengurusan', 'calendar_month'], 'positions' => ['Penugasan Jabatan', 'badge'], 'mandates' => ['Mandat Mahasiswa', 'verified_user']] as $tab => [$label, $icon])
            <a href="{{ route('admin.organizations.authorities.index', array_filter(['tab' => $tab, 'organization_id' => $selectedOrganization?->id])) }}"
               class="inline-flex min-w-max items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-secondary {{ $activeTab === $tab ? 'bg-secondary text-on-secondary shadow-sm' : 'text-on-surface-variant hover:bg-surface-container' }}"
               @if($activeTab === $tab) aria-current="page" @endif>
                <span class="material-symbols-outlined text-lg" aria-hidden="true">{{ $icon }}</span>{{ $label }}
            </a>
        @endforeach
    </nav>

    @if($errors->any())
        <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-900">
            <p class="font-semibold">Periksa kembali data yang dikirim:</p>
            <ul class="mt-1 list-disc pl-5 space-y-0.5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    @unless($ready)
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900">
            Skema kewenangan belum tersedia. Jalankan migration melalui prosedur deployment setelah ditinjau tim.
        </div>
    @else
        @if($activeTab === 'summary')
            <section class="rounded-2xl border border-outline-variant/60 bg-surface-container-lowest p-5 sm:p-6 shadow-sm space-y-5">
                <div><h2 class="text-base font-bold text-on-surface">Kesiapan kewenangan</h2><p class="mt-1 text-sm text-on-surface-variant">Penugasan menentukan siapa yang boleh menyetujui. Mandat terverifikasi hanya mengizinkan mahasiswa mengirim pengajuan.</p></div>
                <form method="get" action="{{ route('admin.organizations.authorities.index') }}" class="flex flex-wrap items-end gap-3">
                    <input type="hidden" name="tab" value="summary">
                    <label class="min-w-56 flex-1 text-sm font-semibold text-on-surface">Organisasi
                        <select name="organization_id" class="mt-1.5 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal" required>
                            <option value="">Pilih organisasi</option>
                            @foreach($organizations as $org)<option value="{{ $org->id }}" @selected($selectedOrganization?->id === $org->id)>{{ $org->name }}</option>@endforeach
                        </select>
                    </label>
                    <button class="h-11 rounded-xl bg-secondary px-5 text-sm font-semibold text-on-secondary">Tampilkan</button>
                </form>
                @if($selectedOrganization)
                    @php($currentTerm = $terms->first(fn ($term) => $term->organization_id === $selectedOrganization->id && $term->is_active && $term->starts_on->toDateString() <= now()->toDateString() && $term->ends_on->toDateString() >= now()->toDateString()))
                    <div class="rounded-xl bg-surface-container-low p-4 text-sm"><strong>Periode aktif:</strong> {{ $currentTerm?->label ?? 'Belum ada periode aktif' }}
                        <a class="ml-2 font-semibold text-secondary hover:underline" href="{{ route('admin.organizations.authorities.index', ['tab' => 'terms', 'organization_id' => $selectedOrganization->id]) }}">Kelola periode</a>
                    </div>
                    <div class="grid gap-3 md:grid-cols-2">
                        @foreach($readiness as $item => $available)
                            @php($targetTab = str_contains($item, 'Mandat') ? 'mandates' : 'positions')
                            <div class="rounded-xl border p-3 text-sm {{ $available ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-amber-200 bg-amber-50 text-amber-900' }}">
                                <strong>{{ $available ? 'Siap' : 'Belum siap' }} — {{ $item }}</strong>
                                @unless($available)<p class="mt-1 text-xs">Belum ditemukan penugasan/mandat aktif dan sesuai cakupan. Periksa masa berlaku serta pencabutannya.</p>@endunless
                                <a class="mt-1 block text-xs font-semibold underline" href="{{ route('admin.organizations.authorities.index', ['tab' => $targetTab, 'organization_id' => $selectedOrganization->id]) }}">Lihat {{ $targetTab === 'mandates' ? 'mandat' : 'penugasan' }}</a>
                            </div>
                        @endforeach
                    </div>
                    <div class="rounded-xl border border-outline-variant/40 p-4 text-sm">
                        <h3 class="font-bold">Penugasan aktif</h3>
                        <ul class="mt-2 space-y-1">@forelse($activePositions->filter(fn ($item) => $item->organization_id === $selectedOrganization->id || $item->organization_id === null) as $item)
                            <li>{{ $positionLabels[$item->position] ?? $item->position }} · {{ $item->organization_id ? $selectedOrganization->name : 'Kampus' }} · {{ $item->user?->name }}</li>
                        @empty<li class="text-on-surface-variant">Belum ada penugasan aktif untuk organisasi ini atau kampus.</li>@endforelse</ul>
                    </div>
                @else
                    <p class="text-sm text-on-surface-variant">Pilih organisasi untuk melihat periode, mandat, dan kesiapan persetujuan. Penugasan kampus ditampilkan terpisah dari penugasan organisasi.</p>
                @endif
            </section>
        @endif
        @if($activeTab === 'terms' || $activeTab === 'positions')
        <div class="grid grid-cols-1 gap-5">
            @if($activeTab === 'terms')
            <section class="rounded-2xl border border-outline-variant/60 bg-surface-container-lowest p-5 sm:p-6 shadow-sm flex flex-col justify-between gap-5">
                <div>
                    <h2 class="mb-4 text-base font-bold text-on-surface">Periode kepengurusan</h2>
                    <form method="post" action="{{ route('admin.organizations.authorities.terms.store') }}" data-authority-form="terms" class="grid grid-cols-1 gap-4">
                        @csrf
                        <input type="hidden" name="authority_tab" value="terms">
                        <label class="block text-sm font-semibold text-on-surface">
                            Organisasi
                            <select name="organization_id" required class="mt-1.5 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
                                <option value="">Pilih</option>
                                @foreach($organizations as $org)
                                    <option value="{{ $org->id }}" @selected(old('organization_id', $selectedOrganization?->id) === $org->id)>{{ $org->name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="block text-sm font-semibold text-on-surface">
                            Nama periode
                            <input name="label" required maxlength="100" value="{{ old('label') }}" placeholder="Contoh: Kepengurusan 2026/2027" class="mt-1.5 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
                        </label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <label class="block text-sm font-semibold text-on-surface">
                                Mulai
                                <input type="date" name="starts_on" required value="{{ old('starts_on') }}" class="mt-1.5 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
                            </label>
                            <label class="block text-sm font-semibold text-on-surface">
                                Selesai
                                <input type="date" name="ends_on" required value="{{ old('ends_on') }}" class="mt-1.5 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
                            </label>
                        </div>
                        <button type="submit" class="inline-flex h-11 items-center justify-center rounded-xl bg-secondary px-5 text-sm font-semibold text-on-secondary hover:opacity-90 transition-opacity shadow-sm">
                            Catat periode
                        </button>
                    </form>
                </div>

                <div class="divide-y divide-outline-variant/30 border-t border-outline-variant/40 pt-3 text-sm">
                    @forelse($terms->filter(fn ($term) => ! $selectedOrganization || $term->organization_id === $selectedOrganization->id) as $term)
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 py-2.5">
                            <div class="min-w-0 break-words">
                                <span class="font-semibold text-on-surface">{{ $term->organization?->name }}</span>
                                <span class="text-on-surface-variant"> · {{ $term->label }} · {{ $term->starts_on->format('d/m/Y') }}–{{ $term->ends_on->format('d/m/Y') }}</span>
                                <span class="ml-1 inline-block rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $term->is_active && $term->ends_on->toDateString() >= now()->toDateString() ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">{{ ! $term->is_active ? 'Ditutup' : ($term->ends_on->toDateString() < now()->toDateString() ? 'Kedaluwarsa' : ($term->starts_on->toDateString() > now()->toDateString() ? 'Akan datang' : 'Aktif')) }}</span>
                            </div>
                            @if($term->is_active)
                                <form
                                    method="post"
                                    action="{{ route('admin.organizations.authorities.terms.close', $term) }}"
                                    data-confirm="Tutup periode {{ $term->label }} ({{ $term->organization?->name }})? Jabatan dan mandat yang terikat tidak lagi berlaku."
                                    data-confirm-title="Tutup Periode"
                                    data-confirm-variant="danger"
                                    data-confirm-ok="Ya, Tutup Periode"
                                    class="shrink-0"
                                >
                                    @csrf
                                    <button type="submit" class="inline-flex h-8 items-center justify-center rounded-lg border border-rose-200 bg-rose-50 px-3 text-xs font-semibold text-rose-700 hover:bg-rose-100 transition-colors">
                                        Tutup
                                    </button>
                                </form>
                            @endif
                        </div>
                    @empty
                        <p class="py-2 text-xs text-on-surface-variant">Belum ada periode tercatat.</p>
                    @endforelse
                </div>
            </section>
            @endif

            @if($activeTab === 'positions')
            <section class="rounded-2xl border border-outline-variant/60 bg-surface-container-lowest p-5 sm:p-6 shadow-sm flex flex-col justify-between gap-5">
                <div>
                    <h2 class="mb-4 text-base font-bold text-on-surface">Penugasan jabatan</h2>
                    <form method="post" action="{{ route('admin.organizations.authorities.positions.store') }}" data-authority-form="positions" class="grid grid-cols-1 gap-4">
                        @csrf
                        <input type="hidden" name="authority_tab" value="positions">
                        <p class="text-xs text-on-surface-variant">Jabatan organisasi memerlukan anggota aktif dan organisasi yang sesuai. Jabatan kampus tidak terikat organisasi. Penugasan aktif menentukan kewenangan persetujuan.</p>
                        <p class="text-xs text-on-surface-variant">Jika keanggotaan diaktifkan kembali, kewenangan dapat kembali berlaku selama penugasan masih sah. Periksa penugasan sebelum mengaktifkan keanggotaan.</p>
                        <label class="block text-sm font-semibold text-on-surface">
                            Jabatan
                            <select name="position" id="authority-position" required class="mt-1.5 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
                                <option value="">Pilih</option>
                                @foreach($positionLabels as $value => $label)
                                    <option value="{{ $value }}" @selected(old('position') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="block text-sm font-semibold text-on-surface">
                            Organisasi (wajib untuk Ketua/Wakil/Dosen; kosong untuk jabatan kampus)
                            <select name="organization_id" id="authority-position-organization" class="mt-1.5 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
                                <option value="">Jabatan kampus</option>
                                @foreach($organizations as $org)
                                    <option value="{{ $org->id }}" @selected(old('organization_id', $selectedOrganization?->id) === $org->id)>{{ $org->name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="block text-sm font-semibold text-on-surface">
                            Periode organisasi (opsional)
                            <select name="organization_term_id" id="authority-position-term" class="mt-1.5 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
                                <option value="">Tanpa periode terhubung</option>
                                @foreach($terms as $term)
                                    <option value="{{ $term->id }}" @selected(old('organization_term_id') === $term->id)>{{ $term->organization?->name }} · {{ $term->label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="block text-sm font-semibold text-on-surface">
                            Pengguna
                            <select name="user_id" required class="mt-1.5 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
                                <option value="">Pilih akun sesuai jabatan</option>
                                @foreach($students as $person)
                                    <option value="{{ $person->id }}" @selected(old('user_id') === $person->id)>Mahasiswa · {{ $person->name }} ({{ $person->login_id }})</option>
                                @endforeach
                                @foreach($advisors as $person)
                                    <option value="{{ $person->id }}" @selected(old('user_id') === $person->id)>Dosen · {{ $person->name }}</option>
                                @endforeach
                                @foreach($leaders as $person)
                                    <option value="{{ $person->id }}" @selected(old('user_id') === $person->id)>Pimpinan · {{ $person->name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <label class="block text-sm font-semibold text-on-surface">
                                Mulai
                                <input type="date" name="starts_on" required value="{{ old('starts_on') }}" class="mt-1.5 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
                            </label>
                            <label class="block text-sm font-semibold text-on-surface">
                                Selesai
                                <input type="date" name="ends_on" required value="{{ old('ends_on') }}" class="mt-1.5 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
                            </label>
                        </div>
                        <button type="submit" class="inline-flex h-11 items-center justify-center rounded-xl bg-secondary px-5 text-sm font-semibold text-on-secondary hover:opacity-90 transition-opacity shadow-sm">
                            Catat jabatan
                        </button>
                    </form>
                </div>

                <div class="divide-y divide-outline-variant/30 border-t border-outline-variant/40 pt-3 text-sm">
                    @forelse($positions->filter(fn ($position) => ! $selectedOrganization || $position->organization_id === $selectedOrganization->id || $position->organization_id === null) as $position)
                        @php($status = $positionStatuses[$position->id] ?? 'authority_unavailable')
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 py-2.5">
                            <div class="min-w-0 break-words">
                                <span class="font-semibold text-on-surface">{{ $position->user?->name }}</span>
                                <span class="text-on-surface-variant"> · {{ $positionLabels[$position->position] ?? $position->position }} · {{ $position->organization?->name ?? 'Kampus' }} · sampai {{ $position->ends_on->format('d/m/Y') }}</span>
                                <span class="block text-xs {{ $status === 'active' ? 'text-emerald-700' : 'text-amber-800' }}">{{ $positionStatusLabels[$status] }}</span>
                                @if($status === 'membership_inactive')<span class="block text-xs text-on-surface-variant">Penugasan tetap tercatat, tetapi keputusan dan notifikasi persetujuan tidak tersedia selama keanggotaan tidak aktif.</span>@endif
                            </div>
                            @unless($position->revoked_at)
                                <form
                                    method="post"
                                    action="{{ route('admin.organizations.authorities.positions.revoke', $position) }}"
                                    data-confirm="Cabut penugasan jabatan {{ $positionLabels[$position->position] ?? $position->position }} milik {{ $position->user?->name ?? 'pengguna ini' }}?"
                                    data-confirm-title="Cabut Penugasan Jabatan"
                                    data-confirm-variant="danger"
                                    data-confirm-ok="Ya, Cabut Jabatan"
                                    class="shrink-0"
                                >
                                    @csrf
                                    <button type="submit" class="inline-flex h-8 items-center justify-center rounded-lg border border-rose-200 bg-rose-50 px-3 text-xs font-semibold text-rose-700 hover:bg-rose-100 transition-colors">
                                        Cabut
                                    </button>
                                </form>
                            @endunless
                        </div>
                    @empty
                        <p class="py-2 text-xs text-on-surface-variant">Belum ada penugasan jabatan tercatat.</p>
                    @endforelse
                </div>
            </section>
            @endif
        </div>
        @endif

        @if($activeTab === 'mandates')
        <section class="rounded-2xl border border-outline-variant/60 bg-surface-container-lowest p-5 sm:p-6 shadow-sm space-y-5">
            <div>
                <h2 class="text-base font-bold text-on-surface">Mandat mahasiswa</h2>
                <p class="mt-1 text-sm text-on-surface-variant">Mandat khusus kegiatan memerlukan draf pengajuan organisasi milik mahasiswa yang sama. Verifikasi dicatat atas nama admin yang sedang login.</p>
            </div>

            <form method="post" action="{{ route('admin.organizations.authorities.mandates.store') }}" data-authority-form="mandates" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @csrf
                <input type="hidden" name="authority_tab" value="mandates">
                <p class="md:col-span-2 text-xs text-on-surface-variant">Mandat memberi hak mengirim pengajuan, bukan hak menyetujui. Penerima harus anggota mahasiswa aktif pada organisasi yang dipilih.</p>
                <label class="block text-sm font-semibold text-on-surface">
                    Organisasi
                    <select name="organization_id" required class="mt-1.5 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
                        <option value="">Pilih</option>
                        @foreach($organizations as $org)
                            <option value="{{ $org->id }}" @selected(old('organization_id', $selectedOrganization?->id) === $org->id)>{{ $org->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block text-sm font-semibold text-on-surface">
                    Mahasiswa penerima
                    <select name="recipient_id" required class="mt-1.5 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
                        <option value="">Pilih</option>
                        @foreach($students as $person)
                            <option value="{{ $person->id }}" @selected(old('recipient_id') === $person->id)>{{ $person->name }} · NIM {{ $person->login_id }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block text-sm font-semibold text-on-surface">
                    Jenis
                    <select name="kind" required id="mandate-kind" class="mt-1.5 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
                        <option value="period" @selected(old('kind', 'period') === 'period')>Periode</option>
                        <option value="event" @selected(old('kind') === 'event')>Kegiatan khusus</option>
                    </select>
                </label>
                <label class="block text-sm font-semibold text-on-surface {{ old('kind', 'period') === 'event' ? '' : 'hidden' }}" id="mandate-draft-field">
                    Draf pengajuan (wajib untuk kegiatan khusus)
                    <select name="booking_id" id="mandate-draft" @if(old('kind', 'period') === 'event') required @else disabled @endif class="mt-1.5 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
                        <option value="">Tidak ada - mandat periode</option>
                        @foreach($drafts as $draft)
                            <option value="{{ $draft->id }}" @selected(old('booking_id') === $draft->id)>{{ $draft->booking_code }} · {{ $draft->user?->name }} · {{ $draft->organization?->name }} · {{ $draft->event_name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block text-sm font-semibold text-on-surface">
                    Periode organisasi (opsional)
                    <select name="organization_term_id" class="mt-1.5 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
                        <option value="">Pilih jika berlaku</option>
                        @foreach($terms as $term)
                            <option value="{{ $term->id }}" @selected(old('organization_term_id') === $term->id)>{{ $term->organization?->name }} · {{ $term->label }}</option>
                        @endforeach
                    </select>
                </label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <label class="block text-sm font-semibold text-on-surface">
                        Mulai
                        <input type="date" name="starts_on" required value="{{ old('starts_on') }}" class="mt-1.5 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
                    </label>
                    <label class="block text-sm font-semibold text-on-surface">
                        Selesai
                        <input type="date" name="ends_on" required value="{{ old('ends_on') }}" class="mt-1.5 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
                    </label>
                </div>
                <label class="block text-sm font-semibold text-on-surface md:col-span-2">
                    Dasar konfirmasi organisasi
                    <textarea name="basis" required maxlength="2000" rows="3" class="mt-1.5 w-full rounded-xl border border-outline-variant bg-surface-container-lowest p-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">{{ old('basis') }}</textarea>
                </label>
                <div class="md:col-span-2 pt-1">
                    <button type="submit" class="inline-flex h-11 w-full sm:w-auto items-center justify-center rounded-xl bg-secondary px-6 text-sm font-semibold text-on-secondary hover:opacity-90 transition-opacity shadow-sm">
                        Verifikasi mandat
                    </button>
                </div>
            </form>

            <div class="divide-y divide-outline-variant/30 border-t border-outline-variant/40 pt-3 text-sm">
                @forelse($mandates->filter(fn ($mandate) => ! $selectedOrganization || $mandate->organization_id === $selectedOrganization->id) as $mandate)
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 py-3">
                        <div class="min-w-0 break-words">
                            <span class="font-semibold text-on-surface">{{ $mandate->recipient?->name }}</span>
                            <span class="text-on-surface-variant"> · {{ $mandate->organization?->name }} · {{ $mandate->kind }} · {{ $mandate->status }} · sampai {{ $mandate->ends_on->format('d/m/Y') }}</span>
                        </div>
                        @unless($mandate->revoked_at)
                            <form
                                method="post"
                                action="{{ route('admin.organizations.authorities.mandates.revoke', $mandate) }}"
                                data-confirm="Cabut mandat milik {{ $mandate->recipient?->name ?? 'mahasiswa ini' }}?"
                                data-confirm-title="Cabut Mandat Mahasiswa"
                                data-confirm-variant="danger"
                                data-confirm-ok="Ya, Cabut Mandat"
                                class="flex flex-col sm:flex-row sm:items-center gap-2 shrink-0"
                            >
                                @csrf
                                <input name="reason" required placeholder="Alasan pencabutan" class="h-9 w-full sm:w-56 rounded-xl border border-outline-variant bg-surface-container-lowest px-3 text-xs text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
                                <button type="submit" class="inline-flex h-9 items-center justify-center rounded-xl border border-rose-200 bg-rose-50 px-3.5 text-xs font-semibold text-rose-700 hover:bg-rose-100 transition-colors shrink-0">
                                    Cabut
                                </button>
                            </form>
                        @endunless
                    </div>
                @empty
                    <p class="py-2 text-xs text-on-surface-variant">Belum ada mandat tercatat.</p>
                @endforelse
            </div>
        </section>
        @endif
    @endunless
</div>
@endsection
@if($ready && $activeTab === 'mandates')
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const kind = document.getElementById('mandate-kind');
    const field = document.getElementById('mandate-draft-field');
    const draft = document.getElementById('mandate-draft');
    if (!kind || !field || !draft) return;
    const sync = () => {
        const event = kind.value === 'event';
        field.classList.toggle('hidden', !event);
        draft.disabled = !event;
        draft.required = event;
    };
    kind.addEventListener('change', sync);
    sync();
});
</script>
@endpush
@endif
@if($ready && in_array($activeTab, ['terms', 'positions', 'mandates'], true))
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-authority-form]');
    if (!form) return;
    const key = 'sifora-authority-draft:{{ auth()->id() }}:{{ $selectedOrganization?->id ?? 'none' }}:' + form.dataset.authorityForm;
    const fields = [...form.querySelectorAll('input[name], select[name], textarea[name]')]
        .filter(field => !['_token', 'authority_tab'].includes(field.name));
    try {
        if (!@json(old('authority_tab') !== null)) {
            const saved = JSON.parse(sessionStorage.getItem(key) || '{}');
            for (const field of fields) {
                if (Object.hasOwn(saved, field.name)) field.value = saved[field.name];
            }
            for (const field of fields.filter(field => field.tagName === 'SELECT')) {
                field.dispatchEvent(new Event('change', { bubbles: true }));
            }
        }
        const save = () => sessionStorage.setItem(key, JSON.stringify(Object.fromEntries(fields.map(field => [field.name, field.value]))));
        form.addEventListener('input', save);
        form.addEventListener('change', save);
        form.addEventListener('submit', () => sessionStorage.removeItem(key));
    } catch (_) { /* Storage may be disabled by the browser; server-side old input still works. */ }
});
</script>
@endpush
@endif
@if($ready && $activeTab === 'positions')
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const position = document.getElementById('authority-position');
    const organization = document.getElementById('authority-position-organization');
    const term = document.getElementById('authority-position-term');
    if (!position || !organization || !term) return;
    const sync = () => {
        const campus = ['bem_president', 'bem_vice_president', 'wadir_iii', 'wadir_ii'].includes(position.value);
        if (campus) { organization.value = ''; term.value = ''; }
        organization.disabled = campus;
        organization.required = !!position.value && !campus;
        term.disabled = campus;
    };
    position.addEventListener('change', sync);
    sync();
});
</script>
@endpush
@endif
