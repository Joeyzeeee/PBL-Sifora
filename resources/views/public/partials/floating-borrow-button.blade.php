@php($guestBorrowRestricted = app(\App\Support\StagingDemoMode::class)->shouldHideGrahaFromVisitor(request()))
@php($hideFloatingBorrow = request()->routeIs('guest.booking.*', 'guest.track*', 'guest.revision.*', 'guest.invoice.*', 'guest.payment.*', 'peminjaman.*', 'mitra.track', 'verifikasi', 'document.verify', 'maintenance.public.*'))
@if(! $hideFloatingBorrow && ! $guestBorrowRestricted)
    @php($floatingBorrowUrl = auth()->check() && ! auth()->user()->hasRole('external') ? \App\Support\SafeRoute::to('peminjaman.create') : route('guest.booking.create'))
    <style>
        a.sf-fab-borrow {
            position: fixed;
            right: 28px;
            bottom: calc(38px + env(safe-area-inset-bottom, 0px));
            z-index: 45;
            display: inline-flex;
            align-items: center;
            justify-content: flex-start;
            width: 56px;
            height: 56px;
            padding: 0;
            overflow: hidden;
            border-radius: 9999px;
            border: 1px solid rgba(255, 255, 255, 0.58);
            background: linear-gradient(135deg, #2563eb, #3b82f6);
            color: #ffffff;
            text-decoration: none;
            box-shadow: 0 12px 28px rgba(37, 99, 235, 0.34), 0 4px 0 rgba(29, 78, 216, 0.38), inset 0 1px 0 rgba(255, 255, 255, 0.55);
            transition-property: width, transform, box-shadow !important;
            transition-duration: 0.45s, 0.35s, 0.35s !important;
            transition-timing-function: cubic-bezier(0.22, 1, 0.36, 1) !important;
            will-change: width, transform;
        }
        a.sf-fab-borrow .sf-fab-borrow-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 54px;
            height: 54px;
            flex: none;
            transform: rotate(0deg);
            transition-property: transform !important;
            transition-duration: 0.6s !important;
            transition-timing-function: cubic-bezier(0.22, 1, 0.36, 1) !important;
            will-change: transform;
        }
        a.sf-fab-borrow .sf-fab-borrow-label {
            opacity: 0;
            white-space: nowrap;
            padding-right: 20px;
            font-family: "Plus Jakarta Sans", Inter, Arial, sans-serif;
            font-size: 13px;
            font-weight: 700;
            letter-spacing: -0.01em;
            transform: translateX(-12px);
            transition-property: opacity, transform !important;
            transition-duration: 0.32s, 0.45s !important;
            transition-timing-function: ease, cubic-bezier(0.22, 1, 0.36, 1) !important;
            transition-delay: 0.08s, 0.04s !important;
        }
        a.sf-fab-borrow:hover,
        a.sf-fab-borrow:focus-visible {
            width: 192px;
            transform: translateY(-4px);
            color: #ffffff;
            box-shadow: 0 18px 36px rgba(37, 99, 235, 0.42), 0 5px 0 rgba(29, 78, 216, 0.42), inset 0 1px 0 rgba(255, 255, 255, 0.65);
        }
        a.sf-fab-borrow:hover .sf-fab-borrow-icon,
        a.sf-fab-borrow:focus-visible .sf-fab-borrow-icon {
            transform: rotate(360deg);
        }
        a.sf-fab-borrow:hover .sf-fab-borrow-label,
        a.sf-fab-borrow:focus-visible .sf-fab-borrow-label {
            opacity: 1;
            transform: translateX(0);
        }
        @media (max-width: 640px) {
            a.sf-fab-borrow {
                right: 18px;
                bottom: calc(26px + env(safe-area-inset-bottom, 0px));
                width: 52px;
                height: 52px;
            }
            a.sf-fab-borrow .sf-fab-borrow-icon {
                width: 50px;
                height: 50px;
            }
            a.sf-fab-borrow:hover,
            a.sf-fab-borrow:focus-visible {
                width: 184px;
            }
        }
    </style>

    <a href="{{ $floatingBorrowUrl }}" class="sf-fab-borrow" aria-label="Pinjam Fasilitas" title="Pinjam Fasilitas">
        <span class="sf-fab-borrow-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                <path d="M12 5v14M5 12h14"/>
            </svg>
        </span>
        <span class="sf-fab-borrow-label">Pinjam Fasilitas</span>
    </a>
@endif
