@extends('layouts.dashboard')
@section('title', 'Kelola Akun - SIFORA')
@section('breadcrumb', 'Kelola Akun')
@section('content')
<div class="max-w-6xl mx-auto space-y-6">
    <div><h1 class="text-2xl font-bold">Akun Pengguna Internal</h1><p class="text-sm text-on-surface-variant">Akun dibuat oleh BAU. Kata sandi awal wajib diganti saat login pertama.</p></div>
    @if(session('status'))<div role="status" class="rounded-xl bg-emerald-50 p-4 text-emerald-800">{{ session('status') }}</div>@endif
    @if($errors->any())<div role="alert" class="rounded-xl bg-red-50 p-4 text-red-800"><ul class="list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <details class="rounded-2xl bg-white border border-slate-200 p-5" @if($errors->any()) open @endif><summary class="cursor-pointer font-bold text-secondary">Tambah akun internal</summary>
        <form method="post" action="{{ route('admin.accounts.store') }}" class="grid md:grid-cols-2 gap-4 mt-5">@csrf
            <label class="text-sm">Nama lengkap<input name="name" required value="{{ old('name') }}" class="mt-1 block w-full rounded-xl border p-3"></label>
            <label class="text-sm">ID login<input name="login_id" required value="{{ old('login_id') }}" class="mt-1 block w-full rounded-xl border p-3"></label>
            <label class="text-sm">Email<input name="email" type="email" value="{{ old('email') }}" class="mt-1 block w-full rounded-xl border p-3"></label>
            <label class="text-sm">Telepon<input name="phone" value="{{ old('phone') }}" class="mt-1 block w-full rounded-xl border p-3"></label>
            <label class="text-sm">Peran<select name="role" required class="mt-1 block w-full rounded-xl border p-3"><option value="">Pilih peran</option><option value="student">Mahasiswa</option><option value="advisor">Dosen Pembina</option><option value="bau">Admin BAU</option><option value="leadership">Pimpinan Kampus (Wadir II / Wadir III)</option></select></label>
            <div></div>
            <label class="text-sm">Kata sandi awal (minimal 12 karakter)<input name="password" type="password" required minlength="12" autocomplete="new-password" class="mt-1 block w-full rounded-xl border p-3"></label>
            <label class="text-sm">Ulangi kata sandi<input name="password_confirmation" type="password" required autocomplete="new-password" class="mt-1 block w-full rounded-xl border p-3"></label>
            <div class="md:col-span-2"><button class="rounded-xl bg-secondary px-5 py-3 font-semibold text-white">Simpan akun</button></div>
        </form>
    </details>
    <form method="get" class="flex gap-2"><input name="q" value="{{ $search }}" aria-label="Cari akun" placeholder="Cari nama, ID, atau email" class="flex-1 rounded-xl border p-3"><button class="rounded-xl border px-5">Cari</button></form>
    @forelse($users as $user)
        <details class="rounded-2xl bg-white border border-slate-200 p-5"><summary class="cursor-pointer flex justify-between gap-3"><span><strong>{{ $user->name }}</strong> <span class="text-sm text-slate-500">{{ $user->login_id ?? $user->email }}</span></span><span class="text-sm">{{ $user->getRoleDisplayName() }} · {{ $user->account_status }}</span></summary>
            @if($user->hasRole('external'))<p class="mt-4 text-sm">Akun mitra eksternal dikelola melalui alur eksternal.</p>@else
            <a href="{{ route('admin.accounts.history', $user) }}" class="mt-4 inline-block text-sm font-semibold text-secondary underline">Lihat riwayat perubahan akun</a>
            <form method="post" action="{{ route('admin.accounts.update', $user) }}" class="grid md:grid-cols-2 gap-4 mt-5">@csrf @method('PATCH')
                <label class="text-sm">Nama<input name="name" required value="{{ $user->name }}" class="mt-1 block w-full rounded-xl border p-3"></label>
                <label class="text-sm">ID login<input name="login_id" required value="{{ $user->login_id }}" class="mt-1 block w-full rounded-xl border p-3"></label>
                <label class="text-sm">Email<input name="email" type="email" value="{{ $user->email }}" class="mt-1 block w-full rounded-xl border p-3"></label>
                <label class="text-sm">Telepon<input name="phone" value="{{ $user->phone }}" class="mt-1 block w-full rounded-xl border p-3"></label>
                <label class="text-sm">Peran<select name="role" class="mt-1 block w-full rounded-xl border p-3">@foreach(['student'=>'Mahasiswa','advisor'=>'Dosen Pembina','bau'=>'Admin BAU','leadership'=>'Pimpinan Kampus (Wadir II / Wadir III)'] as $key=>$label)<option value="{{ $key }}" @selected($user->hasRole($key))>{{ $label }}</option>@endforeach</select></label>
                <label class="text-sm">Status<select name="account_status" class="mt-1 block w-full rounded-xl border p-3"><option value="active" @selected($user->account_status === 'active')>Aktif</option><option value="inactive" @selected($user->account_status === 'inactive')>Nonaktif</option></select></label>
                <label class="text-sm">Kata sandi baru (kosongkan jika tetap)<input name="password" type="password" minlength="12" autocomplete="new-password" class="mt-1 block w-full rounded-xl border p-3"></label>
                <label class="text-sm">Ulangi kata sandi baru<input name="password_confirmation" type="password" autocomplete="new-password" class="mt-1 block w-full rounded-xl border p-3"></label>
                <div class="md:col-span-2"><button class="rounded-xl bg-secondary px-5 py-3 font-semibold text-white">Simpan perubahan</button></div>
            </form>@endif
        </details>
    @empty<div class="rounded-2xl bg-white p-8 text-center">Belum ada akun yang sesuai.</div>@endforelse
    {{ $users->links() }}
</div>
@endsection
