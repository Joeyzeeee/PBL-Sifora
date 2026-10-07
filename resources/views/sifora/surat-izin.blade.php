@extends('layouts.sifora')

@section('title', "SIFORA Polinema")
@section('bodyClass', "bg-background font-body-md text-on-surface antialiased min-h-screen selection:bg-secondary-fixed selection:text-on-secondary-fixed")

@section('content')
<aside class="fixed left-0 top-0 h-full w-64 bg-surface-container-lowest shadow-[0_1px_8px_rgba(0,0,0,0.04)] z-50 flex flex-col justify-between select-none"><div class="flex flex-col"><div class="h-16 px-space-lg flex items-center gap-space-sm bg-surface-container-low"><img alt="Brand logo. - Primary color: #0f172a
- Font: plusJakartaSans
- Mode: light
- Roundness: rounded-sm
" class="h-8 w-auto object-contain" src="{{ asset('assets/sifora/logo.png') }}"/><div class="flex flex-col min-w-0"><span class="font-headline-sm text-headline-sm text-on-surface tracking-tight uppercase leading-none font-bold">SIFORA</span><span class="font-label-sm text-label-sm text-on-surface-variant truncate">Approval</span></div></div><div class="px-space-lg pt-space-md pb-space-xs sf-hide"><p class="font-label-sm text-label-sm uppercase tracking-wider text-outline font-semibold">HIERARKI &amp; ALUR PERSETUJUAN</p></div><nav class="px-space-sm space-y-1 mt-space-xs" data-active-classes="bg-secondary text-on-secondary shadow-sm font-semibold rounded-lg"><a class="flex items-center justify-between px-space-md py-space-sm rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-all group" data-path="dashboard" data-route-label="dashboard sarpras" href="{{ route('admin.dashboard') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">dashboard</span><span class="font-label-lg text-label-lg">Dashboard</span></div></a><a class="flex items-center justify-between px-space-md py-space-sm rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-all group" data-path="disposisi" data-route-label="disposisi sarpras" href="{{ route('admin.disposisi') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">move_up</span><span class="font-label-lg text-label-lg">Disposisi</span></div></a><a class="flex items-center justify-between px-space-md py-space-sm rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-all group" data-path="approval-dosen-pembina" data-route-label="approval dosen pembina" href="{{ route('admin.approval') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">how_to_reg</span><span class="font-label-lg text-label-lg">Dosen Pembina</span></div></a><a class="flex items-center justify-between px-space-md py-space-sm rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-all group" data-path="approval-wakil-direktur" data-route-label="approval wakil direktur" href="{{ route('admin.approval') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">verified_user</span><span class="font-label-lg text-label-lg">Wakil Direktur</span></div></a><a class="flex items-center justify-between px-space-md py-space-sm rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-all group" data-path="persetujuan-dokumen" data-route-label="persetujuan dokumen" href="{{ route('admin.approval') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">task_alt</span><span class="font-label-lg text-label-lg">Dokumen</span></div></a><a class="flex items-center justify-between px-space-md py-space-sm rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-all group" data-path="surat-izin-verifikasi" data-route-label="surat izin &amp; verifikasi" href="{{ route('surat-izin.show') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">workspace_premium</span><span class="font-label-lg text-label-lg">Surat Izin</span></div></a><a class="flex items-center justify-between px-space-md py-space-sm rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-all group" data-path="fasilitas" href="{{ route('admin.fasilitas') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">apartment</span><span class="font-label-lg text-label-lg">Fasilitas</span></div></a><a class="flex items-center justify-between px-space-md py-space-sm rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-all group" data-path="jadwal" href="{{ route('admin.dashboard') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">calendar_month</span><span class="font-label-lg text-label-lg">Jadwal</span></div></a><a class="flex items-center justify-between px-space-md py-space-sm rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-all group" data-path="maintenance" href="{{ route('admin.maintenance') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">build</span><span class="font-label-lg text-label-lg">Maintenance</span></div></a><a class="flex items-center justify-between px-space-md py-space-sm rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-all group" data-path="pengajuan" href="{{ route('admin.pengajuan') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">description</span><span class="font-label-lg text-label-lg">Pengajuan</span></div></a><a class="flex items-center justify-between px-space-md py-space-sm rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-all group" data-path="laporan" href="{{ route('admin.laporan') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">bar_chart</span><span class="font-label-lg text-label-lg">Laporan</span></div></a></nav></div><div class="sf-side-foot"><a class="sf-link" data-path="bantuan-sistem" data-route-label="bantuan sistem bau" href="{{ route('home') }}"><span class="material-symbols-outlined text-[20px]">help_center</span><span>Bantuan</span></a><a class="sf-link sf-link-danger" data-route-label="keluar / ganti role" href="{{ route('login') }}"><span class="material-symbols-outlined text-[20px]">logout</span><span>Keluar</span></a></div></aside><div class="pl-64 flex flex-col min-h-screen"><header class="fixed top-0 left-64 right-0 h-16 bg-surface-container-lowest/90 backdrop-blur-xl shadow-[0_1px_8px_rgba(0,0,0,0.04)] z-40 flex items-center justify-between px-space-lg gap-space-md"><div class="flex items-center flex-1 max-w-xl"><div class="relative w-full flex items-center"><span class="material-symbols-outlined absolute left-3 text-outline text-[20px] pointer-events-none">search</span><input class="w-full h-10 pl-10 pr-space-md bg-surface-container-low rounded-lg font-body-sm text-body-sm text-on-surface placeholder:text-outline focus:outline-none focus:ring-2 focus:ring-secondary/30 transition-all" placeholder="Cari pemohon, surat, SK" type="search"/></div></div><div class="flex items-center gap-space-md flex-shrink-0"><div class="hidden xl:flex items-center gap-1.5 px-space-sm py-1 rounded-full bg-surface-container font-label-sm text-label-sm text-on-surface-variant"><span class="w-2 h-2 rounded-full bg-secondary"></span><span>2025/2026 Ganjil</span></div><a class="inline-flex items-center gap-space-xs px-space-md h-10 rounded-lg bg-secondary text-on-secondary font-label-lg text-label-lg shadow-sm hover:bg-secondary-container transition-colors" data-route-label="tinjau berkas masuk" href="{{ route('admin.approval') }}"><span class="material-symbols-outlined text-[18px]">assignment_turned_in</span><span>Tinjau Berkas</span></a><div class="relative flex items-center"><button aria-label="Notifikasi" class="w-10 h-10 flex items-center justify-center rounded-lg bg-surface-container-low text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors relative" type="button"><span class="material-symbols-outlined text-[20px]">notifications</span><span class="absolute top-1.5 right-1.5 w-4 h-4 rounded-full bg-error text-on-error font-label-sm text-[10px] leading-none flex items-center justify-center font-bold">5</span></button></div><div class="h-8 w-px bg-surface-container-high hidden sm:block"></div><div class="flex items-center gap-space-sm pl-space-xs"><img alt="Profile" class="w-8 h-8 rounded-full object-cover shadow-sm" src="https://lh3.googleusercontent.com/aida-public/AB6AXuCi03lhtFRLLtGl5k-nFeSkoTA_YvBqw3rCjzYqIqJnJ5y6PdBSW6OmTwuoXnWfwYhXTwc-h-7n3abi9sn6AW4tp2xchoDyKWml70lXs0exdNHgrjZIDhCnQwJMvk8ZQyOWeZXqY6XTtyyVGc_-DnSp1OfDQj4DJjBbkC92Se1Gn9Jj4nzWocQUvLLDdONtiG-yYHRDo_c_Pq58VkrYLlfWM2_l6r47ql8601p0ibGjpFUbOOyyo5-I"/><div class="hidden md:flex flex-col text-left"><span class="font-label-md text-label-md text-on-surface font-semibold leading-tight">Prof. Dr. Eng. Supriyadi, M.T.</span></div></div></div></header><main class="flex-1 w-full pt-16 px-space-lg py-space-lg bg-background"><div class="flex flex-col w-full space-y-space-lg">
<!-- Top Utility & Metadata Action Bar -->
<div class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm flex flex-col xl:flex-row xl:items-center justify-between gap-space-md">
<div class="flex flex-col md:flex-row md:items-center gap-space-md">
<div class="w-12 h-12 rounded-xl bg-surface-container flex items-center justify-center text-secondary">
<span class="material-symbols-outlined text-[28px]" style="font-variation-settings: 'FILL' 1;">verified</span>
</div>
<div class="flex flex-col min-w-0">
<div class="flex flex-wrap items-center gap-space-xs mb-1">
<span class="font-label-sm text-label-sm text-outline tracking-wider uppercase">Nomor Surat Resmi</span>
<span class="font-label-md text-label-md text-on-surface font-mono font-bold bg-surface-container px-2 py-0.5 rounded">1842/PL2/BAU/SARPRAS/SIP/X/2025</span>
<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-surface-container text-on-tertiary-container font-label-sm text-label-sm font-semibold">
<span class="w-2 h-2 rounded-full bg-on-tertiary-container"></span>
            Surat Izin Resmi Diterbitkan &amp; Terverifikasi (Berlaku Aktif)
          </span>
</div>
<div class="flex items-center gap-space-sm text-on-surface-variant font-body-sm text-body-sm">
<span class="flex items-center gap-1">
<span class="material-symbols-outlined text-[16px] text-outline">domain</span> Graha Polinema (Main Auditorium)
          </span>
<span class="text-outline-variant">•</span>
<span class="flex items-center gap-1">
<span class="material-symbols-outlined text-[16px] text-outline">event</span> 28 Oktober 2025 (07.00 - 17.00 WIB)
          </span>
<span class="text-outline-variant">•</span>
<span class="flex items-center gap-1">
<span class="material-symbols-outlined text-[16px] text-outline">groups</span> Himpunan Mahasiswa Teknologi Informasi (HMTI)
          </span>
</div>
</div>
</div>
<!-- Actions -->
<div class="flex flex-wrap items-center gap-space-xs">
<button class="inline-flex items-center gap-1.5 px-space-md h-10 rounded-lg bg-secondary text-on-secondary font-label-lg text-label-lg shadow-sm hover:bg-secondary-container transition-all" id="btn-download" type="button">
<span class="material-symbols-outlined text-[18px]">download_for_offline</span>
<span>Unduh PDF Bertanda Tangan</span>
</button>
<button class="inline-flex items-center gap-1.5 px-space-md h-10 rounded-lg bg-surface-container text-on-surface font-label-lg text-label-lg hover:bg-surface-container-high transition-all" id="btn-print" type="button">
<span class="material-symbols-outlined text-[18px]">print</span>
<span>Cetak / Print</span>
</button>
<a class="inline-flex items-center gap-1.5 px-space-md h-10 rounded-lg bg-surface-container-low text-secondary font-label-lg text-label-lg hover:bg-surface-container transition-all" href="{{ route('verifikasi') }}" id="btn-verify">
<span class="material-symbols-outlined text-[18px]">qr_code_scanner</span>
<span>Verifikasi Integritas QR</span>
</a>
<button class="w-10 h-10 rounded-lg bg-surface-container-low text-on-surface-variant flex items-center justify-center hover:bg-surface-container transition-all" id="btn-share" title="Bagikan Dokumen" type="button">
<span class="material-symbols-outlined text-[18px]">share</span>
</button>
</div>
</div>
<!-- Interactive Alert Banner for Venue Security Gate -->
<div class="bg-surface-container-low rounded-xl p-space-md flex items-center justify-between gap-space-md">
<div class="flex items-center gap-space-sm">
<span class="material-symbols-outlined text-secondary text-[24px]">local_police</span>
<div>
<h4 class="font-headline-sm text-headline-sm text-on-surface">Validasi Akses Satuan Pengamanan (Satpam) Kampus</h4>
<p class="font-body-sm text-body-sm text-on-surface-variant">Tunjukkan lembar ini atau cetak dokumen lengkap dengan Digital Security QR Token kepada Petugas Jaga Pos Gerbang Graha saat loading peralatan dan hari pelaksanaan kegiatan.</p>
</div>
</div>
<div class="hidden md:flex items-center gap-space-sm">
<span class="px-2.5 py-1 bg-surface-container-lowest text-on-surface font-mono text-label-sm font-semibold rounded shadow-sm">PASS ID: #REQ-PLNM-1082</span>
</div>
</div>
<!-- Main Grid Layout: Document Viewer & Side Panel -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-space-lg items-start">
<!-- LEFT / CENTER: Official Printed Institutional Document (A4 Proportion Preview) -->
<div class="lg:col-span-8 flex flex-col items-center">
<div class="w-full bg-surface-container-lowest shadow-xl rounded-sm p-8 sm:p-12 md:p-14 relative text-on-surface flex flex-col font-['Plus_Jakarta_Sans'] select-text" style="min-height: 1120px;">
<!-- Faint Institutional Watermark -->
<div class="absolute inset-0 flex items-center justify-center pointer-events-none opacity-[0.03] overflow-hidden">
<span class="text-[120px] font-bold tracking-widest text-primary uppercase select-none transform -rotate-45">POLINEMA</span>
</div>
<!-- 1. KOP SURAT RESMI KEMENTERIAN & INSTITUSI -->
<div class="flex items-center justify-between gap-4 pb-3">
<!-- Institutional Logo Placeholder -->
<div class="w-24 h-24 flex-shrink-0 flex items-center justify-center p-1 bg-surface-container-low rounded-lg">
<img class="w-20 h-20 object-contain" data-alt="Official Indonesian Ministry of Higher Education and State Polytechnic of Malang coat of arms crest emblem insignia vector in clean high resolution monochrome blue style" src="https://lh3.googleusercontent.com/aida-public/AB6AXuBndn4js61yIpenEIHkIOeF13izdWoaxBwhRKVp3tZubDSM8N4CNOgUO-WR20SRnp5YRG87EfiewYys73YCLW4NT5Hxp5OsAFqPR9nRuCHfacEBL0vUwklgMU8P5nVnsGEm3ffZwcM2ms0KGppeSOaOXM91Ui4uj2hWhfz5TfQiDP4n1x3GRL-fxU6CosJdvkFHvwJI3HOhikyFIRHlepb3u8DJOIU4KPeJ27QmmaDCuaenoVuW3Ihq"/>
</div>
<!-- Letterhead Text -->
<div class="flex-1 text-center min-w-0">
<h5 class="font-label-sm text-label-sm text-on-surface tracking-widest uppercase font-bold leading-tight">
              KEMENTERIAN PENDIDIKAN TINGGI, SAINS, DAN TEKNOLOGI
            </h5>
<h2 class="font-headline-md text-headline-md font-extrabold text-on-surface uppercase tracking-normal leading-snug">
              POLITEKNIK NEGERI MALANG
            </h2>
<h4 class="font-label-md text-label-md font-bold text-on-surface-variant uppercase tracking-tight leading-snug">
              BAGIAN ADMINISTRASI UMUM DAN KEUANGAN (BAUK)
            </h4>
<p class="font-label-sm text-label-sm font-semibold text-secondary uppercase tracking-tight">
              SUB BAGIAN BARANG MILIK NEGARA (BMN) &amp; SARANA PRASARANA
            </p>
<p class="font-body-sm text-[11px] text-on-surface-variant leading-tight mt-1">
              Jl. Soekarno Hatta No. 9, Jatimulyo, Kec. Lowokwaru, Kota Malang, Jawa Timur 65141<br/>
              Laman: <span class="font-semibold text-secondary">www.polinema.ac.id</span> | Pos-el: <span class="font-semibold text-secondary">sarpras@polinema.ac.id</span>
</p>
</div>
<!-- Secondary Accreditation / Quality Seal -->
<div class="w-20 h-20 flex-shrink-0 hidden sm:flex flex-col items-center justify-center p-1 bg-surface-container-low rounded-lg text-center">
<span class="material-symbols-outlined text-secondary text-[32px]">workspace_premium</span>
<span class="font-label-sm text-[9px] font-bold text-outline uppercase leading-none mt-1">ISO 9001:2015</span>
</div>
</div>
<!-- Authentic Double Institutional Separator Bar -->
<div class="w-full my-2">
<div class="w-full h-1 bg-primary"></div>
<div class="w-full h-[1.5px] bg-primary mt-[2px]"></div>
</div>
<!-- 2. DOCUMENT TITLE & IDENTIFIERS -->
<div class="text-center my-6">
<h3 class="font-headline-md text-headline-md font-bold tracking-tight text-on-surface underline uppercase">
            SURAT IZIN PENGGUNAAN FASILITAS SARANA &amp; PRASARANA KAMPUS
          </h3>
<p class="font-label-md text-label-md text-on-surface-variant font-mono mt-1">
            Nomor: 1842/PL2/BAU/SARPRAS/SIP/X/2025
          </p>
</div>
<!-- 3. PREAMBLE & PERMIT STATEMENT -->
<p class="font-body-md text-body-md text-on-surface text-justify leading-relaxed mb-4">
          Berdasarkan permohonan peminjaman sarana prasarana melalui Sistem Terintegrasi SIFORA dengan nomor registrasi 
          <span class="font-mono font-bold text-secondary bg-surface-container px-1 py-0.5 rounded">#REQ-PLNM-1082</span> tertanggal 
          <span class="font-semibold">18 Oktober 2025</span>, serta setelah melalui tahapan evaluasi teknis operasional fasilitas kampus, 
          Koordinator Sarana Prasarana BAUK bersama Pimpinan Politeknik Negeri Malang dengan ini memberikan izin pemakaian fasilitas gedung dan peralatan kepada:
        </p>
<!-- 4. PERMIT DETAILS TABLE -->
<div class="w-full bg-surface-container-lowest rounded-lg mb-6 overflow-hidden shadow-sm">
<div class="grid grid-cols-1 md:grid-cols-12 text-body-sm text-on-surface">
<!-- Row 1 -->
<div class="md:col-span-4 bg-surface-container-low p-2.5 font-label-md text-label-md text-on-surface font-semibold flex items-center">
              Nama Organisasi / Pemohon
            </div>
<div class="md:col-span-8 p-2.5 bg-surface-container-lowest font-medium flex items-center gap-2">
<span class="font-bold text-on-surface">Himpunan Mahasiswa Teknologi Informasi (HMTI)</span>
<span class="px-2 py-0.5 rounded bg-surface-container text-secondary text-label-sm font-semibold">Ormawa Resmi</span>
</div>
<!-- Row 2 -->
<div class="md:col-span-4 bg-surface-container-low p-2.5 font-label-md text-label-md text-on-surface font-semibold flex items-center">
              Penanggung Jawab (PIC)
            </div>
<div class="md:col-span-8 p-2.5 bg-surface-container-lowest font-medium">
              Rizky Pratama <span class="font-mono text-outline font-normal">(NIM: 2241720099 / Ketua Umum HMTI)</span>
</div>
<!-- Row 3 -->
<div class="md:col-span-4 bg-surface-container-low p-2.5 font-label-md text-label-md text-on-surface font-semibold flex items-center">
              Dosen Pembina Pendamping
            </div>
<div class="md:col-span-8 p-2.5 bg-surface-container-lowest font-medium">
              Dr. Eng. Rosa Andrie Asmara, S.T., M.T. <span class="font-mono text-outline font-normal">(NIP: 198010102005011002)</span>
</div>
<!-- Row 4 -->
<div class="md:col-span-4 bg-surface-container-low p-2.5 font-label-md text-label-md text-on-surface font-semibold flex items-center">
              Nama Agenda Kegiatan
            </div>
<div class="md:col-span-8 p-2.5 bg-surface-container-lowest font-bold text-secondary">
              Seminar Nasional &amp; Expo Teknologi Informasi 2025 (SEMNASTI)
            </div>
<!-- Row 5 -->
<div class="md:col-span-4 bg-surface-container-low p-2.5 font-label-md text-label-md text-on-surface font-semibold flex items-center">
              Fasilitas yang Digunakan
            </div>
<div class="md:col-span-8 p-2.5 bg-surface-container-lowest font-semibold text-on-surface">
              Graha Polinema <span class="font-normal text-on-surface-variant">(Main Auditorium, Area Foyer Utama, &amp; Mezanin Lantai 2)</span>
</div>
<!-- Row 6 -->
<div class="md:col-span-4 bg-surface-container-low p-2.5 font-label-md text-label-md text-on-surface font-semibold flex items-center">
              Hari / Tanggal Pemakaian
            </div>
<div class="md:col-span-8 p-2.5 bg-surface-container-lowest font-medium">
              Selasa, 28 Oktober 2025
            </div>
<!-- Row 7 -->
<div class="md:col-span-4 bg-surface-container-low p-2.5 font-label-md text-label-md text-on-surface font-semibold flex items-center">
              Waktu / Sesi Pelaksanaan
            </div>
<div class="md:col-span-8 p-2.5 bg-surface-container-lowest font-medium flex items-center gap-2">
<span class="font-mono font-bold">Pukul 07.00 s.d. 17.00 WIB</span>
<span class="text-label-sm font-semibold bg-surface-container px-2 py-0.5 rounded text-outline">Durasi: 10 Jam Penuh</span>
</div>
<!-- Row 8 -->
<div class="md:col-span-4 bg-surface-container-low p-2.5 font-label-md text-label-md text-on-surface font-semibold flex items-center">
              Jumlah Estimasi Peserta
            </div>
<div class="md:col-span-8 p-2.5 bg-surface-container-lowest font-medium">
              1.500 Orang <span class="text-on-surface-variant font-normal">(Civitas Academica &amp; Peserta Eksternal)</span>
</div>
<!-- Row 9 -->
<div class="md:col-span-4 bg-surface-container-low p-2.5 font-label-md text-label-md text-on-surface font-semibold flex items-start">
              Fasilitas Penunjang Disetujui
            </div>
<div class="md:col-span-8 p-2.5 bg-surface-container-lowest">
<div class="flex flex-wrap gap-1.5">
<span class="px-2 py-0.5 rounded bg-surface-container text-on-surface text-label-sm font-medium">Tata Suara Gedung (10 kW Line-Array)</span>
<span class="px-2 py-0.5 rounded bg-surface-container text-on-surface text-label-sm font-medium">Sistem Pendingin Sentral (Central AC)</span>
<span class="px-2 py-0.5 rounded bg-surface-container text-on-surface text-label-sm font-medium">Rigging &amp; Panggung Utama</span>
<span class="px-2 py-0.5 rounded bg-surface-container text-on-surface text-label-sm font-medium">Genset Cadangan Siaga (80 kVA)</span>
<span class="px-2 py-0.5 rounded bg-surface-container text-on-surface text-label-sm font-medium">800 Unit Kursi Lipat Chitose</span>
<span class="px-2 py-0.5 rounded bg-surface-container text-on-surface text-label-sm font-medium">2 Unit Videotron P3 Indoor (8x4m)</span>
</div>
</div>
</div>
</div>
<!-- 5. TATA TERTIB & KETENTUAN PENGGUNAAN -->
<div class="mb-6">
<h5 class="font-label-lg text-label-lg font-bold text-on-surface uppercase mb-2 flex items-center gap-1.5">
<span class="material-symbols-outlined text-secondary text-[18px]">rule</span>
            Tata Tertib &amp; Ketentuan Penggunaan Sarana Prasarana
          </h5>
<ol class="list-decimal pl-5 space-y-1.5 font-body-sm text-body-sm text-on-surface leading-relaxed">
<li>
              Penyelenggara wajib menjaga ketertiban, kebersihan, estetika, dan keselamatan seluruh fasilitas serta sarana prasarana yang dipinjam selama kegiatan berlangsung.
            </li>
<li>
              Dilarang keras memaku, merekatkan lakban permanen pada dinding berperedam, serta dilarang memodifikasi instalasi elektrikal/beban daya panggung tanpa asistensi resmi dari Tim Teknisi Listrik BAUK.
            </li>
<li>
              Surat Izin Penggunaan Fasilitas (SIP) ini dan QR Security Pass wajib dikonfirmasikan dan ditunjukkan kepada Satuan Pengamanan (Satpam) di pos pintu masuk Graha Polinema sebelum memobilisasi peralatan.
            </li>
<li>
              Serah terima pengembalian fasilitas dalam kondisi bersih, tertata, dan berfungsi normal dilaksanakan maksimal pada hari yang sama (<span class="font-semibold">H+0</span>) pukul <span class="font-semibold">20.00 WIB</span> dengan penandatanganan Berita Acara bersama Koordinator Lapangan Graha.
            </li>
</ol>
</div>
<!-- 6. PENGESAHAN & BLOK TANDA TANGAN BERJENJANG (3 Kolom) -->
<div class="mt-4 pt-4 relative">
<!-- Institutional Stamp Overlay in Center -->
<div class="absolute left-1/2 top-10 transform -translate-x-1/2 pointer-events-none opacity-80 select-none z-10 flex items-center justify-center">
<div class="w-36 h-36 rounded-full border-2 border-secondary flex flex-col items-center justify-center p-2 text-center transform -rotate-12 bg-surface-container-lowest/40 backdrop-blur-[1px]">
<span class="text-[9px] font-bold text-secondary uppercase tracking-widest leading-none">POLITEKNIK NEGERI MALANG</span>
<span class="material-symbols-outlined text-secondary text-[28px] my-1">verified_user</span>
<span class="text-[8px] font-bold text-secondary uppercase tracking-wider leading-none">TTE SAH ELEKTRONIK</span>
<span class="text-[7px] text-secondary font-mono mt-0.5">SUB BAGIAN BMN &amp; SARPRAS</span>
</div>
</div>
<div class="text-right font-body-sm text-body-sm text-on-surface mb-6">
            Ditetapkan di: Malang<br/>
            Pada tanggal: 20 Oktober 2025
          </div>
<!-- 3-Column Hierarchy -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-6 text-center text-on-surface relative">
<!-- Kolom 1 (Kiri): Dosen Pembina -->
<div class="flex flex-col items-center justify-between h-44">
<div>
<p class="font-label-md text-label-md text-outline">Mengetahui,</p>
<p class="font-label-md text-label-md font-bold">Dosen Pembina Ormawa HMTI</p>
</div>
<div class="flex flex-col items-center py-1">
<div class="px-3 py-1 bg-surface-container-low rounded flex items-center gap-1.5 text-secondary">
<span class="material-symbols-outlined text-[16px]">fingerprint</span>
<span class="font-mono text-[10px] font-bold">TTE TERVERIFIKASI SISTEM</span>
</div>
<span class="text-[9px] text-outline font-mono mt-0.5">Ref: BS-2025-10-19/HM</span>
</div>
<div>
<p class="font-label-md text-label-md font-bold text-on-surface underline">Dr. Eng. Rosa Andrie Asmara, S.T., M.T.</p>
<p class="font-mono text-[11px] text-outline">NIP. 198010102005011002</p>
</div>
</div>
<!-- Kolom 2 (Tengah): Koordinator Sarpras BAUK -->
<div class="flex flex-col items-center justify-between h-44">
<div>
<p class="font-label-md text-label-md text-outline">Disetujui,</p>
<p class="font-label-md text-label-md font-bold">Koordinator Sarana &amp; BMN BAUK</p>
</div>
<div class="flex flex-col items-center py-1">
<div class="px-3 py-1 bg-surface-container-low rounded flex items-center gap-1.5 text-secondary">
<span class="material-symbols-outlined text-[16px]">fingerprint</span>
<span class="font-mono text-[10px] font-bold">TTE TERVERIFIKASI BAUK</span>
</div>
<span class="text-[9px] text-outline font-mono mt-0.5">Ref: BS-2025-10-20/SP</span>
</div>
<div>
<p class="font-label-md text-label-md font-bold text-on-surface underline">Ir. Bambang Sugiarto, M.T.</p>
<p class="font-mono text-[11px] text-outline">NIP. 196805121994031003</p>
</div>
</div>
<!-- Kolom 3 (Kanan): Wakil Direktur III -->
<div class="flex flex-col items-center justify-between h-44">
<div>
<p class="font-label-md text-label-md text-outline">Menyetujui,</p>
<p class="font-label-md text-label-md font-bold">a.n. Direktur Politeknik Negeri Malang</p>
<p class="font-label-sm text-[11px] text-on-surface-variant">Wakil Direktur Bidang Kemahasiswaan</p>
</div>
<div class="flex flex-col items-center py-1">
<div class="px-3 py-1 bg-surface-container-low rounded flex items-center gap-1.5 text-secondary">
<span class="material-symbols-outlined text-[16px]">verified</span>
<span class="font-mono text-[10px] font-bold">SERTIFIKASI ELEKTRONIK WADIR</span>
</div>
<span class="text-[9px] text-outline font-mono mt-0.5">Token: WD3-2025-AUTH-909</span>
</div>
<div>
<p class="font-label-md text-label-md font-bold text-on-surface underline">Dr. Eng. Anggit Murdani, S.T., M.Eng.</p>
<p class="font-mono text-[11px] text-outline">NIP. 197409252000121001</p>
</div>
</div>
</div>
</div>
<!-- 7. SECURITY QR VERIFIER & FOOTNOTE NOTICE -->
<div class="mt-8 pt-6 bg-surface-container-low rounded-lg p-4 flex flex-col sm:flex-row items-center justify-between gap-4">
<!-- QR Block -->
<div class="flex items-center gap-3">
<div class="w-20 h-20 bg-surface-container-lowest p-1.5 rounded shadow-sm flex items-center justify-center flex-shrink-0">
<!-- Realistic SVG QR Representation -->
<svg class="w-full h-full text-primary" fill="currentColor" viewbox="0 0 100 100">
<path d="M0,0 h35 v35 h-35 z M5,5 v25 h25 v-25 z M10,10 h15 v15 h-15 z"></path>
<path d="M65,0 h35 v35 h-35 z M70,5 v25 h25 v-25 z M75,10 h15 v15 h-15 z"></path>
<path d="M0,65 h35 v35 h-35 z M5,70 v25 h25 v-25 z M10,75 h15 v15 h-15 z"></path>
<rect height="15" width="8" x="42" y="10"></rect>
<rect height="8" width="8" x="52" y="5"></rect>
<rect height="8" width="16" x="42" y="30"></rect>
<rect height="8" width="15" x="10" y="42"></rect>
<rect height="16" width="8" x="30" y="42"></rect>
<rect height="10" width="10" x="45" y="45"></rect>
<rect height="8" width="12" x="65" y="42"></rect>
<rect height="18" width="10" x="85" y="45"></rect>
<rect height="25" width="8" x="42" y="65"></rect>
<rect height="8" width="15" x="55" y="60"></rect>
<rect height="15" width="15" x="75" y="70"></rect>
<rect height="10" width="12" x="55" y="80"></rect>
</svg>
</div>
<div class="flex flex-col">
<span class="font-label-sm text-label-sm uppercase font-bold text-on-surface">Pindai Validasi Keaslian Dokumen</span>
<span class="font-mono text-xs text-secondary font-semibold">VALID-PLNM-SIP-2025-1082</span>
<p class="font-body-sm text-[11px] text-on-surface-variant leading-tight max-w-sm mt-0.5">
                Pindai QR ini atau akses laman <span class="font-semibold text-secondary">sifora.polinema.ac.id/verify</span> untuk verifikasi digital di pos satpam gerbang kampus.
              </p>
</div>
</div>
<!-- Document Hash Integrity Meta -->
<div class="text-right sm:border-l border-outline-variant/30 sm:pl-4 flex flex-col justify-center">
<span class="font-label-sm text-[10px] text-outline uppercase font-semibold">SHA-256 Digital Checksum</span>
<span class="font-mono text-[10px] text-on-surface-variant truncate max-w-[200px]">e3b0c44298fc1c149afbf4c8996fb924</span>
<span class="font-label-sm text-[10px] text-on-surface-variant mt-1 font-semibold">Sistem SIFORA Politeknik Negeri Malang</span>
</div>
</div>
<!-- 8. FOOTNOTE LEGAL NOTICE -->
<p class="text-[10px] text-outline text-justify leading-normal mt-4">
          Catatan Hukum: Dokumen ini diterbitkan secara sah dan elektronik melalui Sistem Informasi Fasilitas dan Ruang Akademik (SIFORA) Politeknik Negeri Malang. Tanda tangan elektronik pada surat ini berstatus valid dan tersertifikasi untuk keperluan operasional internal institusi serta berkekuatan hukum prosedural penuh di seluruh lingkungan kampus Politeknik Negeri Malang.
        </p>
</div>
</div>
<!-- RIGHT: Operational Metadata, Facility Contacts & Approval Workflow Log -->
<div class="lg:col-span-4 space-y-space-md">
<!-- Facility Summary & Access Rules -->
<div class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm">
<div class="flex items-center justify-between pb-space-sm mb-space-sm">
<div class="flex items-center gap-space-xs">
<span class="material-symbols-outlined text-secondary text-[22px]">apartment</span>
<h3 class="font-headline-sm text-headline-sm text-on-surface">Spesifikasi Fasilitas Graha</h3>
</div>
<span class="px-2 py-0.5 rounded text-label-sm font-semibold bg-surface-container text-on-tertiary-container">Booked</span>
</div>
<div class="space-y-space-sm font-body-sm text-body-sm">
<div class="p-3 bg-surface-container-low rounded-lg flex items-center justify-between">
<div class="flex items-center gap-2">
<span class="material-symbols-outlined text-outline text-[20px]">meeting_room</span>
<div>
<p class="font-label-md text-label-md text-on-surface font-semibold">Kapasitas Gedung Utama</p>
<p class="font-body-sm text-body-sm text-on-surface-variant">Hingga 2.500 kursi duduk</p>
</div>
</div>
<span class="font-mono font-bold text-on-surface text-label-md">1.500 Tamu</span>
</div>
<div class="p-3 bg-surface-container-low rounded-lg flex items-center justify-between">
<div class="flex items-center gap-2">
<span class="material-symbols-outlined text-outline text-[20px]">bolt</span>
<div>
<p class="font-label-md text-label-md text-on-surface font-semibold">Suplai Beban Listrik Disetujui</p>
<p class="font-body-sm text-body-sm text-on-surface-variant">PLN Utama + Backup Genset</p>
</div>
</div>
<span class="font-mono font-bold text-secondary text-label-md">80 kVA</span>
</div>
<div class="p-3 bg-surface-container-low rounded-lg flex items-center justify-between">
<div class="flex items-center gap-2">
<span class="material-symbols-outlined text-outline text-[20px]">timer</span>
<div>
<p class="font-label-md text-label-md text-on-surface font-semibold">Toleransi Waktu Loading Alat</p>
<p class="font-body-sm text-body-sm text-on-surface-variant">H-1 Sebelum Pelaksanaan</p>
</div>
</div>
<span class="font-label-md text-label-md text-on-surface font-bold">19.00 - 23.00 WIB</span>
</div>
</div>
</div>
<!-- PIC & Urgent Contacts -->
<div class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm">
<h3 class="font-headline-sm text-headline-sm text-on-surface mb-space-sm flex items-center gap-space-xs">
<span class="material-symbols-outlined text-secondary text-[22px]">contact_phone</span>
          Kontak Darurat Sarpras Graha
        </h3>
<div class="space-y-space-xs">
<div class="p-3 bg-surface-container-low rounded-lg flex items-center justify-between">
<div class="flex items-center gap-2.5">
<div class="w-9 h-9 rounded-full bg-surface-container flex items-center justify-center text-on-surface font-bold text-label-md">
                HS
              </div>
<div>
<p class="font-label-md text-label-md text-on-surface font-semibold">Hendro Sudarsono, S.T.</p>
<p class="font-body-sm text-body-sm text-outline">Kepala Teknisi Sound &amp; Kelistrikan</p>
</div>
</div>
<a class="inline-flex items-center justify-center w-8 h-8 rounded bg-surface-container hover:bg-secondary hover:text-on-secondary transition-all" href="tel:081234567890" title="Hubungi">
<span class="material-symbols-outlined text-[18px]">call</span>
</a>
</div>
<div class="p-3 bg-surface-container-low rounded-lg flex items-center justify-between">
<div class="flex items-center gap-2.5">
<div class="w-9 h-9 rounded-full bg-surface-container flex items-center justify-center text-on-surface font-bold text-label-md">
                PG
              </div>
<div>
<p class="font-label-md text-label-md text-on-surface font-semibold">Pos Jaga Graha Polinema</p>
<p class="font-body-sm text-body-sm text-outline">Koordinator Satpam Pintu Barat</p>
</div>
</div>
<a class="inline-flex items-center justify-center w-8 h-8 rounded bg-surface-container hover:bg-secondary hover:text-on-secondary transition-all" href="tel:081234560000" title="Hubungi">
<span class="material-symbols-outlined text-[18px]">call</span>
</a>
</div>
</div>
</div>
<!-- Hierarchical Audit Log / Approval History -->
<div class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm">
<h3 class="font-headline-sm text-headline-sm text-on-surface mb-space-md flex items-center justify-between">
<span class="flex items-center gap-space-xs">
<span class="material-symbols-outlined text-secondary text-[22px]">history_edu</span>
            Histori Verifikasi Berjenjang
          </span>
<span class="font-label-sm text-label-sm text-outline">3 dari 3 Tahap</span>
</h3>
<div class="relative pl-6 space-y-5 before:content-[''] before:absolute before:left-2 before:top-2 before:bottom-2 before:w-0.5 before:bg-surface-container">
<!-- Step 1 -->
<div class="relative">
<span class="absolute -left-6 top-0.5 w-4 h-4 rounded-full bg-secondary flex items-center justify-center text-on-secondary text-[10px]">
              ✓
            </span>
<div class="flex flex-col">
<div class="flex items-center justify-between">
<span class="font-label-md text-label-md font-bold text-on-surface">Pengajuan oleh HMTI</span>
<span class="font-mono text-[11px] text-outline">18 Okt 2025, 09:14</span>
</div>
<p class="font-body-sm text-body-sm text-on-surface-variant">Rizky Pratama mengunggah proposal &amp; rincian sarpras.</p>
</div>
</div>
<!-- Step 2 -->
<div class="relative">
<span class="absolute -left-6 top-0.5 w-4 h-4 rounded-full bg-secondary flex items-center justify-center text-on-secondary text-[10px]">
              ✓
            </span>
<div class="flex flex-col">
<div class="flex items-center justify-between">
<span class="font-label-md text-label-md font-bold text-on-surface">Persetujuan Dosen Pembina</span>
<span class="font-mono text-[11px] text-outline">19 Okt 2025, 14:22</span>
</div>
<p class="font-body-sm text-body-sm text-on-surface-variant">Dr. Eng. Rosa Andrie membubuhkan TTE rekomendasi kegiatan.</p>
</div>
</div>
<!-- Step 3 -->
<div class="relative">
<span class="absolute -left-6 top-0.5 w-4 h-4 rounded-full bg-secondary flex items-center justify-center text-on-secondary text-[10px]">
              ✓
            </span>
<div class="flex flex-col">
<div class="flex items-center justify-between">
<span class="font-label-md text-label-md font-bold text-on-surface">Disposisi &amp; Cek Teknis BAUK</span>
<span class="font-mono text-[11px] text-outline">20 Okt 2025, 10:05</span>
</div>
<p class="font-body-sm text-body-sm text-on-surface-variant">Ir. Bambang Sugiarto memvalidasi ketersediaan ruang &amp; genset.</p>
</div>
</div>
<!-- Step 4 -->
<div class="relative">
<span class="absolute -left-6 top-0.5 w-4 h-4 rounded-full bg-secondary flex items-center justify-center text-on-secondary text-[10px]">
              ✓
            </span>
<div class="flex flex-col">
<div class="flex items-center justify-between">
<span class="font-label-md text-label-md font-bold text-on-surface">Surat Izin Resmi Diterbitkan</span>
<span class="font-mono text-[11px] text-outline">20 Okt 2025, 16:30</span>
</div>
<p class="font-body-sm text-body-sm text-on-surface-variant">Pengesahan a.n. Direktur oleh Dr. Eng. Anggit Murdani (Wadir III).</p>
</div>
</div>
</div>
</div>
<!-- Quick Delivery & Communication Card -->
<div class="bg-surface-container-low rounded-xl p-space-md space-y-space-sm">
<h4 class="font-headline-sm text-headline-sm text-on-surface flex items-center gap-space-xs">
<span class="material-symbols-outlined text-secondary text-[20px]">mark_email_read</span>
          Distribusi Salinan Dokumen
        </h4>
<p class="font-body-sm text-body-sm text-on-surface-variant">
          Salinan digital PDF terenkripsi dan QR Security Pass telah otomatis dikirimkan ke alamat email resmi terdaftar:
        </p>
<div class="p-2.5 bg-surface-container-lowest rounded-lg font-mono text-label-md text-on-surface flex items-center justify-between">
<span class="truncate">hmti@polinema.ac.id</span>
<span class="material-symbols-outlined text-secondary text-[18px]">done_all</span>
</div>
<button class="w-full h-9 rounded-lg bg-surface-container hover:bg-surface-container-high text-on-surface font-label-md text-label-md transition-all flex items-center justify-center gap-1.5" id="btn-resend" type="button">
<span class="material-symbols-outlined text-[16px]">forward_to_inbox</span>
<span>Kirim Ulang ke Email Tambahan</span>
</button>
</div>
</div>
</div>
<!-- Interactive Modal Dialog: QR Code Integrity Verifier (Initially Hidden) -->
<div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-primary/40 backdrop-blur-sm hidden" id="verify-modal">
<div class="bg-surface-container-lowest rounded-xl max-w-md w-full p-space-lg shadow-xl relative animate-in fade-in zoom-in duration-200">
<div class="flex items-center justify-between pb-space-sm mb-space-sm border-b border-surface-container">
<div class="flex items-center gap-2">
<span class="material-symbols-outlined text-secondary text-[24px]">verified</span>
<h3 class="font-headline-sm text-headline-sm text-on-surface">Validasi Integritas Dokumen SIFORA</h3>
</div>
<button class="w-8 h-8 rounded-lg flex items-center justify-center text-outline hover:bg-surface-container hover:text-on-surface" id="btn-close-modal" type="button">
<span class="material-symbols-outlined text-[20px]">close</span>
</button>
</div>
<div class="flex flex-col items-center text-center space-y-3 py-2">
<div class="w-40 h-40 bg-surface-container-lowest p-2 rounded-xl shadow-md flex items-center justify-center border-2 border-surface-container">
<svg class="w-full h-full text-on-surface" fill="currentColor" viewbox="0 0 100 100">
<path d="M0,0 h35 v35 h-35 z M5,5 v25 h25 v-25 z M10,10 h15 v15 h-15 z"></path>
<path d="M65,0 h35 v35 h-35 z M70,5 v25 h25 v-25 z M75,10 h15 v15 h-15 z"></path>
<path d="M0,65 h35 v35 h-35 z M5,70 v25 h25 v-25 z M10,75 h15 v15 h-15 z"></path>
<rect height="15" width="8" x="42" y="10"></rect>
<rect height="8" width="8" x="52" y="5"></rect>
<rect height="8" width="16" x="42" y="30"></rect>
<rect height="8" width="15" x="10" y="42"></rect>
<rect height="16" width="8" x="30" y="42"></rect>
<rect height="10" width="10" x="45" y="45"></rect>
<rect height="8" width="12" x="65" y="42"></rect>
<rect height="18" width="10" x="85" y="45"></rect>
<rect height="25" width="8" x="42" y="65"></rect>
<rect height="8" width="15" x="55" y="60"></rect>
<rect height="15" width="15" x="75" y="70"></rect>
<rect height="10" width="12" x="55" y="80"></rect>
</svg>
</div>
<div>
<span class="font-mono text-sm font-bold text-secondary">VALID-PLNM-SIP-2025-1082</span>
<p class="font-label-md text-label-md text-on-tertiary-container font-semibold mt-1">Status: Sertifikat Asli &amp; Tidak Mengalami Perubahan</p>
</div>
<p class="font-body-sm text-body-sm text-on-surface-variant">
          Dokumen tercatat dalam Ledger Database Sarpras Kampus Utama Politeknik Negeri Malang. Ditandatangani secara digital oleh Wadir III &amp; Koordinator Sarpras BAUK.
        </p>
</div>
<div class="pt-space-md mt-space-sm flex gap-space-sm">
<button class="flex-1 h-10 rounded-lg bg-surface-container hover:bg-surface-container-high text-on-surface font-label-md text-label-md transition-all flex items-center justify-center gap-1.5" id="btn-copy-link" type="button">
<span class="material-symbols-outlined text-[18px]">content_copy</span>
<span>Salin Tautan Validasi</span>
</button>
<button class="h-10 px-4 rounded-lg bg-secondary text-on-secondary font-label-md text-label-md transition-all" id="btn-modal-dismiss" type="button">
          Tutup
        </button>
</div>
</div>
</div>
<script>
    (function() {
      // Print functionality
      const printBtn = document.getElementById('btn-print');
      if (printBtn) {
        printBtn.addEventListener('click', function() {
          window.print();
        });
      }

      // Download prompt
      const dlBtn = document.getElementById('btn-download');
      if (dlBtn) {
        dlBtn.addEventListener('click', function() {
          const originalText = dlBtn.innerHTML;
          dlBtn.innerHTML = '<span class="material-symbols-outlined text-[18px] animate-spin">refresh</span> <span>Menyiapkan PDF...</span>';
          setTimeout(() => {
            dlBtn.innerHTML = '<span class="material-symbols-outlined text-[18px]">check_circle</span> <span>PDF Terunduh</span>';
            setTimeout(() => {
              dlBtn.innerHTML = originalText;
            }, 2500);
          }, 1200);
        });
      }

      // QR Verification Modal
      const verifyBtn = document.getElementById('btn-verify');
      const verifyModal = document.getElementById('verify-modal');
      const closeModalBtn = document.getElementById('btn-close-modal');
      const dismissModalBtn = document.getElementById('btn-modal-dismiss');
      const copyLinkBtn = document.getElementById('btn-copy-link');

      function toggleModal(show) {
        if (verifyModal) {
          if (show) {
            verifyModal.classList.remove('hidden');
          } else {
            verifyModal.classList.add('hidden');
          }
        }
      }

      if (verifyBtn) {
        verifyBtn.addEventListener('click', () => toggleModal(true));
      }
      if (closeModalBtn) {
        closeModalBtn.addEventListener('click', () => toggleModal(false));
      }
      if (dismissModalBtn) {
        dismissModalBtn.addEventListener('click', () => toggleModal(false));
      }

      if (copyLinkBtn) {
        copyLinkBtn.addEventListener('click', () => {
          navigator.clipboard.writeText('https://sifora.polinema.ac.id/verify/VALID-PLNM-SIP-2025-1082');
          const orig = copyLinkBtn.innerHTML;
          copyLinkBtn.innerHTML = '<span class="material-symbols-outlined text-[18px]">check</span> <span>Tautan Disalin!</span>';
          setTimeout(() => {
            copyLinkBtn.innerHTML = orig;
          }, 2000);
        });
      }

      // Share button trigger
      const shareBtn = document.getElementById('btn-share');
      if (shareBtn) {
        shareBtn.addEventListener('click', () => {
          if (navigator.share) {
            navigator.share({
              title: 'SIP Graha Polinema - HMTI 2025',
              text: 'Surat Izin Resmi Peminjaman Graha Polinema Nomor 1842/PL2/BAU/SARPRAS/SIP/X/2025',
              url: window.location.href,
            }).catch(() => {});
          } else {
            toggleModal(true);
          }
        });
      }

      // Resend prompt
      const resendBtn = document.getElementById('btn-resend');
      if (resendBtn) {
        resendBtn.addEventListener('click', () => {
          const email = prompt('Masukkan email tambahan untuk pengiriman salinan dokumen:', 'sekretariat.hmti@gmail.com');
          if (email) {
            alert('Salinan berkas SIP terenkripsi berhasil dikirimkan ke: ' + email);
          }
        });
      }
    })();
  </script>
</div></main></div>
@endsection
