@extends('layouts.dashboard')
@section('title', 'Riwayat Akun - SIFORA')
@section('breadcrumb', 'Riwayat Akun')
@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    <div>
        <a href="{{ route('admin.accounts.index') }}" class="text-sm text-secondary underline">Kembali ke daftar akun</a>
        <h1 class="mt-2 text-2xl font-bold">Riwayat perubahan akun</h1>
        <p class="text-sm text-on-surface-variant">{{ $user->name }} ({{ $user->login_id }})</p>
    </div>
    <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50"><tr><th class="p-4">Waktu</th><th class="p-4">Tindakan</th><th class="p-4">Oleh</th><th class="p-4">Keterangan</th></tr></thead>
            <tbody>
                @forelse($logs as $log)
                    <tr class="border-t border-slate-200"><td class="p-4">{{ $log->created_at?->format('d/m/Y H:i') }}</td><td class="p-4">{{ $log->action }}</td><td class="p-4">{{ $log->user?->name ?? 'Akun tidak tersedia' }}</td><td class="p-4">{{ $log->description }}</td></tr>
                @empty
                    <tr><td colspan="4" class="p-6 text-center">Belum ada riwayat perubahan akun.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $logs->links() }}
</div>
@endsection
