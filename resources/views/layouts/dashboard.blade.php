<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard - SIFORA Polinema')</title>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet"/>
    
    <!-- Tailwind & Theme Config -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="{{ asset('js/sifora/theme-config.js') }}"></script>
    <link rel="stylesheet" href="{{ asset('assets/sifora/theme.css') }}"/>

    <style>
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: #f4f5fb; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 9999px; }
        ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
        [x-cloak] { display: none !important; }
    </style>
    @stack('head')
</head>
<body class="bg-background font-body-md text-on-surface antialiased min-h-screen flex flex-col">

    @php
        $authUser = auth()->user();
        $primaryRole = $authUser?->primaryRole();
        $roleTitle = $authUser?->getRoleDisplayName() ?? 'Pengguna';
    @endphp

    <!-- Mobile Sidebar Backdrop -->
    <div id="sidebar-backdrop" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-40 hidden md:hidden transition-opacity duration-300" onclick="toggleSidebar()"></div>

    <!-- Sidebar (White, institutional, clean) -->
    <aside id="app-sidebar" class="fixed top-0 bottom-0 left-0 w-64 bg-surface-container-lowest border-r border-outline-variant/50 z-50 flex flex-col justify-between transition-transform duration-300 -translate-x-full md:translate-x-0 select-none shadow-[0_1px_8px_rgba(30,27,75,0.04)]">
        
        <div class="flex flex-col flex-1 overflow-y-auto">
            <!-- Brand Header -->
            <div class="h-16 px-5 flex items-center justify-between border-b border-surface-container-high/60 bg-surface-container-low/30">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3 group">
                    <img alt="Logo Polinema SIFORA" class="h-8 w-auto object-contain" src="{{ asset('assets/sifora/logo.png') }}"/>
                    <div class="flex flex-col">
                        <span class="font-headline-sm text-[17px] font-bold text-on-surface tracking-tight group-hover:text-secondary transition-colors leading-tight">SIFORA</span>
                        <span class="text-[11px] font-semibold text-secondary uppercase tracking-wider leading-none">{{ $roleTitle }}</span>
                    </div>
                </a>
                <button class="md:hidden p-1.5 rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface" onclick="toggleSidebar()" aria-label="Tutup Menu">
                    <span class="material-symbols-outlined text-[20px]">close</span>
                </button>
            </div>

            <!-- Navigation Sections -->
            <div class="px-4 py-3">
                <span class="text-[10px] font-bold uppercase tracking-wider text-outline px-2">Menu Utama</span>
            </div>

            <nav class="px-3 space-y-1">
                @if($authUser?->hasRole('student'))
                    <a href="{{ route('mahasiswa.dashboard') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-label-md text-label-md transition-all {{ request()->routeIs('mahasiswa.dashboard') ? 'bg-secondary text-on-secondary shadow-sm font-semibold' : 'text-on-surface-variant hover:bg-surface-container hover:text-on-surface' }}">
                        <span class="material-symbols-outlined text-[20px]">grid_view</span>
                        <span>Dashboard</span>
                    </a>
                    <a href="{{ route('fasilitas.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-label-md text-label-md transition-all {{ request()->routeIs('fasilitas.*') ? 'bg-secondary text-on-secondary shadow-sm font-semibold' : 'text-on-surface-variant hover:bg-surface-container hover:text-on-surface' }}">
                        <span class="material-symbols-outlined text-[20px]">apartment</span>
                        <span>Katalog Fasilitas</span>
                    </a>
                    <a href="{{ route('peminjaman.create') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-label-md text-label-md transition-all {{ request()->routeIs('peminjaman.create') ? 'bg-secondary text-on-secondary shadow-sm font-semibold' : 'text-on-surface-variant hover:bg-surface-container hover:text-on-surface' }}">
                        <span class="material-symbols-outlined text-[20px]">add_circle</span>
                        <span>Buat Pengajuan</span>
                    </a>
                    <a href="{{ route('peminjaman.track') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-label-md text-label-md transition-all {{ request()->routeIs('peminjaman.track') ? 'bg-secondary text-on-secondary shadow-sm font-semibold' : 'text-on-surface-variant hover:bg-surface-container hover:text-on-surface' }}">
                        <span class="material-symbols-outlined text-[20px]">receipt_long</span>
                        <span>Pengajuan Saya</span>
                    </a>
                @elseif($authUser?->hasRole('advisor'))
                    <a href="{{ route('advisor.dashboard') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-label-md text-label-md transition-all {{ request()->routeIs('advisor.dashboard') ? 'bg-secondary text-on-secondary shadow-sm font-semibold' : 'text-on-surface-variant hover:bg-surface-container hover:text-on-surface' }}">
                        <span class="material-symbols-outlined text-[20px]">fact_check</span>
                        <span>Antrean Binaan</span>
                    </a>
                    <a href="{{ route('fasilitas.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-label-md text-label-md transition-all {{ request()->routeIs('fasilitas.*') ? 'bg-secondary text-on-secondary shadow-sm font-semibold' : 'text-on-surface-variant hover:bg-surface-container hover:text-on-surface' }}">
                        <span class="material-symbols-outlined text-[20px]">apartment</span>
                        <span>Katalog Fasilitas</span>
                    </a>
                @elseif($authUser?->hasRole('bau'))
                    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-label-md text-label-md transition-all {{ request()->routeIs('admin.dashboard') ? 'bg-secondary text-on-secondary shadow-sm font-semibold' : 'text-on-surface-variant hover:bg-surface-container hover:text-on-surface' }}">
                        <span class="material-symbols-outlined text-[20px]">dashboard</span>
                        <span>Dashboard BAU</span>
                    </a>
                    <a href="{{ route('admin.pengajuan') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-label-md text-label-md transition-all {{ request()->routeIs('admin.pengajuan') ? 'bg-secondary text-on-secondary shadow-sm font-semibold' : 'text-on-surface-variant hover:bg-surface-container hover:text-on-surface' }}">
                        <span class="material-symbols-outlined text-[20px]">description</span>
                        <span>Antrean Pengajuan</span>
                    </a>
                    <a href="{{ route('admin.fasilitas') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-label-md text-label-md transition-all {{ request()->routeIs('admin.fasilitas') ? 'bg-secondary text-on-secondary shadow-sm font-semibold' : 'text-on-surface-variant hover:bg-surface-container hover:text-on-surface' }}">
                        <span class="material-symbols-outlined text-[20px]">domain</span>
                        <span>Kelola Fasilitas</span>
                    </a>
                    <a href="{{ route('admin.maintenance') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-label-md text-label-md transition-all {{ request()->routeIs('admin.maintenance') ? 'bg-secondary text-on-secondary shadow-sm font-semibold' : 'text-on-surface-variant hover:bg-surface-container hover:text-on-surface' }}">
                        <span class="material-symbols-outlined text-[20px]">build</span>
                        <span>Maintenance</span>
                    </a>
                    <a href="{{ route('admin.disposisi') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-label-md text-label-md transition-all {{ request()->routeIs('admin.disposisi') ? 'bg-secondary text-on-secondary shadow-sm font-semibold' : 'text-on-surface-variant hover:bg-surface-container hover:text-on-surface' }}">
                        <span class="material-symbols-outlined text-[20px]">move_up</span>
                        <span>Disposisi & SK</span>
                    </a>
                    <a href="{{ route('admin.laporan') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-label-md text-label-md transition-all {{ request()->routeIs('admin.laporan') ? 'bg-secondary text-on-secondary shadow-sm font-semibold' : 'text-on-surface-variant hover:bg-surface-container hover:text-on-surface' }}">
                        <span class="material-symbols-outlined text-[20px]">bar_chart</span>
                        <span>Laporan Rekap</span>
                    </a>
                @elseif($authUser?->hasRole('leadership'))
                    <a href="{{ route('leadership.dashboard') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-label-md text-label-md transition-all {{ request()->routeIs('leadership.dashboard') ? 'bg-secondary text-on-secondary shadow-sm font-semibold' : 'text-on-surface-variant hover:bg-surface-container hover:text-on-surface' }}">
                        <span class="material-symbols-outlined text-[20px]">verified_user</span>
                        <span>Antrean Pimpinan</span>
                    </a>
                    <a href="{{ route('fasilitas.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-label-md text-label-md transition-all {{ request()->routeIs('fasilitas.*') ? 'bg-secondary text-on-secondary shadow-sm font-semibold' : 'text-on-surface-variant hover:bg-surface-container hover:text-on-surface' }}">
                        <span class="material-symbols-outlined text-[20px]">apartment</span>
                        <span>Katalog Fasilitas</span>
                    </a>
                @elseif($authUser?->hasRole('external'))
                    <a href="{{ route('mitra.home') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-label-md text-label-md transition-all {{ request()->routeIs('mitra.home') ? 'bg-secondary text-on-secondary shadow-sm font-semibold' : 'text-on-surface-variant hover:bg-surface-container hover:text-on-surface' }}">
                        <span class="material-symbols-outlined text-[20px]">handshake</span>
                        <span>Portal Mitra</span>
                    </a>
                    <a href="{{ route('fasilitas.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-label-md text-label-md transition-all {{ request()->routeIs('fasilitas.*') ? 'bg-secondary text-on-secondary shadow-sm font-semibold' : 'text-on-surface-variant hover:bg-surface-container hover:text-on-surface' }}">
                        <span class="material-symbols-outlined text-[20px]">apartment</span>
                        <span>Katalog Fasilitas</span>
                    </a>
                    <a href="{{ route('mitra.track') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-label-md text-label-md transition-all {{ request()->routeIs('mitra.track') ? 'bg-secondary text-on-secondary shadow-sm font-semibold' : 'text-on-surface-variant hover:bg-surface-container hover:text-on-surface' }}">
                        <span class="material-symbols-outlined text-[20px]">timeline</span>
                        <span>Lacak Permohonan</span>
                    </a>
                @endif
            </nav>

            <!-- Secondary Links -->
            <div class="px-4 pt-6 pb-2">
                <span class="text-[10px] font-bold uppercase tracking-wider text-outline px-2">Dukungan</span>
            </div>
            <nav class="px-3 space-y-1">
                <a href="{{ route('home') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-on-surface-variant hover:bg-surface-container hover:text-on-surface text-label-md transition-all">
                    <span class="material-symbols-outlined text-[20px]">public</span>
                    <span>Halaman Publik</span>
                </a>
                <a href="{{ route('password.change') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-on-surface-variant hover:bg-surface-container hover:text-on-surface text-label-md transition-all">
                    <span class="material-symbols-outlined text-[20px]">lock_reset</span>
                    <span>Ganti Kata Sandi</span>
                </a>
            </nav>
        </div>

        <!-- Sidebar Footer & User Card -->
        <div class="p-3 border-t border-surface-container-high/60 bg-surface-container-low/20">
            <div class="p-3 rounded-xl bg-surface-container border border-outline-variant/40 flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-8 h-8 rounded-full bg-secondary text-on-secondary flex items-center justify-center font-bold text-xs flex-shrink-0">
                        {{ strtoupper(substr($authUser?->name ?? 'U', 0, 1)) }}
                    </div>
                    <div class="flex flex-col min-w-0">
                        <span class="font-label-md text-label-md text-on-surface font-semibold truncate">{{ $authUser?->name }}</span>
                        <span class="text-[11px] text-on-surface-variant truncate">{{ $authUser?->login_id ?: $authUser?->email }}</span>
                    </div>
                </div>
                <form action="{{ route('logout') }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" title="Keluar dari sistem" class="p-1.5 rounded-lg text-on-surface-variant hover:text-error hover:bg-error-container/40 transition-colors">
                        <span class="material-symbols-outlined text-[18px]">logout</span>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <!-- Main Content Area with Topbar -->
    <div class="md:pl-64 flex flex-col flex-1 min-h-screen">
        
        <!-- Topbar (White, glassmorphic, clean) -->
        <header class="sticky top-0 h-16 bg-surface-container-lowest/90 backdrop-blur-md border-b border-outline-variant/40 z-30 flex items-center justify-between px-4 sm:px-6 lg:px-8">
            <div class="flex items-center gap-3">
                <button onclick="toggleSidebar()" class="md:hidden p-2 rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface" aria-label="Buka Menu">
                    <span class="material-symbols-outlined text-[22px]">menu</span>
                </button>
                
                <!-- Breadcrumbs -->
                <nav aria-label="Breadcrumb" class="hidden sm:flex items-center gap-1.5 text-xs text-on-surface-variant">
                    <a href="{{ route('dashboard') }}" class="hover:text-secondary transition-colors">Dashboard</a>
                    <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                    <span class="text-on-surface font-medium">@yield('breadcrumb', $roleTitle)</span>
                </nav>
            </div>

            <!-- Topbar Right Items -->
            <div class="flex items-center gap-3 sm:gap-4">
                <!-- System Status Indicator -->
                <div class="hidden lg:flex items-center gap-1.5 px-3 py-1 rounded-full bg-surface-container text-xs text-on-surface-variant">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>Polinema Cloud Service</span>
                </div>

                <!-- Notifications Pill -->
                <div class="relative">
                    <button class="w-9 h-9 rounded-lg bg-surface-container-low text-on-surface-variant hover:bg-surface-container hover:text-on-surface flex items-center justify-center transition-colors" aria-label="Notifikasi">
                        <span class="material-symbols-outlined text-[20px]">notifications</span>
                    </button>
                </div>

                <!-- Separator -->
                <div class="h-6 w-px bg-surface-container-high hidden sm:block"></div>

                <!-- User Dropdown / Identity -->
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-full bg-secondary-fixed text-on-secondary-fixed flex items-center justify-center font-bold text-xs">
                        {{ strtoupper(substr($authUser?->name ?? 'U', 0, 1)) }}
                    </div>
                    <div class="hidden sm:flex flex-col text-left">
                        <span class="font-label-md text-label-md text-on-surface font-semibold leading-tight">{{ $authUser?->name }}</span>
                        <span class="text-[11px] text-on-surface-variant leading-none">{{ $roleTitle }}</span>
                    </div>
                </div>
            </div>
        </header>

        <!-- Main Workspace -->
        <main class="flex-1 w-full p-4 sm:p-6 lg:p-8 bg-background">
            <div class="max-w-7xl mx-auto flex flex-col gap-6">

                <!-- Flash Alerts -->
                @if(session('status'))
                    <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-center gap-3 shadow-sm animate-fade-in">
                        <span class="material-symbols-outlined text-[20px] text-emerald-600">check_circle</span>
                        <span>{{ session('status') }}</span>
                    </div>
                @endif

                @if(session('warning'))
                    <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-sm flex items-center gap-3 shadow-sm animate-fade-in">
                        <span class="material-symbols-outlined text-[20px] text-amber-600">warning</span>
                        <span>{{ session('warning') }}</span>
                    </div>
                @endif

                @if(session('error'))
                    <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm flex items-center gap-3 shadow-sm animate-fade-in">
                        <span class="material-symbols-outlined text-[20px] text-rose-600">error</span>
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                @yield('content')
            </div>
        </main>
    </div>

    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('app-sidebar');
            const backdrop = document.getElementById('sidebar-backdrop');
            const isClosed = sidebar.classList.contains('-translate-x-full');
            
            if (isClosed) {
                sidebar.classList.remove('-translate-x-full');
                backdrop.classList.remove('hidden');
            } else {
                sidebar.classList.add('-translate-x-full');
                backdrop.classList.add('hidden');
            }
        }
    </script>
    @stack('scripts')
</body>
</html>
