<style>
    .pwd-strength-box {
        overflow: hidden;
        transition: max-height 0.35s ease, opacity 0.25s ease, margin-top 0.25s ease;
    }
    .pwd-strength-box.is-collapsed {
        max-height: 0 !important;
        opacity: 0;
        margin-top: 0 !important;
        pointer-events: none;
    }
    .pwd-strength-box.is-expanded {
        max-height: 150px;
        opacity: 1;
        margin-top: 0.6rem;
    }
    .pwd-meter-track {
        height: 7px;
        background: #e2e8f0;
        border-radius: 999px;
        overflow: hidden;
        position: relative;
    }
    .pwd-meter-fill {
        height: 100%;
        width: 0%;
        border-radius: 999px;
        transition: width 0.35s cubic-bezier(0.34, 1.56, 0.64, 1), background-color 0.3s ease;
        position: relative;
    }
    .pwd-meter-fill.is-animating::after {
        content: "";
        position: absolute;
        top: 0;
        left: -40%;
        width: 40%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.45), transparent);
        animation: pwdShimmer 1.4s ease-in-out infinite;
    }
    @keyframes pwdShimmer {
        0% { left: -40%; }
        100% { left: 110%; }
    }
    .pwd-crit-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
        font-size: 0.7rem;
        padding: 0.14rem 0.5rem;
        border-radius: 999px;
        background: #f1f5f9;
        color: #64748b;
        border: 1px solid #e2e8f0;
        transition: all 0.22s ease;
    }
    .pwd-crit-pill.is-met {
        background: #ecfdf5;
        color: #047857;
        border-color: #a7f3d0;
        transform: scale(1.03);
    }
    .pwd-match-msg {
        font-size: 0.74rem;
        margin-top: 0.35rem;
        min-height: 1.1rem;
        transition: color 0.2s ease;
    }
</style>

<script>
(function () {
    if (window.__pwdStrengthInitialized) return;
    window.__pwdStrengthInitialized = true;

    function evaluatePassword(pwd) {
        const lenOk   = pwd.length >= 6;
        const len8Ok  = pwd.length >= 8;
        const upperOk = /[A-Z]/.test(pwd);
        const numOk   = /[0-9]/.test(pwd);
        const symOk   = /[^A-Za-z0-9]/.test(pwd);

        let points = 0;
        if (lenOk) points += 1;
        if (len8Ok) points += 1;
        if (upperOk && /[a-z]/.test(pwd)) points += 1;
        if (numOk) points += 1;
        if (symOk) points += 1;

        let level = { pct: 0, color: '#94a3b8', badgeCls: 'bg-secondary-subtle text-secondary', label: '-', shimmer: false };
        if (pwd.length === 0) {
            return { points: 0, checks: { lenOk, upperOk, numOk, symOk }, level };
        }
        if (! lenOk || points <= 1) {
            level = { pct: 25, color: '#ef4444', badgeCls: 'bg-danger-subtle text-danger border border-danger-subtle', label: 'Lemah', shimmer: false };
        } else if (points === 2) {
            level = { pct: 50, color: '#f59e0b', badgeCls: 'bg-warning-subtle text-warning-emphasis border border-warning', label: 'Cukup', shimmer: false };
        } else if (points === 3) {
            level = { pct: 75, color: '#3b82f6', badgeCls: 'bg-primary-subtle text-primary border border-primary-subtle', label: 'Kuat', shimmer: true };
        } else {
            level = { pct: 100, color: '#10b981', badgeCls: 'bg-success-subtle text-success border border-success-subtle', label: 'Sangat Kuat', shimmer: true };
        }

        return { points, checks: { lenOk, upperOk, numOk, symOk }, level };
    }

    function updateStrengthUI(input) {
        const containerId = input.getAttribute('data-pwd-strength');
        if (! containerId) return;
        const box = document.getElementById(containerId);
        if (! box) return;

        const val        = input.value || '';
        const isOptional = input.getAttribute('data-pwd-optional') === '1';

        if (isOptional && val.length === 0) {
            box.classList.add('is-collapsed');
            box.classList.remove('is-expanded');
        } else {
            box.classList.remove('is-collapsed');
            box.classList.add('is-expanded');
        }

        const res   = evaluatePassword(val);
        const fill  = box.querySelector('.pwd-meter-fill');
        const badge = box.querySelector('.pwd-strength-badge');

        if (fill) {
            fill.style.width = res.level.pct + '%';
            fill.style.backgroundColor = res.level.color;
            fill.classList.toggle('is-animating', res.level.shimmer);
        }
        if (badge) {
            badge.className = 'badge pwd-strength-badge ' + res.level.badgeCls;
            badge.textContent = res.level.label;
        }

        const pillMap = {
            len: res.checks.lenOk,
            upper: res.checks.upperOk,
            num: res.checks.numOk,
            sym: res.checks.symOk,
        };
        Object.keys(pillMap).forEach(function (k) {
            const pill = box.querySelector(`[data-pwd-crit="${k}"]`);
            if (! pill) return;
            const met = pillMap[k];
            pill.classList.toggle('is-met', met);
            const ic = pill.querySelector('i');
            if (ic) {
                ic.className = met ? 'bi bi-check-circle-fill' : 'bi bi-circle';
            }
        });

        // Re-check confirm input pointing to this password input
        if (input.id) {
            document.querySelectorAll(`[data-pwd-confirm="#${input.id}"]`).forEach(updateConfirmUI);
        }
    }

    function updateConfirmUI(confirmInput) {
        const targetSel = confirmInput.getAttribute('data-pwd-confirm');
        const msgId     = confirmInput.getAttribute('data-pwd-confirm-msg');
        const msgEl     = msgId ? document.getElementById(msgId) : null;
        const primaryEl = targetSel ? document.querySelector(targetSel) : null;
        if (! msgEl || ! primaryEl) return;

        const pVal = primaryEl.value || '';
        const cVal = confirmInput.value || '';

        if (pVal === '' && cVal === '') {
            msgEl.innerHTML = '';
            confirmInput.dataset.pwdMismatch = '0';
            return;
        }
        if (cVal === '') {
            msgEl.innerHTML = pVal !== '' ? '<span class="text-muted">Ulangi password di atas</span>' : '';
            confirmInput.dataset.pwdMismatch = pVal !== '' ? '1' : '0';
            return;
        }
        if (pVal === cVal) {
            msgEl.innerHTML = '<span class="text-success fw-semibold"><i class="bi bi-check-circle-fill me-1"></i>Password cocok</span>';
            confirmInput.dataset.pwdMismatch = '0';
        } else {
            msgEl.innerHTML = '<span class="text-danger fw-semibold"><i class="bi bi-x-circle-fill me-1"></i>Password tidak cocok</span>';
            confirmInput.dataset.pwdMismatch = '1';
        }
    }

    document.addEventListener('input', function (e) {
        if (e.target && e.target.matches('[data-pwd-strength]')) {
            updateStrengthUI(e.target);
        }
        if (e.target && e.target.matches('[data-pwd-confirm]')) {
            updateConfirmUI(e.target);
        }
    });

    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.btn-toggle-pwd');
        if (! btn) return;
        const targetSel = btn.getAttribute('data-pwd-target');
        const input = targetSel ? document.querySelector(targetSel) : null;
        if (! input) return;
        const isPwd = input.type === 'password';
        input.type = isPwd ? 'text' : 'password';
        const ic = btn.querySelector('i');
        if (ic) {
            ic.classList.toggle('bi-eye', ! isPwd);
            ic.classList.toggle('bi-eye-slash', isPwd);
        }
    });

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-pwd-strength]').forEach(updateStrengthUI);
    });
})();
</script>
