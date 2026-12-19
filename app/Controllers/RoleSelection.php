<?php

namespace App\Controllers;

use App\Models\RoleModel;

class RoleSelection extends BaseController
{
    /**
     * Berpindah ke salah satu role aktif yang dimiliki user (role tidak dapat digabung).
     */
    public function set()
    {
        $userId = (int) (session()->get('user_id') ?? 0);
        if (! $userId) {
            return redirect()->to('/login');
        }

        helper('access');
        $allRoles = user_all_roles();
        if (count($allRoles) <= 1) {
            return redirect()->back()->with('error', 'Anda hanya memiliki 1 role.');
        }

        $requested = strtolower(trim((string) ($this->request->getPost('role_slug') ?? '')));
        $redir     = trim((string) ($this->request->getPost('redirect_to') ?? ''));
        $targetUrl = ($redir !== '' && str_starts_with($redir, '/') && ! str_starts_with($redir, '//'))
            ? $redir
            : '/dashboard';

        if ($requested === '' || $requested === 'all' || ! in_array($requested, $allRoles, true)) {
            return redirect()->back()->with('error', 'Pilih salah satu role yang valid.');
        }

        $roleModel = new RoleModel();
        $roleOpts  = $roleModel->getRoleOptions(false);
        $rawName   = (string) ($roleOpts[$requested] ?? ucfirst($requested));
        $roleLabel = trim((string) preg_replace('/\s*\(.*?\)/', '', $rawName)) ?: ucfirst($requested);

        session()->set([
            'active_role_mode' => $requested,
            'role'             => $requested,
            'roles'            => $allRoles,
        ]);

        $pathOnly = ltrim((string) strtok($targetUrl, '?'), '/');
        if ($pathOnly !== '' && $pathOnly !== 'dashboard' && ! can_access_route($pathOnly, [$requested], 'GET')) {
            $targetUrl = '/dashboard';
        }

        return redirect()->to($targetUrl)->with('message', 'Masuk sebagai role: ' . $roleLabel . '.');
    }
}
