@extends('layouts.dashboard')
@section('title', 'Organisasi Kampus - SIFORA')
@section('breadcrumb', 'Organisasi dan Pembina')
@section('content')
<div class="max-w-6xl mx-auto space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-4"><div><h1 class="text-2xl font-bold">Organisasi dan Dosen Pembina</h1><p class="text-sm text-on-surface-variant">Kelola UKM, dosen pembina, serta keanggotaan yang dipakai dalam pengajuan.</p></div><a href="{{ route('admin.organizations.authorities.index') }}" class="rounded-xl bg-secondary px-4 py-3 text-sm font-semibold text-white">Kelola periode, jabatan & mandat</a></div>
    @if(session('status'))<div role="status" class="rounded-xl bg-emerald-50 p-4 text-emerald-800">{{ session('status') }}</div>@endif
    @if($errors->any())<div role="alert" class="rounded-xl bg-red-50 p-4 text-red-800"><ul class="list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <details class="rounded-2xl bg-white border border-slate-200 p-5"><summary class="cursor-pointer font-bold text-secondary">Tambah organisasi</summary>
        <form method="post" action="{{ route('admin.organizations.store') }}" class="grid md:grid-cols-2 gap-4 mt-5">@csrf
            <label class="text-sm">Nama organisasi<input name="name" required class="mt-1 block w-full rounded-xl border p-3"></label>
            <label class="text-sm">Singkatan<input name="abbreviation" class="mt-1 block w-full rounded-xl border p-3"></label>
            <label class="text-sm">Jenis<select name="type" class="mt-1 block w-full rounded-xl border p-3"><option value="student_organization">Organisasi mahasiswa</option><option value="student_activity_unit">Unit kegiatan mahasiswa</option></select></label>
            <label class="text-sm">Dosen pembina<select name="advisor_user_id" class="mt-1 block w-full rounded-xl border p-3"><option value="">Belum ditentukan</option>@foreach($advisors as $advisor)<option value="{{ $advisor->id }}">{{ $advisor->name }} ({{ $advisor->login_id }})</option>@endforeach</select></label>
            <input type="hidden" name="is_active" value="1"><div class="md:col-span-2"><button class="rounded-xl bg-secondary px-5 py-3 font-semibold text-white">Simpan organisasi</button></div>
        </form>
    </details>
    @forelse($organizations as $organization)
        <section class="rounded-2xl bg-white border border-slate-200 p-5 space-y-5">
            <div><h2 class="text-lg font-bold">{{ $organization->name }} @if($organization->abbreviation)({{ $organization->abbreviation }})@endif</h2><p class="text-sm text-slate-500">Pembina: {{ $organization->advisor?->name ?? 'Belum ditentukan' }} · {{ $organization->is_active ? 'Aktif' : 'Nonaktif' }}</p></div>
            <details><summary class="cursor-pointer text-secondary font-semibold">Ubah organisasi</summary><form method="post" action="{{ route('admin.organizations.update', $organization) }}" class="grid md:grid-cols-2 gap-3 mt-3">@csrf @method('PATCH')
                <label class="text-sm">Nama<input name="name" value="{{ $organization->name }}" required class="mt-1 block w-full rounded-xl border p-3"></label>
                <label class="text-sm">Singkatan<input name="abbreviation" value="{{ $organization->abbreviation }}" class="mt-1 block w-full rounded-xl border p-3"></label>
                <label class="text-sm">Jenis<select name="type" class="mt-1 block w-full rounded-xl border p-3"><option value="student_organization" @selected($organization->type === 'student_organization')>Organisasi mahasiswa</option><option value="student_activity_unit" @selected($organization->type === 'student_activity_unit')>Unit kegiatan mahasiswa</option></select></label>
                <label class="text-sm">Dosen pembina<select name="advisor_user_id" class="mt-1 block w-full rounded-xl border p-3"><option value="">Belum ditentukan</option>@foreach($advisors as $advisor)<option value="{{ $advisor->id }}" @selected($organization->advisor_user_id === $advisor->id)>{{ $advisor->name }} ({{ $advisor->login_id }})</option>@endforeach</select></label>
                <label class="text-sm">Status<select name="is_active" class="mt-1 block w-full rounded-xl border p-3"><option value="1" @selected($organization->is_active)>Aktif</option><option value="0" @selected(!$organization->is_active)>Nonaktif</option></select></label>
                <div class="md:col-span-2"><button class="rounded-xl bg-secondary px-5 py-3 text-white">Simpan perubahan</button></div>
            </form></details>
            <div class="border-t pt-4"><h3 class="font-semibold mb-2">Anggota aktif</h3>
                @forelse($organization->members->where('is_active', true) as $member)<div class="flex justify-between gap-3 border-b py-2 text-sm"><span>{{ $member->user?->name ?? 'Akun tidak tersedia' }} · {{ $member->position }}</span><form method="post" action="{{ route('admin.organizations.members.deactivate', [$organization, $member]) }}">@csrf<button class="text-red-700 underline">Nonaktifkan</button></form></div>@empty<p class="text-sm text-slate-500">Belum ada anggota terdaftar.</p>@endforelse
                <form method="post" action="{{ route('admin.organizations.members.store', $organization) }}" class="flex flex-wrap gap-2 mt-4">@csrf<select name="user_id" required aria-label="Mahasiswa" class="rounded-xl border p-3"><option value="">Pilih mahasiswa</option>@foreach($students as $student)<option value="{{ $student->id }}">{{ $student->name }} ({{ $student->login_id }})</option>@endforeach</select><input name="position" required placeholder="Jabatan/posisi" aria-label="Jabatan" class="rounded-xl border p-3"><button class="rounded-xl bg-secondary px-4 text-white">Simpan anggota</button></form>
            </div>
        </section>
    @empty<div class="rounded-2xl bg-white p-8 text-center">Belum ada organisasi yang terdaftar.</div>@endforelse
</div>
@endsection
