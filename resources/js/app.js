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
});
