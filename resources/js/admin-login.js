document.addEventListener('DOMContentLoaded', () => {
    const toggle = document.querySelector('[data-toggle-password]');
    const input = document.querySelector('[data-password-input]');

    if (!toggle || !input) {
        return;
    }

    const icon = toggle.querySelector('i');

    toggle.addEventListener('click', () => {
        const show = input.type === 'password';

        input.type = show ? 'text' : 'password';
        toggle.setAttribute('aria-pressed', show ? 'true' : 'false');
        toggle.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');

        if (icon) {
            icon.classList.toggle('bi-eye', !show);
            icon.classList.toggle('bi-eye-slash', show);
        }

        input.focus({ preventScroll: true });
    });
});
