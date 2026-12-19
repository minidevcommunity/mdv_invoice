<?php

namespace App\Services;

use App\Models\UserModel;

class AuthService
{
    protected UserModel $userModel;

    public function __construct(?UserModel $userModel = null)
    {
        $this->userModel = $userModel ?? new UserModel();
    }

    /**
     * Memvalidasi kredensial login (username/email dan password).
     *
     * Service ini tidak menyentuh Session, Redirect, View, atau HTTP Response,
     * sehingga dapat digunakan kembali oleh Web Controller maupun API.
     *
     * @param string $login Username atau Email
     * @param string $password Password plaintext
     * @return array|null Data user (tanpa password) jika valid & aktif, atau null jika gagal
     */
    public function authenticate(string $login, string $password): ?array
    {
        $login = trim($login);

        if ($login === '' || $password === '') {
            return null;
        }

        $user = $this->userModel->findByUsernameOrEmail($login);

        if (! $user) {
            return null;
        }

        if (empty($user['password']) || ! password_verify($password, $user['password'])) {
            return null;
        }

        if (isset($user['status']) && strtolower((string) $user['status']) !== 'active') {
            return null;
        }

        unset($user['password']);

        return $user;
    }

    /**
     * Membuat dan menyimpan token remember-me untuk user tertentu.
     *
     * @return string format "{userId}:{rawToken}"
     */
    public function setRememberToken(int $userId): string
    {
        $token       = bin2hex(random_bytes(32));
        $hashedToken = hash('sha256', $token);

        $this->userModel->update($userId, [
            'remember_token' => $hashedToken,
        ]);

        return $userId . ':' . $token;
    }

    /**
     * Memvalidasi token remember-me dari cookie.
     */
    public function validateRememberToken(string $cookieValue): ?array
    {
        $cookieValue = urldecode($cookieValue);

        if (! str_contains($cookieValue, ':')) {
            return null;
        }

        [$userId, $token] = explode(':', $cookieValue, 2);
        $userId = (int) $userId;

        if ($userId <= 0 || empty($token)) {
            return null;
        }

        $user = $this->userModel->find($userId);

        if (! $user) {
            return null;
        }

        if (isset($user['status']) && strtolower((string) $user['status']) !== 'active') {
            return null;
        }

        if (empty($user['remember_token'])) {
            return null;
        }

        if (! hash_equals($user['remember_token'], hash('sha256', $token))) {
            return null;
        }

        unset($user['password'], $user['remember_token']);

        return $user;
    }

    /**
     * Menghapus remember token dari database saat user logout.
     */
    public function clearRememberToken(int $userId): void
    {
        if ($userId > 0) {
            $this->userModel->update($userId, [
                'remember_token' => null,
            ]);
        }
    }

    /**
     * Membuat token reset password untuk user berdasarkan username atau email.
     *
     * @return array|null ['user' => array, 'token' => string, 'expires_at' => string]
     */
    public function generatePasswordReset(string $identity): ?array
    {
        $user = $this->userModel->findByUsernameOrEmail($identity);

        if (! $user) {
            return null;
        }

        if (isset($user['status']) && strtolower((string) $user['status']) !== 'active') {
            return null;
        }

        $rawToken    = bin2hex(random_bytes(32));
        $hashedToken = hash('sha256', $rawToken);
        $expiresAt   = date('Y-m-d H:i:s', time() + 3600); // Berlaku 1 jam

        $db = \Config\Database::connect();
        $db->table('password_resets')->insert([
            'email'      => $user['email'],
            'token'      => $hashedToken,
            'expires_at' => $expiresAt,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        $this->userModel->update($user['id'], [
            'reset_token'      => $hashedToken,
            'reset_expires_at' => $expiresAt,
        ]);

        return [
            'user'       => $user,
            'token'      => $rawToken,
            'expires_at' => $expiresAt,
        ];
    }

    /**
     * Memvalidasi apakah raw reset token valid dan belum kedaluwarsa.
     */
    public function validateResetToken(string $rawToken): ?array
    {
        $rawToken = trim(urldecode($rawToken));
        if (empty($rawToken)) {
            return null;
        }

        $hashedToken = hash('sha256', $rawToken);
        $currentTime = date('Y-m-d H:i:s');
        $db          = \Config\Database::connect();

        // 1. Cek pada tabel password_resets
        $resetRow = $db->table('password_resets')
            ->where('token', $hashedToken)
            ->where('expires_at >=', $currentTime)
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();

        if ($resetRow && ! empty($resetRow['email'])) {
            $user = $this->userModel->where('email', $resetRow['email'])->first();
            if ($user && (! isset($user['status']) || strtolower((string) $user['status']) === 'active')) {
                return $user;
            }
        }

        // 2. Fallback: Cek pada tabel users
        $user = $this->userModel
            ->where('reset_token', $hashedToken)
            ->where('reset_expires_at >=', $currentTime)
            ->first();

        if (! $user) {
            return null;
        }

        if (isset($user['status']) && strtolower((string) $user['status']) !== 'active') {
            return null;
        }

        return $user;
    }

    /**
     * Memperbarui password user dan menghapus token reset password.
     */
    public function resetPassword(string $rawToken, string $newPassword): bool
    {
        $user = $this->validateResetToken($rawToken);

        if (! $user) {
            return false;
        }

        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

        $updated = (bool) $this->userModel->update($user['id'], [
            'password'         => $hashedPassword,
            'reset_token'      => null,
            'reset_expires_at' => null,
            'remember_token'   => null,
        ]);

        $db = \Config\Database::connect();
        $db->table('password_resets')->where('email', $user['email'])->delete();

        return $updated;
    }
}
