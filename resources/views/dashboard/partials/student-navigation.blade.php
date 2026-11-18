@php
    $orgSvc = app(\App\Services\Booking\OrganizationApprovalService::class);
    $navCanApproveOrg = $orgSvc->hasActiveAppointment($authUser, ['chair', 'vice_chair']);
    $navCanApproveBem = $orgSvc->hasActiveAppointment($authUser, ['bem_president', 'bem_vice_president']);
    $hasActiveMemberships = $authUser?->activeMemberships()->exists() ?? false;

    $isDashboardActive = request()->routeIs('mahasiswa.dashboard') || (request()->routeIs('dashboard') && $authUser?->hasRole('student'));
    $isFasilitasActive = request()->routeIs('fasilitas.*');
    $isPeminjamanCreateActive = request()->routeIs('peminjaman.create*');
    $isPeminjamanTrackActive = request()->routeIs('peminjaman.track*', 'peminjaman.show*');
    $isDraftActive = request()->routeIs('student.organization-drafts.*');
    $isOrgApprovalActive = request()->routeIs('organization.approvals.*') && $navCanApproveOrg;
    $isBemApprovalActive = request()->routeIs('organization.approvals.*') && $navCanApproveBem && !$navCanApproveOrg;

    $linkBase = 'sf-student-nav-link group flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm transition-all';
    $activeClass = 'is-active bg-[#EFF6FF] text-[#1D4ED8] font-semibold border-l-4 border-[#2563EB] shadow-none';
    $inactiveClass = 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium border-l-4 border-transparent';
@endphp

<!-- Dashboard Utama -->
<a href="{{ route('mahasiswa.dashboard') }}"
   class="{{ $linkBase }} {{ $isDashboardActive ? $activeClass : $inactiveClass }}"
   @if($isDashboardActive) aria-current="page" @endif>
    <span class="material-symbols-outlined text-[20px] {{ $isDashboardActive ? 'text-[#2563EB]' : 'text-slate-400 group-hover:text-slate-700' }}">grid_view</span>
    <span>Dashboard</span>
</a>

<!-- Katalog Fasilitas -->
<a href="{{ route('fasilitas.index') }}"
   class="{{ $linkBase }} {{ $isFasilitasActive ? $activeClass : $inactiveClass }}"
   @if($isFasilitasActive) aria-current="page" @endif>
    <span class="material-symbols-outlined text-[20px] {{ $isFasilitasActive ? 'text-[#2563EB]' : 'text-slate-400 group-hover:text-slate-700' }}">apartment</span>
    <span>Katalog Fasilitas</span>
</a>

<!-- Buat Pengajuan -->
<a href="{{ route('peminjaman.create') }}"
   class="{{ $linkBase }} {{ $isPeminjamanCreateActive ? $activeClass : $inactiveClass }}"
   @if($isPeminjamanCreateActive) aria-current="page" @endif>
    <span class="material-symbols-outlined text-[20px] {{ $isPeminjamanCreateActive ? 'text-[#2563EB]' : 'text-slate-400 group-hover:text-slate-700' }}">add_circle</span>
    <span>Buat Pengajuan</span>
</a>

<!-- Pengajuan Saya -->
<a href="{{ route('peminjaman.track') }}"
   class="{{ $linkBase }} {{ $isPeminjamanTrackActive ? $activeClass : $inactiveClass }}"
   @if($isPeminjamanTrackActive) aria-current="page" @endif>
    <span class="material-symbols-outlined text-[20px] {{ $isPeminjamanTrackActive ? 'text-[#2563EB]' : 'text-slate-400 group-hover:text-slate-700' }}">receipt_long</span>
    <span>Pengajuan Saya</span>
</a>

<!-- Draf Mandat Organisasi (jika tergabung dalam organisasi) -->
@if($hasActiveMemberships)
<a href="{{ route('student.organization-drafts.index') }}"
   class="{{ $linkBase }} {{ $isDraftActive ? $activeClass : $inactiveClass }}"
   @if($isDraftActive) aria-current="page" @endif>
    <span class="material-symbols-outlined text-[20px] {{ $isDraftActive ? 'text-[#2563EB]' : 'text-slate-400 group-hover:text-slate-700' }}">edit_document</span>
    <span>Draf Mandat Organisasi</span>
</a>
@endif

<!-- Menu Persetujuan Pejabat Mahasiswa (Kondisional Hak Akses) -->
@if($navCanApproveOrg)
<a href="{{ route('organization.approvals.index') }}"
   class="{{ $linkBase }} {{ $isOrgApprovalActive ? $activeClass : $inactiveClass }}"
   @if($isOrgApprovalActive) aria-current="page" @endif>
    <span class="material-symbols-outlined text-[20px] {{ $isOrgApprovalActive ? 'text-[#2563EB]' : 'text-slate-400 group-hover:text-slate-700' }}">verified_user</span>
    <span>Persetujuan Organisasi</span>
</a>
@endif

@if($navCanApproveBem)
<a href="{{ route('organization.approvals.index') }}"
   class="{{ $linkBase }} {{ $isBemApprovalActive ? $activeClass : $inactiveClass }}"
   @if($isBemApprovalActive) aria-current="page" @endif>
    <span class="material-symbols-outlined text-[20px] {{ $isBemApprovalActive ? 'text-[#2563EB]' : 'text-slate-400 group-hover:text-slate-700' }}">how_to_vote</span>
    <span>Persetujuan BEM</span>
</a>
@endif
