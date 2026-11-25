(() => {
    const TONES = {
        success: { bg: '#ecfdf5', border: '#a7f3d0', text: '#065f46', icon: 'check_circle', iconColor: '#059669' },
        warning: { bg: '#fffbeb', border: '#fde68a', text: '#92400e', icon: 'warning', iconColor: '#d97706' },
        error: { bg: '#fff1f2', border: '#fecdd3', text: '#9f1239', icon: 'error', iconColor: '#e11d48' },
        info: { bg: '#eef2ff', border: '#c7d2fe', text: '#3730a3', icon: 'info', iconColor: '#4f46e5' },
        danger: { bg: '#fff1f2', border: '#fecdd3', text: '#9f1239', icon: 'warning', iconColor: '#e11d48' },
        confirm: { bg: '#eef2ff', border: '#c7d2fe', text: '#3730a3', icon: 'help', iconColor: '#4f46e5' },
    };

    function getFocusableElements(container) {
        return [...container.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])')]
            .filter((el) => el.offsetParent !== null || el === document.activeElement);
    }

    function wireInitialToasts() {
        const region = document.getElementById('sifora-toast-region');
        if (!region) return;
        region.querySelectorAll('[data-sifora-initial-toast]').forEach((toastEl) => {
            if (toastEl.dataset.siforaWired === '1') return;
            toastEl.dataset.siforaWired = '1';
            const closeBtn = toastEl.querySelector('[data-sifora-toast-dismiss]');
            const dismiss = () => {
                toastEl.remove();
            };
            closeBtn?.addEventListener('click', dismiss);
            window.setTimeout(dismiss, 6500);
        });
    }

    function toast(message, variant = 'info', duration = 5500) {
        if (!message) return;
        const region = document.getElementById('sifora-toast-region');
        if (!region) return;

        const tone = TONES[variant] || TONES.info;
        const item = document.createElement('div');
        item.setAttribute('role', 'status');
        item.style.cssText = `pointer-events: auto; display: flex; align-items: flex-start; gap: 0.75rem; border-radius: 0.875rem; border: 1px solid ${tone.border}; background: ${tone.bg}; color: ${tone.text}; padding: 0.875rem 1rem; box-shadow: 0 10px 25px -5px rgba(30,27,75,0.12), 0 4px 10px -4px rgba(30,27,75,0.06); font-size: 0.875rem; line-height: 1.4;`;

        const icon = document.createElement('span');
        icon.className = 'material-symbols-outlined shrink-0';
        icon.setAttribute('aria-hidden', 'true');
        icon.style.cssText = `font-size: 20px; color: ${tone.iconColor}; margin-top: 1px;`;
        icon.textContent = tone.icon;

        const body = document.createElement('div');
        body.style.cssText = 'flex: 1; min-width: 0; font-weight: 500; word-break: break-word;';
        body.textContent = String(message);

        const closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.setAttribute('aria-label', 'Tutup notifikasi');
        closeBtn.style.cssText = 'flex-shrink: 0; border: 0; background: transparent; color: inherit; opacity: 0.7; cursor: pointer; padding: 0.125rem; line-height: 1; border-radius: 0.375rem;';
        const closeIcon = document.createElement('span');
        closeIcon.className = 'material-symbols-outlined';
        closeIcon.style.fontSize = '18px';
        closeIcon.textContent = 'close';
        closeBtn.appendChild(closeIcon);

        const dismiss = () => item.remove();
        closeBtn.addEventListener('click', dismiss);

        item.append(icon, body, closeBtn);
        region.appendChild(item);

        if (duration > 0) {
            window.setTimeout(dismiss, duration);
        }
    }

    let modalPromiseQueue = Promise.resolve();

    function openModal(options = {}) {
        const task = modalPromiseQueue.then(() => showModalInternal(options));
        modalPromiseQueue = task.catch(() => undefined);
        return task;
    }

    function showModalInternal(options = {}) {
        return new Promise((resolve) => {
            const backdrop = document.getElementById('sifora-modal-backdrop');
            const dialog = document.getElementById('sifora-modal-dialog');
            const titleEl = document.getElementById('sifora-modal-title');
            const messageEl = document.getElementById('sifora-modal-message');
            const iconWrap = document.getElementById('sifora-modal-icon-wrap');
            const iconEl = document.getElementById('sifora-modal-icon');
            const inputWrap = document.getElementById('sifora-modal-input-wrap');
            const inputLabel = document.getElementById('sifora-modal-input-label');
            const inputEl = document.getElementById('sifora-modal-input');
            const inputError = document.getElementById('sifora-modal-input-error');
            const cancelBtn = document.getElementById('sifora-modal-cancel');
            const confirmBtn = document.getElementById('sifora-modal-confirm');
            const closeBtn = document.getElementById('sifora-modal-close');

            if (!backdrop || !dialog || !confirmBtn || !cancelBtn) {
                resolve(options.mode === 'prompt' ? null : false);
                return;
            }

            const mode = options.mode || 'confirm'; // 'alert' | 'confirm' | 'prompt'
            const variant = options.variant || (mode === 'alert' ? 'info' : 'confirm');
            const tone = TONES[variant] || TONES.confirm;
            const previousActive = document.activeElement instanceof HTMLElement ? document.activeElement : null;

            titleEl.textContent = options.title || (mode === 'alert' ? 'Informasi' : 'Konfirmasi Tindakan');
            messageEl.textContent = options.message || '';

            iconWrap.style.background = tone.bg;
            iconWrap.style.color = tone.iconColor;
            iconEl.textContent = options.icon || tone.icon;

            const isDanger = variant === 'danger' || variant === 'error';
            confirmBtn.style.background = isDanger ? '#e11d48' : '#4f46e5';
            confirmBtn.textContent = options.confirmText || (mode === 'alert' ? 'Mengerti' : 'Lanjutkan');
            cancelBtn.textContent = options.cancelText || 'Batal';
            cancelBtn.hidden = mode === 'alert';

            if (mode === 'prompt') {
                inputWrap.hidden = false;
                inputLabel.textContent = options.inputLabel || 'Catatan';
                inputEl.placeholder = options.placeholder || '';
                inputEl.value = options.defaultValue || '';
                inputError.hidden = true;
                inputError.textContent = '';
            } else {
                inputWrap.hidden = true;
                inputError.hidden = true;
                inputError.textContent = '';
            }

            backdrop.hidden = false;
            backdrop.setAttribute('aria-hidden', 'false');
            backdrop.style.display = 'flex';

            let settled = false;
            const cleanup = (result) => {
                if (settled) return;
                settled = true;
                backdrop.hidden = true;
                backdrop.setAttribute('aria-hidden', 'true');
                backdrop.style.display = 'none';
                document.removeEventListener('keydown', onKeyDown, true);
                confirmBtn.removeEventListener('click', onConfirm);
                cancelBtn.removeEventListener('click', onCancel);
                closeBtn?.removeEventListener('click', onCancel);
                backdrop.removeEventListener('click', onBackdropClick);
                if (previousActive && typeof previousActive.focus === 'function' && document.contains(previousActive)) {
                    previousActive.focus();
                }
                resolve(result);
            };

            const onCancel = () => {
                cleanup(mode === 'prompt' ? null : false);
            };

            const onConfirm = () => {
                if (mode === 'prompt') {
                    const value = inputEl.value.trim();
                    if (options.required && !value) {
                        inputError.textContent = options.requiredMessage || 'Kolom ini wajib diisi.';
                        inputError.hidden = false;
                        inputEl.focus();
                        return;
                    }
                    cleanup(value);
                    return;
                }
                cleanup(true);
            };

            const onBackdropClick = (e) => {
                if (e.target === backdrop) {
                    onCancel();
                }
            };

            const onKeyDown = (e) => {
                if (e.key === 'Escape') {
                    e.preventDefault();
                    onCancel();
                    return;
                }
                if (e.key === 'Enter' && mode === 'prompt' && document.activeElement === inputEl) {
                    e.preventDefault();
                    onConfirm();
                    return;
                }
                if (e.key === 'Tab') {
                    const focusables = getFocusableElements(dialog);
                    if (focusables.length === 0) {
                        e.preventDefault();
                        dialog.focus();
                        return;
                    }
                    const first = focusables[0];
                    const last = focusables[focusables.length - 1];
                    if (e.shiftKey && (document.activeElement === first || !dialog.contains(document.activeElement))) {
                        e.preventDefault();
                        last.focus();
                    } else if (!e.shiftKey && document.activeElement === last) {
                        e.preventDefault();
                        first.focus();
                    }
                }
            };

            document.addEventListener('keydown', onKeyDown, true);
            confirmBtn.addEventListener('click', onConfirm);
            cancelBtn.addEventListener('click', onCancel);
            closeBtn?.addEventListener('click', onCancel);
            backdrop.addEventListener('click', onBackdropClick);

            window.requestAnimationFrame(() => {
                if (mode === 'prompt') {
                    inputEl.focus();
                    inputEl.select();
                } else if (!cancelBtn.hidden) {
                    confirmBtn.focus();
                } else {
                    confirmBtn.focus();
                }
            });
        });
    }

    function resetFormLocks(form) {
        if (!(form instanceof HTMLFormElement)) return;
        delete form.dataset.siforaSubmitting;
        delete form.dataset.siforaConfirmed;
        form.querySelectorAll('button[type="submit"], button:not([type]), input[type="submit"]').forEach((btn) => {
            if (btn.dataset.siforaLocked === '1') {
                btn.disabled = false;
                btn.style.pointerEvents = '';
                btn.style.opacity = '';
                delete btn.dataset.siforaLocked;
            }
        });
    }

    function lockFormSubmit(form, submitter) {
        form.dataset.siforaSubmitting = '1';
        window.setTimeout(() => {
            form.querySelectorAll('button[type="submit"], button:not([type]), input[type="submit"]').forEach((btn) => {
                if (!btn.name) {
                    if (!btn.disabled) {
                        btn.dataset.siforaLocked = '1';
                        btn.disabled = true;
                    }
                } else if (btn === submitter) {
                    btn.dataset.siforaLocked = '1';
                    btn.style.pointerEvents = 'none';
                    btn.style.opacity = '0.75';
                }
            });
        }, 0);
    }

    function wireDeclarativeForms() {
        document.addEventListener('invalid', (event) => {
            const target = event.target;
            if (target && target.form instanceof HTMLFormElement) {
                resetFormLocks(target.form);
            }
        }, true);

        window.addEventListener('pageshow', (event) => {
            if (event.persisted) {
                document.querySelectorAll('form[data-sifora-submitting="1"], form[data-sifora-confirmed="1"]').forEach(resetFormLocks);
            }
        });

        document.addEventListener('submit', async (event) => {
            if (event.defaultPrevented) return;
            const form = event.target;
            if (!(form instanceof HTMLFormElement)) return;
            if (form.hasAttribute('wire:submit') || form.hasAttribute('wire:submit.prevent')) return;

            const method = (form.getAttribute('method') || 'get').toLowerCase();
            if (method === 'get' && !form.dataset.confirm) return;

            if (form.dataset.siforaSubmitting === '1') {
                event.preventDefault();
                return;
            }

            const confirmMessage = form.dataset.confirm;
            const submitter = event.submitter instanceof HTMLElement ? event.submitter : null;

            if (confirmMessage && form.dataset.siforaConfirmed !== '1') {
                event.preventDefault();
                const confirmed = await openModal({
                    mode: 'confirm',
                    title: form.dataset.confirmTitle || 'Konfirmasi Tindakan',
                    message: confirmMessage,
                    variant: form.dataset.confirmVariant || 'confirm',
                    confirmText: form.dataset.confirmOk || 'Ya, Lanjutkan',
                    cancelText: form.dataset.confirmCancel || 'Batal',
                });
                if (!confirmed) {
                    return;
                }
                form.dataset.siforaConfirmed = '1';
                if (typeof form.requestSubmit === 'function' && submitter && form.contains(submitter)) {
                    form.requestSubmit(submitter);
                } else if (typeof form.requestSubmit === 'function') {
                    form.requestSubmit();
                } else {
                    lockFormSubmit(form, submitter);
                    form.submit();
                }
                return;
            }

            if (form.dataset.preventDoubleSubmit !== 'false') {
                lockFormSubmit(form, submitter);
            }
        });
    }

    window.SiforaUI = {
        toast,
        modal: openModal,
        alert: (message, options = {}) => openModal({
            mode: 'alert',
            variant: options.variant || 'warning',
            title: options.title || 'Pemberitahuan',
            message,
            confirmText: options.confirmText || 'Mengerti',
        }),
        confirm: (message, options = {}) => openModal({
            mode: 'confirm',
            variant: options.variant || 'confirm',
            title: options.title || 'Konfirmasi Tindakan',
            message,
            confirmText: options.confirmText || 'Ya, Lanjutkan',
            cancelText: options.cancelText || 'Batal',
        }),
        prompt: (message, options = {}) => openModal({
            mode: 'prompt',
            variant: options.variant || 'info',
            title: options.title || 'Masukkan Informasi',
            message,
            inputLabel: options.inputLabel,
            placeholder: options.placeholder,
            defaultValue: options.defaultValue,
            required: options.required ?? true,
            requiredMessage: options.requiredMessage,
            confirmText: options.confirmText || 'Kirim',
            cancelText: options.cancelText || 'Batal',
        }),
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => {
            wireInitialToasts();
            wireDeclarativeForms();
        });
    } else {
        wireInitialToasts();
        wireDeclarativeForms();
    }
})();
