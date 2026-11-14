@props(['status'])

@php
    $key = str($status)->lower()->replace([' ', '-'], '_')->value();
    [$label, $classes] = match ($key) {
        'pending', 'submitted', 'menunggu' => ['Menunggu Review', 'bg-amber-50 text-amber-800 ring-amber-200'],
        'under_review' => ['Sedang Direview', 'bg-blue-50 text-blue-800 ring-blue-200'],
        'awaiting_payment' => ['Menunggu Pembayaran', 'bg-orange-50 text-orange-800 ring-orange-200'],
        'payment_expired' => ['Dibatalkan: pembayaran kedaluwarsa', 'bg-slate-100 text-slate-700 ring-slate-200'],
        'expired' => ['Kedaluwarsa', 'bg-slate-100 text-slate-700 ring-slate-200'],
        'approved', 'disetujui' => ['Disetujui', 'bg-emerald-50 text-emerald-800 ring-emerald-200'],
        'rejected', 'ditolak' => ['Ditolak', 'bg-red-50 text-red-800 ring-red-200'],
        'revision', 'revision_required', 'revisi' => ['Perlu Revisi', 'bg-orange-50 text-orange-800 ring-orange-200'],
        'completed', 'selesai', 'verified', 'baik' => ['Selesai / Terverifikasi', 'bg-blue-50 text-blue-800 ring-blue-200'],
        'scheduled', 'terjadwal' => ['Terjadwal', 'bg-sky-50 text-sky-800 ring-sky-200'],
        'in_progress', 'berlangsung' => ['Sedang Berlangsung', 'bg-indigo-50 text-indigo-800 ring-indigo-200'],
        'pending_verification' => ['Menunggu Verifikasi BAU', 'bg-amber-50 text-amber-800 ring-amber-200'],
        'unassigned' => ['Belum Ada Petugas', 'bg-rose-50 text-rose-800 ring-rose-200'],
        'assigned' => ['Petugas Ditetapkan', 'bg-emerald-50 text-emerald-800 ring-emerald-200'],
        'partial' => ['Sebagian Shift Terisi', 'bg-amber-50 text-amber-800 ring-amber-200'],
        'repair_required', 'needs_repair' => ['Perlu Perbaikan', 'bg-red-50 text-red-800 ring-red-200'],
        'unsafe', 'critical' => ['Tidak Aman / Kritis', 'bg-red-100 text-red-900 ring-red-300'],
        'minor_finding', 'perlu_perhatian', 'medium' => ['Temuan Ringan', 'bg-amber-50 text-amber-800 ring-amber-200'],
        'no_issue' => ['Tidak Ada Masalah', 'bg-emerald-50 text-emerald-800 ring-emerald-200'],
        'reassigned' => ['Diganti Petugas', 'bg-slate-100 text-slate-700 ring-slate-200'],
        'cancelled', 'dibatalkan' => ['Dibatalkan', 'bg-slate-100 text-slate-700 ring-slate-200'],
        'draft' => ['Draf', 'bg-slate-100 text-slate-700 ring-slate-200'],
        default => [str($status)->headline(), 'bg-indigo-50 text-indigo-800 ring-indigo-200'],
    };
@endphp

<span {{ $attributes->class(["inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {$classes}"]) }}>
    {{ $label }}
</span>
