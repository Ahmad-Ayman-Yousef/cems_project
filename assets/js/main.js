/**
 * CEMS — main.js
 * Client-side enhancements: password toggle, alert fade-in / auto-hide,
 * button loading states, and two-step registration confirmation.
 */

document.addEventListener('DOMContentLoaded', () => {

    // ─── Password Visibility Toggle ───────────────────────────
    const toggleBtn     = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('password');

    if (toggleBtn && passwordInput) {
        toggleBtn.addEventListener('click', () => {
            const isHidden = passwordInput.type === 'password';
            passwordInput.type    = isHidden ? 'text' : 'password';
            toggleBtn.textContent = isHidden ? 'Hide' : 'Show';
            toggleBtn.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
        });
    }

    // ─── Button Loading State on Form Submit ──────────────────
    const loginForm = document.querySelector('form.form');
    const loginBtn  = document.querySelector('form.form .btn-primary');

    if (loginForm && loginBtn) {
        loginForm.addEventListener('submit', () => {
            loginBtn.disabled    = true;
            loginBtn.textContent = '⟳ Signing in…';
            loginBtn.classList.add('btn-loading');
        });
    }

    // ─── Generic .btn-loading State ──────────────────────────
    // Any button with .btn-loading already set gets the spinner treatment
    document.querySelectorAll('.btn-loading').forEach(btn => {
        btn.disabled = true;
        if (!btn.dataset.loadingApplied) {
            btn.dataset.loadingApplied = '1';
            const originalText = btn.textContent.trim();
            if (originalText && !originalText.startsWith('⟳')) {
                btn.textContent = '⟳ ' + originalText;
            }
        }
    });

    // ─── Alert Fade-in on Load ────────────────────────────────
    // Alerts already have the CSS animation via @keyframes alertFadeIn.
    // For any dynamically injected alerts, trigger it by re-adding the class.
    document.querySelectorAll('.alert').forEach(alertBox => {
        alertBox.style.animation = 'none';
        // Force reflow so the animation replays
        void alertBox.offsetWidth;
        alertBox.style.animation = '';
    });

    // ─── Auto-Hide Alert Messages (4 seconds) ────────────────
    document.querySelectorAll('.alert').forEach(alertBox => {
        setTimeout(() => {
            alertBox.style.transition = 'opacity 0.45s ease, max-height 0.4s ease, margin 0.4s ease, padding 0.4s ease';
            alertBox.style.opacity    = '0';
            alertBox.style.maxHeight  = '0';
            alertBox.style.overflow   = 'hidden';
            alertBox.style.margin     = '0';
            alertBox.style.padding    = '0';
            setTimeout(() => alertBox.remove(), 450);
        }, 4000);
    });

    // ─── Two-Step Registration Confirmation ──────────────────
    document.querySelectorAll('.js-register-btn').forEach(btn => {
        btn.addEventListener('click', function (e) {
            if (this.dataset.confirmed !== '1') {
                e.preventDefault();
                const originalText = this.textContent;
                this.dataset.confirmed = '1';
                this.textContent       = 'Confirm?';
                this.style.background  = '#dc2626';
                this.style.borderColor = '#b91c1c';
                this.style.color       = '#ffffff';

                setTimeout(() => {
                    this.dataset.confirmed = '';
                    this.textContent       = originalText;
                    this.style.background  = '';
                    this.style.borderColor = '';
                    this.style.color       = '';
                }, 3000);
            }
        });
    });

    // ─── Table Row Cursor ─────────────────────────────────────
    document.querySelectorAll('.data-table tbody tr').forEach(row => {
        row.style.cursor = 'default';
    });

});
