@extends('layouts.dashboard')
@section('title', 'Kewenangan Organisasi - SIFORA')
@section('breadcrumb', 'Periode, Jabatan dan Mandat')
@section('content')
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
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            <section class="rounded-2xl border border-outline-variant/60 bg-surface-container-lowest p-5 sm:p-6 shadow-sm flex flex-col justify-between gap-5">
                <div>
                    <h2 class="mb-4 text-base font-bold text-on-surface">Periode kepengurusan</h2>
                    <form method="post" action="{{ route('admin.organizations.authorities.terms.store') }}" class="grid grid-cols-1 gap-4">
                        @csrf
                        <label class="block text-sm font-semibold text-on-surface">
                            Organisasi
                            <select name="organization_id" required class="mt-1.5 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
                                <option value="">Pilih</option>
                                @foreach($organizations as $org)
                                    <option value="{{ $org->id }}" @selected(old('organization_id') === $org->id)>{{ $org->name }}</option>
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
                    @forelse($terms as $term)
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 py-2.5">
                            <div class="min-w-0 break-words">
                                <span class="font-semibold text-on-surface">{{ $term->organization?->name }}</span>
                                <span class="text-on-surface-variant"> · {{ $term->label }} · {{ $term->starts_on->format('d/m/Y') }}–{{ $term->ends_on->format('d/m/Y') }}</span>
                                <span class="ml-1 inline-block rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $term->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">{{ $term->is_active ? 'Aktif' : 'Ditutup' }}</span>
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

            <section class="rounded-2xl border border-outline-variant/60 bg-surface-container-lowest p-5 sm:p-6 shadow-sm flex flex-col justify-between gap-5">
                <div>
                    <h2 class="mb-4 text-base font-bold text-on-surface">Penugasan jabatan</h2>
                    <form method="post" action="{{ route('admin.organizations.authorities.positions.store') }}" class="grid grid-cols-1 gap-4">
                        @csrf
                        <label class="block text-sm font-semibold text-on-surface">
                            Jabatan
                            <select name="position" required class="mt-1.5 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
                                <option value="">Pilih</option>
                                <option value="chair">Ketua Umum</option>
                                <option value="vice_chair">Wakil Ketua Umum</option>
                                <option value="advisor">Dosen Pembina</option>
                                <option value="bem_president">Presiden BEM</option>
                                <option value="bem_vice_president">Wakil Presiden BEM</option>
                                <option value="wadir_iii">Wadir III</option>
                                <option value="wadir_ii">Wadir II</option>
                            </select>
                        </label>
                        <label class="block text-sm font-semibold text-on-surface">
                            Organisasi (wajib untuk Ketua/Wakil/Dosen; kosong untuk jabatan kampus)
                            <select name="organization_id" class="mt-1.5 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
                                <option value="">Jabatan kampus</option>
                                @foreach($organizations as $org)
                                    <option value="{{ $org->id }}">{{ $org->name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="block text-sm font-semibold text-on-surface">
                            Periode organisasi (opsional)
                            <select name="organization_term_id" class="mt-1.5 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
                                <option value="">Tanpa periode terhubung</option>
                                @foreach($terms as $term)
                                    <option value="{{ $term->id }}">{{ $term->organization?->name }} · {{ $term->label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="block text-sm font-semibold text-on-surface">
                            Pengguna
                            <select name="user_id" required class="mt-1.5 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
                                <option value="">Pilih akun sesuai jabatan</option>
                                @foreach($students as $person)
                                    <option value="{{ $person->id }}">Mahasiswa · {{ $person->name }} ({{ $person->login_id }})</option>
                                @endforeach
                                @foreach($advisors as $person)
                                    <option value="{{ $person->id }}">Dosen · {{ $person->name }}</option>
                                @endforeach
                                @foreach($leaders as $person)
                                    <option value="{{ $person->id }}">Pimpinan · {{ $person->name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <label class="block text-sm font-semibold text-on-surface">
                                Mulai
                                <input type="date" name="starts_on" required class="mt-1.5 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
                            </label>
                            <label class="block text-sm font-semibold text-on-surface">
                                Selesai
                                <input type="date" name="ends_on" required class="mt-1.5 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
                            </label>
                        </div>
                        <button type="submit" class="inline-flex h-11 items-center justify-center rounded-xl bg-secondary px-5 text-sm font-semibold text-on-secondary hover:opacity-90 transition-opacity shadow-sm">
                            Catat jabatan
                        </button>
                    </form>
                </div>

                <div class="divide-y divide-outline-variant/30 border-t border-outline-variant/40 pt-3 text-sm">
                    @forelse($positions as $position)
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 py-2.5">
                            <div class="min-w-0 break-words">
                                <span class="font-semibold text-on-surface">{{ $position->user?->name }}</span>
                                <span class="text-on-surface-variant"> · {{ $position->position }} · {{ $position->organization?->name ?? 'Kampus' }} · {{ $position->revoked_at ? 'Dicabut' : $position->ends_on->format('d/m/Y') }}</span>
                            </div>
                            @unless($position->revoked_at)
                                <form
                                    method="post"
                                    action="{{ route('admin.organizations.authorities.positions.revoke', $position) }}"
                                    data-confirm="Cabut penugasan jabatan {{ $position->position }} milik {{ $position->user?->name ?? 'pengguna ini' }}?"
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
        </div>

        <section class="rounded-2xl border border-outline-variant/60 bg-surface-container-lowest p-5 sm:p-6 shadow-sm space-y-5">
            <div>
                <h2 class="text-base font-bold text-on-surface">Mandat mahasiswa</h2>
                <p class="mt-1 text-sm text-on-surface-variant">Mandat khusus kegiatan memerlukan draf pengajuan organisasi milik mahasiswa yang sama. Verifikasi dicatat atas nama admin yang sedang login.</p>
            </div>

            <form method="post" action="{{ route('admin.organizations.authorities.mandates.store') }}" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @csrf
                <label class="block text-sm font-semibold text-on-surface">
                    Organisasi
                    <select name="organization_id" required class="mt-1.5 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
                        <option value="">Pilih</option>
                        @foreach($organizations as $org)
                            <option value="{{ $org->id }}">{{ $org->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block text-sm font-semibold text-on-surface">
                    Mahasiswa penerima
                    <select name="recipient_id" required class="mt-1.5 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
                        <option value="">Pilih</option>
                        @foreach($students as $person)
                            <option value="{{ $person->id }}">{{ $person->name }} · NIM {{ $person->login_id }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block text-sm font-semibold text-on-surface">
                    Jenis
                    <select name="kind" required class="mt-1.5 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
                        <option value="period">Periode</option>
                        <option value="event">Kegiatan khusus</option>
                    </select>
                </label>
                <label class="block text-sm font-semibold text-on-surface">
                    Draf pengajuan (wajib untuk kegiatan khusus)
                    <select name="booking_id" class="mt-1.5 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
                        <option value="">Tidak ada - mandat periode</option>
                        @foreach($drafts as $draft)
                            <option value="{{ $draft->id }}">{{ $draft->booking_code }} · {{ $draft->user?->name }} · {{ $draft->organization?->name }} · {{ $draft->event_name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block text-sm font-semibold text-on-surface">
                    Periode organisasi (opsional)
                    <select name="organization_term_id" class="mt-1.5 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
                        <option value="">Pilih jika berlaku</option>
                        @foreach($terms as $term)
                            <option value="{{ $term->id }}">{{ $term->organization?->name }} · {{ $term->label }}</option>
                        @endforeach
                    </select>
                </label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <label class="block text-sm font-semibold text-on-surface">
                        Mulai
                        <input type="date" name="starts_on" required class="mt-1.5 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
                    </label>
                    <label class="block text-sm font-semibold text-on-surface">
                        Selesai
                        <input type="date" name="ends_on" required class="mt-1.5 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
                    </label>
                </div>
                <label class="block text-sm font-semibold text-on-surface md:col-span-2">
                    Dasar konfirmasi organisasi
                    <textarea name="basis" required maxlength="2000" rows="3" class="mt-1.5 w-full rounded-xl border border-outline-variant bg-surface-container-lowest p-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors"></textarea>
                </label>
                <div class="md:col-span-2 pt-1">
                    <button type="submit" class="inline-flex h-11 w-full sm:w-auto items-center justify-center rounded-xl bg-secondary px-6 text-sm font-semibold text-on-secondary hover:opacity-90 transition-opacity shadow-sm">
                        Verifikasi mandat
                    </button>
                </div>
            </form>

            <div class="divide-y divide-outline-variant/30 border-t border-outline-variant/40 pt-3 text-sm">
                @forelse($mandates as $mandate)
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
    @endunless
</div>
@endsection
