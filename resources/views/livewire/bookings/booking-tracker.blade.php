<div class="space-y-6">

    <!-- Flash Notification Alerts -->
    @if (session()->has('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-center justify-between shadow-sm">
            <div class="flex items-center gap-2.5 text-xs sm:text-sm font-semibold">
                <span class="material-symbols-outlined text-[20px] text-emerald-600">check_circle</span>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-700 hover:text-emerald-900">
                <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
        </div>
    @endif

    @if ($errorMessage || session()->has('error'))
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 flex items-center justify-between shadow-sm">
            <div class="flex items-center gap-2.5 text-xs sm:text-sm font-semibold">
                <span class="material-symbols-outlined text-[20px] text-rose-600">error</span>
                <span>{{ $errorMessage ?? session('error') }}</span>
            </div>
            <button type="button" wire:click="$set('errorMessage', null)" class="text-rose-700 hover:text-rose-900">
                <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
        </div>
    @endif


    <!-- TAMPILAN 1: DETAIL BOOKING & TRACKING TIMELINE -->
    @if ($selectedBooking)
        <div class="space-y-6">
            <!-- Navigasi Kembali -->
            <div class="flex items-center justify-between gap-4">
                <button 
                    wire:click="backToList"
                    class="inline-flex items-center gap-2 text-xs sm:text-sm font-semibold text-secondary hover:text-secondary-container transition-colors"
                >
                    <span class="material-symbols-outlined text-[18px]">arrow_back</span>
                    <span>Kembali ke Daftar Pengajuan</span>
                </button>

                <div class="flex items-center gap-2">
                    @if ($selectedBooking->isModifiable())
                        <button 
                            wire:click="openRevisionModal"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-semibold shadow-sm transition-all"
                        >
                            <span class="material-symbols-outlined text-[16px]">edit_document</span>
                            <span>Kirim Revisi</span>
                        </button>
                    @endif

                    @if ($selectedBooking->isCancellable())
                        <button 
                            wire:click="openCancelModal"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-error/40 text-error hover:bg-error-container/20 text-xs font-semibold transition-all"
                        >
                            <span class="material-symbols-outlined text-[16px]">cancel</span>
                            <span>Batalkan Pengajuan</span>
                        </button>
                    @endif
                </div>
            </div>

            <!-- Header Hero Card -->
            <div class="bg-surface-container-lowest rounded-2xl border border-outline-variant/40 shadow-sm overflow-hidden">
                <div class="p-5 sm:p-6 flex flex-col md:flex-row gap-6">
                    <div class="relative w-full md:w-56 h-36 rounded-xl overflow-hidden bg-surface-container flex-shrink-0 flex items-center justify-center">
                        <div class="absolute inset-0 flex flex-col items-center justify-center text-on-surface-variant">
                            <span class="material-symbols-outlined text-[40px]">apartment</span>
                            <span class="text-xs mt-1">Fasilitas Kampus</span>
                        </div>
                        @if($selectedBooking->facility?->primaryImageUrl())
                            <img src="{{ $selectedBooking->facility->primaryImageUrl() }}" alt="{{ $selectedBooking->facility->name }}" onerror="this.remove()" class="relative z-10 w-full h-full object-cover">
                        @endif
                    </div>

                    <div class="flex-1 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-lg bg-surface-container-high text-on-surface text-xs font-mono font-bold">
                                    {{ $selectedBooking->booking_code }}
                                </span>
                                @if($selectedBooking->organization)
                                    <span class="px-2.5 py-0.5 rounded-full bg-secondary-fixed text-on-secondary-fixed text-xs font-semibold">
                                        Ormawa: {{ $selectedBooking->organization->name }}
                                    </span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full bg-surface-container text-on-surface-variant text-xs font-semibold">
                                        Pengajuan Pribadi
                                    </span>
                                @endif
                            </div>

                            <!-- Badge Status Utama -->
                            @php
                                $statusBadge = match($selectedBooking->status) {
                                    'submitted' => ['bg' => 'bg-amber-100 text-amber-800', 'label' => 'Menunggu Verifikasi'],
                                    'in_review', 'under_review' => ['bg' => 'bg-blue-100 text-blue-800', 'label' => 'Sedang Ditinjau'],
                                    'revision_required' => ['bg' => 'bg-purple-100 text-purple-800', 'label' => 'Perlu Revisi'],
                                    'awaiting_payment' => ['bg' => 'bg-orange-100 text-orange-800', 'label' => 'Menunggu Pembayaran'],
                                    'approved' => ['bg' => 'bg-emerald-100 text-emerald-800', 'label' => 'Disetujui'],
                                    'rejected' => ['bg' => 'bg-rose-100 text-rose-800', 'label' => 'Ditolak'],
                                    'cancelled' => ['bg' => 'bg-slate-100 text-slate-800', 'label' => 'Dibatalkan'],
                                    default => ['bg' => 'bg-surface-container text-on-surface', 'label' => ucfirst($selectedBooking->status)],
                                };
                            @endphp
                            <span class="px-3 py-1 rounded-full text-xs font-bold {{ $statusBadge['bg'] }}">
                                {{ $statusBadge['label'] }}
                            </span>
                        </div>

                        <h1 class="text-xl sm:text-2xl font-bold text-on-surface tracking-tight">
                            {{ $selectedBooking->event_name }}
                        </h1>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs text-on-surface-variant pt-1 border-t border-surface-container-high/60">
                            <div class="flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-[18px] text-secondary">apartment</span>
                                <span class="font-medium text-on-surface">{{ $selectedBooking->facility?->name }}</span>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-[18px] text-secondary">event</span>
                                <span>{{ $selectedBooking->start_at->translatedFormat('d M Y') }} ({{ $selectedBooking->start_at->format('H:i') }} - {{ $selectedBooking->end_at->format('H:i') }} WIB)</span>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-[18px] text-secondary">groups</span>
                                <span>{{ number_format($selectedBooking->participant_count) }} Peserta</span>
                            </div>
                        </div>

                        @if ($selectedBooking->purpose)
                            <p class="text-xs text-on-surface-variant leading-relaxed">
                                <strong class="text-on-surface">Tujuan:</strong> {{ $selectedBooking->purpose }}
                            </p>
                        @endif

                        <!-- Notice Status Pembayaran (Jika Berbayar / Menahan Slot) -->
                        @if($selectedBooking->facility?->requires_payment || $selectedBooking->status === 'awaiting_payment')
                            <div class="p-3 rounded-xl bg-surface-container-low border border-surface-container-high text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="material-symbols-outlined text-[18px] text-secondary">payments</span>
                                    <span>Biaya Penggunaan: <strong class="text-on-surface">Rp {{ number_format($selectedBooking->price_amount ?? $selectedBooking->facility->rental_price, 0, ',', '.') }}</strong></span>
                                </div>
                                @if($selectedBooking->status === 'awaiting_payment' && $selectedBooking->payment_due_at)
                                    <span class="text-amber-700 font-semibold text-[11px]">
                                        Batas Waktu Bayar: {{ $selectedBooking->payment_due_at->translatedFormat('d M Y, H:i') }} WIB
                                    </span>
                                @endif
                            </div>
                        @endif

                        <!-- Surat Izin Jika Disetujui -->
                        @if($selectedBooking->status === 'approved' && $selectedBooking->applicant_type !== 'organization')
                            <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-xs flex items-center justify-between gap-3">
                                <div class="flex items-center gap-2 text-emerald-800 font-semibold">
                                    <span class="material-symbols-outlined text-[20px] text-emerald-600">verified</span>
                                    <span>Surat Izin Penggunaan Fasilitas Telah Terbit!</span>
                                </div>
                                <a href="{{ route('surat.izin') }}" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-[11px] shadow-sm transition-all">
                                    Lihat Surat Izin
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Grid 2 Kolom: Alur Persetujuan & Dokumen Pengajuan -->
            @if($selectedBooking->applicant_type === 'organization')
                @php
                    $orgWorkflow = app(\App\Services\Booking\OrganizationApprovalService::class);
                @endphp
                @if(! $orgWorkflow->isCanonical($selectedBooking))
                    <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">Alur organisasi lama belum lengkap. Pengajuan menunggu pemeriksaan BAU; Surat Izin tidak dapat terbit dari tahap lama.</div>
                @endif
                @if($selectedBooking->status === 'approved' && $orgWorkflow->isComplete($selectedBooking))
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">Seluruh persetujuan versi {{ $selectedBooking->document_version }} lengkap. Dokumen izin dapat diakses setelah diterbitkan melalui berkas pengajuan.</div>
                @endif
            @endif
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

                <!-- Kolom Kiri: Alur & Timeline Persetujuan (8 Kolom) -->
                <div class="lg:col-span-8 space-y-6">
                    <div class="bg-surface-container-lowest rounded-2xl p-5 sm:p-6 border border-outline-variant/40 shadow-sm space-y-4">
                        <div class="flex items-center justify-between pb-3 border-b border-surface-container-high/60">
                            <div class="flex items-center gap-2">
                                <span class="material-symbols-outlined text-[20px] text-secondary">alt_route</span>
                                <h2 class="text-sm sm:text-base font-bold text-on-surface">Alur Verifikasi &amp; Persetujuan</h2>
                            </div>
                            @php
                                $activeApprovals = $selectedBooking->applicant_type === 'organization'
                                    ? $selectedBooking->approvals->where('document_version', $selectedBooking->document_version)
                                    : $selectedBooking->approvals;
                            @endphp
                            <span class="text-xs text-on-surface-variant font-medium">{{ $activeApprovals->where('status', 'approved')->count() }} dari {{ $activeApprovals->count() }} Tahap Versi {{ $selectedBooking->document_version ?? 1 }} Selesai</span>
                        </div>

                        <!-- Stepper Cards -->
                        <div class="space-y-3">
                            @forelse($activeApprovals as $approval)
                                @php
                                    $isCurrent = $approval->status === 'pending' && $approval->assigned_at !== null;
                                    $reviewer = null;
                                    $missingReviewer = false;
                                    $unresolvedReviewer = false;
                                    $reviewerRole = $approval->step_name;
                                    if ($selectedBooking->applicant_type === 'organization' && $isCurrent) {
                                        $reviewer = app(\App\Services\Booking\ApprovalRecipientResolver::class)->recipients($approval)->first();
                                        $missingReviewer = $reviewer === null;
                                        $unresolvedReviewer = $orgWorkflow->hasUnresolvedReviewer($selectedBooking);
                                        if ($reviewer) {
                                            $acting = $orgWorkflow->actingPosition($approval, $reviewer);
                                            $reviewerRole = match ($acting) {
                                                'vice_chair' => 'Wakil Ketua Organisasi',
                                                'bem_vice_president' => 'Wakil Presiden BEM',
                                                default => $orgWorkflow->label($approval->role_name),
                                            };
                                        }
                                    }
                                    $stepState = match($approval->status) {
                                        'approved' => [
                                            'icon' => 'check_circle',
                                            'color' => 'text-emerald-600',
                                            'bg' => 'bg-emerald-50 border-emerald-200',
                                            'badge' => 'Disetujui',
                                            'badge_color' => 'bg-emerald-100 text-emerald-800',
                                        ],
                                        'rejected' => [
                                            'icon' => 'cancel',
                                            'color' => 'text-rose-600',
                                            'bg' => 'bg-rose-50 border-rose-200',
                                            'badge' => 'Ditolak',
                                            'badge_color' => 'bg-rose-100 text-rose-800',
                                        ],
                                        'revision' => [
                                            'icon' => 'edit_note',
                                            'color' => 'text-purple-700',
                                            'bg' => 'bg-purple-50 border-purple-200',
                                            'badge' => 'Perlu revisi',
                                            'badge_color' => 'bg-purple-100 text-purple-800',
                                        ],
                                        'pending' => [
                                            'icon' => $missingReviewer ? 'person_off' : 'hourglass_top',
                                            'color' => $missingReviewer ? 'text-rose-700' : 'text-amber-700',
                                            'bg' => $missingReviewer ? 'bg-rose-50 border-rose-200' : 'bg-amber-50 border-amber-200',
                                            'badge' => $unresolvedReviewer ? 'Memerlukan verifikasi kewenangan' : ($missingReviewer ? 'Peninjau belum tersedia' : ($isCurrent ? 'Sedang menunggu keputusan' : 'Menunggu giliran')),
                                            'badge_color' => $missingReviewer ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800',
                                        ],
                                        default => [
                                            'icon' => 'hourglass_top',
                                            'color' => 'text-amber-600',
                                            'bg' => 'bg-surface-container-low border-surface-container-high',
                                            'badge' => 'Menunggu giliran',
                                            'badge_color' => 'bg-amber-100 text-amber-800',
                                        ],
                                    };
                                @endphp

                                <div class="p-4 rounded-xl border {{ $stepState['bg'] }} flex items-start gap-3.5 transition-all">
                                    <div class="w-8 h-8 rounded-full bg-surface-container-lowest flex items-center justify-center shadow-sm shrink-0 {{ $stepState['color'] }}">
                                        <span class="material-symbols-outlined text-[20px]">{{ $stepState['icon'] }}</span>
                                    </div>
                                    <div class="flex-1 space-y-1">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <div class="flex items-center gap-2">
                                                <span class="text-xs font-bold text-on-surface-variant">Tahap {{ $approval->step_order }} @if($selectedBooking->applicant_type === 'organization') · Versi {{ $approval->document_version ?? 'lama' }} @endif:</span>
                                                <h3 class="text-xs sm:text-sm font-bold text-on-surface">{{ $approval->step_name }}</h3>
                                            </div>
                                            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $stepState['badge_color'] }}">
                                                {{ $stepState['badge'] }}
                                            </span>
                                        </div>

                                        <div class="text-[11px] text-on-surface-variant flex items-center gap-3">
                                            <span>Pihak Peninjau: <strong class="text-on-surface">{{ $reviewerRole }}</strong></span>
                                            @if($approval->deadline_at && $approval->status === 'pending')
                                                <span>&bull; Target Verifikasi: {{ $approval->deadline_at->translatedFormat('d M H:i') }}</span>
                                            @endif
                                            @if($approval->decided_at)
                                                <span>&bull; Diputuskan: {{ $approval->decided_at->translatedFormat('d M Y, H:i') }}</span>
                                                <span>&bull; {{ $approval->approver?->name }} ({{ $approval->position_snapshot ?? $reviewerRole }})</span>
                                            @endif
                                        </div>

                                        @if($missingReviewer)
                                            <p class="text-xs text-rose-800" role="status">{{ $unresolvedReviewer ? 'Informasi historis pengajuan belum cukup untuk menentukan peninjau yang berwenang. Hubungi Admin BAU untuk verifikasi; tahap ini tidak dapat dilewati.' : 'Belum ada peninjau dengan penugasan aktif yang sesuai. Hubungi Admin BAU untuk memeriksa cakupan dan masa berlaku penugasan; tahap ini tidak dapat dilewati.' }}</p>
                                            @if(auth()->user()?->hasRole('bau'))
                                                <a class="inline-block text-xs font-semibold text-secondary underline" href="{{ route('admin.organizations.authorities.index', ['tab' => 'positions', 'organization_id' => $selectedBooking->organization_id]) }}">Periksa penugasan jabatan</a>
                                            @endif
                                        @endif

                                        @if($approval->note)
                                            <div class="mt-2 p-2.5 rounded-lg bg-surface-container-lowest text-xs text-on-surface border border-outline-variant/30">
                                                <strong class="text-on-surface-variant text-[11px] block">Catatan Peninjau:</strong>
                                                {{ $approval->note }}
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <div class="p-6 text-center text-xs text-on-surface-variant">
                                    Alur verifikasi belum dikonfigurasi.
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <!-- Riwayat Perubahan Status (Audit Trail) -->
                    <div class="bg-surface-container-lowest rounded-2xl p-5 sm:p-6 border border-outline-variant/40 shadow-sm space-y-4">
                        <div class="flex items-center gap-2 pb-3 border-b border-surface-container-high/60">
                            <span class="material-symbols-outlined text-[20px] text-secondary">history</span>
                            <h2 class="text-sm sm:text-base font-bold text-on-surface">Riwayat Aktivitas &amp; Status</h2>
                        </div>

                        <div class="space-y-3">
                            @forelse($selectedBooking->statusHistories as $history)
                                <div class="flex items-start gap-3 text-xs">
                                    <div class="w-2 h-2 rounded-full bg-secondary mt-1.5 shrink-0"></div>
                                    <div class="flex-1">
                                        <div class="flex flex-wrap items-center justify-between gap-1">
                                            <span class="font-bold text-on-surface">Status: {{ ucfirst($history->new_status) }}</span>
                                            <span class="text-[11px] text-on-surface-variant">{{ $history->created_at?->translatedFormat('d M Y, H:i') }}</span>
                                        </div>
                                        @if($history->note)
                                            <p class="text-on-surface-variant mt-0.5">{{ $history->note }}</p>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <div class="text-xs text-on-surface-variant">Belum ada riwayat aktivitas.</div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <!-- Kolom Kanan: Dokumen Pengajuan (4 Kolom) -->
                <div class="lg:col-span-4 space-y-6">
                    <div class="bg-surface-container-lowest rounded-2xl p-5 border border-outline-variant/40 shadow-sm space-y-4">
                        <div class="flex items-center gap-2 pb-3 border-b border-surface-container-high/60">
                            <span class="material-symbols-outlined text-[20px] text-secondary">folder_open</span>
                            <h2 class="text-sm font-bold text-on-surface">Dokumen Terlampir</h2>
                        </div>

                        <div class="space-y-2.5">
                            @forelse($selectedBooking->documents as $doc)
                                <div class="p-3 rounded-xl bg-surface-container-low border border-surface-container-high flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <span class="material-symbols-outlined text-[22px] text-secondary shrink-0">description</span>
                                        <div class="flex flex-col min-w-0">
                                            <span class="text-xs font-semibold text-on-surface truncate" title="{{ $doc->original_name }}">
                                                {{ $doc->original_name }}
                                            </span>
                                            <span class="text-[10px] text-on-surface-variant uppercase">
                                                Tipe: {{ str_replace('_', ' ', $doc->document_type) }}
                                            </span>
                                        </div>
                                    </div>

                                    @if($doc->document_type === 'surat_izin' && $selectedBooking->applicant_type === 'organization' && ($selectedBooking->status !== 'approved' || ! $orgWorkflow->isComplete($selectedBooking)))
                                        <span class="text-xs font-semibold text-amber-800">Izin ditahan sampai semua tahap sah</span>
                                    @else
                                    <div class="flex items-center gap-1.5 shrink-0">
                                        <a
                                            href="{{ route('booking.documents.download', ['document' => $doc, 'preview' => 1]) }}"
                                            target="_blank"
                                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-surface-container hover:bg-secondary hover:text-on-secondary text-secondary text-xs font-semibold transition-all shadow-sm"
                                            title="Pratinjau Dokumen di Browser"
                                        >
                                            <span class="material-symbols-outlined text-[15px]">visibility</span>
                                            <span>Pratinjau</span>
                                        </a>
                                        <a
                                            href="{{ route('booking.documents.download', $doc) }}"
                                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-surface-container-high hover:bg-secondary hover:text-on-secondary text-on-surface text-xs font-semibold transition-all shadow-sm"
                                            title="Unduh Berkas PDF"
                                        >
                                            <span class="material-symbols-outlined text-[15px]">download</span>
                                            <span>Unduh</span>
                                        </a>
                                    </div>
                                    @endif
                                </div>
                            @empty
                                <div class="p-4 text-center text-xs text-on-surface-variant bg-surface-container-low/50 rounded-xl">
                                    Tidak ada dokumen terlampir pada pengajuan ini.
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <!-- Informasi Kontak Petugas -->
                    <div class="bg-surface-container-low rounded-2xl p-5 border border-surface-container-high/60 space-y-3">
                        <div class="flex items-center gap-2 text-xs font-bold text-on-surface">
                            <span class="material-symbols-outlined text-[18px] text-secondary">support_agent</span>
                            <span>Butuh Bantuan Koordinasi?</span>
                        </div>
                        <p class="text-xs text-on-surface-variant leading-relaxed">
                            Hubungi Bagian Administrasi Umum &amp; Sarpras (BAU) di Gedung Kantor Pusat Polinema Lantai 1 untuk informasi jadwal dan konfirmasi teknis.
                        </p>
                    </div>
                </div>

            </div>
        </div>

    <!-- TAMPILAN 2: DAFTAR PENGAJUAN SAYA -->
    @else
        <div class="space-y-6">

            <!-- Tab Filter Status & Pencarian -->
            <div class="bg-surface-container-lowest rounded-2xl p-4 sm:p-5 border border-outline-variant/40 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
                
                <!-- Tab Menu -->
                <div class="flex flex-wrap items-center gap-1.5">
                    <button 
                        wire:click="$set('statusFilter', 'all')"
                        class="px-3.5 py-1.5 rounded-xl text-xs font-semibold transition-all {{ $statusFilter === 'all' ? 'bg-secondary text-on-secondary shadow-sm' : 'text-on-surface-variant hover:bg-surface-container' }}"
                    >
                        Semua
                    </button>
                    <button 
                        wire:click="$set('statusFilter', 'pending')"
                        class="px-3.5 py-1.5 rounded-xl text-xs font-semibold transition-all {{ $statusFilter === 'pending' ? 'bg-secondary text-on-secondary shadow-sm' : 'text-on-surface-variant hover:bg-surface-container' }}"
                    >
                        Menunggu Persetujuan
                    </button>
                    <button 
                        wire:click="$set('statusFilter', 'revision')"
                        class="px-3.5 py-1.5 rounded-xl text-xs font-semibold transition-all {{ $statusFilter === 'revision' ? 'bg-secondary text-on-secondary shadow-sm' : 'text-on-surface-variant hover:bg-surface-container' }}"
                    >
                        Perlu Revisi
                    </button>
                    <button 
                        wire:click="$set('statusFilter', 'approved')"
                        class="px-3.5 py-1.5 rounded-xl text-xs font-semibold transition-all {{ $statusFilter === 'approved' ? 'bg-secondary text-on-secondary shadow-sm' : 'text-on-surface-variant hover:bg-surface-container' }}"
                    >
                        Disetujui
                    </button>
                    <button 
                        wire:click="$set('statusFilter', 'history')"
                        class="px-3.5 py-1.5 rounded-xl text-xs font-semibold transition-all {{ $statusFilter === 'history' ? 'bg-secondary text-on-secondary shadow-sm' : 'text-on-surface-variant hover:bg-surface-container' }}"
                    >
                        Riwayat / Selesai
                    </button>
                </div>

                <!-- Input Cari & Tombol Buat Baru -->
                <div class="flex items-center gap-2.5">
                    <div class="relative w-full sm:w-64">
                        <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-on-surface-variant text-[18px]">search</span>
                        <input 
                            type="text" 
                            wire:model.live.debounce.300ms="search" 
                            placeholder="Cari kode atau nama kegiatan..."
                            class="w-full h-9 pl-9 pr-3 rounded-xl border border-outline-variant/60 bg-surface text-on-surface text-xs focus:outline-none focus:ring-2 focus:ring-secondary/20 focus:border-secondary transition-all"
                        />
                    </div>

                    <a href="{{ route('peminjaman.create') }}" class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-xl bg-secondary text-on-secondary text-xs font-semibold hover:bg-secondary-container transition-all shadow-sm shrink-0">
                        <span class="material-symbols-outlined text-[16px]">add</span>
                        <span>Buat Pengajuan</span>
                    </a>
                </div>
            </div>

            <!-- List Cards Booking -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @forelse($bookings as $booking)
                    @php
                        $badge = match($booking->status) {
                            'submitted' => ['bg' => 'bg-amber-100 text-amber-800', 'label' => 'Menunggu Verifikasi'],
                            'in_review' => ['bg' => 'bg-blue-100 text-blue-800', 'label' => 'Sedang Ditinjau'],
                            'revision_required' => ['bg' => 'bg-purple-100 text-purple-800', 'label' => 'Perlu Revisi'],
                            'awaiting_payment' => ['bg' => 'bg-orange-100 text-orange-800', 'label' => 'Menunggu Pembayaran'],
                            'approved' => ['bg' => 'bg-emerald-100 text-emerald-800', 'label' => 'Disetujui'],
                            'rejected' => ['bg' => 'bg-rose-100 text-rose-800', 'label' => 'Ditolak'],
                            'cancelled' => ['bg' => 'bg-slate-100 text-slate-800', 'label' => 'Dibatalkan'],
                            default => ['bg' => 'bg-surface-container text-on-surface', 'label' => ucfirst($booking->status)],
                        };
                    @endphp

                    <div class="bg-surface-container-lowest rounded-2xl p-5 border border-outline-variant/40 shadow-sm hover:border-secondary/50 transition-all flex flex-col justify-between space-y-4">
                        <div class="space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="px-2.5 py-0.5 rounded-md bg-surface-container text-on-surface font-mono text-xs font-bold">
                                    {{ $booking->booking_code }}
                                </span>
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $badge['bg'] }}">
                                    {{ $badge['label'] }}
                                </span>
                            </div>

                            <h3 class="text-sm sm:text-base font-bold text-on-surface line-clamp-1">
                                {{ $booking->event_name }}
                            </h3>

                            <div class="space-y-1 text-xs text-on-surface-variant">
                                <div class="flex items-center gap-1.5">
                                    <span class="material-symbols-outlined text-[16px] text-secondary">apartment</span>
                                    <span class="font-medium text-on-surface">{{ $booking->facility?->name }}</span>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <span class="material-symbols-outlined text-[16px] text-secondary">calendar_month</span>
                                    <span>{{ $booking->start_at->translatedFormat('d M Y') }} &bull; {{ $booking->start_at->format('H:i') }} - {{ $booking->end_at->format('H:i') }} WIB</span>
                                </div>
                            </div>
                        </div>

                        <div class="pt-3 border-t border-surface-container-high/60 flex items-center justify-between gap-2">
                            <div class="text-[11px] text-on-surface-variant">
                                @if($booking->organization)
                                    <span class="font-semibold text-secondary">Ormawa: {{ $booking->organization->name }}</span>
                                @else
                                    <span>Pribadi</span>
                                @endif
                            </div>

                            <button 
                                wire:click="selectBooking('{{ $booking->booking_code }}')"
                                class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-surface-container hover:bg-surface-container-high text-on-surface text-xs font-semibold transition-all"
                            >
                                <span>Lacak Status</span>
                                <span class="material-symbols-outlined text-[16px]">chevron_right</span>
                            </button>
                        </div>
                    </div>
                @empty
                    <div class="md:col-span-2 p-12 text-center bg-surface-container-lowest rounded-2xl border border-outline-variant/40 shadow-sm space-y-3">
                        <div class="w-12 h-12 rounded-full bg-surface-container text-on-surface-variant flex items-center justify-center mx-auto">
                            <span class="material-symbols-outlined text-[28px]">search_off</span>
                        </div>
                        <h4 class="text-sm font-bold text-on-surface">Tidak ada pengajuan ditemukan</h4>
                        <p class="text-xs text-on-surface-variant max-w-sm mx-auto">
                            Belum ada riwayat permohonan fasilitas yang cocok dengan filter yang Anda pilih.
                        </p>
                        <a href="{{ route('peminjaman.create') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-secondary text-on-secondary text-xs font-semibold hover:bg-secondary-container transition-all shadow-sm mt-2">
                            <span class="material-symbols-outlined text-[16px]">add_circle</span>
                            <span>Ajukan Peminjaman Baru</span>
                        </a>
                    </div>
                @endforelse
            </div>

            <!-- Pagination Links -->
            <div class="pt-2">
                {{ $bookings->links() }}
            </div>

        </div>
    @endif

    <!-- MODAL REVISI PENGAJUAN -->
    @if ($showRevisionModal)
        <div class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-surface-container-lowest rounded-2xl max-w-lg w-full p-6 shadow-xl border border-outline-variant/50 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-surface-container-high/60">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-[20px] text-amber-500">edit_document</span>
                        <h3 class="text-sm sm:text-base font-bold text-on-surface">Revisi Pengajuan Peminjaman</h3>
                    </div>
                    <button wire:click="$set('showRevisionModal', false)" class="text-on-surface-variant hover:text-on-surface">
                        <span class="material-symbols-outlined text-[20px]">close</span>
                    </button>
                </div>

                <form wire:submit.prevent="submitRevision" class="space-y-3">
                    <div class="space-y-1">
                        <label class="text-xs font-bold text-on-surface-variant">Nama Kegiatan <span class="text-error">*</span></label>
                        <input type="text" wire:model="revision_event_name" class="w-full h-10 px-3 rounded-xl border border-outline-variant/60 text-xs">
                        @error('revision_event_name') <span class="text-[11px] text-error">{{ $message }}</span> @enderror
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-bold text-on-surface-variant">Tujuan Peminjaman <span class="text-error">*</span></label>
                        <textarea wire:model="revision_purpose" rows="2" class="w-full p-2.5 rounded-xl border border-outline-variant/60 text-xs"></textarea>
                        @error('revision_purpose') <span class="text-[11px] text-error">{{ $message }}</span> @enderror
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-bold text-on-surface-variant">Deskripsi Tambahan</label>
                        <textarea wire:model="revision_description" rows="2" class="w-full p-2.5 rounded-xl border border-outline-variant/60 text-xs"></textarea>
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-bold text-on-surface-variant">Unggah Dokumen Perbaikan (Opsional, PDF/Gambar)</label>
                        <input type="file" wire:model="revision_document" class="w-full text-xs border border-outline-variant/60 rounded-xl p-1.5">
                        @error('revision_document') <span class="text-[11px] text-error">{{ $message }}</span> @enderror
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-surface-container-high/60">
                        <button type="button" wire:click="$set('showRevisionModal', false)" class="px-4 py-2 rounded-xl border border-outline-variant/60 text-xs font-semibold">
                            Batal
                        </button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-secondary text-on-secondary text-xs font-semibold shadow-sm">
                            Kirim Ulang Verifikasi
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- MODAL PEMBATALAN PENGAJUAN -->
    @if ($showCancelModal)
        <div class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-surface-container-lowest rounded-2xl max-w-md w-full p-6 shadow-xl border border-outline-variant/50 space-y-4">
                <div class="flex items-center gap-2.5 pb-2 text-rose-600">
                    <span class="material-symbols-outlined text-[24px]">warning</span>
                    <h3 class="text-sm sm:text-base font-bold text-on-surface">Konfirmasi Pembatalan</h3>
                </div>

                <p class="text-xs text-on-surface-variant leading-relaxed">
                    Apakah Anda yakin ingin membatalkan pengajuan ini? Slot jadwal yang sebelumnya ditahan akan dilepaskan kembali untuk pemohon lain.
                </p>

                <div class="space-y-1">
                    <label class="text-xs font-bold text-on-surface-variant">Alasan Pembatalan <span class="text-error">*</span></label>
                    <textarea wire:model="cancel_reason" rows="3" placeholder="Tuliskan alasan pembatalan..." class="w-full p-2.5 rounded-xl border border-outline-variant/60 text-xs"></textarea>
                    @error('cancel_reason') <span class="text-[11px] text-error">{{ $message }}</span> @enderror
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-surface-container-high/60">
                    <button type="button" wire:click="$set('showCancelModal', false)" class="px-4 py-2 rounded-xl border border-outline-variant/60 text-xs font-semibold">
                        Kembali
                    </button>
                    <button type="button" wire:click="confirmCancel" class="px-4 py-2 rounded-xl bg-error text-on-error text-xs font-semibold shadow-sm">
                        Ya, Batalkan Pengajuan
                    </button>
                </div>
            </div>
        </div>
    @endif

</div>
