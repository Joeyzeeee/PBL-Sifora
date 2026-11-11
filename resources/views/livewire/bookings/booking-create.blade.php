<div class="max-w-5xl mx-auto space-y-6">

    <!-- Header Breadcrumb & Judul -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-4 border-b border-surface-container-high/60">
        <div>
            <div class="flex items-center gap-2 text-xs font-semibold text-secondary uppercase tracking-wider mb-1">
                <span class="material-symbols-outlined text-[16px]">edit_calendar</span>
                <span>SIFORA &bull; Modul Reservasi</span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-on-surface">Formulir Pengajuan Fasilitas Kampus</h1>
            <p class="text-xs sm:text-sm text-on-surface-variant mt-0.5">
                Lengkapi rincian kegiatan, jadwal, dan berkas persyaratan secara valid sebelum diajukan ke alur verifikasi.
            </p>
        </div>

        <a href="{{ route('peminjaman.track') }}" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border border-outline-variant/60 bg-surface-container-lowest text-on-surface text-xs font-semibold hover:bg-surface-container transition-all shadow-sm self-start md:self-auto">
            <span class="material-symbols-outlined text-[18px]">receipt_long</span>
            <span>Lihat Pengajuan Saya</span>
        </a>
    </div>

    <!-- Alert Flash & Validasi Global -->
    @if ($errors->has('general'))
        <div class="p-4 rounded-xl bg-error-container text-on-error-container flex items-start gap-3 shadow-sm">
            <span class="material-symbols-outlined text-[22px] shrink-0">error</span>
            <div class="text-xs sm:text-sm font-medium">
                {{ $errors->first('general') }}
            </div>
        </div>
    @endif

    <form wire:submit.prevent="submit" class="space-y-6">

        @if($isExternal)
            <div class="rounded-2xl border border-outline-variant/40 bg-surface-container-lowest p-4 shadow-sm">
                <p class="mb-3 text-xs font-bold uppercase tracking-wider text-on-surface-variant">Tahap {{ $step }} dari 3</p>
                <ol class="grid grid-cols-3 gap-2 text-center text-xs font-semibold">
                    @foreach([1 => 'Fasilitas & pemohon', 2 => 'Jadwal & kegiatan', 3 => 'Berkas & kirim'] as $number => $label)
                        <li class="rounded-xl px-2 py-3 {{ $step === $number ? 'bg-secondary text-on-secondary' : ($step > $number ? 'bg-emerald-50 text-emerald-700' : 'bg-surface-container text-on-surface-variant') }}">{{ $number }}. {{ $label }}</li>
                    @endforeach
                </ol>
            </div>
        @endif

        @if(!$isExternal || $step === 1)

        <!-- 1. PILIH FASILITAS -->
        <div class="bg-surface-container-lowest rounded-2xl p-5 sm:p-6 border border-outline-variant/40 shadow-sm space-y-4">
            <div class="flex items-center gap-2.5 pb-3 border-b border-surface-container-high/50">
                <div class="w-8 h-8 rounded-lg bg-secondary-fixed text-on-secondary-fixed flex items-center justify-center font-bold text-xs">
                    1
                </div>
                <div class="flex flex-col">
                    <h2 class="text-sm sm:text-base font-bold text-on-surface">Pilih Fasilitas Kampus</h2>
                    <span class="text-xs text-on-surface-variant">Tentukan sarana/gedung yang akan digunakan untuk kegiatan</span>
                </div>
            </div>

            <div class="space-y-3">
                <label for="facility_id" class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant">
                    Fasilitas <span class="text-error">*</span>
                </label>
                <select 
                    id="facility_id" 
                    wire:model.live="facility_id"
                    class="w-full h-11 px-3.5 rounded-xl border border-outline-variant/60 bg-surface text-on-surface text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-secondary/20 focus:border-secondary transition-all"
                >
                    <option value="">-- Pilih Fasilitas Kampus --</option>
                    @foreach($facilities as $f)
                        <option value="{{ $f->id }}">
                            {{ $f->name }} &bull; Kapasitas {{ number_format($f->capacity) }} org &bull; {{ $f->priceLabel() }}
                        </option>
                    @endforeach
                </select>
                @error('facility_id') <span class="text-xs text-error font-medium block">{{ $message }}</span> @enderror
            </div>

            <!-- Preview Fasilitas Terpilih -->
            @if($selectedFacility)
                <div class="mt-4 p-4 rounded-xl bg-surface-container-low/60 border border-surface-container-high/80 flex flex-col md:flex-row gap-4">
                    <div class="relative w-full md:w-36 h-28 rounded-lg overflow-hidden bg-surface-container flex-shrink-0 flex items-center justify-center">
                        <div class="absolute inset-0 flex flex-col items-center justify-center text-on-surface-variant">
                            <span class="material-symbols-outlined text-[32px]">apartment</span>
                            <span class="text-[10px] mt-1">Fasilitas</span>
                        </div>
                        @if($selectedFacility->primaryImageUrl())
                            <img src="{{ $selectedFacility->primaryImageUrl() }}" alt="{{ $selectedFacility->name }}" onerror="this.remove()" class="relative z-10 w-full h-full object-cover">
                        @endif
                    </div>
                    <div class="flex-1 space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="text-sm sm:text-base font-bold text-on-surface">{{ $selectedFacility->name }}</h3>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $selectedFacility->requires_payment ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
                                {{ $selectedFacility->priceLabel() }}
                            </span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 text-xs text-on-surface-variant pt-1">
                            <div class="flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-[16px] text-secondary">pin_drop</span>
                                <span>{{ $selectedFacility->location ?? 'Area Kampus' }}</span>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-[16px] text-secondary">groups</span>
                                <span>Maks. {{ number_format($selectedFacility->capacity) }} Peserta</span>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-[16px] text-secondary">schedule</span>
                                <span>{{ $selectedFacility->hoursLabel() }}</span>
                            </div>
                        </div>
                        @if($selectedFacility->terms)
                            <div class="pt-2 text-[11px] text-on-surface-variant border-t border-surface-container-high/50">
                                <strong>Ketentuan Fasilitas:</strong> {{ Str::limit($selectedFacility->terms, 160) }}
                            </div>
                        @endif
                    </div>
                </div>
            @endif
        </div>

        <!-- 2. PEMOHON & KEWENANGAN ORGANISASI -->
        <div class="bg-surface-container-lowest rounded-2xl p-5 sm:p-6 border border-outline-variant/40 shadow-sm space-y-4">
            <div class="flex items-center gap-2.5 pb-3 border-b border-surface-container-high/50">
                <div class="w-8 h-8 rounded-lg bg-secondary-fixed text-on-secondary-fixed flex items-center justify-center font-bold text-xs">
                    2
                </div>
                <div class="flex flex-col">
                    <h2 class="text-sm sm:text-base font-bold text-on-surface">Tipe Pengajuan &amp; Kewenangan</h2>
                    <span class="text-xs text-on-surface-variant">Tentukan identitas pemohon dan legalitas perwakilan</span>
                </div>
            </div>

            @if($isExternal)
                <div class="p-3.5 rounded-xl bg-surface-container-low text-xs text-on-surface-variant flex items-center gap-2.5">
                    <span class="material-symbols-outlined text-[20px] text-secondary">business</span>
                    <div>
                        <strong class="text-on-surface">Akun Mitra Eksternal:</strong> Pengajuan otomatis dicatat sebagai pemohon pihak luar (eksternal).
                    </div>
                </div>
                <div class="mt-4 space-y-2">
                    <label for="partner_organization_id" class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant">Organisasi kampus pendamping (opsional)</label>
                    <select id="partner_organization_id" wire:model="partner_organization_id" class="w-full h-11 px-3.5 rounded-xl border border-outline-variant/60 bg-surface text-on-surface text-xs sm:text-sm">
                        <option value="">Tidak ada pendamping</option>
                        @foreach($partnerOrganizations as $org)
                            <option value="{{ $org->id }}">{{ $org->name }}</option>
                        @endforeach
                    </select>
                    <p class="text-xs text-on-surface-variant">Dosen pembimbing organisasi pendamping akan ikut meninjau setelah BAU.</p>
                    @error('partner_organization_id') <span class="block text-xs font-medium text-error">{{ $message }}</span> @enderror
                </div>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <label class="relative flex items-start gap-3 p-3.5 rounded-xl border {{ $applicant_type === 'student' ? 'border-secondary bg-secondary-fixed/20 shadow-sm' : 'border-outline-variant/60 hover:bg-surface-container-low' }} cursor-pointer transition-all">
                        <input type="radio" wire:model.live="applicant_type" value="student" class="mt-0.5 text-secondary focus:ring-secondary">
                        <div class="flex flex-col">
                            <span class="text-xs sm:text-sm font-bold text-on-surface">Pribadi / Mahasiswa</span>
                            <span class="text-[11px] text-on-surface-variant">Untuk kegiatan akademik perorangan atau kelompok belajar</span>
                        </div>
                    </label>

                    <label class="relative flex items-start gap-3 p-3.5 rounded-xl border {{ $applicant_type === 'organization' ? 'border-secondary bg-secondary-fixed/20 shadow-sm' : 'border-outline-variant/60 hover:bg-surface-container-low' }} {{ $leadOrganizations->isEmpty() ? 'opacity-60 cursor-not-allowed bg-surface-container-low/40' : 'cursor-pointer' }} transition-all">
                        <input type="radio" wire:model.live="applicant_type" value="organization" {{ $leadOrganizations->isEmpty() ? 'disabled' : '' }} class="mt-0.5 text-secondary focus:ring-secondary">
                        <div class="flex flex-col">
                            <div class="flex items-center gap-2">
                                <span class="text-xs sm:text-sm font-bold text-on-surface">Organisasi Mahasiswa (Ormawa)</span>
                                @if($leadOrganizations->isEmpty())
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-amber-100 text-amber-800 text-[10px] font-bold">
                                        <span class="material-symbols-outlined text-[12px]">lock</span> Terkunci
                                    </span>
                                @endif
                            </div>
                            <span class="text-[11px] text-on-surface-variant">Hanya dapat dipilih oleh Ketua / Penanggung Jawab aktif</span>
                        </div>
                    </label>
                </div>
                @error('applicant_type') <span class="text-xs text-error font-medium block">{{ $message }}</span> @enderror

                @if($leadOrganizations->isEmpty())
                    <div class="mt-2 p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs flex items-start gap-2.5 shadow-sm">
                        <span class="material-symbols-outlined text-[20px] text-amber-600 shrink-0">info</span>
                        <div>
                            <strong class="font-bold">Opsi Ormawa Terkunci:</strong>
                            <span>Anda saat ini tidak terdaftar sebagai Ketua atau Penanggung Jawab pada organisasi mahasiswa aktif manapun. Sesuai kebijakan kampus, hanya Ketua / PJ yang berwenang mengajukan peminjaman atas nama Ormawa.</span>
                        </div>
                    </div>
                @else
                    @if($applicant_type === 'organization')
                        <div class="space-y-2 pt-2">
                            <label for="organization_id" class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant">
                                Pilih Organisasi yang Diwakili <span class="text-error">*</span>
                            </label>
                            <select 
                                id="organization_id" 
                                wire:model.live="organization_id"
                                class="w-full h-11 px-3.5 rounded-xl border border-outline-variant/60 bg-surface text-on-surface text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-secondary/20 focus:border-secondary transition-all"
                            >
                                <option value="">-- Pilih Organisasi --</option>
                                @foreach($leadOrganizations as $org)
                                    <option value="{{ $org->id }}">
                                        {{ $org->name }} ({{ $org->abbreviation ?? $org->name }})
                                    </option>
                                @endforeach
                            </select>
                            @error('organization_id') <span class="text-xs text-error font-medium block">{{ $message }}</span> @enderror
                        </div>
                    @endif
                @endif

            @endif
        </div>

        @if($isExternal)
            <div class="flex justify-end"><button type="button" wire:click="nextStep" class="rounded-xl bg-secondary px-5 py-2.5 text-sm font-semibold text-on-secondary">Lanjut ke jadwal <span aria-hidden="true">→</span></button></div>
        @endif
        @endif

        @if(!$isExternal || $step === 2)
        <!-- 3. WAKTU & JADWAL (DENGAN PENGECEKAN BENTROK REAL-TIME) -->
        <div class="bg-surface-container-lowest rounded-2xl p-5 sm:p-6 border border-outline-variant/40 shadow-sm space-y-4">
            <div class="flex items-center gap-2.5 pb-3 border-b border-surface-container-high/50">
                <div class="w-8 h-8 rounded-lg bg-secondary-fixed text-on-secondary-fixed flex items-center justify-center font-bold text-xs">
                    3
                </div>
                <div class="flex flex-col">
                    <h2 class="text-sm sm:text-base font-bold text-on-surface">Jadwal &amp; Waktu Penggunaan</h2>
                    <span class="text-xs text-on-surface-variant">Sistem otomatis memeriksa bentrok dan jam operasional fasilitas</span>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="space-y-1.5">
                    <label for="booking_date" class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant">
                        Tanggal Penggunaan <span class="text-error">*</span>
                    </label>
                    <input 
                        type="date" 
                        id="booking_date" 
                        wire:model.live="booking_date"
                        min="{{ date('Y-m-d') }}"
                        class="w-full h-11 px-3.5 rounded-xl border border-outline-variant/60 bg-surface text-on-surface text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-secondary/20 focus:border-secondary transition-all"
                    />
                    @error('booking_date') <span class="text-xs text-error font-medium block">{{ $message }}</span> @enderror
                </div>

                <div class="space-y-1.5">
                    <label for="start_time" class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant">
                        Jam Mulai <span class="text-error">*</span>
                    </label>
                    <input 
                        type="time" 
                        id="start_time" 
                        wire:model.live="start_time"
                        class="w-full h-11 px-3.5 rounded-xl border border-outline-variant/60 bg-surface text-on-surface text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-secondary/20 focus:border-secondary transition-all"
                    />
                    @error('start_time') <span class="text-xs text-error font-medium block">{{ $message }}</span> @enderror
                </div>

                <div class="space-y-1.5">
                    <label for="end_time" class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant">
                        Jam Selesai <span class="text-error">*</span>
                    </label>
                    <input 
                        type="time" 
                        id="end_time" 
                        wire:model.live="end_time"
                        class="w-full h-11 px-3.5 rounded-xl border border-outline-variant/60 bg-surface text-on-surface text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-secondary/20 focus:border-secondary transition-all"
                    />
                    @error('end_time') <span class="text-xs text-error font-medium block">{{ $message }}</span> @enderror
                </div>
            </div>

            @if(!$isExternal)
                <div class="space-y-1.5">
                    <label for="additional_dates_input" class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant">
                        Tanggal Tambahan / Kegiatan Berulang (Opsional)
                    </label>
                    <input
                        type="text"
                        id="additional_dates_input"
                        wire:model.live.debounce.400ms="additional_dates_input"
                        placeholder="Contoh: 2026-12-08, 2026-12-15 (pisahkan koma jika lebih dari 1 sesi)"
                        class="w-full h-11 px-3.5 rounded-xl border border-outline-variant/60 bg-surface text-on-surface text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-secondary/20 focus:border-secondary transition-all"
                    />
                    <p class="text-[11px] text-on-surface-variant">Setiap sesi tanggal yang ditambahkan akan diperiksa ketersediaannya secara terpisah dan dijadwalkan pemeliharaan pasca-acara.</p>
                </div>
            @endif

            <!-- Banner Validasi Real-Time Status Slot -->
            @if($scheduleStatus === 'available')
                <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-center gap-2.5">
                    <span class="material-symbols-outlined text-[20px] text-emerald-600">check_circle</span>
                    <span class="font-semibold">{{ $scheduleMessage }}</span>
                </div>
            @elseif($scheduleStatus === 'conflict' || $scheduleStatus === 'error')
                <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs flex items-center gap-2.5">
                    <span class="material-symbols-outlined text-[20px] text-rose-600">block</span>
                    <span class="font-semibold">{{ $scheduleMessage }}</span>
                </div>
            @endif

            @error('schedule')
                <div class="p-3 rounded-xl bg-error-container text-on-error-container text-xs font-medium">
                    {{ $message }}
                </div>
            @enderror
        </div>

        <!-- 4. RINCIAN KEGIATAN & PESERTA -->
        <div class="bg-surface-container-lowest rounded-2xl p-5 sm:p-6 border border-outline-variant/40 shadow-sm space-y-4">
            <div class="flex items-center gap-2.5 pb-3 border-b border-surface-container-high/50">
                <div class="w-8 h-8 rounded-lg bg-secondary-fixed text-on-secondary-fixed flex items-center justify-center font-bold text-xs">
                    4
                </div>
                <div class="flex flex-col">
                    <h2 class="text-sm sm:text-base font-bold text-on-surface">Rincian Kegiatan</h2>
                    <span class="text-xs text-on-surface-variant">Informasi lengkap kegiatan untuk dasar persetujuan pimpinan</span>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2 space-y-1.5">
                    <label for="event_name" class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant">
                        Nama Kegiatan <span class="text-error">*</span>
                    </label>
                    <input 
                        type="text" 
                        id="event_name" 
                        wire:model="event_name"
                        placeholder="Contoh: Seminar Nasional Teknologi &amp; Workshop Web"
                        class="w-full h-11 px-3.5 rounded-xl border border-outline-variant/60 bg-surface text-on-surface text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-secondary/20 focus:border-secondary transition-all"
                    />
                    @error('event_name') <span class="text-xs text-error font-medium block">{{ $message }}</span> @enderror
                </div>

                <div class="space-y-1.5">
                    <label for="participant_count" class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant">
                        Perkiraan Jumlah Peserta <span class="text-error">*</span>
                    </label>
                    <input 
                        type="number" 
                        id="participant_count" 
                        wire:model="participant_count"
                        min="1"
                        placeholder="Contoh: 150"
                        class="w-full h-11 px-3.5 rounded-xl border border-outline-variant/60 bg-surface text-on-surface text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-secondary/20 focus:border-secondary transition-all"
                    />
                    @error('participant_count') <span class="text-xs text-error font-medium block">{{ $message }}</span> @enderror
                </div>

                <div class="space-y-1.5">
                    <label for="activity_context" class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant">
                        Konteks Kegiatan <span class="text-error">*</span>
                    </label>
                    <select 
                        id="activity_context" 
                        wire:model="activity_context"
                        class="w-full h-11 px-3.5 rounded-xl border border-outline-variant/60 bg-surface text-on-surface text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-secondary/20 focus:border-secondary transition-all"
                    >
                        <option value="academic">Akademik / Pembelajaran</option>
                        <option value="organization">Kegiatan Ormawa / Kemahasiswaan</option>
                        <option value="internal">Internal Kampus</option>
                        <option value="external">Kerjasama Mitra Eksternal</option>
                    </select>
                    @error('activity_context') <span class="text-xs text-error font-medium block">{{ $message }}</span> @enderror
                </div>

                <div class="md:col-span-2 space-y-1.5">
                    <label for="purpose" class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant">
                        Tujuan Peminjaman <span class="text-error">*</span>
                    </label>
                    <textarea 
                        id="purpose" 
                        wire:model="purpose"
                        rows="2"
                        placeholder="Jelaskan tujuan diselenggarakannya kegiatan ini..."
                        class="w-full p-3 rounded-xl border border-outline-variant/60 bg-surface text-on-surface text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-secondary/20 focus:border-secondary transition-all"
                    ></textarea>
                    @error('purpose') <span class="text-xs text-error font-medium block">{{ $message }}</span> @enderror
                </div>

                <div class="md:col-span-2 space-y-1.5">
                    <label for="event_description" class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant">
                        Deskripsi / Rundown Singkat (Opsional)
                    </label>
                    <textarea 
                        id="event_description" 
                        wire:model="event_description"
                        rows="2"
                        placeholder="Tambahkan detail ringkas agenda bila diperlukan..."
                        class="w-full p-3 rounded-xl border border-outline-variant/60 bg-surface text-on-surface text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-secondary/20 focus:border-secondary transition-all"
                    ></textarea>
                    @error('event_description') <span class="text-xs text-error font-medium block">{{ $message }}</span> @enderror
                </div>
            </div>

            <!-- Checkbox Parameter Tambahan -->
            <div class="pt-2 grid grid-cols-1 sm:grid-cols-2 gap-3 border-t border-surface-container-high/40">
                <label class="flex items-start gap-2.5 cursor-pointer">
                    <input type="checkbox" wire:model="has_external_partner" class="mt-0.5 rounded text-secondary focus:ring-secondary">
                    <div class="flex flex-col text-xs">
                        <span class="font-bold text-on-surface">Melibatkan Pihak Luar / Mitra</span>
                        <span class="text-[11px] text-on-surface-variant">Centang jika mengundang narasumber luar, sponsor, atau peserta eksternal</span>
                    </div>
                </label>

                <label class="flex items-start gap-2.5 cursor-pointer">
                    <input type="checkbox" wire:model="is_commercial" class="mt-0.5 rounded text-secondary focus:ring-secondary">
                    <div class="flex flex-col text-xs">
                        <span class="font-bold text-on-surface">Kegiatan Bersifat Komersial / Berbayar</span>
                        <span class="text-[11px] text-on-surface-variant">Centang jika kegiatan memungut biaya tiket/pendaftaran dari peserta</span>
                    </div>
                </label>
            </div>
        </div>

        @if($isExternal)
            <div class="flex justify-between gap-3"><button type="button" wire:click="previousStep" class="rounded-xl bg-surface-container px-5 py-2.5 text-sm font-semibold text-on-surface">Kembali</button><button type="button" wire:click="nextStep" class="rounded-xl bg-secondary px-5 py-2.5 text-sm font-semibold text-on-secondary">Lanjut ke berkas <span aria-hidden="true">→</span></button></div>
        @endif
        @endif

        @if(!$isExternal || $step === 3)
        <!-- 5. DOKUMEN PENDUKUNG -->
        <div class="bg-surface-container-lowest rounded-2xl p-5 sm:p-6 border border-outline-variant/40 shadow-sm space-y-4">
            <div class="flex items-center gap-2.5 pb-3 border-b border-surface-container-high/50">
                <div class="w-8 h-8 rounded-lg bg-secondary-fixed text-on-secondary-fixed flex items-center justify-center font-bold text-xs">
                    5
                </div>
                <div class="flex flex-col">
                    <h2 class="text-sm sm:text-base font-bold text-on-surface">Dokumen Pendukung</h2>
                    <span class="text-xs text-on-surface-variant">Lampirkan proposal kegiatan atau berkas pendukung (Maks. 5 MB per file, PDF/Gambar)</span>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label for="proposal_file" class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant">
                        Proposal Kegiatan (PDF / Gambar, Maks. 2 MB)
                    </label>
                    <input 
                        type="file" 
                        id="proposal_file" 
                        wire:model="proposal_file"
                        accept=".pdf,.jpg,.jpeg,.png"
                        class="w-full text-xs text-on-surface file:mr-3 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-secondary-fixed file:text-on-secondary-fixed hover:file:bg-secondary file:cursor-pointer transition-all border border-outline-variant/60 rounded-xl bg-surface p-1.5"
                    />
                    <div wire:loading wire:target="proposal_file" class="text-[11px] text-secondary font-medium flex items-center gap-1">
                        <span class="material-symbols-outlined text-[14px] animate-spin">refresh</span> Mengunggah berkas...
                    </div>
                    @if ($proposal_file)
                        <div class="mt-1.5 p-2 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-center justify-between">
                            <div class="flex items-center gap-1.5 truncate">
                                <span class="material-symbols-outlined text-[16px] text-emerald-600">check_circle</span>
                                <span class="font-medium truncate">{{ $proposal_file->getClientOriginalName() }}</span>
                            </div>
                            <span class="text-[10px] font-bold bg-emerald-200 text-emerald-800 px-1.5 py-0.5 rounded shrink-0">Siap Diunggah</span>
                        </div>
                    @endif
                    @error('proposal_file') <span class="text-xs text-error font-medium block">{{ $message }}</span> @enderror
                </div>

                <div class="space-y-1.5">
                    <label for="supporting_files" class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant">
                        Berkas Tambahan (Surat Pengantar / Rundown, Maks. 2 MB)
                    </label>
                    <input 
                        type="file" 
                        id="supporting_files" 
                        wire:model="supporting_files"
                        multiple
                        accept=".pdf,.jpg,.jpeg,.png"
                        class="w-full text-xs text-on-surface file:mr-3 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-surface-container-high file:text-on-surface hover:file:bg-surface-container-highest file:cursor-pointer transition-all border border-outline-variant/60 rounded-xl bg-surface p-1.5"
                    />
                    <div wire:loading wire:target="supporting_files" class="text-[11px] text-secondary font-medium flex items-center gap-1">
                        <span class="material-symbols-outlined text-[14px] animate-spin">refresh</span> Mengunggah berkas...
                    </div>
                    @if (!empty($supporting_files))
                        <div class="mt-1.5 space-y-1">
                            @foreach ($supporting_files as $sFile)
                                <div class="p-1.5 rounded-lg bg-surface-container-low border border-surface-container-high text-xs text-on-surface flex items-center justify-between">
                                    <div class="flex items-center gap-1.5 truncate">
                                        <span class="material-symbols-outlined text-[16px] text-secondary">attachment</span>
                                        <span class="truncate">{{ $sFile->getClientOriginalName() }}</span>
                                    </div>
                                    <span class="text-[10px] text-emerald-700 font-bold">Siap</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                    @error('supporting_files.*') <span class="text-xs text-error font-medium block">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        <!-- 6. PERSETUJUAN & SUBMIT -->
        <div class="bg-surface-container-lowest rounded-2xl p-5 sm:p-6 border border-outline-variant/40 shadow-sm space-y-4">
            <label class="flex items-start gap-3 p-3 rounded-xl bg-surface-container-low cursor-pointer">
                <input type="checkbox" wire:model="terms_accepted" class="mt-0.5 rounded text-secondary focus:ring-secondary">
                <div class="flex flex-col text-xs text-on-surface">
                    <span class="font-bold">Pernyataan &amp; Persetujuan Ketentuan Fasilitas <span class="text-error">*</span></span>
                    <span class="text-[11px] text-on-surface-variant mt-0.5">
                        Saya menyatakan data yang diisi adalah benar, bersedia menjaga kebersihan serta ketertiban sarana kampus, dan mematuhi tata tertib peminjaman fasilitas Politeknik Negeri Malang.
                    </span>
                </div>
            </label>
            @error('terms_accepted') <span class="text-xs text-error font-medium block">{{ $message }}</span> @enderror

            <div class="flex items-center justify-end gap-3 pt-2">
                @if($isExternal)
                    <button type="button" wire:click="previousStep" class="px-5 py-2.5 rounded-xl border border-outline-variant/60 bg-surface text-on-surface text-xs sm:text-sm font-semibold">Kembali</button>
                @else
                    <a href="{{ route('peminjaman.track') }}" class="px-5 py-2.5 rounded-xl border border-outline-variant/60 bg-surface text-on-surface text-xs sm:text-sm font-semibold hover:bg-surface-container transition-all">Batal</a>
                @endif

                <button 
                    type="submit" 
                    wire:loading.attr="disabled"
                    wire:target="submit, proposal_file, supporting_files"
                    class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl bg-secondary text-on-secondary text-xs sm:text-sm font-semibold hover:bg-secondary-container transition-all shadow-sm disabled:opacity-50"
                >
                    <span wire:loading.remove wire:target="submit, proposal_file, supporting_files" class="material-symbols-outlined text-[18px]">send</span>
                    <span wire:loading wire:target="submit, proposal_file, supporting_files" class="material-symbols-outlined text-[18px] animate-spin">refresh</span>
                    <span>Kirim Pengajuan</span>
                </button>
            </div>
        </div>

        @endif

    </form>
</div>
