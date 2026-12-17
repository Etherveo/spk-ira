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

    // 3. Toggle menu navigasi mobile yang dapat ditutup lewat tombol atau Escape
    const toggleBtn = document.querySelector('[data-mobile-menu-toggle]');
    const mobileMenu = document.getElementById('mobile-nav-panel');
    if (toggleBtn && mobileMenu) {
        const setOpen = (isOpen) => {
            mobileMenu.classList.toggle('hidden', ! isOpen);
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

    // 4. Hitung total bobot secara langsung pada halaman Bobot Kriteria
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

    // 7. Sinkronisasi nilai antar tampilan tabel desktop dan kartu mobile pada matriks skor
    const syncSiblingFields = (sourceEl) => {
        const key = sourceEl.getAttribute('data-sync-nilai-key');
        if (! key) {
            return;
        }
        document.querySelectorAll(`[data-sync-nilai-key="${key}"]`).forEach((other) => {
            if (other !== sourceEl && other.value !== sourceEl.value) {
                other.value = sourceEl.value;
            }
        });
    };

    document.querySelectorAll('[data-sync-nilai-key]').forEach((field) => {
        const evtName = field.tagName === 'SELECT' ? 'change' : 'input';
        field.addEventListener(evtName, () => syncSiblingFields(field));
    });

    // 8. Sinkronisasi preset skala & keterangan arah Benefit vs Cost pada form kriteria
    document.querySelectorAll('[data-kriteria-preset-form]').forEach((form) => {
        const attrSelect = form.querySelector('[data-atribut-select]');
        const presetSelect = form.querySelector('[data-preset-select]');
        const presetsJson = form.getAttribute('data-presets-json');
        if (! attrSelect || ! presetSelect || ! presetsJson) {
            return;
        }

        let presets = {};
        try {
            presets = JSON.parse(presetsJson);
        } catch {
            return;
        }

        const fillLabelsFromPreset = (presetKey) => {
            const preset = presets[presetKey];
            if (! preset || ! preset.opsi) {
                return;
            }
            [5, 4, 3, 2, 1].forEach((skor) => {
                const input = form.querySelector(`[data-label-skor="${skor}"]`);
                const opt = preset.opsi[String(skor)] || preset.opsi[skor];
                if (input && opt) {
                    input.value = opt.label || '';
                }
            });
        };

        const filterPresetsByAttr = (shouldFillDefault) => {
            const attr = attrSelect.value === 'cost' ? 'cost' : 'benefit';
            const options = Array.from(presetSelect.options);
            let firstValid = null;

            options.forEach((opt) => {
                const optAttr = opt.getAttribute('data-atribut');
                const visible = ! optAttr || optAttr === attr;
                opt.hidden = ! visible;
                opt.disabled = ! visible;
                if (visible && ! firstValid) {
                    firstValid = opt.value;
                }
            });

            const currentOpt = presetSelect.selectedOptions[0];
            if (! currentOpt || currentOpt.disabled) {
                if (firstValid) {
                    presetSelect.value = firstValid;
                }
                if (shouldFillDefault && firstValid) {
                    fillLabelsFromPreset(firstValid);
                }
            }
        };

        attrSelect.addEventListener('change', () => filterPresetsByAttr(true));
        presetSelect.addEventListener('change', () => fillLabelsFromPreset(presetSelect.value));
        filterPresetsByAttr(false);
    });

    // 9. Saran skor label 1-5 deterministik dari basis angka opsional (rupiah/minggu)
    document.querySelectorAll('[data-basis-cell]').forEach((cell) => {
        const basisInput = cell.querySelector('[data-basis-angka-input]');
        const saranBox = cell.querySelector('[data-saran-box]');
        const saranText = cell.querySelector('[data-saran-text]');
        const applyBtn = cell.querySelector('[data-apply-saran]');
        const selectKey = cell.getAttribute('data-target-select-key');
        const rangeJson = cell.getAttribute('data-range-options');

        if (! basisInput || ! saranText || ! selectKey || ! rangeJson) {
            return;
        }

        let opsi = [];
        try {
            opsi = JSON.parse(rangeJson);
        } catch {
            return;
        }

        const findSuggestion = (angka) => {
            if (! Number.isFinite(angka) || angka < 0) {
                return null;
            }
            const terurut = [...opsi].sort((a, b) => a.skor - b.skor);
            for (const item of terurut) {
                if (item.min === null && item.max === null) {
                    continue;
                }
                if (item.max !== null && angka <= item.max + 1e-9) {
                    if (item.min === null || angka >= item.min - 1e-9) {
                        return item;
                    }
                }
                if (item.max === null && item.min !== null && angka > item.min + 1e-9) {
                    return item;
                }
            }
            return terurut.find((item) => item.min !== null || item.max !== null) || null;
        };

        const updateSuggestion = () => {
            const raw = (basisInput.value ?? '').trim();
            if (raw === '') {
                saranText.textContent = 'Isi basis angka opsional untuk saran label otomatis.';
                if (applyBtn) {
                    applyBtn.disabled = true;
                    applyBtn.setAttribute('aria-disabled', 'true');
                    applyBtn.removeAttribute('data-suggested-skor');
                }
                return;
            }
            const num = Number(raw);
            const match = findSuggestion(num);
            if (! match) {
                saranText.textContent = 'Angka basis tidak valid (>= 0).';
                if (applyBtn) {
                    applyBtn.disabled = true;
                    applyBtn.setAttribute('aria-disabled', 'true');
                }
                return;
            }

            saranText.textContent = `Saran label: ${match.skor} - ${match.label}`;
            if (applyBtn) {
                applyBtn.disabled = false;
                applyBtn.setAttribute('aria-disabled', 'false');
                applyBtn.setAttribute('data-suggested-skor', String(match.skor));
            }
            if (saranBox) {
                saranBox.classList.remove('hidden');
            }
        };

        basisInput.addEventListener('input', () => {
            syncSiblingFields(basisInput);
            // Sinkronkan juga saran ke sibling cell pada layout desktop/mobile
            document.querySelectorAll(`[data-target-select-key="${selectKey}"]`).forEach((peer) => {
                const peerInput = peer.querySelector('[data-basis-angka-input]');
                if (peerInput && peerInput !== basisInput) {
                    peerInput.value = basisInput.value;
                }
            });
            updateSuggestion();
        });

        if (applyBtn) {
            applyBtn.addEventListener('click', (event) => {
                event.preventDefault();
                const suggested = applyBtn.getAttribute('data-suggested-skor');
                if (! suggested) {
                    return;
                }
                document.querySelectorAll(`[data-sync-nilai-key="${selectKey}"]`).forEach((sel) => {
                    sel.value = suggested;
                    sel.dispatchEvent(new Event('change', { bubbles: true }));
                });
            });
        }

        updateSuggestion();
    });
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initUiInteractions);
} else {
    initUiInteractions();
}
