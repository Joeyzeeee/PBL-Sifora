@php
    $base = 'sf-bau-nav-link';
    $active = 'is-active';
    $bookingActive = request()->routeIs('admin.pengajuan*', 'admin.disposisi*', 'organization.approvals.*') && request('invoice') !== '1';
    $orgActive = request()->routeIs('admin.organizations*');
@endphp

<span class="block px-3 pt-2 text-[10px] font-bold uppercase tracking-wider text-outline">Utama</span>
<a href="{{ route('admin.dashboard') }}" class="{{ $base }} {{ request()->routeIs('admin.dashboard') ? $active : '' }}" @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif>
    <span class="material-symbols-outlined">dashboard</span>
    <span>Dashboard</span>
</a>

<details class="sf-bau-nav-group" @if($bookingActive) open @endif>
    <summary class="{{ $bookingActive ? 'has-active-child' : '' }}">
        <span class="sf-bau-nav-summary-label">
            <span class="material-symbols-outlined">description</span>
            <span>Pengajuan</span>
            <span class="sr-only"> (Daftar Peminjaman)</span>
        </span>
        <span class="material-symbols-outlined sf-bau-nav-chevron">expand_more</span>
    </summary>
    <div class="sf-bau-submenu sf-bau-submenu-compact">
        <a href="{{ route('admin.pengajuan') }}" class="{{ request()->routeIs('admin.pengajuan') && !request()->hasAny(['status', 'invoice']) ? $active : '' }}" @if(request()->routeIs('admin.pengajuan') && !request()->hasAny(['status', 'invoice'])) aria-current="page" @endif>
            <span class="material-symbols-outlined">list_alt</span>
            <span><strong>Semua Pengajuan</strong></span>
        </a>
        <a href="{{ route('admin.pengajuan.verification') }}" class="{{ request()->routeIs('admin.pengajuan.verification') ? $active : '' }}" @if(request()->routeIs('admin.pengajuan.verification')) aria-current="page" @endif>
            <span class="material-symbols-outlined">task_alt</span>
            <span><strong>Perlu Verifikasi</strong></span>
        </a>
        <a href="{{ route('admin.disposisi') }}" class="{{ request()->routeIs('admin.disposisi') ? $active : '' }}" @if(request()->routeIs('admin.disposisi')) aria-current="page" @endif>
            <span class="material-symbols-outlined">forward_to_inbox</span>
            <span><strong>Disposisi</strong></span>
        </a>
        <a href="{{ route('organization.approvals.index') }}" class="{{ request()->routeIs('organization.approvals.*') ? $active : '' }}" @if(request()->routeIs('organization.approvals.*')) aria-current="page" @endif>
            <span class="material-symbols-outlined">verified_user</span>
            <span><strong>Persetujuan Organisasi</strong></span>
        </a>
        @if(request()->routeIs('admin.approval'))
            <a href="{{ route('admin.approval') }}" class="{{ $active }}" aria-current="page">
                <span class="material-symbols-outlined">fact_check</span>
                <span><strong>Persetujuan (Lama)</strong></span>
            </a>
        @endif
    </div>
</details>

<a href="{{ route('admin.maintenance.calendar') }}" class="{{ $base }} {{ request()->routeIs('admin.maintenance*') ? $active : '' }}" @if(request()->routeIs('admin.maintenance*')) aria-current="page" @endif>
    <span class="material-symbols-outlined">calendar_month</span>
    <span>Kalender Fasilitas</span>
</a>

<span class="block px-3 pt-5 text-[10px] font-bold uppercase tracking-wider text-outline">Layanan &amp; Fasilitas</span>
<a href="{{ route('admin.fasilitas') }}" class="{{ $base }} {{ (request()->routeIs('admin.fasilitas*') || request()->routeIs('admin.graha.rates.*')) ? $active : '' }}" @if(request()->routeIs('admin.fasilitas*') || request()->routeIs('admin.graha.rates.*')) aria-current="page" @endif>
    <span class="material-symbols-outlined">meeting_room</span>
    <span>Fasilitas</span>
    <span class="sr-only"> (Daftar Fasilitas)</span>
</a>
<a href="{{ route('admin.pengajuan', ['invoice' => 1]) }}" class="{{ $base }} {{ request()->routeIs('admin.pengajuan') && request('invoice') === '1' ? $active : '' }}" @if(request()->routeIs('admin.pengajuan') && request('invoice') === '1') aria-current="page" @endif>
    <span class="material-symbols-outlined">receipt_long</span>
    <span>Pembayaran Eksternal</span>
    <span class="sr-only"> (Invoice &amp; Pembayaran)</span>
</a>

<span class="block px-3 pt-5 text-[10px] font-bold uppercase tracking-wider text-outline">Organisasi &amp; Mandat</span>
<details class="sf-bau-nav-group" @if($orgActive) open @endif>
    <summary class="{{ $orgActive ? 'has-active-child' : '' }}">
        <span class="sf-bau-nav-summary-label">
            <span class="material-symbols-outlined">groups</span>
            <span>Organisasi &amp; Mandat</span>
        </span>
        <span class="material-symbols-outlined sf-bau-nav-chevron">expand_more</span>
    </summary>
    <div class="sf-bau-submenu sf-bau-submenu-compact">
        <a href="{{ route('admin.organizations.index') }}" class="{{ request()->routeIs('admin.organizations.index') ? $active : '' }}" @if(request()->routeIs('admin.organizations.index')) aria-current="page" @endif>
            <span class="material-symbols-outlined">corporate_fare</span>
            <span><strong>Data Organisasi</strong></span>
        </a>
        <a href="{{ route('admin.organizations.authorities.index') }}" class="{{ request()->routeIs('admin.organizations.authorities.*') ? $active : '' }}" @if(request()->routeIs('admin.organizations.authorities.*')) aria-current="page" @endif>
            <span class="material-symbols-outlined">badge</span>
            <span><strong>Pejabat &amp; Mandat</strong></span>
        </a>
    </div>
</details>

<span class="block px-3 pt-5 text-[10px] font-bold uppercase tracking-wider text-outline">Pengaturan &amp; Akun</span>
<a href="{{ route('admin.accounts.index') }}" class="{{ $base }} {{ request()->routeIs('admin.accounts.*') ? $active : '' }}" @if(request()->routeIs('admin.accounts.*')) aria-current="page" @endif>
    <span class="material-symbols-outlined">manage_accounts</span>
    <span>Pengguna &amp; Akun</span>
</a>
<a href="{{ route('admin.laporan') }}" class="{{ $base }} {{ request()->routeIs('admin.laporan') ? $active : '' }}" @if(request()->routeIs('admin.laporan')) aria-current="page" @endif>
    <span class="material-symbols-outlined">bar_chart</span>
    <span>Laporan &amp; Rekap</span>
</a>
