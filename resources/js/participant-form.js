document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-registration-form]');

    if (form) {
        form.addEventListener('submit', () => {
            const button = form.querySelector('[data-submit-button]');

            if (!button || button.disabled) {
                return;
            }

            button.disabled = true;
            button.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Menyimpan...';
        });
    }
});