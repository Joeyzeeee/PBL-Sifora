@php
    $base = 'sf-bau-nav-link';
    $active = 'is-active';
    $bookingActive = request()->routeIs('admin.pengajuan*', 'admin.disposisi*', 'admin.approval*');
    $maintenanceActive = request()->routeIs('admin.maintenance.automatic*', 'admin.maintenance.tasks*', 'admin.maintenance.reports*');
@endphp

<span class="block px-3 pt-2 text-[10px] font-bold uppercase tracking-wider text-outline">Utama</span>
<a href="{{ route('admin.dashboard') }}" class="{{ $base }} {{ request()->routeIs('admin.dashboard') ? $active : '' }}" @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif><span class="material-symbols-outlined">dashboard</span><span>Dashboard</span></a>
<details class="sf-bau-nav-group" @if($bookingActive) open @endif>
    <summary class="{{ $bookingActive ? 'has-active-child' : '' }}"><span class="sf-bau-nav-summary-label"><span class="material-symbols-outlined">description</span><span>Daftar Peminjaman</span></span><span class="material-symbols-outlined sf-bau-nav-chevron">expand_more</span></summary>
    <div class="sf-bau-submenu sf-bau-submenu-compact">
        <a href="{{ route('admin.pengajuan') }}" class="{{ request()->routeIs('admin.pengajuan') && !request()->hasAny(['status', 'invoice']) ? $active : '' }}" @if(request()->routeIs('admin.pengajuan') && !request()->hasAny(['status', 'invoice'])) aria-current="page" @endif><span class="material-symbols-outlined">list_alt</span><span><strong>Semua Pengajuan</strong></span></a>
        <a href="{{ route('admin.pengajuan.verification') }}" class="{{ request()->routeIs('admin.pengajuan.verification') ? $active : '' }}" @if(request()->routeIs('admin.pengajuan.verification')) aria-current="page" @endif><span class="material-symbols-outlined">task_alt</span><span><strong>Perlu Verifikasi</strong></span></a>
        <a href="{{ route('admin.disposisi') }}" class="{{ request()->routeIs('admin.disposisi') ? $active : '' }}" @if(request()->routeIs('admin.disposisi')) aria-current="page" @endif><span class="material-symbols-outlined">forward_to_inbox</span><span><strong>Disposisi</strong></span></a>
        <a href="{{ route('admin.approval') }}" class="{{ request()->routeIs('admin.approval') ? $active : '' }}" @if(request()->routeIs('admin.approval')) aria-current="page" @endif><span class="material-symbols-outlined">fact_check</span><span><strong>Persetujuan</strong></span></a>
    </div>
</details>
<a href="{{ route('admin.maintenance.calendar') }}" class="{{ $base }} {{ request()->routeIs('admin.maintenance.calendar', 'admin.maintenance') ? $active : '' }}" @if(request()->routeIs('admin.maintenance.calendar', 'admin.maintenance')) aria-current="page" @endif><span class="material-symbols-outlined">calendar_month</span><span>Kalender Fasilitas</span></a>

<span class="block px-3 pt-5 text-[10px] font-bold uppercase tracking-wider text-outline">Fasilitas</span>
<a href="{{ route('admin.fasilitas') }}" class="{{ $base }} {{ request()->routeIs('admin.fasilitas') && request('edit') !== config('sifora.graha_facility_code') ? $active : '' }}" @if(request()->routeIs('admin.fasilitas') && request('edit') !== config('sifora.graha_facility_code')) aria-current="page" @endif><span class="material-symbols-outlined">meeting_room</span><span>Daftar Fasilitas</span></a>
<a href="{{ route('admin.maintenance.automatic') }}" class="{{ $base }} {{ $maintenanceActive ? $active : '' }}" @if($maintenanceActive) aria-current="page" @endif><span class="material-symbols-outlined">engineering</span><span>Maintenance</span></a>

<span class="block px-3 pt-5 text-[10px] font-bold uppercase tracking-wider text-outline">Penyewaan Graha</span>
<a href="{{ route('admin.graha.rates.index') }}" class="{{ $base }} {{ request()->routeIs('admin.graha.rates.index') || (request()->routeIs('admin.fasilitas') && request('edit') === config('sifora.graha_facility_code')) ? $active : '' }}" @if(request()->routeIs('admin.graha.rates.index') || (request()->routeIs('admin.fasilitas') && request('edit') === config('sifora.graha_facility_code'))) aria-current="page" @endif><span class="material-symbols-outlined">payments</span><span>Tarif Sewa</span></a>
<a href="{{ route('admin.pengajuan', ['invoice' => 1]) }}" class="{{ $base }} {{ request()->routeIs('admin.pengajuan') && request('invoice') === '1' ? $active : '' }}" @if(request()->routeIs('admin.pengajuan') && request('invoice') === '1') aria-current="page" @endif><span class="material-symbols-outlined">receipt_long</span><span>Invoice &amp; Pembayaran</span></a>

<span class="block px-3 pt-5 text-[10px] font-bold uppercase tracking-wider text-outline">Pengelolaan</span>
<a href="{{ route('admin.accounts.index') }}" class="{{ $base }} {{ request()->routeIs('admin.accounts.*') ? $active : '' }}" @if(request()->routeIs('admin.accounts.*')) aria-current="page" @endif><span class="material-symbols-outlined">manage_accounts</span><span>Pengguna &amp; Role</span></a>
<a href="{{ route('admin.organizations.index') }}" class="{{ $base }} {{ request()->routeIs('admin.organizations.*') ? $active : '' }}" @if(request()->routeIs('admin.organizations.*')) aria-current="page" @endif><span class="material-symbols-outlined">groups</span><span>Organisasi</span></a>
<a href="{{ route('admin.laporan') }}" class="{{ $base }} {{ request()->routeIs('admin.laporan') ? $active : '' }}" @if(request()->routeIs('admin.laporan')) aria-current="page" @endif><span class="material-symbols-outlined">bar_chart</span><span>Laporan</span></a>
