document.addEventListener('DOMContentLoaded', () => {
    const forms = document.querySelectorAll('form[data-loading-form]');

    forms.forEach((form) => {
        form.addEventListener('submit', () => {
            if (!form.checkValidity()) {
                return;
            }

            const submitButton = form.querySelector('button[type="submit"]');
            if (!submitButton) {
                return;
            }

            submitButton.disabled = true;
            submitButton.setAttribute('aria-busy', 'true');

            const defaultLabel = submitButton.querySelector('[data-label-default]');
            const loadingLabel = submitButton.querySelector('[data-label-loading]');

            if (defaultLabel && loadingLabel) {
                defaultLabel.classList.add('hidden');
                loadingLabel.classList.remove('hidden');
                loadingLabel.classList.add('inline-flex');
            }
        });
    });

    const viewportFrame = document.querySelector('[data-preview-viewport]');
    const viewportButtons = document.querySelectorAll('[data-viewport-mode]');

    if (viewportFrame && viewportButtons.length > 0) {
        const modeWidths = {
            desktop: 'max-w-full',
            tablet: 'max-w-[768px]',
            mobile: 'max-w-[390px]',
        };

        viewportButtons.forEach((button) => {
            button.addEventListener('click', () => {
                const mode = button.getAttribute('data-viewport-mode') || 'desktop';

                Object.values(modeWidths).forEach((cls) => viewportFrame.classList.remove(cls));
                viewportFrame.classList.add(modeWidths[mode] || modeWidths.desktop);

                viewportButtons.forEach((btn) => {
                    const isActive = btn === button;
                    btn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
                    btn.classList.toggle('bg-indigo-500', isActive);
                    btn.classList.toggle('text-white', isActive);
                    btn.classList.toggle('bg-slate-900', !isActive);
                    btn.classList.toggle('text-slate-300', !isActive);
                });
            });
        });
    }

    const copyButtons = document.querySelectorAll('[data-copy-url]');
    copyButtons.forEach((button) => {
        button.addEventListener('click', async () => {
            const url = button.getAttribute('data-copy-url');
            if (!url || !navigator.clipboard) {
                return;
            }

            try {
                await navigator.clipboard.writeText(url);
                const original = button.textContent;
                button.textContent = 'Copied!';
                setTimeout(() => {
                    button.textContent = original;
                }, 1800);
            } catch {
                // Clipboard permission denied; URL remains selectable
            }
        });
    });

    const navToggles = document.querySelectorAll('[data-nav-toggle]');
    navToggles.forEach((toggle) => {
        toggle.addEventListener('click', () => {
            const targetId = toggle.getAttribute('data-nav-toggle');
            const menu = targetId ? document.getElementById(targetId) : null;
            if (!menu) {
                return;
            }

            const isHidden = menu.classList.toggle('hidden');
            toggle.setAttribute('aria-expanded', isHidden ? 'false' : 'true');
        });
    });
});
