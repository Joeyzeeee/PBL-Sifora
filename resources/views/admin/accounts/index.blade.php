@extends('layouts.dashboard')
@section('title', 'Kelola Akun - SIFORA')
@section('breadcrumb', 'Kelola Akun')
@section('content')
<div class="w-full max-w-6xl mx-auto space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="min-w-0">
            <p class="text-xs font-semibold uppercase tracking-wider text-secondary">Administrasi Pengguna</p>
            <h1 class="mt-1 text-2xl font-bold text-on-surface">Akun Pengguna Internal</h1>
            <p class="mt-1 text-sm text-on-surface-variant">Akun dikelola oleh BAU. Kata sandi awal wajib diganti saat login pertama.</p>
        </div>
    </div>

    @if($errors->any())
        <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-900">
            <p class="font-semibold">Periksa kembali data yang dikirim:</p>
            <ul class="mt-1 list-disc pl-5 space-y-0.5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <details class="w-full rounded-2xl border border-outline-variant/60 bg-surface-container-lowest p-5 sm:p-6 shadow-sm" @if($errors->any()) open @endif>
        <summary class="cursor-pointer select-none font-bold text-secondary flex items-center justify-between gap-2">
            <span class="flex items-center gap-2">
                <span class="material-symbols-outlined text-[20px]">person_add</span>
                <span>Tambah Akun Internal</span>
            </span>
            <span class="text-xs font-semibold text-on-surface-variant">Buka / Tutup Form</span>
        </summary>
        <form method="post" action="{{ route('admin.accounts.store') }}" class="mt-5 grid grid-cols-1 md:grid-cols-2 gap-4 pt-4 border-t border-outline-variant/30">
            @csrf
            <label class="block text-sm font-semibold text-on-surface">
                Nama lengkap
                <input name="name" required value="{{ old('name') }}" class="mt-1.5 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
            </label>
            <label class="block text-sm font-semibold text-on-surface">
                ID login (NIM / NIP / Pegawai)
                <input name="login_id" required value="{{ old('login_id') }}" class="mt-1.5 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
            </label>
            <label class="block text-sm font-semibold text-on-surface">
                Email
                <input name="email" type="email" value="{{ old('email') }}" class="mt-1.5 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
            </label>
            <label class="block text-sm font-semibold text-on-surface">
                Telepon
                <input name="phone" value="{{ old('phone') }}" class="mt-1.5 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
            </label>
            <label class="block text-sm font-semibold text-on-surface">
                Peran
                <select name="role" required class="mt-1.5 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
                    <option value="">Pilih peran</option>
                    <option value="student" @selected(old('role') === 'student')>Mahasiswa</option>
                    <option value="advisor" @selected(old('role') === 'advisor')>Dosen Pembina</option>
                    <option value="bau" @selected(old('role') === 'bau')>Admin BAU</option>
                    <option value="leadership" @selected(old('role') === 'leadership')>Pimpinan Kampus (Wadir II / Wadir III)</option>
                </select>
            </label>
            <div class="hidden md:block"></div>
            <label class="block text-sm font-semibold text-on-surface">
                Kata sandi awal (minimal 12 karakter)
                <input name="password" type="password" required minlength="12" autocomplete="new-password" class="mt-1.5 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
            </label>
            <label class="block text-sm font-semibold text-on-surface">
                Ulangi kata sandi
                <input name="password_confirmation" type="password" required autocomplete="new-password" class="mt-1.5 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
            </label>
            <div class="md:col-span-2 pt-1">
                <button type="submit" class="inline-flex h-11 items-center justify-center rounded-xl bg-secondary px-5 text-sm font-semibold text-on-secondary hover:opacity-90 transition-opacity shadow-sm">
                    Simpan akun
                </button>
            </div>
        </form>
    </details>

    <form method="get" class="w-full rounded-2xl border border-outline-variant/60 bg-surface-container-lowest p-4 shadow-sm flex flex-col sm:flex-row gap-3">
        <input name="q" value="{{ $search }}" aria-label="Cari akun" placeholder="Cari nama, ID, atau email..." class="h-11 flex-1 min-w-0 rounded-xl border border-outline-variant bg-surface-container-low px-3.5 text-sm text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
        <div class="flex gap-2 shrink-0">
            <button type="submit" class="inline-flex h-11 items-center justify-center rounded-xl bg-secondary px-5 text-sm font-semibold text-on-secondary hover:opacity-90 transition-opacity shadow-sm">Cari</button>
            @if($search !== '')
                <a href="{{ route('admin.accounts.index') }}" class="inline-flex h-11 items-center justify-center rounded-xl border border-outline-variant bg-surface-container-lowest px-4 text-sm font-semibold text-on-surface-variant hover:bg-surface-container transition-colors">Reset</a>
            @endif
        </div>
    </form>

    <div class="w-full space-y-3">
        @forelse($users as $user)
            <details class="w-full rounded-2xl border border-outline-variant/60 bg-surface-container-lowest p-5 shadow-sm">
                <summary class="cursor-pointer list-none flex flex-col sm:flex-row sm:items-center justify-between gap-2 min-w-0">
                    <div class="min-w-0 flex flex-wrap items-baseline gap-x-2.5 gap-y-1">
                        <strong class="font-bold text-on-surface break-words">{{ $user->name }}</strong>
                        <span class="text-xs font-mono text-on-surface-variant break-all">{{ $user->login_id ?? $user->email }}</span>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 shrink-0 text-xs">
                        <span class="rounded-full bg-surface-container px-2.5 py-1 font-semibold text-on-surface-variant">{{ $user->getRoleDisplayName() }}</span>
                        <span class="rounded-full px-2.5 py-1 font-semibold {{ $user->account_status === 'active' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-600 border border-slate-200' }}">{{ $user->account_status }}</span>
                    </div>
                </summary>
                @if($user->hasRole('external'))
                    <p class="mt-4 pt-4 border-t border-outline-variant/30 text-sm text-on-surface-variant">Akun mitra eksternal dikelola melalui alur eksternal.</p>
                @else
                    <div class="mt-4 pt-4 border-t border-outline-variant/30 flex flex-wrap items-center justify-between gap-2">
                        <a href="{{ route('admin.accounts.history', $user) }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-secondary hover:underline">
                            <span class="material-symbols-outlined text-[16px]">history</span>
                            <span>Lihat riwayat perubahan akun</span>
                        </a>
                    </div>
                    <form method="post" action="{{ route('admin.accounts.update', $user) }}" class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-4">
                        @csrf
                        @method('PATCH')
                        <label class="block text-sm font-semibold text-on-surface">
                            Nama
                            <input name="name" required value="{{ $user->name }}" class="mt-1.5 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
                        </label>
                        <label class="block text-sm font-semibold text-on-surface">
                            ID login
                            <input name="login_id" required value="{{ $user->login_id }}" class="mt-1.5 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
                        </label>
                        <label class="block text-sm font-semibold text-on-surface">
                            Email
                            <input name="email" type="email" value="{{ $user->email }}" class="mt-1.5 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
                        </label>
                        <label class="block text-sm font-semibold text-on-surface">
                            Telepon
                            <input name="phone" value="{{ $user->phone }}" class="mt-1.5 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
                        </label>
                        <label class="block text-sm font-semibold text-on-surface">
                            Peran
                            <select name="role" class="mt-1.5 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
                                @foreach(['student'=>'Mahasiswa','advisor'=>'Dosen Pembina','bau'=>'Admin BAU','leadership'=>'Pimpinan Kampus (Wadir II / Wadir III)'] as $key=>$label)
                                    <option value="{{ $key }}" @selected($user->hasRole($key))>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="block text-sm font-semibold text-on-surface">
                            Status
                            <select name="account_status" class="mt-1.5 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
                                <option value="active" @selected($user->account_status === 'active')>Aktif</option>
                                <option value="inactive" @selected($user->account_status === 'inactive')>Nonaktif</option>
                            </select>
                        </label>
                        <label class="block text-sm font-semibold text-on-surface">
                            Kata sandi baru (kosongkan jika tetap)
                            <input name="password" type="password" minlength="12" autocomplete="new-password" class="mt-1.5 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
                        </label>
                        <label class="block text-sm font-semibold text-on-surface">
                            Ulangi kata sandi baru
                            <input name="password_confirmation" type="password" autocomplete="new-password" class="mt-1.5 h-11 w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-3.5 text-sm font-normal text-on-surface focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 transition-colors">
                        </label>
                        <div class="md:col-span-2 pt-1">
                            <button type="submit" class="inline-flex h-11 items-center justify-center rounded-xl bg-secondary px-5 text-sm font-semibold text-on-secondary hover:opacity-90 transition-opacity shadow-sm">
                                Simpan perubahan
                            </button>
                        </div>
                    </form>
                @endif
            </details>
        @empty
            <div class="w-full rounded-2xl border border-outline-variant/60 bg-surface-container-lowest p-8 text-center text-sm text-on-surface-variant shadow-sm">
                Belum ada akun yang sesuai.
            </div>
        @endforelse
    </div>

    <div>{{ $users->links() }}</div>
</div>
@endsection
