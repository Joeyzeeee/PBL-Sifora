@extends('layouts.dashboard')

@section('title', 'Detail '.$booking->booking_code.' - SIFORA Polinema')
@section('breadcrumb', 'Detail Pengajuan')

@section('content')
<x-admin.page-header
    eyebrow="{{ $booking->booking_code }}"
    :title="$booking->event_name"
    description="Detail pengajuan, kelengkapan berkas, dan riwayat persetujuan dalam satu tempat."
>
    <x-slot:actions>
        <a href="{{ route('admin.pengajuan') }}" class="inline-flex h-10 items-center gap-2 rounded-xl bg-surface-container px-4 text-sm font-semibold text-on-surface-variant hover:bg-surface-container-high">
            <span class="material-symbols-outlined text-lg">arrow_back</span>Kembali
        </a>
        <x-admin.status-badge :status="$booking->status" class="h-10 px-4" />
    </x-slot:actions>
</x-admin.page-header>

@if(app(\App\Support\StagingDemoMode::class)->isDemoBooking($booking))
    <div class="mb-5 rounded-2xl border border-red-300 bg-red-50 p-4 text-sm font-bold text-red-900" role="alert">{{ \App\Support\StagingDemoMode::LABEL }}</div>
@endif

<nav class="flex gap-1 overflow-x-auto rounded-2xl border border-outline-variant/40 bg-surface-container-lowest p-1.5 shadow-sm" aria-label="Bagian detail pengajuan">
    @foreach(['summary' => ['Ringkasan', 'dashboard'], 'documents' => ['Berkas', 'folder_open'], 'application' => ['Form Permohonan', 'picture_as_pdf'], 'history' => ['Riwayat Approval', 'history'], 'payment' => ['Pembayaran', 'payments']] as $tab => [$label, $icon])
        <a href="{{ route('admin.pengajuan.show', ['booking' => $booking, 'tab' => $tab]) }}"
           class="inline-flex min-w-max items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold {{ $activeTab === $tab ? 'bg-secondary text-on-secondary shadow-sm' : 'text-on-surface-variant hover:bg-surface-container' }}"
           @if($activeTab === $tab) aria-current="page" @endif>
            <span class="material-symbols-outlined text-lg">{{ $icon }}</span>{{ $label }}
        </a>
    @endforeach
</nav>

@if($activeTab === 'summary')
    @if($conflicts && array_sum($conflicts) > 0)
        <div class="mb-5 rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900" role="alert">
            <strong>⚠ Konflik Jadwal</strong>
            <p class="mt-1">{{ $conflicts['pending'] }} pengajuan lain, {{ $conflicts['held'] }} hold aktif, {{ $conflicts['booked'] }} booking terisi, {{ $conflicts['blocked'] }} blokir fasilitas. Periksa ulang sebelum memutuskan; sistem juga memeriksa saat tombol persetujuan ditekan.</p>
        </div>
    @endif
    <div class="grid gap-5 xl:grid-cols-3">
        <div class="space-y-5 xl:col-span-2">
            <x-admin.panel title="Ringkasan Pengajuan" description="Informasi utama yang dibutuhkan untuk menilai permohonan.">
                <dl class="grid gap-px bg-outline-variant/30 sm:grid-cols-2">
                    @foreach([
                        ['Pemohon', $booking->guestApplicant?->institution_name ?? $booking->organization?->name ?? $booking->user?->name ?? '—'],
                        ['Penanggung jawab', $booking->guestApplicant?->name ?? $booking->user?->name ?? '—'],
                        ['Kontak PIC', $booking->guestApplicant?->email ?? $booking->user?->email ?? '—'],
                        ['Fasilitas', $booking->facility?->name ?? '—'],
                        ['Lokasi', $booking->facility?->location ?? 'Belum ditentukan'],
                        ['Mulai', $booking->start_at?->format('d M Y · H.i').' WIB'],
                        ['Selesai', $booking->end_at?->format('d M Y · H.i').' WIB'],
                        ['Jumlah peserta', $booking->participant_count ? number_format($booking->participant_count, 0, ',', '.').' orang' : 'Belum diisi'],
                        ['Tipe pemohon', str($booking->applicant_type)->headline()],
                    ] as [$label, $value])
                        <div class="bg-surface-container-lowest p-5">
                            <dt class="text-xs font-bold uppercase tracking-wide text-outline">{{ $label }}</dt>
                            <dd class="mt-2 font-semibold text-on-surface">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </x-admin.panel>

            <x-admin.panel title="Deskripsi Kegiatan">
                <div class="space-y-4 p-5 text-sm leading-7 text-on-surface-variant">
                    <div><p class="font-semibold text-on-surface">Tujuan</p><p>{{ $booking->purpose ?: 'Tujuan kegiatan belum diisi.' }}</p></div>
                    <div><p class="font-semibold text-on-surface">Deskripsi</p><p>{{ $booking->event_description ?: 'Deskripsi kegiatan belum diisi.' }}</p></div>
                </div>
            </x-admin.panel>
        </div>

        <div class="space-y-5">
            <x-admin.panel title="Progres Persetujuan" description="{{ $booking->approvals->where('status', 'approved')->count() }} dari {{ $booking->approvals->count() }} tahap selesai">
                <ol class="space-y-0 p-5">
                    @forelse($booking->applicant_type === 'organization' ? $booking->approvals->where('document_version', $booking->document_version) : $booking->approvals as $approval)
                        @php
                            $current = $approval->status === 'pending' && $approval->assigned_at;
                            $reviewer = $booking->applicant_type === 'organization' && $current
                                ? app(\App\Services\Booking\ApprovalRecipientResolver::class)->recipients($approval)->first() : null;
                            $missing = $booking->applicant_type === 'organization' && $current && ! $reviewer;
                            $acting = $reviewer ? app(\App\Services\Booking\OrganizationApprovalService::class)->actingPosition($approval, $reviewer) : null;
                            $effectiveRole = match ($acting) {
                                'vice_chair' => 'Wakil Ketua Organisasi',
                                'bem_vice_president' => 'Wakil Presiden BEM',
                                default => $booking->applicant_type === 'organization' ? $approval->step_name : str($approval->role_name)->headline(),
                            };
                        @endphp
                        <li class="relative flex gap-3 pb-5 last:pb-0">
                            @unless($loop->last)<span class="absolute left-3 top-6 h-full w-px bg-outline-variant"></span>@endunless
                            <span class="relative z-10 grid size-6 shrink-0 place-items-center rounded-full {{ $approval->status === 'approved' ? 'bg-emerald-500 text-white' : ($approval->status === 'pending' ? 'bg-secondary text-on-secondary' : 'bg-surface-container-high text-outline') }}">
                                <span class="material-symbols-outlined text-sm">{{ $approval->status === 'approved' ? 'check' : 'more_horiz' }}</span>
                            </span>
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-on-surface">{{ $approval->step_name }}</p>
                                <p class="mt-0.5 text-xs text-on-surface-variant">{{ $effectiveRole }}</p>
                                <p class="mt-1 text-xs font-semibold {{ $missing ? 'text-rose-700' : 'text-on-surface-variant' }}">{{ $missing ? 'Peninjau berwenang belum tersedia' : ($current ? 'Menunggu keputusan saat ini' : match ($approval->status) { 'waiting' => 'Menunggu giliran', 'revision' => 'Perlu revisi', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', default => ucfirst($approval->status) }) }}</p>
                                @if($missing)<a href="{{ route('admin.organizations.authorities.index', ['tab' => 'positions', 'organization_id' => $booking->organization_id]) }}" class="mt-1 block text-xs font-semibold text-secondary underline">Periksa penugasan jabatan</a>@endif
                            </div>
                        </li>
                    @empty
                        <p class="text-sm text-on-surface-variant">Tahapan approval belum dibuat.</p>
                    @endforelse
                </ol>
            </x-admin.panel>

            @php($activeBauApproval = $booking->approvals->first(fn ($approval) => $approval->role_name === 'bau' && $approval->status === 'pending' && $approval->assigned_at))
            @if($activeBauApproval)
                <a href="{{ route('approval.review', $activeBauApproval) }}" class="flex w-full items-center justify-center rounded-full bg-secondary px-5 py-3 text-sm font-bold text-on-secondary shadow-sm transition-colors hover:bg-secondary/90">
                    {{ $booking->guestApplicant ? 'Review dan putuskan pembayaran' : 'Tinjau berkas dan putuskan' }}
                </a>
            @endif

            <x-admin.panel title="Kelengkapan">
                <div class="grid grid-cols-2 gap-3 p-5">
                    <div class="rounded-xl bg-surface-container p-3"><p class="text-xs text-outline">Berkas</p><p class="mt-1 text-xl font-bold">{{ $booking->documents->count() }}</p></div>
                    <div class="rounded-xl bg-surface-container p-3"><p class="text-xs text-outline">Disposisi</p><p class="mt-1 text-xl font-bold">{{ $booking->dispositions->count() }}</p></div>
                </div>
            </x-admin.panel>
        </div>
    </div>
@elseif($activeTab === 'documents')
    <x-admin.panel title="Berkas Pengajuan" description="Dokumen hanya dimuat atau diunduh ketika dipilih.">
        @forelse($booking->documents as $document)
            <div class="flex flex-col gap-3 border-b border-outline-variant/40 px-5 py-4 last:border-b-0 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex min-w-0 items-center gap-3">
                    <span class="material-symbols-outlined grid size-10 shrink-0 place-items-center rounded-xl bg-secondary-fixed text-secondary">description</span>
                    <div class="min-w-0"><p class="truncate font-semibold text-on-surface">{{ $document->original_name }}</p><p class="mt-1 text-xs text-on-surface-variant">{{ str($document->document_type)->headline() }}</p></div>
                </div>
                <a href="{{ route('booking.documents.download', $document) }}" class="inline-flex h-9 items-center justify-center gap-2 rounded-xl bg-surface-container px-3 text-xs font-bold text-on-surface-variant hover:bg-secondary hover:text-on-secondary">
                    <span class="material-symbols-outlined text-base">download</span>Unduh berkas
                </a>
            </div>
        @empty
            <x-admin.empty-state class="m-5" icon="folder_off" title="Belum ada berkas" description="Pemohon belum mengunggah dokumen untuk pengajuan ini." />
        @endforelse
    </x-admin.panel>
@elseif($activeTab === 'application')
    <x-admin.panel title="Form Permohonan PDF"><div class="p-5">@if($form = $booking->documents->where('document_type', 'application_form')->last())<a class="font-bold text-secondary" href="{{ route('booking.documents.download', $form) }}">Unduh Form Permohonan {{ $booking->booking_code }}</a>@else<p>PDF permohonan belum tersedia.</p>@endif</div></x-admin.panel>
@elseif($activeTab === 'payment')
    <x-admin.panel title="Pembayaran & Invoice"><div class="space-y-4 p-5">
        @if($invoice = $booking->invoices->first())
            <p><strong>{{ $invoice->invoice_number }}</strong> · {{ $invoice->billable_days }} hari × Rp {{ number_format((float)$invoice->daily_rate, 0, ',', '.') }} = <strong>Rp {{ number_format((float)$invoice->total, 0, ',', '.') }}</strong></p>
            <p>Status invoice: {{ $invoice->status }} · Pembayaran: {{ $invoice->payment?->status ?? 'belum tersedia' }} · Batas: {{ $invoice->due_at?->format('d M Y H:i') }} WIB</p>
            <p>Status email: {{ match($invoice->email_status) {
                'sent' => 'Diterima transport SMTP (sent — bukan jaminan masuk inbox)',
                'simulated' => 'Simulasi lokal/non-SMTP (simulated — belum dikirim via SMTP)',
                'blocked' => 'Diblokir kebijakan/kuota email (blocked)',
                'sending' => 'Sedang diproses/menunggu konfirmasi worker (sending)',
                'uncertain' => 'Status tidak pasti — perlu verifikasi operator (uncertain)',
                'waiting_verification' => 'Menunggu verifikasi email pemohon (waiting_verification)',
                'failed' => 'Gagal dikirim (failed)',
                default => $invoice->email_status,
            } }} @if($invoice->email_sent_at) · {{ $invoice->email_sent_at->format('d M Y H:i') }} WIB @endif</p>
            @if($invoice->email_status === 'waiting_verification')<p class="rounded-lg bg-amber-50 p-3 text-sm text-amber-800">Pemohon belum membuka tautan verifikasi email. Invoice tetap tersimpan dan email tagihan akan dikirim setelah alamat diverifikasi.</p>@endif
            @if($invoice->email_status === 'simulated')<p class="rounded-lg bg-amber-50 p-3 text-sm text-amber-800">Email diproses saat transport simulasi aktif sehingga belum terkirim melalui SMTP nyata.</p>@endif
            @if($invoice->email_status === 'uncertain')<p class="rounded-lg bg-red-50 p-3 text-sm text-red-800"><strong>Perlu verifikasi manual:</strong> {{ $invoice->email_error ?: 'Proses terhenti saat/setelah transmisi SMTP.' }} Pastikan pemohon belum menerima email sebelum mengirim ulang.</p>@endif
            @if(in_array($invoice->email_status, ['failed', 'blocked'], true))<p class="rounded-lg bg-amber-50 p-3 text-sm text-amber-800">Status email ({{ $invoice->email_status }}): {{ $invoice->email_error }}</p>@endif
            @if($invoice->status === 'issued' && in_array($invoice->email_status, ['failed', 'simulated', 'blocked', 'uncertain'], true))
                <form method="POST" action="{{ route('admin.invoices.resend', $invoice) }}" class="space-y-2">
                    @csrf
                    @if($invoice->email_status === 'uncertain')
                        <label class="flex items-center gap-2 text-xs text-red-700"><input type="checkbox" name="confirm_uncertain_resend" value="1" required> Saya telah memverifikasi pemohon belum menerima email tagihan ini.</label>
                    @endif
                    <button class="rounded-xl bg-secondary px-4 py-2 text-sm font-semibold text-on-secondary">Kirim Ulang Email Invoice</button>
                </form>
            @endif
            @if($invoice->status === 'issued' && !in_array($invoice->payment?->status, ['paid', 'paid_late'], true))<form method="POST" action="{{ route('admin.invoices.void', $invoice) }}" data-confirm="Batalkan invoice ini? Status tagihan tidak dapat dikembalikan." data-confirm-title="Batalkan Invoice" data-confirm-variant="danger" data-confirm-ok="Ya, Batalkan Invoice" class="flex flex-wrap gap-2"><input name="reason" required minlength="10" maxlength="1000" placeholder="Alasan pembatalan" class="rounded-xl border border-outline-variant px-3 py-2 text-sm"><button class="rounded-xl bg-red-600 px-4 py-2 text-sm font-semibold text-white">Batalkan Invoice</button></form>@endif
        @else
            <p>Belum ada invoice. Tagihan hanya diterbitkan setelah verifikasi BAU dan persetujuan Wadir II.</p>
            @if($booking->guestApplicant && $booking->facility?->code === config('sifora.graha_facility_code') && $booking->status === 'awaiting_payment' && $booking->payment_due_at?->isFuture() && $booking->payments->isEmpty() && $booking->approvals->where('role_name', 'bau')->where('status', 'approved')->isNotEmpty() && $booking->approvals->where('role_name', 'leadership')->where('status', 'approved')->isNotEmpty())
                <form method="POST" action="{{ route('admin.invoices.recover', $booking) }}" data-confirm="Terbitkan invoice untuk pengajuan lama ini? Pastikan jadwal dan persetujuan sudah benar." data-confirm-title="Pulihkan Invoice" data-confirm-variant="confirm" data-confirm-ok="Ya, Terbitkan">@csrf<button class="rounded-xl bg-secondary px-4 py-2 text-sm font-semibold text-on-secondary">Pulihkan Invoice yang Hilang</button></form>
            @endif
            @if($booking->guestApplicant && $booking->facility?->code === config('sifora.graha_facility_code'))<p class="rounded-lg bg-amber-50 p-3 text-sm text-amber-800">Pastikan tarif harian resmi Graha telah disahkan Wadir II sebelum memutuskan tahap akhir.</p>@endif
        @endif
    </div></x-admin.panel>
@else
    <div class="grid gap-5 lg:grid-cols-2">
        <x-admin.panel title="Riwayat Status" description="Perubahan status pengajuan yang tercatat.">
            <div class="divide-y divide-outline-variant/40">
                @forelse($booking->statusHistories as $history)
                    <div class="px-5 py-4"><div class="flex items-center justify-between gap-3"><x-admin.status-badge :status="$history->new_status" /><span class="text-xs text-outline">{{ $history->created_at?->format('d M Y · H.i') }}</span></div><p class="mt-2 text-sm text-on-surface-variant">{{ $history->note ?: 'Status pengajuan diperbarui.' }}</p></div>
                @empty
                    <x-admin.empty-state class="m-5" icon="history" title="Belum ada riwayat status" />
                @endforelse
            </div>
        </x-admin.panel>
        <x-admin.panel title="Riwayat Persetujuan" description="Keputusan dan catatan setiap tahapan.">
            <div class="divide-y divide-outline-variant/40">
                @forelse($booking->approvals as $approval)
                    <div class="px-5 py-4"><div class="flex items-center justify-between gap-3"><p class="font-bold text-on-surface">{{ $approval->step_order }}. {{ $approval->step_name }}</p><x-admin.status-badge :status="$approval->status" /></div><p class="mt-2 text-sm text-on-surface-variant">{{ $approval->note ?: 'Belum ada catatan keputusan.' }}</p></div>
                @empty
                    <x-admin.empty-state class="m-5" icon="fact_check" title="Belum ada riwayat persetujuan" />
                @endforelse
            </div>
        </x-admin.panel>
    </div>
@endif
@endsection
