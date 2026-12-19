<?php helper('store'); $storeCfg = get_store_settings(); ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ubah Password Baru - <?= esc($storeCfg['store_name']) ?></title>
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

        .password-requirements {
            font-size: 0.75rem;
            color: var(--text-muted);
            margin-top: -0.85rem;
            margin-bottom: 1.15rem;
            padding-left: 0.35rem;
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
            margin-top: 0.5rem;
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
                <div class="brand-icon" title="Reset Password">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                    </svg>
                </div>
                <h1>Ubah Password Baru</h1>
                <p>Masukkan password baru untuk akun Anda</p>
            </div>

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

            <form action="<?= base_url('reset-password') ?>" method="post" id="resetForm">
                <?= csrf_field() ?>
                <input type="hidden" name="token" value="<?= esc($token ?? '') ?>">

                <!-- Password Baru -->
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
                        autocomplete="new-password" 
                        class="has-toggle" 
                        required 
                        autofocus
                    >
                    <label for="password">Password Baru</label>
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
                <div class="password-requirements">Minimal 6 karakter.</div>

                <!-- Konfirmasi Password -->
                <div class="form-field">
                    <svg class="field-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                    </svg>
                    <input 
                        type="password" 
                        id="password_confirm" 
                        name="password_confirm" 
                        placeholder=" " 
                        autocomplete="new-password" 
                        class="has-toggle" 
                        required
                    >
                    <label for="password_confirm">Konfirmasi Password Baru</label>
                    <button type="button" class="btn-toggle-pw" id="toggleConfirmBtn" aria-label="Tampilkan password konfirmasi" tabindex="-1">
                        <svg id="confirmEyeIcon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                        <svg id="confirmEyeOffIcon" style="display: none;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                            <line x1="1" y1="1" x2="23" y2="23"></line>
                        </svg>
                    </button>
                </div>

                <button type="submit" class="btn-primary" id="submitBtn">
                    <span class="spinner" id="btnSpinner"></span>
                    <span id="btnText">Simpan Password Baru</span>
                </button>

                <div class="form-footer">
                    <a href="<?= base_url('login') ?>" class="btn-link">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="19" y1="12" x2="5" y2="12"></line>
                            <polyline points="12 19 5 12 12 5"></polyline>
                        </svg>
                        <span>Batal & Kembali ke Login</span>
                    </a>
                </div>
            </form>
        </div>

        <div class="page-footer">
            <span><?= esc($storeCfg['store_name']) ?> &bull; <?= date('Y') ?></span>
        </div>
    </div>

    <script>
        function setupToggle(inputEl, toggleBtnEl, eyeEl, eyeOffEl) {
            if (!toggleBtnEl || !inputEl) return;
            toggleBtnEl.addEventListener('click', function() {
                const isPassword = inputEl.getAttribute('type') === 'password';
                inputEl.setAttribute('type', isPassword ? 'text' : 'password');
                if (isPassword) {
                    eyeEl.style.display = 'none';
                    eyeOffEl.style.display = 'block';
                } else {
                    eyeEl.style.display = 'block';
                    eyeOffEl.style.display = 'none';
                }
                inputEl.focus();
            });
        }

        setupToggle(
            document.getElementById('password'),
            document.getElementById('togglePasswordBtn'),
            document.getElementById('eyeIcon'),
            document.getElementById('eyeOffIcon')
        );

        setupToggle(
            document.getElementById('password_confirm'),
            document.getElementById('toggleConfirmBtn'),
            document.getElementById('confirmEyeIcon'),
            document.getElementById('confirmEyeOffIcon')
        );

        const form = document.getElementById('resetForm');
        const submitBtn = document.getElementById('submitBtn');
        const btnSpinner = document.getElementById('btnSpinner');
        const btnText = document.getElementById('btnText');

        if (form && submitBtn) {
            form.addEventListener('submit', function() {
                if (btnSpinner) btnSpinner.style.display = 'inline-block';
                if (btnText) btnText.textContent = 'Menyimpan...';
                setTimeout(function() {
                    submitBtn.disabled = true;
                }, 0);
            });
        }
    </script>
<?= render_scrolling_title_script() ?>
</body>
</html>
