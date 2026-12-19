<?php

namespace App\Controllers;

use App\Models\RoleModel;
use App\Models\UserModel;

class Profile extends BaseController
{
    protected UserModel $userModel;
    protected RoleModel $roleModel;

    public function __construct()
    {
        $this->userModel = new UserModel();
        $this->roleModel = new RoleModel();
    }

    public function index()
    {
        $userId = (int) (session()->get('user_id') ?? 0);
        $user   = $this->userModel->find($userId);

        if (! $user) {
            return redirect()->to('/dashboard')->with('error', 'Data pengguna tidak ditemukan.');
        }

        $tab       = strtolower(trim((string) ($this->request->getGet('tab') ?? 'profile')));
        $activeTab = in_array($tab, ['profile', 'password'], true) ? $tab : 'profile';

        return view('profile/index', [
            'user'       => $user,
            'roleNames'  => $this->roleModel->getRoleOptions(false),
            'userRoles'  => current_user_roles(),
            'activeTab'  => $activeTab,
        ]);
    }

    public function update()
    {
        $userId = (int) (session()->get('user_id') ?? 0);
        $user   = $this->userModel->find($userId);

        if (! $user) {
            return redirect()->to('/dashboard')->with('error', 'Data pengguna tidak ditemukan.');
        }

        $rules = [
            'name'  => 'required|min_length[2]|max_length[100]',
            'email' => 'required|valid_email|is_unique[users.email,id,' . $userId . ']',
            'phone' => 'permit_empty|max_length[25]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->to('/profile?tab=profile')->withInput()->with('errors', $this->validator->getErrors());
        }

        $name  = trim((string) $this->request->getPost('name'));
        $email = trim((string) $this->request->getPost('email'));
        $phone = trim((string) $this->request->getPost('phone'));

        $this->userModel->update($userId, [
            'name'       => $name,
            'email'      => $email,
            'phone'      => $phone !== '' ? $phone : null,
            'updated_by' => $userId,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        session()->set([
            'name'  => $name,
            'email' => $email,
        ]);

        return redirect()->to('/profile?tab=profile')->with('message', 'Profil pribadi berhasil diperbarui.');
    }

    public function updatePassword()
    {
        $userId = (int) (session()->get('user_id') ?? 0);
        $user   = $this->userModel->find($userId);

        if (! $user) {
            return redirect()->to('/dashboard')->with('error', 'Data pengguna tidak ditemukan.');
        }

        $rules = [
            'current_password' => 'required',
            'new_password'     => 'required|min_length[6]',
            'confirm_password' => 'required|matches[new_password]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->to('/profile?tab=password')->with('errors', $this->validator->getErrors());
        }

        $currentPwd = (string) $this->request->getPost('current_password');
        if (! password_verify($currentPwd, (string) ($user['password'] ?? ''))) {
            return redirect()->to('/profile?tab=password')->with('error', 'Password saat ini tidak sesuai.');
        }

        $newPwd = (string) $this->request->getPost('new_password');
        $this->userModel->update($userId, [
            'password'   => password_hash($newPwd, PASSWORD_BCRYPT),
            'updated_by' => $userId,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('/profile?tab=password')->with('message', 'Password berhasil diubah.');
    }
}
