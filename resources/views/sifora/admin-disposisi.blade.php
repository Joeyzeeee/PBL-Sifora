@extends('layouts.sifora')

@section('title', "SIFORA Polinema")
@section('bodyClass', "bg-background font-body-md text-on-surface antialiased min-h-screen selection:bg-secondary-fixed selection:text-on-secondary-fixed")

@section('content')
<aside class="fixed left-0 top-0 h-full w-64 bg-surface-container-lowest shadow-[0_1px_8px_rgba(0,0,0,0.04)] z-50 flex flex-col justify-between select-none"><div class="flex flex-col"><div class="h-16 px-space-lg flex items-center gap-space-sm bg-surface-container-low"><img alt="Brand logo. - Primary color: #0f172a
- Font: plusJakartaSans
- Mode: light
- Roundness: rounded-sm
" class="h-8 w-auto object-contain" src="{{ asset('assets/sifora/logo.png') }}"/><div class="flex flex-col min-w-0"><span class="font-headline-sm text-headline-sm text-on-surface tracking-tight uppercase leading-none font-bold">SIFORA</span><span class="font-label-sm text-label-sm text-on-surface-variant truncate">Admin Sarpras</span></div></div><div class="px-space-lg pt-space-md pb-space-xs sf-hide"><p class="font-label-sm text-label-sm uppercase tracking-wider text-outline font-semibold">PORTAL ADMIN SARPRAS &amp; BAU</p></div><nav class="px-space-sm space-y-1 mt-space-xs" data-active-classes="bg-secondary text-on-secondary shadow-sm font-semibold rounded-lg"><a class="flex items-center justify-between px-space-md py-space-sm rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-all group" data-path="dashboard" href="{{ route('admin.dashboard') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">dashboard</span><span class="font-label-lg text-label-lg">Dashboard</span></div></a><a class="flex items-center justify-between px-space-md py-space-sm rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-all group" data-path="fasilitas" href="{{ route('admin.fasilitas') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">apartment</span><span class="font-label-lg text-label-lg">Fasilitas</span></div></a><a class="flex items-center justify-between px-space-md py-space-sm rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-all group" data-path="jadwal" href="{{ route('admin.dashboard') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">calendar_month</span><span class="font-label-lg text-label-lg">Jadwal</span></div></a><a class="flex items-center justify-between px-space-md py-space-sm rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-all group" data-path="maintenance" href="{{ route('admin.maintenance') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">build</span><span class="font-label-lg text-label-lg">Maintenance</span></div><span class="px-1.5 py-0.5 rounded-full font-label-sm text-label-sm bg-error-container text-on-error-container font-bold">2</span></a><a class="flex items-center justify-between px-space-md py-space-sm rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-all group" data-path="pengajuan" href="{{ route('admin.pengajuan') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">description</span><span class="font-label-lg text-label-lg">Pengajuan</span></div><span class="px-1.5 py-0.5 rounded-full font-label-sm text-label-sm bg-secondary-fixed text-on-secondary-fixed font-bold">7</span></a><a aria-current="page" class="flex items-center justify-between px-space-md py-space-sm transition-all group bg-secondary text-on-secondary shadow-sm font-semibold rounded-lg" data-path="disposisi" href="{{ route('admin.disposisi') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">move_up</span><span class="font-label-lg text-label-lg">Disposisi</span></div><span class="px-1.5 py-0.5 rounded-full font-label-sm text-label-sm bg-surface-container-high text-on-surface font-bold">3</span></a><a class="flex items-center justify-between px-space-md py-space-sm rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-all group" data-path="laporan" href="{{ route('admin.laporan') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">bar_chart</span><span class="font-label-lg text-label-lg">Laporan</span></div></a></nav></div><div class="sf-side-foot"><a class="sf-link" data-path="bantuan-sistem" data-route-label="bantuan sistem bau" href="{{ route('home') }}"><span class="material-symbols-outlined text-[20px]">help_center</span><span>Bantuan</span></a><a class="sf-link sf-link-danger" data-route-label="keluar / ganti role" href="{{ route('login') }}"><span class="material-symbols-outlined text-[20px]">logout</span><span>Keluar</span></a></div></aside><div class="pl-64 flex flex-col min-h-screen"><header class="fixed top-0 left-64 right-0 h-16 bg-surface-container-lowest/90 backdrop-blur-xl shadow-[0_1px_8px_rgba(0,0,0,0.04)] z-40 flex items-center justify-between px-space-lg gap-space-md"><div class="flex items-center flex-1 max-w-xl"><div class="relative w-full flex items-center"><span class="material-symbols-outlined absolute left-3 text-outline text-[20px] pointer-events-none">search</span><input class="w-full h-10 pl-10 pr-space-md bg-surface-container-low rounded-lg font-body-sm text-body-sm text-on-surface placeholder:text-outline focus:outline-none focus:ring-2 focus:ring-secondary/30 transition-all" placeholder="Cari pengajuan, gedung, disposisi" type="search"/></div></div><div class="flex items-center gap-space-md flex-shrink-0"><div class="hidden xl:flex items-center gap-1.5 px-space-sm py-1 rounded-full bg-surface-container font-label-sm text-label-sm text-on-surface-variant"><span class="w-2 h-2 rounded-full bg-secondary"></span><span>2025/2026 Ganjil</span></div><a class="inline-flex items-center gap-space-xs px-space-md h-10 rounded-lg bg-secondary text-on-secondary font-label-lg text-label-lg shadow-sm hover:bg-secondary-container transition-colors" data-route-label="tambah pengajuan langsung" href="{{ route('peminjaman.create') }}"><span class="material-symbols-outlined text-[18px]">add</span><span>Tambah Pengajuan</span></a><div class="relative flex items-center"><button aria-label="Notifikasi" class="w-10 h-10 flex items-center justify-center rounded-lg bg-surface-container-low text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors relative" type="button"><span class="material-symbols-outlined text-[20px]">notifications</span><span class="absolute top-1.5 right-1.5 w-4 h-4 rounded-full bg-error text-on-error font-label-sm text-[10px] leading-none flex items-center justify-center font-bold">5</span></button></div><div class="h-8 w-px bg-surface-container-high hidden sm:block"></div><div class="flex items-center gap-space-sm pl-space-xs"><img alt="Profile" class="w-8 h-8 rounded-full object-cover shadow-sm" src="https://lh3.googleusercontent.com/aida-public/AB6AXuCi03lhtFRLLtGl5k-nFeSkoTA_YvBqw3rCjzYqIqJnJ5y6PdBSW6OmTwuoXnWfwYhXTwc-h-7n3abi9sn6AW4tp2xchoDyKWml70lXs0exdNHgrjZIDhCnQwJMvk8ZQyOWeZXqY6XTtyyVGc_-DnSp1OfDQj4DJjBbkC92Se1Gn9Jj4nzWocQUvLLDdONtiG-yYHRDo_c_Pq58VkrYLlfWM2_l6r47ql8601p0ibGjpFUbOOyyo5-I"/><div class="hidden md:flex flex-col text-left"><span class="font-label-md text-label-md text-on-surface font-semibold leading-tight">Ir. Bambang Sugiarto, M.T.</span></div></div></div></header><main class="flex-1 w-full pt-16 px-space-lg py-space-lg bg-background"><div class="flex flex-col w-full space-y-space-lg">
<!-- Top Navigation & Action Header -->
<div class="flex flex-col lg:flex-row lg:items-center justify-between gap-space-md">
<div class="flex flex-col gap-1">
<nav class="flex items-center gap-2 font-label-sm text-label-sm text-outline">
<a class="hover:text-secondary transition-colors" href="{{ route('admin.dashboard') }}">Beranda</a>
<span class="material-symbols-outlined text-[14px]">chevron_right</span>
<a class="hover:text-secondary transition-colors" href="{{ route('admin.disposisi') }}">Disposisi Internal</a>
<span class="material-symbols-outlined text-[14px]">chevron_right</span>
<span class="text-on-surface font-semibold">Lembar Disposisi #DISP-2025-1082</span>
</nav>
<h1 class="font-headline-lg text-headline-lg text-on-surface tracking-tight">Pengelolaan Lembar Disposisi &amp; Otorisasi Berjenjang</h1>
<p class="font-body-md text-body-md text-on-surface-variant max-w-3xl">Alur koordinasi internal dokumen peminjaman sarana prasarana antar pimpinan dan bagian operasional.</p>
</div>
<div class="flex flex-wrap items-center gap-space-sm">
<button class="inline-flex items-center gap-space-xs px-space-md h-10 rounded-lg bg-surface-container-lowest text-on-surface font-label-md text-label-md shadow-sm hover:bg-surface-container transition-all" type="button">
<span class="material-symbols-outlined text-[18px] text-secondary">history</span>
<span>Riwayat Disposisi</span>
</button>
<button class="inline-flex items-center gap-space-xs px-space-md h-10 rounded-lg bg-surface-container-lowest text-on-surface font-label-md text-label-md shadow-sm hover:bg-surface-container transition-all" type="button">
<span class="material-symbols-outlined text-[18px] text-error">picture_as_pdf</span>
<span>Cetak Lembar Resmi (PDF)</span>
</button>
<button class="inline-flex items-center gap-space-xs px-space-md h-10 rounded-lg bg-secondary text-on-secondary font-label-md text-label-md shadow-sm hover:bg-secondary-container transition-colors" type="button">
<span class="material-symbols-outlined text-[18px]">forward_to_inbox</span>
<span>Kirim Disposisi Baru</span>
</button>
</div>
</div>
<!-- Operational Metric Ribbon -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-space-md">
<div class="p-space-md rounded-xl bg-surface-container-lowest shadow-sm flex items-center gap-space-md">
<div class="w-12 h-12 rounded-lg bg-secondary-fixed text-on-secondary-fixed flex items-center justify-center flex-shrink-0">
<span class="material-symbols-outlined text-[24px]">assignment_turned_in</span>
</div>
<div class="flex flex-col min-w-0">
<span class="font-label-sm text-label-sm text-outline uppercase tracking-wider">Status Lembar #1082</span>
<span class="font-headline-sm text-headline-sm text-secondary font-bold">Otorisasi Tahap 3/4</span>
<span class="font-body-sm text-body-sm text-on-surface-variant truncate">Menunggu instruksi teknisi</span>
</div>
</div>
<div class="p-space-md rounded-xl bg-surface-container-lowest shadow-sm flex items-center gap-space-md">
<div class="w-12 h-12 rounded-lg bg-surface-container-high text-on-surface flex items-center justify-center flex-shrink-0">
<span class="material-symbols-outlined text-[24px]">verified_user</span>
</div>
<div class="flex flex-col min-w-0">
<span class="font-label-sm text-label-sm text-outline uppercase tracking-wider">Integritas Sertifikasi</span>
<span class="font-headline-sm text-headline-sm text-on-surface font-bold">BSrE BSSN Valid</span>
<span class="font-body-sm text-body-sm text-on-surface-variant truncate">3 Paraf &amp; TTE terverifikasi</span>
</div>
</div>
<div class="p-space-md rounded-xl bg-surface-container-lowest shadow-sm flex items-center gap-space-md">
<div class="w-12 h-12 rounded-lg bg-surface-container-low text-secondary flex items-center justify-center flex-shrink-0">
<span class="material-symbols-outlined text-[24px]">apartment</span>
</div>
<div class="flex flex-col min-w-0">
<span class="font-label-sm text-label-sm text-outline uppercase tracking-wider">Fasilitas Sasaran</span>
<span class="font-headline-sm text-headline-sm text-on-surface font-bold">Graha Polinema</span>
<span class="font-body-sm text-body-sm text-on-surface-variant truncate">Lt. 1 &amp; 2 (Kapasitas 3.500)</span>
</div>
</div>
<div class="p-space-md rounded-xl bg-surface-container-lowest shadow-sm flex items-center gap-space-md">
<div class="w-12 h-12 rounded-lg bg-error-container text-on-error-container flex items-center justify-center flex-shrink-0">
<span class="material-symbols-outlined text-[24px]">schedule</span>
</div>
<div class="flex flex-col min-w-0">
<span class="font-label-sm text-label-sm text-outline uppercase tracking-wider">Batas Waktu Pelaksanaan</span>
<span class="font-headline-sm text-headline-sm text-error font-bold">H-7 Kegiatan</span>
<span class="font-body-sm text-body-sm text-on-surface-variant truncate">Pelaksanaan: 28 Okt 2025</span>
</div>
</div>
</div>
<!-- Primary Two-Column Layout -->
<div class="grid grid-cols-1 xl:grid-cols-12 gap-space-lg items-start">
<!-- LEFT COLUMN: Formal Digital Disposition Sheet / Kartu Disposisi (7 Cols) -->
<div class="xl:col-span-7 flex flex-col space-y-space-md">
<!-- Facility Showcase Card -->
<div class="rounded-xl overflow-hidden bg-surface-container-lowest shadow-sm flex flex-col sm:flex-row">
<div class="sm:w-1/3 h-48 sm:h-auto relative">
<img class="w-full h-full object-cover" data-alt="Graha Polinema state of the art campus auditorium building with glass curtain facade, sunny blue sky, students walking along the pristine paved university boulevard." src="https://lh3.googleusercontent.com/aida-public/AB6AXuCKimzeo32vnAlswUyND1AMYvmf-cmK47KBnjLXAmaIjxRXf9xFYzmRz6UnwQlN5CfFreSCBOPGA2g_4HUM4FNG7OEDHp_URNF0ZVERqlj7-h7TSSdYT05c4TN_vpGb4x8NeXQcWH408bCLDuj9vLxA50Y-nLP0u1IOaD5CvB3CJ6f4NMI4PKyaOLXfW6s5VwsvM0GrKB-IKUW6jhD-GswcoSX8TTYpVUkagETsSoMYVEmvfgKPHruh"/>
<span class="absolute top-2 left-2 px-2 py-0.5 rounded bg-primary/80 backdrop-blur-md text-on-primary font-label-sm text-label-sm font-semibold tracking-wide">ASET POLINEMA</span>
</div>
<div class="p-space-md sm:w-2/3 flex flex-col justify-between space-y-2">
<div>
<div class="flex items-center justify-between">
<span class="font-label-sm text-label-sm text-secondary font-bold uppercase tracking-wider">Objek Disposisi Fasilitas</span>
<span class="px-2 py-0.5 rounded-full bg-secondary-fixed text-on-secondary-fixed font-label-sm text-label-sm font-bold">Aktif &amp; Terjadwal</span>
</div>
<h2 class="font-headline-sm text-headline-sm text-on-surface mt-1">Graha Politeknik Negeri Malang</h2>
<p class="font-body-sm text-body-sm text-on-surface-variant">Auditorium serbaguna berstandar nasional untuk kegiatan akademik, wisuda, konvensi, dan perhelatan mahasiswa Polinema.</p>
</div>
<div class="flex flex-wrap items-center gap-3 pt-2 text-on-surface-variant font-label-sm text-label-sm">
<span class="flex items-center gap-1"><span class="material-symbols-outlined text-[16px] text-outline">group</span> Kapasitas: 3.500 Kursi</span>
<span class="flex items-center gap-1"><span class="material-symbols-outlined text-[16px] text-outline">bolt</span> Backup Genset: 80 kVA</span>
<span class="flex items-center gap-1"><span class="material-symbols-outlined text-[16px] text-outline">calendar_today</span> 28 Okt 2025</span>
</div>
</div>
</div>
<!-- Formal Sheet -->
<div class="bg-surface-container-lowest rounded-xl shadow-sm p-space-lg flex flex-col space-y-space-lg">
<!-- Official Institution Letterhead -->
<div class="flex items-center gap-space-md pb-space-md bg-surface-container-low p-space-md rounded-lg">
<div class="w-14 h-14 bg-surface-container-lowest rounded-lg p-1.5 flex items-center justify-center flex-shrink-0 shadow-sm">
<span class="material-symbols-outlined text-secondary text-[36px]">account_balance</span>
</div>
<div class="flex flex-col min-w-0 flex-1">
<span class="font-label-sm text-[10px] tracking-widest text-outline uppercase font-extrabold leading-tight">KEMENTERIAN PENDIDIKAN TINGGI, SAINS, DAN TEKNOLOGI</span>
<span class="font-headline-sm text-headline-sm text-on-surface font-bold uppercase tracking-tight leading-snug">POLITEKNIK NEGERI MALANG</span>
<span class="font-label-sm text-label-sm text-on-surface-variant font-semibold">BAGIAN ADMINISTRASI UMUM &amp; SARANA PRASARANA (SARPRAS)</span>
<span class="font-label-sm text-[11px] text-secondary font-mono tracking-normal">LEMBAR DISPOSISI ELEKTRONIK PENGGUNAAN SARPRAS KAMPUS</span>
</div>
</div>
<!-- Document Metadata Grid -->
<div class="grid grid-cols-1 sm:grid-cols-2 gap-space-md p-space-md rounded-lg bg-surface-container-low font-body-sm text-body-sm">
<div class="space-y-1">
<span class="font-label-sm text-label-sm text-outline uppercase">Nomor Agenda Disposisi</span>
<p class="font-headline-sm text-[15px] font-bold text-on-surface font-mono">1082/DSP/SARPRAS/X/2025</p>
</div>
<div class="space-y-1">
<span class="font-label-sm text-label-sm text-outline uppercase">ID Berkas Pengajuan</span>
<div class="flex items-center gap-1.5">
<span class="font-label-lg text-label-lg font-bold text-secondary">#REQ-PLNM-1082</span>
<span class="px-1.5 py-0.5 rounded bg-surface-container text-on-surface font-label-sm text-[10px]">Tingkat Penting</span>
</div>
</div>
<div class="space-y-1">
<span class="font-label-sm text-label-sm text-outline uppercase">Asal Berkas / Ormawa</span>
<p class="font-label-lg text-label-lg font-semibold text-on-surface">Himpunan Mahasiswa Teknologi Informasi (HMTI)</p>
<p class="font-body-sm text-body-sm text-on-surface-variant">Kegiatan: Seminar Nasional &amp; Expo TI 2025</p>
</div>
<div class="space-y-1">
<span class="font-label-sm text-label-sm text-outline uppercase">Waktu &amp; Tanggal Pemakaian</span>
<p class="font-label-lg text-label-lg font-semibold text-on-surface">Selasa, 28 Oktober 2025</p>
<p class="font-body-sm text-body-sm text-on-surface-variant">07.00 - 17.00 WIB (Durasi 10 Jam)</p>
</div>
</div>
<!-- Disposisi Trail (Chain of Endorsements) -->
<div class="flex flex-col space-y-space-md">
<div class="flex items-center justify-between">
<h3 class="font-headline-sm text-headline-sm text-on-surface font-bold flex items-center gap-2">
<span class="material-symbols-outlined text-secondary text-[20px]">account_tree</span>
<span>Rekam Jejak Otorisasi &amp; Disposisi Pejabat</span>
</h3>
<span class="font-label-sm text-label-sm text-outline">3 Langkah Otorisasi Dicatat</span>
</div>
<!-- Step 1: Pembina HMTI -->
<div class="p-space-md rounded-xl bg-surface-container-low shadow-sm flex flex-col space-y-space-sm relative">
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
<div class="flex items-center gap-space-sm">
<div class="w-10 h-10 rounded-full bg-secondary-fixed text-on-secondary-fixed flex items-center justify-center font-bold text-label-md">
                  01
                </div>
<div>
<h4 class="font-label-lg text-label-lg text-on-surface font-bold">Dr. Eng. Rosa Andrie Asmara, S.T., M.T.</h4>
<p class="font-label-sm text-label-sm text-on-surface-variant">Dosen Pembina HMTI / Jurusan Teknologi Informasi</p>
</div>
</div>
<div class="flex items-center gap-1.5 px-2 py-1 rounded bg-surface-container-lowest shadow-sm self-start sm:self-auto">
<span class="material-symbols-outlined text-[16px] text-secondary">verified</span>
<span class="font-label-sm text-label-sm text-secondary font-bold">TTE BSrE Tersertifikasi</span>
</div>
</div>
<div class="p-space-sm bg-surface-container-lowest rounded-lg font-body-sm text-body-sm text-on-surface">
<p class="italic text-on-surface-variant">"Disetujui. Agenda tahunan mahasiswa TI berskala nasional. Mohon diprioritaskan alokasi sound system dan teknisi panggung."</p>
</div>
<div class="flex items-center justify-between text-outline font-label-sm text-label-sm pt-1">
<span>Waktu Persetujuan: 19 Okt 2025 • 09:14 WIB</span>
<span class="font-mono text-[11px] text-on-surface-variant">SHA-256: 8f4b...39e1</span>
</div>
</div>
<!-- Step 2: Biro Sarana BEM & Kemahasiswaan -->
<div class="p-space-md rounded-xl bg-surface-container-low shadow-sm flex flex-col space-y-space-sm relative">
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
<div class="flex items-center gap-space-sm">
<div class="w-10 h-10 rounded-full bg-surface-container-high text-on-surface flex items-center justify-center font-bold text-label-md">
                  02
                </div>
<div>
<h4 class="font-label-lg text-label-lg text-on-surface font-bold">Biro Sarana BEM &amp; Bagian Kemahasiswaan Polinema</h4>
<p class="font-label-sm text-label-sm text-on-surface-variant">Verifikasi Administrasi Ormawa &amp; Surat Pengantar</p>
</div>
</div>
<span class="px-2 py-1 rounded bg-secondary-fixed text-on-secondary-fixed font-label-sm text-label-sm font-bold self-start sm:self-auto">
                Diteruskan ke BAU/Sarpras
              </span>
</div>
<div class="p-space-sm bg-surface-container-lowest rounded-lg font-body-sm text-body-sm text-on-surface">
<p class="text-on-surface-variant">"Format proposal sesuai template, kepanitiaan resmi ormawa aktif terverifikasi. Tidak ada benturan jadwal kegiatan BEM."</p>
</div>
<div class="flex items-center justify-between text-outline font-label-sm text-label-sm pt-1">
<span>Waktu Penerusan: 20 Okt 2025 • 13:40 WIB</span>
<span class="text-secondary font-semibold">Lampiran: SK_Kepanitiaan_HMTI.pdf (1.2 MB)</span>
</div>
</div>
<!-- Step 3: Koordinator BMN & Sarpras BAU -->
<div class="p-space-md rounded-xl bg-surface-container-highest shadow-sm flex flex-col space-y-space-sm relative">
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
<div class="flex items-center gap-space-sm">
<img class="w-10 h-10 rounded-full object-cover shadow-sm" data-alt="Official portrait of Ir. Bambang Sugiarto, M.T. smiling wearing a modern Indonesian batik shirt in the well-lit Polinema campus office." src="https://lh3.googleusercontent.com/aida-public/AB6AXuBjiXHZ0JfgYDya6RZAQ9iRPcxS8YGmeCRn_MOejlVTK7yPYrptTbMDuHE5JEcBmdTgHGrSetSCGPTN1zlvsDiKRtA1jrr3ABNP3fBHCQJkI7hO0zAjUHRSWD0FoZCco8VxwHi41-5xounu3nIBl-rk9ks55sQHx-5tecdf9SpZ2HGr8dGyH15pNWuyAJ8ihs6DWV2lROVPJvIdGoBB74Y2Yn4jM0nsxXD4u1L0Q8LTeVAii5ORxPPc"/>
<div>
<h4 class="font-label-lg text-label-lg text-on-surface font-bold">Ir. Bambang Sugiarto, M.T.</h4>
<p class="font-label-sm text-label-sm text-on-surface-variant">Koordinator BMN &amp; Sarpras Bagian Administrasi Umum</p>
</div>
</div>
<span class="px-2 py-1 rounded bg-secondary text-on-secondary font-label-sm text-label-sm font-bold self-start sm:self-auto">
                Disposisi Arahan Aktif
              </span>
</div>
<div class="p-space-sm bg-surface-container-lowest rounded-lg space-y-1">
<span class="font-label-sm text-label-sm text-secondary font-bold uppercase tracking-wider">Instruksi Langsung:</span>
<p class="font-body-md text-body-md text-on-surface font-medium">"Siapkan kunci hall, cek sound check H-1 pukul 16.00 WIB, pastikan pasokan genset 80 kVA stand by di Graha."</p>
</div>
<div class="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-1 font-label-sm text-label-sm">
<div class="flex items-center gap-1.5 text-on-surface-variant">
<span class="material-symbols-outlined text-[16px] text-secondary">arrow_right_alt</span>
<span>Ditujukan ke: <strong class="text-on-surface">Petugas Lapangan Graha &amp; Operator Genset</strong></span>
</div>
<div class="flex items-center justify-end text-outline">
<span>Diterbitkan: 21 Okt 2025 • 08:30 WIB</span>
</div>
</div>
</div>
</div>
<!-- Official Seal & Security Signature Strip -->
<div class="p-space-md rounded-lg bg-surface-container-low flex flex-col sm:flex-row items-center justify-between gap-space-md">
<div class="flex items-center gap-space-sm">
<span class="material-symbols-outlined text-secondary text-[32px]">qr_code_scanner</span>
<div class="flex flex-col">
<span class="font-label-sm text-label-sm text-on-surface font-bold">Validasi Dokumen Digital SIFORA</span>
<span class="font-label-sm text-[11px] text-outline">Pindai QR untuk validasi keaslian dokumen di portal resmi Polinema</span>
</div>
</div>
<div class="flex items-center gap-2">
<span class="px-2.5 py-1 rounded bg-surface-container-lowest text-on-surface font-mono text-[11px] font-bold shadow-sm">
              TOKEN: PLNM-DSP-99201-OKT25
            </span>
</div>
</div>
</div>
</div>
<!-- RIGHT COLUMN: Routing Action Form & Disposition Pipeline (5 Cols) -->
<div class="xl:col-span-5 flex flex-col space-y-space-md">
<!-- Interactive Disposition Action Form -->
<div class="bg-surface-container-lowest rounded-xl shadow-sm p-space-lg flex flex-col space-y-space-md">
<div class="flex items-center justify-between pb-space-xs">
<div class="flex items-center gap-space-xs">
<span class="material-symbols-outlined text-secondary text-[22px]">send_and_archive</span>
<h3 class="font-headline-sm text-headline-sm text-on-surface font-bold">Buat Instruksi &amp; Teruskan</h3>
</div>
<span class="font-label-sm text-label-sm px-2 py-0.5 rounded bg-surface-container-high text-on-surface font-semibold">Tindakan Cepat</span>
</div>
<form class="flex flex-col space-y-space-md" id="dispositionForm">
<!-- Target Authority Selector -->
<div class="space-y-1.5">
<label class="font-label-md text-label-md text-on-surface-variant flex items-center justify-between">
<span>Tujuan Disposisi (Pilih Pejabat / Unit Pelaksana)</span>
<span class="text-error font-bold">*Wajib</span>
</label>
<div class="relative">
<select class="w-full h-11 px-3 appearance-none bg-surface-container-low text-on-surface font-body-sm text-body-sm rounded-lg focus:outline-none focus:ring-2 focus:ring-secondary/30 transition-all cursor-pointer">
<option value="wadir2">Wadir II Bidang Keuangan &amp; Sarana Prasarana</option>
<option value="wadir3">Wadir III Bidang Kemahasiswaan &amp; Alumni</option>
<option selected="" value="teknisi">Tim Teknisi Audio Visual &amp; Kelistrikan Graha</option>
<option value="keamanan">Petugas Keamanan Gerbang Utama &amp; Parkir</option>
<option value="kebersihan">Koordinator Kebersihan &amp; Pemeliharaan Gedung</option>
</select>
<span class="material-symbols-outlined absolute right-3 top-3 text-outline pointer-events-none text-[20px]">expand_more</span>
</div>
</div>
<!-- Quick Instruction Classification Tags -->
<div class="space-y-1.5">
<label class="font-label-md text-label-md text-on-surface-variant">Pilihan Klasifikasi Instruksi (Multi-Pilih)</label>
<div class="flex flex-wrap gap-2">
<button class="tag-btn px-3 py-1.5 rounded-lg bg-secondary text-on-secondary font-label-sm text-label-sm font-semibold transition-all shadow-sm" type="button">
                Setuju / Fasilitasi
              </button>
<button class="tag-btn px-3 py-1.5 rounded-lg bg-surface-container-low text-on-surface-variant hover:bg-surface-container font-label-sm text-label-sm font-semibold transition-all" type="button">
                Cek Fisik Sarana Terlebih Dahulu
              </button>
<button class="tag-btn px-3 py-1.5 rounded-lg bg-surface-container-low text-on-surface-variant hover:bg-surface-container font-label-sm text-label-sm font-semibold transition-all" type="button">
                Koordinasikan dengan Pemohon
              </button>
<button class="tag-btn px-3 py-1.5 rounded-lg bg-surface-container-low text-on-surface-variant hover:bg-surface-container font-label-sm text-label-sm font-semibold transition-all" type="button">
                Untuk Diketahui
              </button>
<button class="tag-btn px-3 py-1.5 rounded-lg bg-surface-container-low text-on-surface-variant hover:bg-surface-container font-label-sm text-label-sm font-semibold transition-all" type="button">
                Tolak / Pertimbangkan Kembali
              </button>
</div>
</div>
<!-- Instruction Textarea -->
<div class="space-y-1.5">
<label class="font-label-md text-label-md text-on-surface-variant flex items-center justify-between">
<span>Catatan Instruksi Khusus</span>
<span class="text-outline text-label-sm">Maks. 300 karakter</span>
</label>
<textarea class="w-full p-3 bg-surface-container-low text-on-surface font-body-sm text-body-sm rounded-lg focus:outline-none focus:ring-2 focus:ring-secondary/30 transition-all resize-none" placeholder="Tulis instruksi tambahan detail untuk pelaksana teknis..." rows="3">Mohon bantuan tim kelistrikan memeriksa jalur genset pada pagi hari kegiatan dan koordinasi dengan seksi acara HMTI.</textarea>
</div>
<!-- Notification Toggles -->
<div class="p-space-sm rounded-lg bg-surface-container-low flex items-center justify-between">
<div class="flex items-center gap-space-sm">
<span class="material-symbols-outlined text-secondary text-[22px]">chat</span>
<div class="flex flex-col">
<span class="font-label-md text-label-md text-on-surface font-semibold">Notifikasi WhatsApp Gateway</span>
<span class="font-label-sm text-[11px] text-outline">Kirim ping otomatis ke nomor dinas pejabat penerima</span>
</div>
</div>
<label class="relative inline-flex items-center cursor-pointer">
<input checked="" class="sr-only peer" type="checkbox"/>
<div class="w-11 h-6 bg-surface-container-high peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-secondary"></div>
</label>
</div>
<!-- Action Submission Button -->
<button class="w-full h-11 rounded-lg bg-secondary text-on-secondary font-label-lg text-label-lg font-semibold shadow-sm hover:bg-secondary-container transition-all flex items-center justify-center gap-2" id="submitDispositionBtn" type="button">
<span class="material-symbols-outlined text-[20px]">send</span>
<span>Kirim Lembar Disposisi &amp; Notifikasi</span>
</button>
</form>
</div>
<!-- Quick Tab: Disposition Queue List -->
<div class="bg-surface-container-lowest rounded-xl shadow-sm p-space-lg flex flex-col space-y-space-md">
<div class="flex items-center justify-between">
<div class="flex items-center gap-2">
<span class="material-symbols-outlined text-secondary text-[20px]">inbox</span>
<h3 class="font-headline-sm text-headline-sm text-on-surface font-bold">Daftar Disposisi Sarpras</h3>
</div>
<div class="flex items-center gap-1 bg-surface-container-low p-1 rounded-lg">
<button class="px-2.5 py-1 rounded-md bg-surface-container-lowest text-on-surface font-label-sm text-label-sm font-bold shadow-sm" type="button">
              Belum Ditindaklanjuti (3)
            </button>
<button class="px-2.5 py-1 rounded-md text-outline hover:text-on-surface font-label-sm text-label-sm transition-colors" type="button">
              Selesai (42)
            </button>
</div>
</div>
<!-- Queue Item 1 (Selected) -->
<div class="p-space-md rounded-lg bg-surface-container-low shadow-sm flex flex-col space-y-2 cursor-pointer transition-all">
<div class="flex items-center justify-between">
<span class="px-2 py-0.5 rounded bg-secondary-fixed text-on-secondary-fixed font-label-sm text-label-sm font-bold">#REQ-PLNM-1082</span>
<span class="font-label-sm text-label-sm text-error font-semibold flex items-center gap-1">
<span class="w-2 h-2 rounded-full bg-error"></span> Prioritas Utama
            </span>
</div>
<div>
<h4 class="font-label-lg text-label-lg text-on-surface font-bold">Seminar Nasional &amp; Expo TI 2025</h4>
<p class="font-body-sm text-body-sm text-on-surface-variant">Graha Polinema • HMTI</p>
</div>
<div class="flex items-center justify-between pt-1 font-label-sm text-label-sm text-outline">
<span>Diterima: Hari ini, 08:30 WIB</span>
<span class="text-secondary font-bold">Sedang Diproses</span>
</div>
</div>
<!-- Queue Item 2 -->
<div class="p-space-md rounded-lg bg-surface-container-lowest hover:bg-surface-container-low shadow-sm flex flex-col space-y-2 cursor-pointer transition-all">
<div class="flex items-center justify-between">
<span class="px-2 py-0.5 rounded bg-surface-container-high text-on-surface font-label-sm text-label-sm font-bold">#REQ-PLNM-1079</span>
<span class="font-label-sm text-label-sm text-outline">Normal</span>
</div>
<div>
<h4 class="font-label-lg text-label-lg text-on-surface font-bold">Kuliah Tamu Teknik Mesin Industri 4.0</h4>
<p class="font-body-sm text-body-sm text-on-surface-variant">Auditorium Gedung AH Lt. 2 • HMM</p>
</div>
<div class="flex items-center justify-between pt-1 font-label-sm text-label-sm text-outline">
<span>Diterima: Kemarin, 14:10 WIB</span>
<span class="text-on-surface-variant font-semibold">Menunggu Paraf Wadir II</span>
</div>
</div>
<!-- Queue Item 3 -->
<div class="p-space-md rounded-lg bg-surface-container-lowest hover:bg-surface-container-low shadow-sm flex flex-col space-y-2 cursor-pointer transition-all">
<div class="flex items-center justify-between">
<span class="px-2 py-0.5 rounded bg-surface-container-high text-on-surface font-label-sm text-label-sm font-bold">#REQ-PLNM-1075</span>
<span class="font-label-sm text-label-sm text-outline">Reguler</span>
</div>
<div>
<h4 class="font-label-lg text-label-lg text-on-surface font-bold">Workshop Akreditasi Internasional ABET</h4>
<p class="font-body-sm text-body-sm text-on-surface-variant">Ruang Rapat Senat Lt. 3 • SPMI</p>
</div>
<div class="flex items-center justify-between pt-1 font-label-sm text-label-sm text-outline">
<span>Diterima: 20 Okt 2025</span>
<span class="text-on-surface-variant font-semibold">Menunggu Disposisi BAU</span>
</div>
</div>
<!-- Quick Info Banner -->
<div class="p-space-sm rounded-lg bg-surface-container-low flex items-center gap-space-sm text-on-surface-variant font-body-sm text-body-sm">
<span class="material-symbols-outlined text-secondary text-[20px] flex-shrink-0">info</span>
<span>Setiap lembar disposisi yang disetujui terenkripsi dan diteruskan otomatis ke sistem logistik &amp; teknisi venue.</span>
</div>
</div>
</div>
</div>
</div>
<script>
  // Simple micro-interactions for the tag classification selectors
  const tagButtons = document.querySelectorAll('.tag-btn');
  tagButtons.forEach(btn => {
    btn.addEventListener('click', () => {
      if (btn.classList.contains('bg-secondary')) {
        btn.classList.remove('bg-secondary', 'text-on-secondary');
        btn.classList.add('bg-surface-container-low', 'text-on-surface-variant');
      } else {
        btn.classList.remove('bg-surface-container-low', 'text-on-surface-variant');
        btn.classList.add('bg-secondary', 'text-on-secondary');
      }
    });
  });

  // Submit Feedback Micro-interaction
  const submitBtn = document.getElementById('submitDispositionBtn');
  if (submitBtn) {
    submitBtn.addEventListener('click', () => {
      const originalText = submitBtn.innerHTML;
      submitBtn.disabled = true;
      submitBtn.innerHTML = `
        <span class="material-symbols-outlined text-[20px] animate-spin">refresh</span>
        <span>Mengirim Instruksi...</span>
      `;
      setTimeout(() => {
        submitBtn.innerHTML = `
          <span class="material-symbols-outlined text-[20px]">check_circle</span>
          <span>Disposisi Terkirim ke WA &amp; Portal</span>
        `;
        submitBtn.classList.remove('bg-secondary');
        submitBtn.classList.add('bg-surface-container-high', 'text-on-surface');
        setTimeout(() => {
          submitBtn.innerHTML = originalText;
          submitBtn.disabled = false;
          submitBtn.classList.remove('bg-surface-container-high', 'text-on-surface');
          submitBtn.classList.add('bg-secondary', 'text-on-secondary');
        }, 3000);
      }, 900);
    });
  }
</script></main></div>
@endsection
