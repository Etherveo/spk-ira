const SCROLL_KEY = 'spk_preserve_scroll_state_v1';

const restoreScrollAndFocus = () => {
    try {
        const raw = window.sessionStorage.getItem(SCROLL_KEY);
        if (! raw) {
            return;
        }
        window.sessionStorage.removeItem(SCROLL_KEY);
        const saved = JSON.parse(raw);
        if (! saved || saved.path !== window.location.pathname) {
            return;
        }

        if (typeof saved.scrollY === 'number') {
            window.scrollTo({ top: saved.scrollY, behavior: 'auto' });
        }

        if (saved.focusId) {
            const target = document.getElementById(saved.focusId);
            if (target && typeof target.focus === 'function') {
                target.focus({ preventScroll: true });
            }
        }
    } catch {
        // Abaikan jika sessionStorage tidak tersedia
    }
};

const initUiInteractions = () => {
    window.__spkUiInitialized = true;

    restoreScrollAndFocus();

    // 1. Simpan posisi scroll & fokus sebelum form bertanda data-preserve-scroll disubmit
    document.querySelectorAll('form[data-preserve-scroll]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (event.defaultPrevented) {
                return;
            }
            try {
                const focusId = form.getAttribute('data-preserve-focus-id')
                    || (document.activeElement && document.activeElement.id ? document.activeElement.id : null);
                window.sessionStorage.setItem(SCROLL_KEY, JSON.stringify({
                    path: window.location.pathname,
                    scrollY: window.scrollY,
                    focusId,
                }));
            } catch {
                // Abaikan jika sessionStorage dibatasi
            }
        });
    });

    // 2. Konfirmasi hapus sebelum form disubmit (didaftarkan sebelum loading state)
    document.querySelectorAll('form[data-confirm-message]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const msg = form.getAttribute('data-confirm-message');
            if (msg && ! window.confirm(msg)) {
                event.preventDefault();
            }
        });
    });

    // 3. Popup status aksi (processing -> success/warning/error) & loader pindah halaman
    const pageLoader = document.getElementById('spk-page-loader');
    const actionPopup = document.getElementById('spk-action-popup');
    const actionPopupPanel = actionPopup ? actionPopup.querySelector('[data-action-popup-panel]') : null;
    const actionPopupBadge = actionPopup ? actionPopup.querySelector('[data-popup-badge]') : null;
    const actionPopupTitle = actionPopup ? document.getElementById('spk-action-popup-title') : null;
    const actionPopupMessage = actionPopup ? actionPopup.querySelector('[data-popup-message]') : null;
    const actionPopupList = actionPopup ? actionPopup.querySelector('[data-popup-list]') : null;
    const actionPopupSpinner = actionPopup ? actionPopup.querySelector('[data-popup-spinner]') : null;
    const actionPopupCloseTop = actionPopup ? actionPopup.querySelector('[data-popup-close-top]') : null;
    const actionPopupFooter = actionPopup ? actionPopup.querySelector('[data-popup-footer]') : null;
    let actionPopupAutoHideTimer = null;

    const clearActionPopupTimer = () => {
        if (actionPopupAutoHideTimer !== null) {
            window.clearTimeout(actionPopupAutoHideTimer);
            actionPopupAutoHideTimer = null;
        }
    };

    const popupStyles = {
        processing: {
            panel: 'w-full max-w-md rounded-xl border border-blue-300 bg-white shadow-xl p-5 space-y-3',
            badge: 'inline-flex items-center rounded-md border px-2.5 py-0.5 text-xs font-bold bg-blue-100 text-blue-950 border-blue-300',
            badgeText: 'Memproses',
        },
        success: {
            panel: 'w-full max-w-md rounded-xl border border-emerald-300 bg-white shadow-xl p-5 space-y-3',
            badge: 'inline-flex items-center rounded-md border px-2.5 py-0.5 text-xs font-bold bg-emerald-100 text-emerald-950 border-emerald-300',
            badgeText: 'Berhasil',
        },
        warning: {
            panel: 'w-full max-w-md rounded-xl border border-amber-400 bg-white shadow-xl p-5 space-y-3',
            badge: 'inline-flex items-center rounded-md border px-2.5 py-0.5 text-xs font-bold bg-amber-100 text-amber-950 border-amber-400',
            badgeText: 'Perhatian',
        },
        error: {
            panel: 'w-full max-w-md rounded-xl border border-red-300 bg-white shadow-xl p-5 space-y-3',
            badge: 'inline-flex items-center rounded-md border px-2.5 py-0.5 text-xs font-bold bg-red-100 text-red-900 border-red-300',
            badgeText: 'Perlu Perbaikan',
        },
    };

    const closeActionPopup = () => {
        clearActionPopupTimer();
        if (actionPopup) {
            actionPopup.classList.add('hidden');
        }
    };

    const scheduleSuccessAutoHide = () => {
        clearActionPopupTimer();
        actionPopupAutoHideTimer = window.setTimeout(() => {
            closeActionPopup();
        }, 1100);
    };

    const showActionPopup = (variant, title, message, extraItems = []) => {
        if (! actionPopup || ! actionPopupPanel) {
            return;
        }
        clearActionPopupTimer();

        const isSuccess = variant === 'success';
        const style = popupStyles[variant] || popupStyles.processing;
        actionPopup.setAttribute('data-current-variant', variant);
        actionPopup.setAttribute('role', variant === 'error' ? 'alertdialog' : (isSuccess ? 'status' : 'dialog'));
        actionPopup.setAttribute('aria-modal', isSuccess ? 'false' : 'true');
        if (isSuccess) {
            actionPopup.setAttribute('aria-live', 'polite');
        } else {
            actionPopup.removeAttribute('aria-live');
        }

        actionPopupPanel.className = style.panel;
        if (actionPopupBadge) {
            actionPopupBadge.className = style.badge;
            actionPopupBadge.textContent = style.badgeText;
        }
        if (actionPopupTitle) {
            actionPopupTitle.textContent = title || style.badgeText;
        }
        if (actionPopupMessage) {
            actionPopupMessage.textContent = message || '';
        }
        if (actionPopupSpinner) {
            actionPopupSpinner.classList.toggle('hidden', variant !== 'processing');
        }
        if (actionPopupCloseTop) {
            actionPopupCloseTop.classList.toggle('hidden', isSuccess);
            actionPopupCloseTop.classList.toggle('inline-flex', ! isSuccess);
        }
        if (actionPopupFooter) {
            actionPopupFooter.classList.toggle('hidden', isSuccess);
            actionPopupFooter.classList.toggle('flex', ! isSuccess);
        }
        if (actionPopupList) {
            actionPopupList.innerHTML = '';
            if (Array.isArray(extraItems) && extraItems.length > 0) {
                extraItems.forEach((item) => {
                    const li = document.createElement('li');
                    li.textContent = item;
                    actionPopupList.appendChild(li);
                });
                actionPopupList.classList.remove('hidden');
            } else {
                actionPopupList.classList.add('hidden');
            }
        }
        actionPopup.classList.remove('hidden');

        if (isSuccess) {
            scheduleSuccessAutoHide();
        }
    };

    window.showSpkActionPopup = showActionPopup;

    if (actionPopup && actionPopup.getAttribute('data-initial-variant') === 'success') {
        scheduleSuccessAutoHide();
    }

    if (actionPopup) {
        actionPopup.querySelectorAll('[data-action-popup-close]').forEach((btn) => {
            btn.addEventListener('click', closeActionPopup);
        });
        actionPopup.addEventListener('click', (event) => {
            if (event.target === actionPopup) {
                closeActionPopup();
            }
        });
    }

    window.addEventListener('pageshow', () => {
        if (pageLoader) {
            pageLoader.classList.add('hidden');
        }
        if (actionPopup && actionPopup.getAttribute('data-current-variant') === 'processing') {
            closeActionPopup();
        }
    });

    // Tampilkan overlay redup berputar saat berpindah halaman via tautan navigasi internal
    document.querySelectorAll('a[href]').forEach((link) => {
        link.addEventListener('click', (event) => {
            if (
                event.defaultPrevented
                || event.metaKey
                || event.ctrlKey
                || event.shiftKey
                || event.altKey
                || link.hasAttribute('data-export-download')
                || link.hasAttribute('download')
                || link.getAttribute('target') === '_blank'
            ) {
                return;
            }
            const href = link.getAttribute('href') || '';
            if (! href || href.startsWith('#') || href.startsWith('javascript:')) {
                return;
            }
            if (pageLoader) {
                pageLoader.classList.remove('hidden');
            }
        });
    });

    // Unduhan export Excel/PDF dengan popup status processing -> success / error
    document.querySelectorAll('[data-export-download]').forEach((btn) => {
        btn.addEventListener('click', async (event) => {
            event.preventDefault();
            const url = btn.getAttribute('href');
            if (! url) {
                return;
            }
            const label = btn.getAttribute('data-action-label') || 'Menyiapkan berkas unduhan...';
            showActionPopup('processing', 'Menyiapkan Berkas', label);

            try {
                const resp = await fetch(url, {
                    credentials: 'same-origin',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        Accept: 'application/json, application/pdf, application/vnd.openxmlformats-officedocument.spreadsheetml.sheet, */*',
                    },
                });
                const contentType = resp.headers.get('content-type') || '';
                if (! resp.ok) {
                    const errJson = contentType.includes('application/json') ? await resp.json().catch(() => null) : null;
                    throw new Error(errJson?.message || 'Permintaan export gagal diproses.');
                }
                if (contentType.includes('text/html') || contentType.includes('application/json')) {
                    throw new Error('Berkas tidak dapat dibuat karena data sesi belum lengkap.');
                }

                const blob = await resp.blob();
                const disposition = resp.headers.get('content-disposition') || '';
                const nameMatch = disposition.match(/filename="?([^"]+)"?/i);
                const filename = nameMatch ? nameMatch[1] : 'hasil-topsis';

                const objUrl = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = objUrl;
                a.download = filename;
                document.body.appendChild(a);
                a.click();
                a.remove();
                setTimeout(() => URL.revokeObjectURL(objUrl), 2000);

                showActionPopup('success', 'Berhasil', `Berkas "${filename}" berhasil diunduh.`);
            } catch (err) {
                const msg = err instanceof Error ? err.message : 'Gagal mengunduh berkas.';
                showActionPopup('error', 'Gagal Mengunduh', msg);
            }
        });
    });

    // State loading otomatis pada form dengan atribut data-loading-form
    document.querySelectorAll('form[data-loading-form]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (event.defaultPrevented) {
                return;
            }

            // Salin name & value tombol submit yang diklik sebelum tombol dinonaktifkan agar nilai aksi ikut terkirim
            const submitter = event.submitter;
            form.querySelectorAll('input[data-submitter-mirror]').forEach((el) => el.remove());
            if (submitter && submitter.name) {
                const hidden = document.createElement('input');
                hidden.type = 'hidden';
                hidden.name = submitter.name;
                hidden.value = submitter.value ?? '';
                hidden.setAttribute('data-submitter-mirror', 'true');
                form.appendChild(hidden);
            }

            const actionLabel = form.getAttribute('data-action-label');
            if (actionLabel) {
                showActionPopup('processing', 'Sedang Memproses', actionLabel);
            } else if (pageLoader) {
                pageLoader.classList.remove('hidden');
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

    // 4. Toggle menu navigasi mobile + stepper mobile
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

    const stepperToggle = document.querySelector('[data-mobile-stepper-toggle]');
    const stepperList = document.getElementById('mobile-stepper-list');
    if (stepperToggle && stepperList) {
        stepperToggle.addEventListener('click', () => {
            const expanded = stepperToggle.getAttribute('aria-expanded') === 'true';
            stepperList.classList.toggle('hidden', expanded);
            stepperToggle.setAttribute('aria-expanded', expanded ? 'false' : 'true');
        });
    }

    // 5. Modal dialog aksesibel (info popup, buat sesi, ubah nama, keterangan alternatif)
    let lastModalTrigger = null;

    const closeModal = (dialog) => {
        if (! dialog) {
            return;
        }
        dialog.classList.add('hidden');
        if (lastModalTrigger && typeof lastModalTrigger.focus === 'function') {
            lastModalTrigger.focus();
            lastModalTrigger = null;
        }
    };

    const openModal = (dialogId, triggerEl) => {
        const dialog = document.getElementById(dialogId);
        if (! dialog) {
            return;
        }
        lastModalTrigger = triggerEl || document.activeElement;
        dialog.classList.remove('hidden');

        const focusTarget = dialog.querySelector('input:not([type="hidden"]), textarea, select, [data-modal-close]');
        if (focusTarget && typeof focusTarget.focus === 'function') {
            focusTarget.focus();
        }
    };

    document.querySelectorAll('[data-modal-open]').forEach((btn) => {
        btn.addEventListener('click', (event) => {
            event.preventDefault();
            const modalId = btn.getAttribute('data-modal-open');
            if (modalId) {
                openModal(modalId, btn);
            }
        });
    });

    document.querySelectorAll('[data-modal-close]').forEach((btn) => {
        btn.addEventListener('click', (event) => {
            event.preventDefault();
            const modalId = btn.getAttribute('data-modal-close');
            const dialog = modalId ? document.getElementById(modalId) : btn.closest('[data-modal-dialog]');
            closeModal(dialog);
        });
    });

    document.querySelectorAll('[data-modal-dialog]').forEach((dialog) => {
        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) {
                closeModal(dialog);
            }
        });
    });

    // 6. Menu aksi titik tiga (...) posisi fixed anti-terpotong container scroll + keyboard
    const closeAllActionMenus = () => {
        document.querySelectorAll('[data-action-menu]').forEach((menu) => {
            const btn = menu.querySelector('[data-action-menu-toggle]');
            const panel = menu.querySelector('[data-action-menu-panel]');
            if (btn && panel) {
                panel.classList.add('hidden');
                panel.style.left = '';
                panel.style.top = '';
                btn.setAttribute('aria-expanded', 'false');
            }
        });
    };

    const positionMenuPanel = (btn, panel) => {
        const triggerRect = btn.getBoundingClientRect();
        panel.style.visibility = 'hidden';
        panel.classList.remove('hidden');

        const panelRect = panel.getBoundingClientRect();
        const panelW = panelRect.width || 208;
        const panelH = panelRect.height || 160;
        const margin = 8;

        const left = Math.max(
            margin,
            Math.min(window.innerWidth - panelW - margin, triggerRect.right - panelW)
        );
        const fitsBelow = triggerRect.bottom + 6 + panelH <= window.innerHeight - margin;
        const top = fitsBelow
            ? triggerRect.bottom + 6
            : Math.max(margin, triggerRect.top - panelH - 6);

        panel.style.left = `${Math.round(left)}px`;
        panel.style.top = `${Math.round(top)}px`;
        panel.style.visibility = '';
    };

    document.querySelectorAll('[data-action-menu]').forEach((menu) => {
        const btn = menu.querySelector('[data-action-menu-toggle]');
        const panel = menu.querySelector('[data-action-menu-panel]');
        if (! btn || ! panel) {
            return;
        }

        btn.addEventListener('click', (event) => {
            event.stopPropagation();
            const wasOpen = btn.getAttribute('aria-expanded') === 'true';
            closeAllActionMenus();
            if (! wasOpen) {
                positionMenuPanel(btn, panel);
                btn.setAttribute('aria-expanded', 'true');
            }
        });

        panel.addEventListener('keydown', (event) => {
            if (event.key !== 'ArrowDown' && event.key !== 'ArrowUp') {
                return;
            }
            const items = Array.from(panel.querySelectorAll('a, button:not([disabled])'));
            if (! items.length) {
                return;
            }
            event.preventDefault();
            const idx = items.indexOf(document.activeElement);
            const nextIdx = event.key === 'ArrowDown'
                ? (idx + 1) % items.length
                : (idx - 1 + items.length) % items.length;
            items[nextIdx].focus();
        });
    });

    document.addEventListener('click', (event) => {
        const target = event.target;
        if (target instanceof Element && ! target.closest('[data-action-menu]')) {
            closeAllActionMenus();
        }
    });

    window.addEventListener('scroll', closeAllActionMenus, true);
    window.addEventListener('resize', closeAllActionMenus);

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') {
            return;
        }

        if (actionPopup && ! actionPopup.classList.contains('hidden')) {
            closeActionPopup();
            return;
        }

        const openDialog = document.querySelector('[data-modal-dialog]:not(.hidden)');
        if (openDialog) {
            closeModal(openDialog);
            return;
        }

        const openMenuBtn = document.querySelector('[data-action-menu-toggle][aria-expanded="true"]');
        if (openMenuBtn) {
            closeAllActionMenus();
            if (typeof openMenuBtn.focus === 'function') {
                openMenuBtn.focus();
            }
        }
    });

    // 7. Collapse / Expand baris daftar & panel rincian
    document.querySelectorAll('[data-disclosure]').forEach((box) => {
        const btn = box.querySelector('[data-disclosure-toggle]');
        const panel = box.querySelector('[data-disclosure-panel]');
        if (! btn || ! panel) {
            return;
        }

        btn.addEventListener('click', () => {
            const expanded = btn.getAttribute('aria-expanded') === 'true';
            const nextExpanded = ! expanded;
            panel.classList.toggle('hidden', ! nextExpanded);
            btn.setAttribute('aria-expanded', nextExpanded ? 'true' : 'false');

            const closedLabel = btn.getAttribute('data-label-closed');
            const openLabel = btn.getAttribute('data-label-open');
            const titleLabel = btn.getAttribute('data-title-label');
            if (closedLabel && openLabel) {
                const activeLabel = nextExpanded ? openLabel : closedLabel;
                btn.textContent = activeLabel;
                if (titleLabel) {
                    btn.setAttribute('aria-label', `${activeLabel} untuk ${titleLabel}`);
                }
            }

            // Saat menekan Batal/Tutup, reset perubahan form di panel agar tidak tertinggal tanpa tersimpan
            if (! nextExpanded) {
                panel.querySelectorAll('form').forEach((form) => {
                    form.reset();
                    if (form.hasAttribute('data-kriteria-preset-form')) {
                        const checkedOpt = form.querySelector('input[name="jumlah_opsi"]:checked');
                        if (checkedOpt) {
                            checkedOpt.dispatchEvent(new Event('change'));
                        }
                    }
                });
            }
        });
    });

    // 8. Toast tutup ringkas
    document.querySelectorAll('[data-toast-close]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const toast = btn.closest('[data-toast-item]');
            if (toast) {
                toast.remove();
            }
        });
    });

    // 9. Hitung total bobot secara langsung pada halaman Bobot Kriteria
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
                statusText = 'Ada bobot kosong atau bukan angka.';
            } else if (hasNegative) {
                statusText = 'Bobot tidak boleh negatif.';
            } else if (Math.abs(roundedTotal - 100) > 1e-6) {
                const selisih = Math.round((100 - roundedTotal) * 10000) / 10000;
                const selisihLabel = selisih > 0
                    ? `kurang ${selisih.toLocaleString('id-ID', { maximumFractionDigits: 4 })}`
                    : `lebih ${Math.abs(selisih).toLocaleString('id-ID', { maximumFractionDigits: 4 })}`;
                statusText = `Belum tepat 100 (${selisihLabel}).`;
            } else if (hasZero) {
                statusText = 'Total 100, namun ada kriteria berbobot 0.';
                boxClass = 'border-amber-300 bg-amber-50 text-amber-950';
            } else {
                statusText = 'Total bobot tepat 100 dan siap dilanjutkan.';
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

    // 10. Tombol cetak laporan pada halaman hasil (otomatis buka rincian 4 desimal saat mencetak)
    const openPrintDetails = () => {
        document.querySelectorAll('details[data-print-open]').forEach((el) => {
            el.setAttribute('open', 'open');
        });
    };

    window.addEventListener('beforeprint', openPrintDetails);

    document.querySelectorAll('[data-print-trigger]').forEach((btn) => {
        btn.addEventListener('click', () => {
            openPrintDetails();
            window.print();
        });
    });

    // 11. Eye toggle tampil/sembunyi kata sandi (aksesibel keyboard, tidak mengirim form)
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

    // 12. Sinkronisasi nilai antar tampilan tabel desktop dan kartu mobile pada matriks skor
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

    // 13. Form Kriteria: pilihan tipe (Benefit/Cost), jumlah opsi (3/5), preset pendek, edit label & pratinjau Opsi 2
    document.querySelectorAll('[data-kriteria-preset-form]').forEach((form) => {
        const attrSelect = form.querySelector('[data-atribut-select]');
        const attrRadios = Array.from(form.querySelectorAll('input[name="atribut"]'));
        const opsiRadios = Array.from(form.querySelectorAll('input[name="jumlah_opsi"]'));
        const presetSelect = form.querySelector('[data-preset-select]');
        const previewEl = form.querySelector('[data-skala-preview]');
        const presetsJson = form.getAttribute('data-presets-json');
        if (! presetSelect || ! presetsJson) {
            return;
        }

        let presets = {};
        try {
            presets = JSON.parse(presetsJson);
        } catch {
            return;
        }

        const getAttr = () => {
            if (attrSelect) {
                return attrSelect.value === 'cost' ? 'cost' : 'benefit';
            }
            const checked = attrRadios.find((r) => r.checked);
            return checked && checked.value === 'cost' ? 'cost' : 'benefit';
        };

        const getJumlahOpsi = () => {
            const checked = opsiRadios.find((r) => r.checked);
            return checked && checked.value === '3' ? 3 : 5;
        };

        const updatePreview = () => {
            if (! previewEl) {
                return;
            }
            const maxOpsi = getJumlahOpsi();
            const parts = [];
            for (let s = 1; s <= maxOpsi; s++) {
                const input = form.querySelector(`[data-label-skor="${s}"]`);
                const labelVal = input ? input.value.trim() : '';
                parts.push(`${s} ${labelVal || '-'}`);
            }
            previewEl.textContent = parts.join(' · ');
        };

        const updateVisibleLabelRows = () => {
            const maxOpsi = getJumlahOpsi();
            form.querySelectorAll('[data-label-row]').forEach((row) => {
                const skorNum = Number(row.getAttribute('data-label-row'));
                const hidden = maxOpsi === 3 && skorNum > 3;
                row.classList.toggle('hidden', hidden);
                const inp = row.querySelector('input');
                if (inp) {
                    inp.disabled = hidden;
                }
            });
        };

        const fillLabelsFromPreset = (presetKey) => {
            const preset = presets[presetKey];
            if (! preset) {
                return;
            }
            const maxOpsi = getJumlahOpsi();
            const opsiMap = maxOpsi === 3 ? (preset.opsi_3 || preset.opsi) : preset.opsi;
            if (! opsiMap) {
                return;
            }
            for (let skor = 1; skor <= maxOpsi; skor++) {
                const input = form.querySelector(`[data-label-skor="${skor}"]`);
                const opt = opsiMap[String(skor)] || opsiMap[skor];
                if (input && opt) {
                    input.value = opt.label || '';
                }
            }
            updateVisibleLabelRows();
            updatePreview();
        };

        const filterPresetsByAttr = (shouldFillDefault) => {
            const attr = getAttr();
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

        if (attrSelect) {
            attrSelect.addEventListener('change', () => filterPresetsByAttr(true));
        }
        attrRadios.forEach((radio) => {
            radio.addEventListener('change', () => {
                filterPresetsByAttr(true);
                fillLabelsFromPreset(presetSelect.value);
            });
        });
        opsiRadios.forEach((radio) => {
            radio.addEventListener('change', () => {
                updateVisibleLabelRows();
                fillLabelsFromPreset(presetSelect.value);
            });
        });
        presetSelect.addEventListener('change', () => fillLabelsFromPreset(presetSelect.value));
        form.querySelectorAll('[data-label-skor]').forEach((inp) => {
            inp.addEventListener('input', updatePreview);
        });

        filterPresetsByAttr(false);
        updateVisibleLabelRows();
        updatePreview();
    });
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initUiInteractions);
} else {
    initUiInteractions();
}
