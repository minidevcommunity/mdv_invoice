<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthFilter implements FilterInterface
{
    /**
     * Memeriksa apakah user sudah login sebelum mengakses route yang diproteksi.
     *
     * @param RequestInterface $request
     * @param array|null       $arguments
     *
     * @return \CodeIgniter\HTTP\RedirectResponse|void
     */
    public function before(RequestInterface $request, $arguments = null)
    {
        if (session()->get('isLoggedIn')) {
            helper('access');
            $userRoles = current_user_roles();

            // 1. Cek jika filter memiliki argumen peran khusus (misal: 'auth:superadmin')
            if (! empty($arguments)) {
                $allowedRoles = array_map('strtolower', (array) $arguments);
                if (! is_superadmin($userRoles) && empty(array_intersect($userRoles, $allowedRoles))) {
                    return redirect()->to('/dashboard')
                        ->with('error', 'Akses ditolak: Role akun Anda (' . esc(implode(', ', $userRoles)) . ') tidak memiliki izin untuk mengakses halaman ini.');
                }
            }

            // 2. Cek izin akses route & aksi tombol (UI + Backend enforcement)
            $currentUri = uri_string();
            $reqMethod  = strtoupper((string) $request->getMethod());
            $postData   = ($reqMethod === 'POST') ? (array) $request->getPost() : [];
            if (! can_access_route($currentUri, $userRoles, $reqMethod, $postData)) {
                if ($currentUri !== 'dashboard' && $currentUri !== '') {
                    if ($request->isAJAX()) {
                        return service('response')->setStatusCode(403)->setJSON([
                            'ok'    => false,
                            'error' => 'Akses ditolak: Anda tidak memiliki izin untuk melakukan aksi ini.',
                        ]);
                    }
                    $fallbackUrl = ($reqMethod === 'POST') ? previous_url() : '/dashboard';
                    return redirect()->to($fallbackUrl ?: '/dashboard')
                        ->with('error', 'Akses ditolak: Role Anda tidak memiliki izin untuk mengakses menu atau tombol aksi ini.');
                }
            }

            return;
        }

        // Cek cookie remember_token untuk auto-login jika session sudah berakhir
        helper('cookie');
        $rememberCookie = get_cookie('remember_token');
        if ($rememberCookie) {
            $authService = new \App\Services\AuthService();
            $user = $authService->validateRememberToken($rememberCookie);

            if ($user) {
                $userRoleModel = new \App\Models\UserRoleModel();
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

                return;
            }

            // Hapus cookie jika token tidak valid
            return redirect()->to('/login')
                ->deleteCookie('remember_token')
                ->with('error', 'Silakan login terlebih dahulu.');
        }

        return redirect()->to('/login')->with('error', 'Silakan login terlebih dahulu.');
    }

    /**
     * @param RequestInterface  $request
     * @param ResponseInterface $response
     * @param array|null        $arguments
     *
     * @return void
     */
    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Tidak ada aksi setelah request
    }
}
