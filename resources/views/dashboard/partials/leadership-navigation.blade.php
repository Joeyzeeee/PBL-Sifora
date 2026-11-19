@php
    $orgSvc = app(\App\Services\Booking\OrganizationApprovalService::class);
    $isWadirII = $orgSvc->hasActiveAppointment($authUser, ['wadir_ii']);
    $isWadirIII = $orgSvc->hasActiveAppointment($authUser, ['wadir_iii']);
    $isDual = $isWadirII && $isWadirIII;

    $isDashboardActive = request()->routeIs('leadership.dashboard') || (request()->routeIs('dashboard') && $authUser?->hasRole('leadership'));
    $isApprovalActive = request()->routeIs('organization.approvals.*') || request()->routeIs('facility.approvals.*');
    $isFasilitasActive = request()->routeIs('fasilitas.*');

    $linkBase = 'sf-student-nav-link group flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm transition-all';
    $activeClass = 'is-active bg-[#EFF6FF] text-[#1D4ED8] font-semibold border-l-4 border-[#2563EB] shadow-none';
    $inactiveClass = 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium border-l-4 border-transparent';
@endphp

<!-- Dashboard Utama -->
<a href="{{ route('leadership.dashboard') }}"
   class="{{ $linkBase }} {{ $isDashboardActive ? $activeClass : $inactiveClass }}"
   @if($isDashboardActive) aria-current="page" @endif>
    <span class="material-symbols-outlined text-[20px] {{ $isDashboardActive ? 'text-[#2563EB]' : 'text-slate-400 group-hover:text-slate-700' }}">grid_view</span>
    <span>Dashboard</span>
</a>

@if($isDual)
<!-- Antrean Persetujuan (Dual Role) -->
<a href="{{ route('organization.approvals.index') }}"
   class="{{ $linkBase }} {{ $isApprovalActive ? $activeClass : $inactiveClass }}"
   @if($isApprovalActive) aria-current="page" @endif>
    <span class="material-symbols-outlined text-[20px] {{ $isApprovalActive ? 'text-[#2563EB]' : 'text-slate-400 group-hover:text-slate-700' }}">fact_check</span>
    <span>Antrean Persetujuan</span>
</a>
@elseif($isWadirII)
<!-- Persetujuan Fasilitas (Wadir II) -->
<a href="{{ route('facility.approvals.index') }}"
   class="{{ $linkBase }} {{ $isApprovalActive ? $activeClass : $inactiveClass }}"
   @if($isApprovalActive) aria-current="page" @endif>
    <span class="material-symbols-outlined text-[20px] {{ $isApprovalActive ? 'text-[#2563EB]' : 'text-slate-400 group-hover:text-slate-700' }}">domain_verification</span>
    <span>Persetujuan Fasilitas</span>
</a>
@elseif($isWadirIII)
<!-- Persetujuan Organisasi (Wadir III) -->
<a href="{{ route('organization.approvals.index') }}"
   class="{{ $linkBase }} {{ $isApprovalActive ? $activeClass : $inactiveClass }}"
   @if($isApprovalActive) aria-current="page" @endif>
    <span class="material-symbols-outlined text-[20px] {{ $isApprovalActive ? 'text-[#2563EB]' : 'text-slate-400 group-hover:text-slate-700' }}">verified_user</span>
    <span>Persetujuan Organisasi</span>
</a>
@endif

<!-- Katalog Fasilitas -->
<a href="{{ route('fasilitas.index') }}"
   class="{{ $linkBase }} {{ $isFasilitasActive ? $activeClass : $inactiveClass }}"
   @if($isFasilitasActive) aria-current="page" @endif>
    <span class="material-symbols-outlined text-[20px] {{ $isFasilitasActive ? 'text-[#2563EB]' : 'text-slate-400 group-hover:text-slate-700' }}">apartment</span>
    <span>Katalog Fasilitas</span>
</a>
