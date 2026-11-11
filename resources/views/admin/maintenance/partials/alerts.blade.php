@if (session('success'))
    <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
        {{ session('success') }}
    </div>
@endif

@if (session('issued_invite_url'))
    <div class="rounded-2xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950">
        <p class="font-bold">Tautan Undangan Privat Petugas (Ditampilkan Sekali):</p>
        <p class="mt-1 break-all font-mono text-xs">{{ session('issued_invite_url') }}</p>
        <p class="mt-1 text-xs">Token privat: <code class="font-mono font-semibold">{{ session('issued_plain_token') }}</code> — bagikan hanya kepada petugas bersangkutan.</p>
    </div>
@endif

@if ($errors->any())
    <div class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900" role="alert">
        <p class="font-bold">Terdapat kendala validasi:</p>
        <ul class="mt-1 list-disc pl-5">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

