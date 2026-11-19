@php
    $isDashboardActive = request()->routeIs('advisor.dashboard') || (request()->routeIs('dashboard') && $authUser?->hasRole('advisor'));
    $isApprovalActive = request()->routeIs('organization.approvals.*') || request()->routeIs('facility.approvals.*');

    $linkBase = 'sf-student-nav-link group flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm transition-all';
    $activeClass = 'is-active bg-[#EFF6FF] text-[#1D4ED8] font-semibold border-l-4 border-[#2563EB] shadow-none';
    $inactiveClass = 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium border-l-4 border-transparent';
@endphp

<!-- Dashboard Utama -->
<a href="{{ route('advisor.dashboard') }}"
   class="{{ $linkBase }} {{ $isDashboardActive ? $activeClass : $inactiveClass }}"
   @if($isDashboardActive) aria-current="page" @endif>
    <span class="material-symbols-outlined text-[20px] {{ $isDashboardActive ? 'text-[#2563EB]' : 'text-slate-400 group-hover:text-slate-700' }}">grid_view</span>
    <span>Dashboard</span>
</a>

<!-- Persetujuan Fasilitas (Dosen Pembina) -->
<a href="{{ route('facility.approvals.index') }}"
   class="{{ $linkBase }} {{ $isApprovalActive ? $activeClass : $inactiveClass }}"
   @if($isApprovalActive) aria-current="page" @endif>
    <span class="material-symbols-outlined text-[20px] {{ $isApprovalActive ? 'text-[#2563EB]' : 'text-slate-400 group-hover:text-slate-700' }}">domain_verification</span>
    <span>Persetujuan Fasilitas</span>
</a>
