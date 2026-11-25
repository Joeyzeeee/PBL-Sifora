@php
    $initialToasts = [];
    foreach ([
        ['key' => 'status', 'variant' => 'success'],
        ['key' => 'warning', 'variant' => 'warning'],
        ['key' => 'error', 'variant' => 'error'],
        ['key' => 'info', 'variant' => 'info'],
    ] as $flashItem) {
        if (session($flashItem['key'])) {
            $initialToasts[] = [
                'variant' => $flashItem['variant'],
                'message' => (string) session($flashItem['key']),
            ];
        }
    }
@endphp

{{-- Global Toast Stack --}}
<div
    id="sifora-toast-region"
    aria-live="polite"
    aria-atomic="false"
    style="position: fixed; right: 1rem; bottom: 1rem; z-index: 9998; display: flex; flex-direction: column; gap: 0.625rem; width: min(24rem, calc(100vw - 2rem)); pointer-events: none;"
>
    @foreach($initialToasts as $toast)
        @php
            $tone = match($toast['variant']) {
                'success' => ['bg' => '#ecfdf5', 'border' => '#a7f3d0', 'text' => '#065f46', 'icon' => 'check_circle', 'iconColor' => '#059669'],
                'warning' => ['bg' => '#fffbeb', 'border' => '#fde68a', 'text' => '#92400e', 'icon' => 'warning', 'iconColor' => '#d97706'],
                'error' => ['bg' => '#fff1f2', 'border' => '#fecdd3', 'text' => '#9f1239', 'icon' => 'error', 'iconColor' => '#e11d48'],
                default => ['bg' => '#eef2ff', 'border' => '#c7d2fe', 'text' => '#3730a3', 'icon' => 'info', 'iconColor' => '#4f46e5'],
            };
        @endphp
        <div
            data-sifora-initial-toast
            role="status"
            style="pointer-events: auto; display: flex; align-items: flex-start; gap: 0.75rem; border-radius: 0.875rem; border: 1px solid {{ $tone['border'] }}; background: {{ $tone['bg'] }}; color: {{ $tone['text'] }}; padding: 0.875rem 1rem; box-shadow: 0 10px 25px -5px rgba(30,27,75,0.12), 0 4px 10px -4px rgba(30,27,75,0.06); font-size: 0.875rem; line-height: 1.4;"
        >
            <span class="material-symbols-outlined shrink-0" aria-hidden="true" style="font-size: 20px; color: {{ $tone['iconColor'] }}; margin-top: 1px;">{{ $tone['icon'] }}</span>
            <div style="flex: 1; min-width: 0; font-weight: 500; word-break: break-word;">{{ $toast['message'] }}</div>
            <button
                type="button"
                data-sifora-toast-dismiss
                aria-label="Tutup notifikasi"
                style="flex-shrink: 0; border: 0; background: transparent; color: inherit; opacity: 0.7; cursor: pointer; padding: 0.125rem; line-height: 1; border-radius: 0.375rem;"
            >
                <span class="material-symbols-outlined" style="font-size: 18px;">close</span>
            </button>
        </div>
    @endforeach
</div>

{{-- Global Accessible Modal Dialog --}}
<div
    id="sifora-modal-backdrop"
    hidden
    aria-hidden="true"
    style="position: fixed; inset: 0; z-index: 9999; display: none; align-items: center; justify-content: center; padding: 1rem; background: rgba(15, 23, 42, 0.55); backdrop-filter: blur(3px);"
>
    <div
        id="sifora-modal-dialog"
        role="dialog"
        aria-modal="true"
        aria-labelledby="sifora-modal-title"
        aria-describedby="sifora-modal-message"
        tabindex="-1"
        style="width: 100%; max-width: 28rem; border-radius: 1rem; background: #ffffff; border: 1px solid rgba(196, 196, 206, 0.75); box-shadow: 0 24px 48px -12px rgba(30, 27, 75, 0.24); padding: 1.5rem; color: #191a20; font-family: 'Plus Jakarta Sans', sans-serif;"
    >
        <div style="display: flex; align-items: flex-start; gap: 0.875rem;">
            <div
                id="sifora-modal-icon-wrap"
                style="width: 2.5rem; height: 2.5rem; border-radius: 0.75rem; display: flex; align-items: center; justify-content: center; flex-shrink: 0; background: #eef2ff; color: #4f46e5;"
            >
                <span id="sifora-modal-icon" class="material-symbols-outlined" aria-hidden="true" style="font-size: 22px;">help</span>
            </div>
            <div style="flex: 1; min-width: 0;">
                <h2 id="sifora-modal-title" style="margin: 0; font-size: 1rem; font-weight: 700; line-height: 1.35; color: #191a20;">Konfirmasi</h2>
                <p id="sifora-modal-message" style="margin: 0.375rem 0 0; font-size: 0.875rem; line-height: 1.5; color: #46464e; word-break: break-word;"></p>
            </div>
            <button
                type="button"
                id="sifora-modal-close"
                aria-label="Tutup dialog"
                style="flex-shrink: 0; border: 0; background: transparent; color: #64748b; cursor: pointer; padding: 0.25rem; border-radius: 0.5rem; line-height: 1;"
            >
                <span class="material-symbols-outlined" style="font-size: 20px;">close</span>
            </button>
        </div>

        <div id="sifora-modal-input-wrap" hidden style="margin-top: 1rem;">
            <label for="sifora-modal-input" id="sifora-modal-input-label" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #191a20; margin-bottom: 0.375rem;">Catatan</label>
            <input
                id="sifora-modal-input"
                type="text"
                style="width: 100%; height: 2.625rem; border-radius: 0.75rem; border: 1px solid #c7c7d2; background: #f8fafc; padding: 0 0.75rem; font-size: 0.875rem; color: #191a20; box-sizing: border-box;"
            />
            <p id="sifora-modal-input-error" hidden style="margin: 0.375rem 0 0; font-size: 0.75rem; font-weight: 600; color: #be123c;"></p>
        </div>

        <div style="display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 0.625rem; margin-top: 1.25rem; padding-top: 1rem; border-top: 1px solid #eef0f6;">
            <button
                type="button"
                id="sifora-modal-cancel"
                style="height: 2.375rem; padding: 0 1rem; border-radius: 0.75rem; border: 1px solid #d1d5db; background: #ffffff; color: #334155; font-size: 0.8125rem; font-weight: 600; cursor: pointer;"
            >
                Batal
            </button>
            <button
                type="button"
                id="sifora-modal-confirm"
                style="height: 2.375rem; padding: 0 1.125rem; border-radius: 0.75rem; border: 0; background: #4f46e5; color: #ffffff; font-size: 0.8125rem; font-weight: 600; cursor: pointer;"
            >
                Lanjutkan
            </button>
        </div>
    </div>
</div>
