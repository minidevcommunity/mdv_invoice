<?php

namespace App\Controllers;

use App\Models\RoleModel;
use App\Models\RolePermissionModel;
use App\Models\UserModel;
use App\Models\UserRoleModel;
use Config\AccessControl;

class Rbac extends BaseController
{
    protected RolePermissionModel $permissionModel;
    protected RoleModel $roleModel;
    protected UserRoleModel $userRoleModel;
    protected UserModel $userModel;
    protected AccessControl $accessConfig;

    public function __construct()
    {
        $this->permissionModel = new RolePermissionModel();
        $this->roleModel       = new RoleModel();
        $this->userRoleModel   = new UserRoleModel();
        $this->userModel       = new UserModel();
        $this->accessConfig    = config(AccessControl::class);
    }

    /**
     * Tampilan kelola Role Dinamis + Izin Menu & Tombol (RBAC)
     */
    public function index()
    {
        $rolesMap = $this->roleModel->getAllBySlug(false);
        $menus    = $this->accessConfig->menus;
        $modActs  = $this->accessConfig->moduleActions;

        $userCounts = [];
        try {
            $urRows = $this->userRoleModel->select('role_slug, COUNT(DISTINCT user_id) as cnt')->groupBy('role_slug')->findAll();
            foreach ($urRows as $ur) {
                $userCounts[strtolower((string) $ur['role_slug'])] = (int) $ur['cnt'];
            }
        } catch (\Throwable $e) {
            $userCounts = [];
        }

        $requestedRoleRaw = trim((string) ($this->request->getGet('role') ?? ''));
        $requestedRole    = strtolower($requestedRoleRaw);
        if ($requestedRole === '' || ! isset($rolesMap[$requestedRole])) {
            $requestedRole = isset($rolesMap['owner']) ? 'owner' : (array_key_first($rolesMap) ?: 'superadmin');
        }

        $requestedTab = strtolower(trim((string) ($this->request->getGet('tab') ?? '')));
        if (! in_array($requestedTab, ['roles', 'access'], true)) {
            $requestedTab = $requestedRoleRaw !== '' ? 'access' : 'roles';
        }

        $selectedRoleObj = $rolesMap[$requestedRole] ?? [
            'id'              => 0,
            'slug'            => $requestedRole,
            'name'            => ucfirst($requestedRole),
            'description'     => '',
            'is_system'       => 1,
            'is_global_scope' => 0,
            'status'          => 'active',
        ];

        $hasCustom      = $this->permissionModel->hasCustomPermissions();
        $dbActionMap    = $hasCustom ? $this->permissionModel->getActionPermissionsMap() : [];
        $roleInDb       = $hasCustom && array_key_exists($requestedRole, $dbActionMap);
        $effectivePerms = [];

        foreach ($modActs as $mKey => $actionsList) {
            $allKeys = array_keys($actionsList);
            if ($requestedRole === 'superadmin') {
                $effectivePerms[$mKey] = $allKeys;
            } elseif ($roleInDb) {
                $effectivePerms[$mKey] = array_values(array_intersect($allKeys, $dbActionMap[$requestedRole][$mKey] ?? []));
            } else {
                $effectivePerms[$mKey] = $this->accessConfig->getDefaultActionsForRoleModule($requestedRole, $mKey);
            }
        }

        return view('rbac/index', [
            'rolesList'      => array_values($rolesMap),
            'rolesMap'       => $rolesMap,
            'selectedSlug'   => $requestedRole,
            'selectedRole'   => $selectedRoleObj,
            'activeTab'      => $requestedTab,
            'menus'          => $menus,
            'moduleActions'  => $modActs,
            'effectivePerms' => $effectivePerms,
            'userCounts'     => $userCounts,
            'roleInDb'       => $roleInDb,
        ]);
    }

    /**
     * Simpan perubahan izin menu & tombol/aksi untuk 1 role terpilih
     */
    public function save()
    {
        $roleSlug = strtolower(trim((string) $this->request->getPost('role_slug')));
        if ($roleSlug === '' || $roleSlug === 'superadmin') {
            return redirect()->to('/rbac')->with('error', 'Role Superadmin tidak dapat dimodifikasi.');
        }

        $roleObj = $this->roleModel->findBySlug($roleSlug);
        if (! $roleObj) {
            return redirect()->to('/rbac')->with('error', 'Role yang dipilih tidak ditemukan.');
        }

        $rawActions    = (array) ($this->request->getPost('actions') ?? []);
        $moduleActions = [];
        foreach ($this->accessConfig->moduleActions as $mKey => $allowedDict) {
            if (! empty($rawActions[$mKey]) && is_array($rawActions[$mKey])) {
                $validActs = array_values(array_intersect(
                    array_keys($allowedDict),
                    array_map(static fn ($v): string => strtolower(trim((string) $v)), $rawActions[$mKey])
                ));
                if (! empty($validActs)) {
                    $moduleActions[$mKey] = $validActs;
                }
            }
        }

        $saved = $this->permissionModel->saveRolePermissions($roleSlug, $moduleActions);

        if (! $saved) {
            return redirect()->to('/rbac?tab=access&role=' . urlencode($roleSlug))->with('error', 'Gagal menyimpan perubahan hak akses RBAC.');
        }

        return redirect()->to('/rbac?tab=access&role=' . urlencode($roleSlug))
            ->with('message', 'Hak akses untuk role "' . esc($roleObj['name']) . '" berhasil disimpan.');
    }

    /**
     * Tambah Role Dinamis Baru
     */
    public function storeRole()
    {
        $name         = trim((string) $this->request->getPost('name'));
        $rawSlug      = trim((string) $this->request->getPost('slug'));
        $description  = trim((string) $this->request->getPost('description'));
        $copyFromSlug = strtolower(trim((string) $this->request->getPost('copy_from_slug')));

        if ($name === '' || mb_strlen($name) < 2) {
            return redirect()->to('/rbac')->with('error', 'Nama role minimal 2 karakter.');
        }

        $baseSlug = $rawSlug !== '' ? $rawSlug : $name;
        $slug     = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9_]+/', '_', str_replace('-', '_', $baseSlug)), '_'));
        $slug     = mb_substr($slug, 0, 45);

        if ($slug === '' || in_array($slug, ['all', 'system'], true)) {
            return redirect()->to('/rbac')->with('error', 'Kode / slug role tidak valid.');
        }

        if ($this->roleModel->findBySlug($slug)) {
            return redirect()->to('/rbac')->with('error', "Role dengan kode '{$slug}' sudah terdaftar.");
        }

        $this->roleModel->insert([
            'slug'            => $slug,
            'name'            => mb_substr($name, 0, 100),
            'description'     => $description !== '' ? mb_substr($description, 0, 255) : null,
            'is_system'       => 0,
            'is_global_scope' => 0,
            'status'          => 'active',
        ]);
        RoleModel::clearCache();

        if ($copyFromSlug !== '') {
            $sourceActions = [];
            $hasCustom     = $this->permissionModel->hasCustomPermissions();
            $dbMap         = $hasCustom ? $this->permissionModel->getActionPermissionsMap() : [];
            $copyInDb      = $hasCustom && array_key_exists($copyFromSlug, $dbMap);

            foreach ($this->accessConfig->moduleActions as $mKey => $actsDict) {
                if ($copyFromSlug === 'superadmin') {
                    $sourceActions[$mKey] = array_keys($actsDict);
                } elseif ($copyInDb) {
                    if (! empty($dbMap[$copyFromSlug][$mKey])) {
                        $sourceActions[$mKey] = $dbMap[$copyFromSlug][$mKey];
                    }
                } else {
                    $defs = $this->accessConfig->getDefaultActionsForRoleModule($copyFromSlug, $mKey);
                    if (! empty($defs)) {
                        $sourceActions[$mKey] = $defs;
                    }
                }
            }

            $this->permissionModel->saveRolePermissions($slug, $sourceActions);
        } else {
            $this->permissionModel->saveRolePermissions($slug, ['dashboard' => ['view']]);
        }

        return redirect()->to('/rbac?tab=access&role=' . urlencode($slug))
            ->with('message', "Role baru '{$name}' berhasil dibuat. Silakan atur aksesnya.");
    }

    /**
     * Edit Detail Role
     */
    public function updateRole(int $id)
    {
        $role = $this->roleModel->find($id);
        if (! $role) {
            return redirect()->to('/rbac')->with('error', 'Role tidak ditemukan.');
        }

        $name        = trim((string) $this->request->getPost('name'));
        $description = trim((string) $this->request->getPost('description'));

        if ($name === '' || mb_strlen($name) < 2) {
            return redirect()->to('/rbac?tab=roles')->with('error', 'Nama role minimal 2 karakter.');
        }

        $this->roleModel->update($id, [
            'name'        => mb_substr($name, 0, 100),
            'description' => $description !== '' ? mb_substr($description, 0, 255) : null,
        ]);
        RoleModel::clearCache();

        return redirect()->to('/rbac?tab=roles')
            ->with('message', "Detail role '{$name}' berhasil diperbarui.");
    }

    /**
     * Hapus Role Kustom (Role bawaan sistem dilindungi)
     */
    public function deleteRole(int $id)
    {
        $role = $this->roleModel->find($id);
        if (! $role) {
            return redirect()->to('/rbac')->with('error', 'Role tidak ditemukan.');
        }

        if (! empty($role['is_system'])) {
            return redirect()->to('/rbac?role=' . urlencode((string) $role['slug']))
                ->with('error', 'Role bawaan sistem tidak dapat dihapus.');
        }

        $slug = (string) $role['slug'];
        $db   = \Config\Database::connect();
        $db->transStart();

        $db->table('app_role_permissions')->where('role', $slug)->delete();
        $affectedUserIds = array_values(array_unique(array_column(
            $db->table('user_roles')->select('user_id')->where('role_slug', $slug)->get()->getResultArray(),
            'user_id'
        )));
        $db->table('user_roles')->where('role_slug', $slug)->delete();

        foreach ($affectedUserIds as $uid) {
            $uid         = (int) $uid;
            $remRoles    = $this->userRoleModel->getRolesByUser($uid);
            $nextPrimary = $remRoles[0] ?? 'staff';
            if (empty($remRoles)) {
                $this->userRoleModel->syncUserRoles($uid, ['staff'], 'staff');
            }
            $this->userModel->update($uid, ['role' => $nextPrimary]);
        }

        $this->roleModel->delete($id);
        $db->transComplete();

        RoleModel::clearCache();
        RolePermissionModel::clearCache();
        UserRoleModel::clearCache();

        return redirect()->to('/rbac?tab=roles')->with('message', "Role kustom '{$role['name']}' berhasil dihapus.");
    }

    /**
     * Kembalikan izin ke default bawaan sistem (per role atau semua)
     */
    public function reset()
    {
        $roleSlug = strtolower(trim((string) ($this->request->getPost('role_slug') ?? '')));
        $reset    = $this->permissionModel->resetToDefault($roleSlug !== '' ? $roleSlug : null);

        if (! $reset) {
            return redirect()->to('/rbac')->with('error', 'Gagal mereset hak akses RBAC.');
        }

        $redir = $roleSlug !== '' ? ('/rbac?tab=access&role=' . urlencode($roleSlug)) : '/rbac?tab=access';
        $label = $roleSlug !== '' ? "role '{$roleSlug}'" : 'seluruh role';
        return redirect()->to($redir)->with('message', "Hak akses {$label} berhasil dikembalikan ke default sistem.");
    }
}
