@extends('layouts.dashboard')
@section('title', 'Organisasi Kampus - SIFORA')
@section('breadcrumb', 'Organisasi dan Pembina')
@section('content')
<div class="w-full max-w-6xl mx-auto space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="min-w-0">
            <p class="text-xs font-semibold uppercase tracking-wider text-secondary">Kelembagaan Mahasiswa</p>
            <h1 class="mt-1 text-2xl font-bold text-on-surface">Organisasi dan Dosen Pembina</h1>
            <p class="mt-1 text-sm text-on-surface-variant">Kelola UKM, dosen pembina, serta keanggotaan yang dipakai dalam pengajuan.</p>
        </div>
        <a href="{{ route('admin.organizations.authorities.index') }}" class="inline-flex h-11 items-center gap-2 rounded-xl bg-secondary px-4 text-sm font-semibold text-on-secondary hover:opacity-90 transition-opacity shadow-sm shrink-0">
            <span class="material-symbols-outlined text-[18px]">admin_panel_settings</span>
            <span>Kelola periode, jabatan &amp; mandat</span>
        </a>
    </div>

    @if($errors->any())
        <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-900">
            <p class="font-semibold">Periksa kembali data yang dikirim:</p>
            <ul class="mt-1 list-disc pl-5 space-y-0.5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <details class="w-full rounded-2xl border border-outline-variant/60 bg-surface-container-lowest p-5 sm:p-6 shadow-sm">
        <summary class="cursor-pointer select-none font-bold text-secondary flex items-center justify-between gap-2">
            <span class="flex items-center gap-2">
                <span class="material-symbols-outlined text-[20px]">add_business</span>
                <span>Tambah Organisasi</span>
            </span>
            <span class="text-xs font-semibold text-on-surface-variant">Buka / Tutup Form</span>
        </summary>
        <form method="post" action="{{ route('admin.organizations.store') }}" class="mt-5 grid grid-cols-1 md:grid-cols-2 gap-4 pt-4 border-t border-outline-variant/30">
            @csrf
            <label class="block text-sm font-semibold text-on-surface">
                Nama organisasi
                <input name="name" required value="{{ old('name') }}" class="mt-1.5 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
            </label>
            <label class="block text-sm font-semibold text-on-surface">
                Singkatan
                <input name="abbreviation" value="{{ old('abbreviation') }}" class="mt-1.5 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
            </label>
            <label class="block text-sm font-semibold text-on-surface">
                Jenis
                <select name="type" class="mt-1.5 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
                    <option value="student_organization" @selected(old('type') === 'student_organization')>Organisasi mahasiswa</option>
                    <option value="student_activity_unit" @selected(old('type') === 'student_activity_unit')>Unit kegiatan mahasiswa</option>
                </select>
            </label>
            <label class="block text-sm font-semibold text-on-surface">
                Dosen pembina
                <select name="advisor_user_id" class="mt-1.5 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
                    <option value="">Belum ditentukan</option>
                    @foreach($advisors as $advisor)
                        <option value="{{ $advisor->id }}" @selected(old('advisor_user_id') === $advisor->id)>{{ $advisor->name }} ({{ $advisor->login_id }})</option>
                    @endforeach
                </select>
            </label>
            <input type="hidden" name="is_active" value="1">
            <div class="md:col-span-2 pt-1">
                <button type="submit" class="inline-flex h-11 items-center justify-center rounded-xl bg-secondary px-5 text-sm font-semibold text-on-secondary hover:opacity-90 transition-opacity shadow-sm">
                    Simpan organisasi
                </button>
            </div>
        </form>
    </details>

    @forelse($organizations as $organization)
        <section class="w-full rounded-2xl border border-outline-variant/60 bg-surface-container-lowest p-5 sm:p-6 shadow-sm space-y-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0">
                    <h2 class="text-lg font-bold text-on-surface break-words">{{ $organization->name }} @if($organization->abbreviation)<span class="text-on-surface-variant font-semibold">({{ $organization->abbreviation }})</span>@endif</h2>
                    <p class="mt-0.5 text-sm text-on-surface-variant">Pembina: {{ $organization->advisor?->name ?? 'Belum ditentukan' }}</p>
                </div>
                <span class="rounded-full px-2.5 py-1 text-xs font-semibold shrink-0 {{ $organization->is_active ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-600 border border-slate-200' }}">
                    {{ $organization->is_active ? 'Aktif' : 'Nonaktif' }}
                </span>
            </div>

            <details class="rounded-xl border border-outline-variant/40 bg-surface-container-low/50 p-4">
                <summary class="cursor-pointer select-none text-sm font-semibold text-secondary">Ubah data organisasi</summary>
                <form method="post" action="{{ route('admin.organizations.update', $organization) }}" class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-4">
                    @csrf
                    @method('PATCH')
                    <label class="block text-sm font-semibold text-on-surface">
                        Nama
                        <input name="name" value="{{ $organization->name }}" required class="mt-1.5 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
                    </label>
                    <label class="block text-sm font-semibold text-on-surface">
                        Singkatan
                        <input name="abbreviation" value="{{ $organization->abbreviation }}" class="mt-1.5 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
                    </label>
                    <label class="block text-sm font-semibold text-on-surface">
                        Jenis
                        <select name="type" class="mt-1.5 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
                            <option value="student_organization" @selected($organization->type === 'student_organization')>Organisasi mahasiswa</option>
                            <option value="student_activity_unit" @selected($organization->type === 'student_activity_unit')>Unit kegiatan mahasiswa</option>
                        </select>
                    </label>
                    <label class="block text-sm font-semibold text-on-surface">
                        Dosen pembina
                        <select name="advisor_user_id" class="mt-1.5 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
                            <option value="">Belum ditentukan</option>
                            @foreach($advisors as $advisor)
                                <option value="{{ $advisor->id }}" @selected($organization->advisor_user_id === $advisor->id)>{{ $advisor->name }} ({{ $advisor->login_id }})</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block text-sm font-semibold text-on-surface">
                        Status
                        <select name="is_active" class="mt-1.5 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
                            <option value="1" @selected($organization->is_active)>Aktif</option>
                            <option value="0" @selected(!$organization->is_active)>Nonaktif</option>
                        </select>
                    </label>
                    <div class="md:col-span-2 pt-1">
                        <button type="submit" class="inline-flex h-11 items-center justify-center rounded-xl bg-secondary px-5 text-sm font-semibold text-on-secondary hover:opacity-90 transition-opacity shadow-sm">
                            Simpan perubahan
                        </button>
                    </div>
                </form>
            </details>

            <div class="border-t border-outline-variant/40 pt-4 space-y-3">
                <h3 class="text-sm font-bold text-on-surface">Anggota aktif</h3>
                <div class="divide-y divide-outline-variant/30">
                    @forelse($organization->members->where('is_active', true) as $member)
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 py-2.5 text-sm">
                            <div class="min-w-0 break-words">
                                <span class="font-medium text-on-surface">{{ $member->user?->name ?? 'Akun tidak tersedia' }}</span>
                                <span class="text-on-surface-variant"> · {{ $member->position }}</span>
                            </div>
                            <form
                                method="post"
                                action="{{ route('admin.organizations.members.deactivate', [$organization, $member]) }}"
                                data-confirm="Nonaktifkan keanggotaan {{ $member->user?->name ?? 'mahasiswa ini' }} dari {{ $organization->name }}?"
                                data-confirm-title="Nonaktifkan Anggota"
                                data-confirm-variant="danger"
                                data-confirm-ok="Ya, Nonaktifkan"
                                class="shrink-0"
                            >
                                @csrf
                                <button type="submit" class="inline-flex h-8 items-center justify-center rounded-lg border border-rose-200 bg-rose-50 px-3 text-xs font-semibold text-rose-700 hover:bg-rose-100 transition-colors">
                                    Nonaktifkan
                                </button>
                            </form>
                        </div>
                    @empty
                        <p class="py-2 text-sm text-on-surface-variant">Belum ada anggota terdaftar.</p>
                    @endforelse
                </div>

                <form method="post" action="{{ route('admin.organizations.members.store', $organization) }}" class="pt-3 grid grid-cols-1 md:grid-cols-[1fr_1fr_auto] gap-3 items-end">
                    @csrf
                    <label class="block text-xs font-semibold text-on-surface-variant">
                        Mahasiswa
                        <select name="user_id" required aria-label="Mahasiswa" class="mt-1 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
                            <option value="">Pilih mahasiswa</option>
                            @foreach($students as $student)
                                <option value="{{ $student->id }}">{{ $student->name }} ({{ $student->login_id }})</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block text-xs font-semibold text-on-surface-variant">
                        Jabatan / posisi
                        <input name="position" required placeholder="Contoh: Ketua / Sekretaris" aria-label="Jabatan" class="mt-1 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
                    </label>
                    <button type="submit" class="inline-flex h-11 items-center justify-center rounded-xl bg-secondary px-5 text-sm font-semibold text-on-secondary hover:opacity-90 transition-opacity shadow-sm">
                        Simpan anggota
                    </button>
                </form>
            </div>
        </section>
    @empty
        <div class="w-full rounded-2xl border border-outline-variant/60 bg-surface-container-lowest p-8 text-center text-sm text-on-surface-variant shadow-sm">
            Belum ada organisasi yang terdaftar.
        </div>
    @endforelse
</div>
@endsection
