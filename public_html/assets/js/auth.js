(function () {
    'use strict';
    document.querySelectorAll('[data-password-toggle]').forEach(function (button) {
        button.addEventListener('click', function () {
            const input = document.getElementById(button.dataset.passwordToggle);
            if (!input) return;
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            button.textContent = show ? 'লুকান' : 'দেখান';
            button.setAttribute('aria-pressed', String(show));
            button.setAttribute('aria-label', show ? 'পাসওয়ার্ড লুকান' : 'পাসওয়ার্ড দেখান');
        });
    });
    document.querySelectorAll('[data-auth-form]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (form.dataset.submitting === 'true') { event.preventDefault(); return; }
            form.dataset.submitting = 'true';
            form.querySelector('[type="submit"]').disabled = true;
        });
    });
    window.addEventListener('pageshow', function () {
        document.querySelectorAll('[data-auth-form]').forEach(function (form) {
            delete form.dataset.submitting;
            form.querySelector('[type="submit"]').disabled = false;
        });
    });
})();
