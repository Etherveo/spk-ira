const initUiInteractions = () => {
    window.__spkUiInitialized = true;

    // 1. Konfirmasi hapus sebelum form disubmit (didaftarkan lebih dulu dari loading state)
    document.querySelectorAll('form[data-confirm-message]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const msg = form.getAttribute('data-confirm-message');
            if (msg && ! window.confirm(msg)) {
                event.preventDefault();
            }
        });
    });

    // 2. State loading otomatis pada form dengan atribut data-loading-form
    document.querySelectorAll('form[data-loading-form]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (event.defaultPrevented) {
                return;
            }
            const submitButtons = form.querySelectorAll('[data-submit-button]');
            submitButtons.forEach((btn) => {
                if (btn.disabled) {
                    return;
                }
                btn.disabled = true;
                btn.setAttribute('aria-disabled', 'true');
                btn.setAttribute('aria-busy', 'true');
                btn.setAttribute('data-loading', 'true');

                const labelEl = btn.querySelector('[data-button-label]');
                const loadingText = btn.getAttribute('data-loading-text');
                if (labelEl && loadingText) {
                    labelEl.textContent = loadingText;
                }
            });
        });
    });

    // 3. Toggle menu navigasi mobile yang aksesibel lewat keyboard
    const toggleBtn = document.querySelector('[data-mobile-menu-toggle]');
    const mobilePanel = document.getElementById('mobile-nav-panel');

    if (toggleBtn && mobilePanel) {
        const setOpen = (isOpen) => {
            mobilePanel.classList.toggle('hidden', ! isOpen);
            toggleBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        };

        toggleBtn.addEventListener('click', () => {
            const currentlyOpen = toggleBtn.getAttribute('aria-expanded') === 'true';
            setOpen(! currentlyOpen);
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && toggleBtn.getAttribute('aria-expanded') === 'true') {
                setOpen(false);
                toggleBtn.focus();
            }
        });
    }

    // 4. Hitung total bobot secara langsung pada halaman Kriteria & Bobot
    document.querySelectorAll('form[data-bobot-form]').forEach((form) => {
        const inputs = Array.from(form.querySelectorAll('[data-bobot-input]'));
        const totalValueEl = form.querySelector('[data-bobot-total-value]');
        const statusTextEl = form.querySelector('[data-bobot-status-text]');
        const statusBoxEl = form.querySelector('[data-bobot-status-box]');

        if (! inputs.length || ! totalValueEl || ! statusTextEl) {
            return;
        }

        const updateLiveBobot = () => {
            let total = 0;
            let hasEmptyOrInvalid = false;
            let hasNegative = false;
            let hasZero = false;

            inputs.forEach((input) => {
                const raw = (input.value ?? '').trim();
                if (raw === '') {
                    hasEmptyOrInvalid = true;
                    return;
                }
                const num = Number(raw.replace(',', '.'));
                if (! Number.isFinite(num)) {
                    hasEmptyOrInvalid = true;
                    return;
                }
                if (num < 0) {
                    hasNegative = true;
                }
                if (Math.abs(num) <= 1e-9) {
                    hasZero = true;
                }
                total += num;
            });

            const roundedTotal = Math.round(total * 10000) / 10000;
            totalValueEl.textContent = roundedTotal.toLocaleString('id-ID', {
                maximumFractionDigits: 4,
            });

            let statusText = '';
            let boxClass = 'border-red-300 bg-red-50 text-red-900';

            if (hasEmptyOrInvalid) {
                statusText = 'DITOLAK: ada bobot kosong atau bukan angka.';
            } else if (hasNegative) {
                statusText = 'DITOLAK: bobot tidak boleh negatif.';
            } else if (Math.abs(roundedTotal - 100) > 1e-6) {
                const selisih = Math.round((100 - roundedTotal) * 10000) / 10000;
                const selisihLabel = selisih > 0
                    ? `kurang ${selisih.toLocaleString('id-ID', { maximumFractionDigits: 4 })}`
                    : `lebih ${Math.abs(selisih).toLocaleString('id-ID', { maximumFractionDigits: 4 })}`;
                statusText = `Belum tepat 100 (${selisihLabel}).`;
            } else if (hasZero) {
                statusText = 'PERHATIAN: total = 100, namun ada kriteria berbobot 0.';
                boxClass = 'border-amber-300 bg-amber-50 text-amber-950';
            } else {
                statusText = 'VALID: total bobot tepat 100.';
                boxClass = 'border-emerald-300 bg-emerald-50 text-emerald-950';
            }

            statusTextEl.textContent = statusText;
            if (statusBoxEl) {
                statusBoxEl.className = `rounded-xl border px-4 py-3 flex flex-wrap items-center justify-between gap-3 ${boxClass}`;
            }
        };

        inputs.forEach((input) => input.addEventListener('input', updateLiveBobot));
        updateLiveBobot();
    });

    // 5. Tombol cetak laporan pada halaman hasil
    document.querySelectorAll('[data-print-trigger]').forEach((btn) => {
        btn.addEventListener('click', () => {
            window.print();
        });
    });

    // 6. Eye toggle tampil/sembunyi kata sandi (aksesibel keyboard, tidak mengirim form)
    document.querySelectorAll('[data-password-toggle]').forEach((btn) => {
        btn.addEventListener('click', (event) => {
            event.preventDefault();
            const targetId = btn.getAttribute('aria-controls');
            const input = targetId ? document.getElementById(targetId) : null;
            if (! input) {
                return;
            }

            const showing = input.type === 'text';
            input.type = showing ? 'password' : 'text';

            const nextShowing = ! showing;
            const label = nextShowing ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi';
            btn.setAttribute('aria-pressed', nextShowing ? 'true' : 'false');
            btn.setAttribute('aria-label', label);
            btn.setAttribute('title', label);

            const srLabel = btn.querySelector('[data-password-toggle-label]');
            if (srLabel) {
                srLabel.textContent = label;
            }

            const eyeOpen = btn.querySelector('[data-eye-open]');
            const eyeClosed = btn.querySelector('[data-eye-closed]');
            if (eyeOpen && eyeClosed) {
                eyeOpen.classList.toggle('hidden', nextShowing);
                eyeClosed.classList.toggle('hidden', ! nextShowing);
            }
        });
    });

    // 7. Sinkronisasi nilai antar tampilan tabel desktop dan kartu mobile pada matriks modular
    document.querySelectorAll('[data-sync-nilai-key]').forEach((input) => {
        input.addEventListener('input', () => {
            const key = input.getAttribute('data-sync-nilai-key');
            if (! key) {
                return;
            }
            document.querySelectorAll(`[data-sync-nilai-key="${key}"]`).forEach((other) => {
                if (other !== input && other.value !== input.value) {
                    other.value = input.value;
                }
            });
        });
    });
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initUiInteractions);
} else {
    initUiInteractions();
}
