@php
    $base = 'sf-bau-nav-link';
    $active = 'is-active';
    $workflowActive = request()->routeIs('admin.pengajuan*', 'admin.disposisi*', 'admin.approval*');
    $facilityActive = request()->routeIs('admin.fasilitas', 'admin.maintenance');
@endphp

<a href="{{ route('admin.dashboard') }}" class="{{ $base }} {{ request()->routeIs('admin.dashboard') ? $active : '' }}" @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif>
    <span class="material-symbols-outlined">dashboard</span>
    <span>Dashboard BAU</span>
</a>

<details class="sf-bau-nav-group" @if($workflowActive) open @endif>
    <summary class="{{ $workflowActive ? 'has-active-child' : '' }}">
        <span class="sf-bau-nav-summary-label"><span class="material-symbols-outlined">description</span><span>Pengajuan Peminjaman</span></span>
        <span class="material-symbols-outlined sf-bau-nav-chevron">expand_more</span>
    </summary>
    <div class="sf-bau-submenu">
        <a href="{{ route('admin.pengajuan') }}" class="{{ request()->routeIs('admin.pengajuan') ? $active : '' }}" @if(request()->routeIs('admin.pengajuan')) aria-current="page" @endif>
            <span class="material-symbols-outlined">list_alt</span><span><strong>Semua Pengajuan</strong><small>Daftar dan pencarian pengajuan</small></span>
        </a>
        <a href="{{ route('admin.pengajuan.verification') }}" class="{{ request()->routeIs('admin.pengajuan.verification') ? $active : '' }}" @if(request()->routeIs('admin.pengajuan.verification')) aria-current="page" @endif>
            <span class="material-symbols-outlined">task_alt</span><span><strong>Perlu Verifikasi</strong><small>Kelengkapan berkas dan jadwal</small></span>
        </a>
        <a href="{{ route('admin.disposisi') }}" class="{{ request()->routeIs('admin.disposisi') ? $active : '' }}" @if(request()->routeIs('admin.disposisi')) aria-current="page" @endif>
            <span class="material-symbols-outlined">forward_to_inbox</span><span><strong>Proses Disposisi</strong><small>Instruksi dan tindak lanjut unit</small></span>
        </a>
        <a href="{{ route('admin.approval') }}" class="{{ request()->routeIs('admin.approval') ? $active : '' }}" @if(request()->routeIs('admin.approval')) aria-current="page" @endif>
            <span class="material-symbols-outlined">fact_check</span><span><strong>Monitoring Persetujuan</strong><small>Pantau tahapan dan keputusan</small></span>
        </a>
    </div>
</details>

<details class="sf-bau-nav-group" @if($facilityActive) open @endif>
    <summary class="{{ $facilityActive ? 'has-active-child' : '' }}">
        <span class="sf-bau-nav-summary-label"><span class="material-symbols-outlined">domain</span><span>Pengelolaan Fasilitas</span></span>
        <span class="material-symbols-outlined sf-bau-nav-chevron">expand_more</span>
    </summary>
    <div class="sf-bau-submenu sf-bau-submenu-compact">
        <a href="{{ route('admin.fasilitas') }}" class="{{ request()->routeIs('admin.fasilitas') ? $active : '' }}" @if(request()->routeIs('admin.fasilitas')) aria-current="page" @endif>
            <span class="material-symbols-outlined">meeting_room</span><span><strong>Data Fasilitas</strong><small>Katalog, kapasitas, dan tarif</small></span>
        </a>
        <a href="{{ route('admin.maintenance') }}" class="{{ request()->routeIs('admin.maintenance') ? $active : '' }}" @if(request()->routeIs('admin.maintenance')) aria-current="page" @endif>
            <span class="material-symbols-outlined">calendar_month</span><span><strong>Jadwal &amp; Pemeliharaan</strong><small>Perawatan dan blokir jadwal</small></span>
        </a>
    </div>
</details>

<a href="{{ route('admin.laporan') }}" class="{{ $base }} {{ request()->routeIs('admin.laporan') ? $active : '' }}" @if(request()->routeIs('admin.laporan')) aria-current="page" @endif>
    <span class="material-symbols-outlined">bar_chart</span>
    <span>Laporan &amp; Rekap</span>
</a>
