<?php
    helper('store');
    $storeCfg     = get_store_settings();
    $storeName    = (string) ($storeCfg['store_name'] ?? 'MDV Invoice');
    $storeTagline = (string) ($storeCfg['store_tagline'] ?: 'Sistem Manajemen Invoice');
    $storeLogoUrl = (string) ($storeCfg['store_logo_url'] ?? '');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - <?= esc($storeName) ?></title>
    <?= render_store_favicon_links($storeCfg) ?>
    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-page: #f8fafc;
            --card-bg: #ffffff;
            --card-border: #e2e8f0;
            --text-heading: #0f172a;
            --text-body: #334155;
            --text-muted: #64748b;
            --text-placeholder: #94a3b8;
            
            /* Theme Primary #3674b5 */
            --primary: #3674b5;
            --primary-hover: #2b5f96;
            --primary-active: #234e7c;
            --primary-light: #f0f6fc;
            --primary-border: #bfdbfe;
            --primary-focus-ring: rgba(54, 116, 181, 0.16);
            
            --input-border: #cbd5e1;
            --input-border-hover: #94a3b8;
            --input-bg: #ffffff;
            
            --danger-bg: #fef2f2;
            --danger-border: #fecaca;
            --danger-text: #991b1b;
            
            --success-bg: #f0fdf4;
            --success-border: #bbf7d0;
            --success-text: #166534;

            --warning-bg: #fffbeb;
            --warning-border: #fde68a;
            --warning-text: #92400e;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background-color: var(--bg-page);
            background-image: 
                radial-gradient(circle at 12% 15%, rgba(54, 116, 181, 0.05) 0%, transparent 45%),
                radial-gradient(circle at 88% 85%, rgba(54, 116, 181, 0.04) 0%, transparent 45%);
            color: var(--text-body);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
        }

        .auth-wrapper {
            width: 100%;
            max-width: 410px;
        }

        .auth-card {
            background-color: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 16px;
            padding: 2.25rem 2rem 1.85rem;
            box-shadow: 
                0 1px 3px rgba(15, 23, 42, 0.03),
                0 10px 25px -5px rgba(54, 116, 181, 0.07),
                0 20px 25px -5px rgba(15, 23, 42, 0.02);
            position: relative;
        }

        .brand-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .brand-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 52px;
            height: 52px;
            border-radius: 14px;
            background-color: var(--primary-light);
            color: var(--primary);
            margin-bottom: 1rem;
            border: 1px solid var(--primary-border);
        }

        .brand-icon svg {
            width: 26px;
            height: 26px;
        }

        .brand-header h1 {
            font-size: 1.375rem;
            font-weight: 700;
            color: var(--text-heading);
            letter-spacing: -0.02em;
            margin-bottom: 0.35rem;
        }

        .brand-header p {
            color: var(--text-muted);
            font-size: 0.875rem;
        }

        /* Notifikasi Alert */
        .alert {
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
            padding: 0.85rem 1rem;
            border-radius: 10px;
            font-size: 0.84rem;
            margin-bottom: 1.35rem;
            line-height: 1.45;
        }

        .alert svg {
            width: 18px;
            height: 18px;
            flex-shrink: 0;
            margin-top: 1px;
        }

        .alert-danger {
            background-color: var(--danger-bg);
            border: 1px solid var(--danger-border);
            color: var(--danger-text);
        }

        .alert-success {
            background-color: var(--success-bg);
            border: 1px solid var(--success-border);
            color: var(--success-text);
        }

        .alert-warning {
            background-color: var(--warning-bg);
            border: 1px solid var(--warning-border);
            color: var(--warning-text);
        }

        /* Input dengan Google Material Floating Outline */
        .form-field {
            position: relative;
            margin-bottom: 1.35rem;
        }

        .field-icon {
            position: absolute;
            left: 0.95rem;
            top: 50%;
            transform: translateY(-50%);
            width: 19px;
            height: 19px;
            color: var(--text-muted);
            pointer-events: none;
            transition: color 0.18s ease;
            z-index: 2;
        }

        .form-field input {
            width: 100%;
            height: 50px;
            background-color: var(--input-bg);
            border: 1.5px solid var(--input-border);
            border-radius: 10px;
            padding: 0 1rem 0 2.75rem;
            font-size: 0.9375rem;
            color: var(--text-heading);
            font-family: inherit;
            outline: none;
            transition: border-color 0.18s ease, box-shadow 0.18s ease;
        }

        .form-field input:hover {
            border-color: var(--input-border-hover);
        }

        .form-field input.has-toggle {
            padding-right: 2.85rem;
        }

        /* Animasi Label Melayang ala Google */
        .form-field label {
            position: absolute;
            left: 2.75rem;
            top: 50%;
            transform: translateY(-50%);
            font-size: 0.9375rem;
            color: var(--text-muted);
            pointer-events: none;
            transition: all 0.18s cubic-bezier(0.4, 0, 0.2, 1);
            background-color: var(--card-bg);
            padding: 0 0.35rem;
            z-index: 1;
            white-space: nowrap;
        }

        /* Saat input difokuskan atau terisi teks */
        .form-field input:focus ~ label,
        .form-field input:not(:placeholder-shown) ~ label {
            top: 0;
            left: 0.85rem;
            transform: translateY(-50%);
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--primary);
        }

        /* Jika terisi teks tapi tidak aktif difokuskan */
        .form-field input:not(:placeholder-shown):not(:focus) ~ label {
            color: var(--text-muted);
        }

        /* Outline fokus */
        .form-field input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3.5px var(--primary-focus-ring);
        }

        .form-field input:focus ~ .field-icon {
            color: var(--primary);
        }

        /* Tombol Toggle Password */
        .btn-toggle-pw {
            position: absolute;
            right: 0.75rem;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--text-muted);
            cursor: pointer;
            padding: 0.35rem;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: color 0.15s ease, background-color 0.15s ease;
            z-index: 2;
        }

        .btn-toggle-pw:hover {
            color: var(--text-heading);
            background-color: var(--bg-page);
        }

        .btn-toggle-pw svg {
            width: 18px;
            height: 18px;
        }

        /* Checkbox Ingat Saya */
        .remember-row {
            display: flex;
            align-items: center;
            margin-bottom: 1.35rem;
        }

        .checkbox-container {
            display: inline-flex;
            align-items: center;
            gap: 0.55rem;
            cursor: pointer;
            user-select: none;
        }

        .remember-input {
            position: absolute;
            opacity: 0;
            cursor: pointer;
            width: 0;
            height: 0;
        }

        .custom-checkbox {
            width: 18px;
            height: 18px;
            border: 1.5px solid var(--input-border);
            border-radius: 5px;
            background-color: var(--card-bg);
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.15s ease;
        }

        .checkbox-container:hover .custom-checkbox {
            border-color: var(--primary);
        }

        .custom-checkbox svg {
            width: 12px;
            height: 12px;
            color: #ffffff;
            display: none;
        }

        .remember-input:checked ~ .custom-checkbox {
            background-color: var(--primary);
            border-color: var(--primary);
        }

        .remember-input:checked ~ .custom-checkbox svg {
            display: block;
        }

        .remember-text {
            font-size: 0.84rem;
            color: var(--text-body);
            font-weight: 500;
        }

        /* Tombol Utama */
        .btn-primary {
            width: 100%;
            height: 48px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            background-color: var(--primary);
            color: #ffffff;
            font-weight: 600;
            font-size: 0.9375rem;
            font-family: inherit;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            box-shadow: 0 2px 4px rgba(54, 116, 181, 0.2);
            transition: background-color 0.18s ease, box-shadow 0.18s ease, transform 0.1s ease;
        }

        .btn-primary:hover {
            background-color: var(--primary-hover);
            box-shadow: 0 4px 10px rgba(54, 116, 181, 0.28);
        }

        .btn-primary:active {
            background-color: var(--primary-active);
            transform: translateY(1px);
        }

        .btn-primary:disabled {
            opacity: 0.65;
            cursor: not-allowed;
            box-shadow: none;
            transform: none;
        }

        /* Link Footer */
        .form-footer {
            margin-top: 1.25rem;
            padding-top: 1rem;
            border-top: 1px solid var(--card-border);
            text-align: center;
        }

        .btn-link {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            font-size: 0.84rem;
            font-weight: 500;
            color: var(--text-muted);
            text-decoration: none;
            padding: 0.4rem 0.75rem;
            border-radius: 6px;
            transition: color 0.15s ease, background-color 0.15s ease;
        }

        .btn-link:hover {
            color: var(--primary);
            background-color: var(--primary-light);
        }

        .btn-link svg {
            width: 15px;
            height: 15px;
        }

        .page-footer {
            margin-top: 1.5rem;
            text-align: center;
            font-size: 0.75rem;
            color: var(--text-muted);
        }

        .spinner {
            display: none;
            width: 16px;
            height: 16px;
            border: 2px solid rgba(255, 255, 255, 0.35);
            border-radius: 50%;
            border-top-color: #ffffff;
            animation: spin 0.7s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="auth-wrapper">
        <div class="auth-card">
            <div class="brand-header">
                <div class="brand-icon" title="<?= esc($storeName) ?>" style="overflow: hidden;">
                    <?php if ($storeLogoUrl !== ''): ?>
                        <img src="<?= esc($storeLogoUrl) ?>" alt="Logo <?= esc($storeName) ?>" style="width: 100%; height: 100%; object-fit: cover;">
                    <?php else: ?>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            <polyline points="14 2 14 8 20 8"></polyline>
                            <line x1="16" y1="13" x2="8" y2="13"></line>
                            <line x1="16" y1="17" x2="8" y2="17"></line>
                            <polyline points="10 9 9 9 8 9"></polyline>
                        </svg>
                    <?php endif; ?>
                </div>
                <h1><?= esc($storeName) ?></h1>
                <p><?= esc($storeTagline) ?></p>
            </div>

            <!-- Flash Message: Success -->
            <?php if (session()->getFlashdata('message')): ?>
                <div class="alert alert-success" role="alert">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="20 6 9 17 4 12"></polyline>
                    </svg>
                    <span><?= esc(session()->getFlashdata('message')) ?></span>
                </div>
            <?php endif; ?>

            <!-- Flash Message: Warning -->
            <?php if (session()->getFlashdata('warning')): ?>
                <div class="alert alert-warning" role="alert">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                        <line x1="12" y1="9" x2="12" y2="13"></line>
                        <line x1="12" y1="17" x2="12.01" y2="17"></line>
                    </svg>
                    <span><?= esc(session()->getFlashdata('warning')) ?></span>
                </div>
            <?php endif; ?>

            <!-- Flash Message: Error -->
            <?php if (session()->getFlashdata('error')): ?>
                <div class="alert alert-danger" role="alert">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="8" x2="12" y2="12"></line>
                        <line x1="12" y1="16" x2="12.01" y2="16"></line>
                    </svg>
                    <span><?= esc(session()->getFlashdata('error')) ?></span>
                </div>
            <?php endif; ?>

            <!-- Flash Message: Validation Errors -->
            <?php if (session()->getFlashdata('errors')): ?>
                <div class="alert alert-danger" role="alert">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="8" x2="12" y2="12"></line>
                        <line x1="12" y1="16" x2="12.01" y2="16"></line>
                    </svg>
                    <div>
                        <?php foreach (session()->getFlashdata('errors') as $err): ?>
                            <div><?= esc($err) ?></div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <form action="<?= base_url('login') ?>" method="post" id="loginForm">
                <?= csrf_field() ?>

                <!-- Input Username / Email dengan Floating Label -->
                <div class="form-field">
                    <svg class="field-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                    <input 
                        type="text" 
                        id="login" 
                        name="login" 
                        value="<?= old('login') ?>" 
                        placeholder=" " 
                        autocomplete="username" 
                        required 
                        autofocus
                    >
                    <label for="login">Username atau Email</label>
                </div>

                <!-- Input Password dengan Floating Label & Toggle -->
                <div class="form-field">
                    <svg class="field-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                    </svg>
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        placeholder=" " 
                        autocomplete="current-password" 
                        class="has-toggle" 
                        required
                    >
                    <label for="password">Password</label>
                    <button type="button" class="btn-toggle-pw" id="togglePasswordBtn" aria-label="Tampilkan password" tabindex="-1">
                        <svg id="eyeIcon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                        <svg id="eyeOffIcon" style="display: none;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                            <line x1="1" y1="1" x2="23" y2="23"></line>
                        </svg>
                    </button>
                </div>

                <!-- Checkbox Ingat Saya -->
                <div class="remember-row">
                    <label class="checkbox-container" for="remember">
                        <input 
                            type="checkbox" 
                            id="remember" 
                            name="remember" 
                            value="1" 
                            class="remember-input"
                            <?= old('remember') ? 'checked' : '' ?>
                        >
                        <span class="custom-checkbox" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="20 6 9 17 4 12"></polyline>
                            </svg>
                        </span>
                        <span class="remember-text">Ingat saya di perangkat ini</span>
                    </label>
                </div>

                <button type="submit" class="btn-primary" id="submitBtn">
                    <span class="spinner" id="btnSpinner"></span>
                    <span id="btnText">Masuk ke Sistem</span>
                </button>

                <!-- Box Hitung Mundur Lockout -->
                <div id="lockoutBox" style="display: none; margin-top: 1rem; padding: 0.85rem; border-radius: 10px; background-color: var(--danger-bg); border: 1px solid var(--danger-border); text-align: center;">
                    <div style="font-size: 0.85rem; font-weight: 700; color: var(--danger-text); margin-bottom: 0.25rem;">
                        <svg style="width: 16px; height: 16px; vertical-align: -2px; margin-right: 4px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 6 12 12 16 14"></polyline>
                        </svg>
                        Akses Login Ditangguhkan Sementara
                    </div>
                    <div style="font-size: 0.8rem; color: var(--text-body);">
                        Silakan tunggu <span id="lockoutTimer" style="font-weight: 700; color: var(--danger-text);">05:00</span> sebelum dapat mencoba kembali.
                    </div>
                </div>

                <div class="form-footer">
                    <a href="<?= base_url('forgot-password') ?>" class="btn-link" id="resetPasswordBtn">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                        </svg>
                        <span>Lupa Password? Reset di sini</span>
                    </a>
                </div>
            </form>
        </div>

        <div class="page-footer">
            <span><?= esc($storeName) ?> &bull; <?= date('Y') ?></span>
        </div>
    </div>

    <script>
        const passwordInput = document.getElementById('password');
        const toggleBtn = document.getElementById('togglePasswordBtn');
        const eyeIcon = document.getElementById('eyeIcon');
        const eyeOffIcon = document.getElementById('eyeOffIcon');

        if (toggleBtn && passwordInput) {
            toggleBtn.addEventListener('click', function() {
                const isPassword = passwordInput.getAttribute('type') === 'password';
                passwordInput.setAttribute('type', isPassword ? 'text' : 'password');
                
                if (isPassword) {
                    eyeIcon.style.display = 'none';
                    eyeOffIcon.style.display = 'block';
                    toggleBtn.setAttribute('aria-label', 'Sembunyikan password');
                } else {
                    eyeIcon.style.display = 'block';
                    eyeOffIcon.style.display = 'none';
                    toggleBtn.setAttribute('aria-label', 'Tampilkan password');
                }
                passwordInput.focus();
            });
        }

        const form = document.getElementById('loginForm');
        const submitBtn = document.getElementById('submitBtn');
        const btnSpinner = document.getElementById('btnSpinner');
        const btnText = document.getElementById('btnText');
        const lockoutBox = document.getElementById('lockoutBox');
        const lockoutTimer = document.getElementById('lockoutTimer');

        // Nilai sisa waktu lockout dari controller (PHP) atau localStorage
        let serverLockoutRemaining = <?= (int) ($lockoutRemaining ?? session()->getFlashdata('lockout_seconds') ?? 0) ?>;
        
        // Simpan / sinkronkan dengan localStorage agar refresh halaman tetap menghitung sisa waktu
        const nowMs = Date.now();
        if (serverLockoutRemaining > 0) {
            localStorage.setItem('login_lockout_until', nowMs + (serverLockoutRemaining * 1000));
        }

        const storedLockoutUntil = parseInt(localStorage.getItem('login_lockout_until') || '0', 10);
        let currentLockRemaining = 0;
        if (storedLockoutUntil > nowMs) {
            currentLockRemaining = Math.ceil((storedLockoutUntil - nowMs) / 1000);
        }

        function formatTimer(seconds) {
            const m = Math.floor(seconds / 60);
            const s = seconds % 60;
            return (m < 10 ? '0' + m : m) + ':' + (s < 10 ? '0' + s : s);
        }

        function applyLockout(seconds) {
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.style.opacity = '0.5';
                submitBtn.style.cursor = 'not-allowed';
            }
            if (btnText) {
                btnText.textContent = 'Tombol Terkunci (' + formatTimer(seconds) + ')';
            }
            if (lockoutBox) {
                lockoutBox.style.display = 'block';
            }
            if (lockoutTimer) {
                lockoutTimer.textContent = formatTimer(seconds);
            }

            const interval = setInterval(function () {
                seconds--;
                if (seconds <= 0) {
                    clearInterval(interval);
                    localStorage.removeItem('login_lockout_until');
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.style.opacity = '1';
                        submitBtn.style.cursor = 'pointer';
                    }
                    if (btnText) {
                        btnText.textContent = 'Masuk ke Sistem';
                    }
                    if (lockoutBox) {
                        lockoutBox.style.display = 'none';
                    }
                } else {
                    if (lockoutTimer) {
                        lockoutTimer.textContent = formatTimer(seconds);
                    }
                    if (btnText) {
                        btnText.textContent = 'Tombol Terkunci (' + formatTimer(seconds) + ')';
                    }
                }
            }, 1000);
        }

        if (currentLockRemaining > 0) {
            applyLockout(currentLockRemaining);
        }

        if (form && submitBtn) {
            form.addEventListener('submit', function(e) {
                if (submitBtn.disabled) {
                    e.preventDefault();
                    return false;
                }
                if (btnSpinner) btnSpinner.style.display = 'inline-block';
                if (btnText) btnText.textContent = 'Memverifikasi...';
                setTimeout(function() {
                    submitBtn.disabled = true;
                }, 0);
            });
        }
    </script>
<?= render_scrolling_title_script() ?>
</body>
</html>
