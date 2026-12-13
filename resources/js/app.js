const initUiInteractions = () => {
    window.__spkUiInitialized = true;

    // 1. State loading otomatis pada form dengan atribut data-loading-form
    document.querySelectorAll('form[data-loading-form]').forEach((form) => {
        form.addEventListener('submit', () => {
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

    // 2. Toggle menu navigasi mobile yang aksesibel lewat keyboard
    const toggleBtn = document.querySelector('[data-mobile-menu-toggle]');
    const mobilePanel = document.getElementById('mobile-nav-panel');

    if (toggleBtn && mobilePanel) {
        const setOpen = (isOpen) => {
            mobilePanel.classList.toggle('hidden', !isOpen);
            toggleBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        };

        toggleBtn.addEventListener('click', () => {
            const currentlyOpen = toggleBtn.getAttribute('aria-expanded') === 'true';
            setOpen(!currentlyOpen);
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && toggleBtn.getAttribute('aria-expanded') === 'true') {
                setOpen(false);
                toggleBtn.focus();
            }
        });
    }
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initUiInteractions);
} else {
    initUiInteractions();
}
