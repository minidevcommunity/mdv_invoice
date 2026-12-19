<?php

namespace App\Controllers;

use App\Models\RoleModel;
use App\Models\UserModel;
use App\Models\UserRoleModel;

class User extends BaseController
{
    protected UserModel $userModel;
    protected RoleModel $roleModel;
    protected UserRoleModel $userRoleModel;

    public function __construct()
    {
        $this->userModel     = new UserModel();
        $this->roleModel     = new RoleModel();
        $this->userRoleModel = new UserRoleModel();
    }

    public function index()
    {
        $search = trim((string) ($this->request->getGet('q') ?? ''));
        $role   = strtolower(trim((string) ($this->request->getGet('role') ?? '')));
        $status = trim((string) ($this->request->getGet('status') ?? ''));

        $builder = $this->userModel;

        if ($search !== '') {
            $builder = $builder->groupStart()
                ->like('name', $search)
                ->orLike('username', $search)
                ->orLike('email', $search)
                ->orLike('phone', $search)
            ->groupEnd();
        }

        if ($role !== '') {
            $roleUserIds = $this->userRoleModel->getUserIdsByRole($role);
            $builder     = $builder->groupStart()->where('role', $role);
            if (! empty($roleUserIds)) {
                $builder = $builder->orWhereIn('id', $roleUserIds);
            }
            $builder = $builder->groupEnd();
        }

        if ($status !== '') {
            $builder = $builder->where('status', $status);
        }

        $users = $builder->orderBy('id', 'DESC')->findAll();

        $modifierIds = [];
        $allUserIds  = [];
        foreach ($users as $u) {
            $allUserIds[] = (int) $u['id'];
            if (! empty($u['created_by'])) {
                $modifierIds[] = (int) $u['created_by'];
            }
            if (! empty($u['updated_by'])) {
                $modifierIds[] = (int) $u['updated_by'];
            }
        }
        $modifierIds = array_values(array_unique($modifierIds));
        $modifierMap = [];
        if (! empty($modifierIds)) {
            $modRows = $this->userModel->whereIn('id', $modifierIds)->findAll();
            foreach ($modRows as $mr) {
                $modifierMap[$mr['id']] = $mr['name'] ?: $mr['username'];
            }
        }

        $userRolesMap = $this->userRoleModel->getRolesMapForUsers($allUserIds);
        $rolesMeta    = $this->roleModel->getAllBySlug(false);

        foreach ($users as &$u) {
            $uid           = (int) $u['id'];
            $assignedRoles = $userRolesMap[$uid] ?? [];
            if (empty($assignedRoles) && ! empty($u['role'])) {
                $assignedRoles = [strtolower(trim((string) $u['role']))];
            }
            $u['assigned_roles']  = $assignedRoles;
            $u['created_by_name'] = ! empty($u['created_by']) ? ($modifierMap[$u['created_by']] ?? 'User #' . $u['created_by']) : null;
            $u['updated_by_name'] = ! empty($u['updated_by']) ? ($modifierMap[$u['updated_by']] ?? 'User #' . $u['updated_by']) : null;
        }
        unset($u);

        $totalUsers    = $this->userModel->countAllResults(false);
        $activeUsers   = (clone $this->userModel)->where('status', 'active')->countAllResults();
        $inactiveUsers = (clone $this->userModel)->where('status', 'inactive')->countAllResults();

        $roles = $this->roleModel->getRoleOptions(true);

        return view('user/index', [
            'users'          => $users,
            'roles'          => $roles,
            'rolesMeta'      => $rolesMeta,
            'search'         => $search,
            'selectedRole'   => $role,
            'selectedStatus' => $status,
            'totalUsers'     => $totalUsers,
            'activeUsers'    => $activeUsers,
            'inactiveUsers'  => $inactiveUsers,
        ]);
    }

    public function store()
    {
        $rules = [
            'name'     => 'required|min_length[2]|max_length[100]',
            'username' => 'required|min_length[3]|max_length[50]|alpha_numeric_punct|is_unique[users.username]',
            'email'    => 'required|valid_email|is_unique[users.email]',
            'phone'    => 'permit_empty|max_length[25]',
            'password' => 'required|min_length[6]',
            'status'   => 'required|in_list[active,inactive]',
        ];

        if ($this->request->getPost('password_confirm') !== null) {
            $rules['password_confirm'] = 'required|matches[password]';
        }

        [$roleSlugs, $primaryRole, $roleError] = $this->parseAndValidateUserRoles();
        $isValid                               = $this->validate($rules);

        if (! $isValid || $roleError !== null) {
            $errors = $isValid ? [] : $this->validator->getErrors();
            if ($roleError !== null) {
                $errors['roles'] = $roleError;
            }
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        $now     = date('Y-m-d H:i:s');
        $actorId = (int) (session()->get('user_id') ?: 0);

        $userId = $this->userModel->insert([
            'name'              => trim((string) $this->request->getPost('name')),
            'username'          => trim((string) $this->request->getPost('username')),
            'email'             => trim((string) $this->request->getPost('email')),
            'phone'             => trim((string) $this->request->getPost('phone')),
            'password'          => password_hash((string) $this->request->getPost('password'), PASSWORD_BCRYPT),
            'role'              => $primaryRole,
            'status'            => (string) $this->request->getPost('status'),
            'created_by'        => $actorId ?: null,
            'updated_by'        => $actorId ?: null,
            'email_verified_at' => $now,
            'created_at'        => $now,
            'updated_at'        => $now,
        ], true);

        if ($userId) {
            $this->userRoleModel->syncUserRoles((int) $userId, $roleSlugs, $primaryRole);
        }

        return redirect()->to('/user')->with('message', 'Pengguna baru berhasil ditambahkan pada ' . date('d M Y, H:i') . ' WIB.');
    }

    public function update(int $id)
    {
        $user = $this->userModel->find($id);
        if (! $user) {
            return redirect()->to('/user')->with('error', 'Data pengguna tidak ditemukan.');
        }

        $rules = [
            'name'     => 'required|min_length[2]|max_length[100]',
            'username' => "required|min_length[3]|max_length[50]|alpha_numeric_punct|is_unique[users.username,id,{$id}]",
            'email'    => "required|valid_email|is_unique[users.email,id,{$id}]",
            'phone'    => 'permit_empty|max_length[25]',
            'status'   => 'required|in_list[active,inactive]',
        ];

        $newPassword = (string) $this->request->getPost('password');
        if (! empty($newPassword)) {
            $rules['password'] = 'min_length[6]';
            if ($this->request->getPost('password_confirm') !== null) {
                $rules['password_confirm'] = 'required|matches[password]';
            }
        }

        [$roleSlugs, $primaryRole, $roleError] = $this->parseAndValidateUserRoles();
        $isValid                               = $this->validate($rules);

        if (! $isValid || $roleError !== null) {
            $errors = $isValid ? [] : $this->validator->getErrors();
            if ($roleError !== null) {
                $errors['roles'] = $roleError;
            }
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        $now     = date('Y-m-d H:i:s');
        $actorId = (int) (session()->get('user_id') ?: 0);

        $updateData = [
            'name'       => trim((string) $this->request->getPost('name')),
            'username'   => trim((string) $this->request->getPost('username')),
            'email'      => trim((string) $this->request->getPost('email')),
            'phone'      => trim((string) $this->request->getPost('phone')),
            'role'       => $primaryRole,
            'status'     => (string) $this->request->getPost('status'),
            'updated_by' => $actorId ?: null,
            'updated_at' => $now,
        ];

        if (! empty($newPassword)) {
            $updateData['password'] = password_hash($newPassword, PASSWORD_BCRYPT);
        }

        $this->userModel->update($id, $updateData);
        $this->userRoleModel->syncUserRoles($id, $roleSlugs, $primaryRole);

        if ((int) session()->get('user_id') === $id) {
            $currentMode = strtolower((string) (session()->get('active_role_mode') ?? ''));
            $newSession  = [
                'role'  => $primaryRole,
                'roles' => $roleSlugs,
            ];
            if ($currentMode === '' || $currentMode === 'all' || ! in_array($currentMode, $roleSlugs, true)) {
                $newSession['active_role_mode'] = $primaryRole;
            }
            session()->set($newSession);
        }

        return redirect()->to('/user')->with('message', 'Data pengguna @' . esc($updateData['username']) . ' berhasil diperbarui pada ' . date('d M Y, H:i') . ' WIB.');
    }

    /**
     * Nonaktifkan atau Aktifkan Akun (Tanpa Hapus Data)
     */
    public function toggleStatus(int $id)
    {
        $user = $this->userModel->find($id);
        if (! $user) {
            return redirect()->to('/user')->with('error', 'Data pengguna tidak ditemukan.');
        }

        $isSelf = ((int) session()->get('user_id') === $id);
        if ($isSelf && $user['status'] === 'active') {
            return redirect()->to('/user')->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri yang sedang aktif login.');
        }

        $newStatus  = ($user['status'] === 'active') ? 'inactive' : 'active';
        $now        = date('Y-m-d H:i:s');
        $actorId    = (int) (session()->get('user_id') ?: 0);
        $statusText = ($newStatus === 'active') ? 'diaktifkan kembali' : 'dinonaktifkan';

        $this->userModel->update($id, [
            'status'     => $newStatus,
            'updated_by' => $actorId ?: null,
            'updated_at' => $now,
        ]);

        return redirect()->to('/user')->with('message', 'Akun @' . esc($user['username']) . ' berhasil ' . $statusText . ' pada ' . date('d M Y, H:i') . ' WIB.');
    }

    /**
     * Hapus Pengguna Secara Permanen
     */
    public function delete(int $id)
    {
        $user = $this->userModel->find($id);
        if (! $user) {
            return redirect()->to('/user')->with('error', 'Data pengguna tidak ditemukan.');
        }

        $currentUserId = (int) session()->get('user_id');
        if ($currentUserId === $id) {
            return redirect()->to('/user')->with('error', 'Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif login.');
        }

        $this->userRoleModel->where('user_id', $id)->delete();
        $this->userModel->delete($id);

        return redirect()->to('/user')->with('message', 'Akun @' . esc($user['username']) . ' berhasil dihapus secara permanen.');
    }

    /**
     * Validasi & normalisasi pilihan multi-role (`roles[]` atau fallback `role`).
     *
     * @return array{0: list<string>, 1: string, 2: ?string}
     */
    private function parseAndValidateUserRoles(): array
    {
        $rawRoles = $this->request->getPost('roles');
        if (! is_array($rawRoles) || empty($rawRoles)) {
            $single   = trim((string) ($this->request->getPost('role') ?? ''));
            $rawRoles = $single !== '' ? [$single] : [];
        }

        $validRoleDict = $this->roleModel->getAllBySlug(true);
        $selected      = [];
        foreach ($rawRoles as $r) {
            $slug = strtolower(trim((string) $r));
            if ($slug !== '' && isset($validRoleDict[$slug]) && ! in_array($slug, $selected, true)) {
                $selected[] = $slug;
            }
        }

        if (empty($selected)) {
            return [[], '', 'Minimal 1 role / peran wajib dipilih untuk pengguna ini.'];
        }

        return [$selected, $selected[0], null];
    }
}
