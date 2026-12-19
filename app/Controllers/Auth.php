<?php

namespace App\Controllers;

use App\Models\UserRoleModel;
use App\Services\AuthService;

class Auth extends BaseController
{
    protected ?AuthService $authService = null;

    protected function getAuthService(): AuthService
    {
        return $this->authService ??= new AuthService();
    }

    /**
     * Menampilkan halaman form login (GET /login).
     * Jika user sudah login atau memiliki remember cookie yang valid, diarahkan ke /dashboard.
     */
    public function login()
    {
        if (session()->get('isLoggedIn')) {
            return redirect()->to('/dashboard');
        }

        helper('cookie');
        $rememberCookie = get_cookie('remember_token');
        if ($rememberCookie) {
            $user = $this->getAuthService()->validateRememberToken($rememberCookie);
            if ($user) {
                $userRoleModel = new UserRoleModel();
                $userRoles     = $userRoleModel->getRolesByUser((int) $user['id'], (string) ($user['role'] ?? 'staff'));
                $primaryRole   = $userRoles[0] ?? strtolower(trim((string) ($user['role'] ?? 'staff')));

                session()->regenerate();
                session()->set([
                    'user_id'          => $user['id'],
                    'username'         => $user['username'],
                    'email'            => $user['email'],
                    'name'             => $user['name'] ?? $user['username'],
                    'role'             => $primaryRole,
                    'roles'            => $userRoles,
                    'active_role_mode' => $primaryRole,
                    'isLoggedIn'       => true,
                ]);

                return redirect()->to('/dashboard');
            }

            delete_cookie('remember_token');
        }

        $cache       = service('cache');
        $ip          = (string) $this->request->getIPAddress();
        $ipLockKey   = 'login_lockout_ip_' . md5($ip);
        $ipLockUntil = $cache->get($ipLockKey);

        $lockRemaining = 0;
        if ($ipLockUntil && time() < (int) $ipLockUntil) {
            $lockRemaining = (int) $ipLockUntil - time();
        }

        $flashLock = (int) (session()->getFlashdata('lockout_seconds') ?? 0);
        if ($flashLock > $lockRemaining) {
            $lockRemaining = $flashLock;
        }

        return view('auth/login', [
            'lockoutRemaining' => $lockRemaining,
        ]);
    }

    /**
     * Memproses autentikasi form login (POST /login).
     */
    public function authenticate()
    {
        $login = trim((string) $this->request->getPost('login'));
        $ip    = (string) $this->request->getIPAddress();
        $cache = service('cache');

        $userKey     = md5(strtolower($login) . '_' . $ip);
        $ipKey       = md5($ip);
        $throttleKey = 'login_attempts_' . $userKey;
        $ipThrottle  = 'login_attempts_ip_' . $ipKey;

        $attempts    = (int) ($cache->get($throttleKey) ?? 0);
        $ipAttempts  = (int) ($cache->get($ipThrottle) ?? 0);

        $lockKey     = 'login_lockout_' . $userKey;
        $ipLockKey   = 'login_lockout_ip_' . $ipKey;

        $lockUntil   = $cache->get($lockKey);
        $ipLockUntil = $cache->get($ipLockKey);

        $effectiveLock = 0;
        if ($lockUntil && time() < (int) $lockUntil) {
            $effectiveLock = max($effectiveLock, (int) $lockUntil);
        }
        if ($ipLockUntil && time() < (int) $ipLockUntil) {
            $effectiveLock = max($effectiveLock, (int) $ipLockUntil);
        }

        if ($effectiveLock > 0) {
            $remainingSeconds = $effectiveLock - time();

            return redirect()->back()
                ->withInput()
                ->with('lockout_seconds', $remainingSeconds)
                ->with('error', 'Terlalu banyak percobaan login gagal (5x). Tombol login dinonaktifkan dan akses ditangguhkan sementara. Silakan tunggu hitung mundur waktu selesai.');
        }

        $rules = [
            'login' => [
                'label'  => 'Username / Email',
                'rules'  => 'required',
                'errors' => [
                    'required' => '{field} wajib diisi.',
                ],
            ],
            'password' => [
                'label'  => 'Password',
                'rules'  => 'required',
                'errors' => [
                    'required' => '{field} wajib diisi.',
                ],
            ],
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $password = (string) $this->request->getPost('password');
        $remember = ! empty($this->request->getPost('remember'));

        $user = $this->getAuthService()->authenticate($login, $password);

        if (! $user) {
            $attempts++;
            $ipAttempts++;
            if ($attempts >= 5 || $ipAttempts >= 5) {
                $lockoutDuration = 300;
                $cache->save($lockKey, time() + $lockoutDuration, $lockoutDuration);
                $cache->save($ipLockKey, time() + $lockoutDuration, $lockoutDuration);
                $cache->delete($throttleKey);
                $cache->delete($ipThrottle);

                return redirect()->back()
                    ->withInput()
                    ->with('lockout_seconds', $lockoutDuration)
                    ->with('error', 'Percobaan login gagal mencapai batas 5 kali. Tombol login telah dinonaktifkan dan akses ditangguhkan selama 5 menit demi keamanan.');
            }

            $cache->save($throttleKey, $attempts, 300);
            $cache->save($ipThrottle, $ipAttempts, 300);
            $sisaPercobaan = 5 - max($attempts, $ipAttempts);

            return redirect()->back()
                ->withInput()
                ->with('error', "Username/email atau password salah. (Sisa percobaan: {$sisaPercobaan}x sebelum ditangguhkan)");
        }

        $cache->delete($throttleKey);
        $cache->delete($ipThrottle);
        $cache->delete($lockKey);
        $cache->delete($ipLockKey);

        session()->regenerate();

        $userRoleModel = new UserRoleModel();
        $userRoles     = $userRoleModel->getRolesByUser((int) $user['id'], (string) ($user['role'] ?? 'staff'));
        $primaryRole   = $userRoles[0] ?? strtolower(trim((string) ($user['role'] ?? 'staff')));

        session()->set([
            'user_id'          => $user['id'],
            'username'         => $user['username'],
            'email'            => $user['email'],
            'name'             => $user['name'] ?? $user['username'],
            'role'             => $primaryRole,
            'roles'            => $userRoles,
            'active_role_mode' => $primaryRole,
            'isLoggedIn'       => true,
        ]);

        if ($remember) {
            $token = $this->getAuthService()->setRememberToken((int) $user['id']);

            return redirect()->to('/dashboard')
                ->setCookie('remember_token', $token, 30 * 86400, '', '/', '', false, true, 'Lax');
        }

        $this->getAuthService()->clearRememberToken((int) $user['id']);

        return redirect()->to('/dashboard')
            ->deleteCookie('remember_token');
    }

    /**
     * Memproses logout user (POST /logout).
     */
    public function logout()
    {
        helper('cookie');
        $userId = (int) session()->get('user_id');
        if ($userId > 0) {
            $this->getAuthService()->clearRememberToken($userId);
        }

        session()->destroy();

        return redirect()->to('/login')
            ->deleteCookie('remember_token')
            ->with('message', 'Anda telah berhasil logout.');
    }

    /**
     * Menampilkan form lupa password (GET /forgot-password).
     */
    public function forgotPassword()
    {
        if (session()->get('isLoggedIn')) {
            return redirect()->to('/dashboard');
        }

        return view('auth/forgot_password');
    }

    /**
     * Memproses pengiriman tautan reset password ke email (POST /forgot-password).
     */
    public function sendResetLink()
    {
        $rules = [
            'login' => [
                'label'  => 'Username atau Email',
                'rules'  => 'required',
                'errors' => [
                    'required' => '{field} wajib diisi.',
                ],
            ],
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', $this->validator->getError('login'));
        }

        $identity  = trim((string) $this->request->getPost('login'));
        $resetData = $this->getAuthService()->generatePasswordReset($identity);

        if (! $resetData) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Akun dengan username atau email tersebut tidak ditemukan atau tidak aktif.');
        }

        $user        = $resetData['user'];
        $rawToken    = $resetData['token'];
        $resetUrl    = base_url('reset-password/' . $rawToken);
        $targetEmail = $user['email'];

        helper('store');
        $storeCfg  = get_store_settings();
        $storeName = trim((string) ($storeCfg['store_name'] ?? '')) ?: 'MDV Invoice';
        $storeTag  = trim((string) ($storeCfg['store_tagline'] ?? '')) ?: 'Sistem Manajemen Invoice';

        $emailService = service('email');
        $emailConfig  = config('Email');

        $fromEmail = ! empty($emailConfig->fromEmail)
            ? $emailConfig->fromEmail
            : (trim((string) ($storeCfg['store_email'] ?? '')) ?: 'minidevcustomerservice@gmail.com');
        $fromName = $storeName ?: (! empty($emailConfig->fromName) ? $emailConfig->fromName : 'MDV Invoice');

        $emailService->setTo($targetEmail);
        $emailService->setFrom($fromEmail, $fromName);
        $emailService->setSubject('Reset Password Akun ' . $storeName);
        $emailService->setMessage(view('emails/reset_password', [
            'name'      => $user['name'] ?? $user['username'],
            'resetUrl'  => $resetUrl,
            'storeName' => $storeName,
            'storeTag'  => $storeTag,
            'storeCfg'  => $storeCfg,
        ]));

        $mailSent = false;
        try {
            $mailSent = $emailService->send(false);
        } catch (\Throwable $e) {
            log_message('error', 'Gagal mengirim email reset password: ' . $e->getMessage());
        }

        if (! $mailSent) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal mengirim email ke ' . esc($targetEmail) . '. Silakan periksa kembali konfigurasi SMTP email.');
        }

        return redirect()->back()->with('message', 'Tautan reset password telah berhasil dikirim ke email: ' . esc($targetEmail) . '. Silakan periksa kotak masuk (inbox) atau spam.');
    }

    /**
     * Menampilkan form input password baru (GET /reset-password atau /reset-password/(:any)).
     */
    public function resetPassword(?string $token = null)
    {
        $token = $token ?: (string) $this->request->getGet('token');
        $token = trim((string) $token);

        $user = $this->getAuthService()->validateResetToken($token);

        if (! $user) {
            return redirect()->to('/forgot-password')
                ->with('error', 'Tautan reset password tidak valid atau telah kedaluwarsa. Silakan ajukan ulang.');
        }

        return view('auth/reset_password', [
            'token' => $token,
            'user'  => $user,
        ]);
    }

    /**
     * Memproses penyimpanan password baru (POST /reset-password).
     */
    public function updatePassword()
    {
        $rules = [
            'token' => [
                'rules'  => 'required',
                'errors' => ['required' => 'Token reset tidak valid.'],
            ],
            'password' => [
                'label'  => 'Password Baru',
                'rules'  => 'required|min_length[6]',
                'errors' => [
                    'required'   => '{field} wajib diisi.',
                    'min_length' => '{field} minimal 6 karakter.',
                ],
            ],
            'password_confirm' => [
                'label'  => 'Konfirmasi Password',
                'rules'  => 'required|matches[password]',
                'errors' => [
                    'required' => '{field} wajib diisi.',
                    'matches'  => '{field} tidak cocok dengan Password Baru.',
                ],
            ],
        ];

        $token = trim((string) $this->request->getPost('token'));

        if (! $this->validate($rules)) {
            $redirect = $token !== ''
                ? redirect()->to('/reset-password/' . rawurlencode($token))
                : redirect()->back();

            return $redirect->withInput()->with('errors', $this->validator->getErrors());
        }

        $newPassword = (string) $this->request->getPost('password');
        $success     = $this->getAuthService()->resetPassword($token, $newPassword);

        if (! $success) {
            return redirect()->back()
                ->with('error', 'Gagal memperbarui password. Tautan reset mungkin telah kedaluwarsa atau sudah digunakan.');
        }

        return redirect()->to('/login')
            ->with('message', 'Password Anda berhasil diperbarui! Silakan login dengan password baru.');
    }
}
