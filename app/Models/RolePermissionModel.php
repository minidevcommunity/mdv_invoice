<?php

namespace App\Models;

use CodeIgniter\Model;
use Config\AccessControl;

class RolePermissionModel extends Model
{
    protected $table            = 'app_role_permissions';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'role',
        'menu_key',
        'actions_json',
        'created_at',
        'updated_at',
    ];

    protected bool $allowEmptyInserts = false;
    protected bool $updateOnlyChanged = true;

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /** @var array<string, array<string, bool>>|null */
    protected static ?array $cachedPermissionsMap = null;

    /** @var array<string, array<string, list<string>>>|null */
    protected static ?array $cachedActionPermissionsMap = null;

    public static function clearCache(): void
    {
        self::$cachedPermissionsMap       = null;
        self::$cachedActionPermissionsMap = null;
    }

    /**
     * Format kompatibel: [role => [menu_key => true]].
     *
     * @return array<string, array<string, bool>>
     */
    public function getPermissionsMap(): array
    {
        if (self::$cachedPermissionsMap !== null) {
            return self::$cachedPermissionsMap;
        }

        $actionMap = $this->getActionPermissionsMap();
        $map       = [];
        foreach ($actionMap as $role => $modules) {
            foreach ($modules as $menuKey => $actions) {
                if (! empty($actions)) {
                    $map[$role][$menuKey] = true;
                }
            }
        }

        self::$cachedPermissionsMap = $map;
        return $map;
    }

    /**
     * Format granular: [role => [menu_key => ['view', 'create', 'edit', ...]]].
     *
     * @return array<string, array<string, list<string>>>
     */
    public function getActionPermissionsMap(): array
    {
        if (self::$cachedActionPermissionsMap !== null) {
            return self::$cachedActionPermissionsMap;
        }

        try {
            $rows = $this->findAll();
        } catch (\Throwable $e) {
            $rows = [];
        }

        $config = config(AccessControl::class);
        $map    = [];
        foreach ($rows as $row) {
            $role    = strtolower(trim((string) ($row['role'] ?? '')));
            $menuKey = trim((string) ($row['menu_key'] ?? ''));
            if ($role === '' || $menuKey === '') {
                continue;
            }

            if (! isset($map[$role])) {
                $map[$role] = [];
            }

            if ($menuKey === '__configured__') {
                continue;
            }

            $actionsRaw = $row['actions_json'] ?? null;
            if ($actionsRaw !== null && trim((string) $actionsRaw) !== '') {
                $decoded = json_decode((string) $actionsRaw, true);
                $actions = is_array($decoded)
                    ? array_values(array_unique(array_filter(array_map(static fn ($a): string => strtolower(trim((string) $a)), $decoded))))
                    : [];
            } else {
                // Baris lama tanpa actions_json => gunakan seluruh aksi default modul untuk role tsb
                $actions = $config->getDefaultActionsForRoleModule($role, $menuKey);
                if (empty($actions)) {
                    $actions = array_keys($config->moduleActions[$menuKey] ?? ['view' => 'Lihat']);
                }
            }

            if (! empty($actions)) {
                $map[$role][$menuKey] = $actions;
            }
        }

        self::$cachedActionPermissionsMap = $map;
        return $map;
    }

    public function hasCustomPermissions(): bool
    {
        try {
            return $this->countAllResults() > 0;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Cek apakah role tertentu sudah memiliki konfigurasi tersimpan di DB RBAC.
     */
    public function hasRoleInDatabase(string $roleSlug): bool
    {
        $slug = strtolower(trim($roleSlug));
        $map  = $this->getActionPermissionsMap();
        return array_key_exists($slug, $map);
    }

    /**
     * Simpan konfigurasi izin menu & tombol untuk 1 role tertentu secara atomik (tanpa menghapus role lain).
     *
     * @param array<string, list<string>> $moduleActions Format: ['transaction' => ['view', 'create', 'submit'], ...]
     */
    public function saveRolePermissions(string $roleSlug, array $moduleActions): bool
    {
        $roleSlug = strtolower(trim($roleSlug));
        if ($roleSlug === '' || $roleSlug === 'superadmin') {
            return false;
        }

        $db = $this->db;
        $db->transStart();

        $db->table($this->table)->where('role', $roleSlug)->delete();

        $now           = date('Y-m-d H:i:s');
        $insertBatch   = [];
        $hasActionsCol = $db->fieldExists('actions_json', $this->table);

        foreach ($moduleActions as $menuKey => $actions) {
            $menuKey = trim((string) $menuKey);
            if ($menuKey === '' || $menuKey === '__configured__' || empty($actions) || ! is_array($actions)) {
                continue;
            }

            $cleanActions = array_values(array_unique(array_filter(array_map(
                static fn ($a): string => strtolower(trim((string) $a)),
                $actions
            ))));
            if (empty($cleanActions)) {
                continue;
            }

            // Jika memilih tombol aksi apa pun selain view, pastikan 'view' ikut aktif agar halaman bisa dibuka
            if (! in_array('view', $cleanActions, true)) {
                array_unshift($cleanActions, 'view');
            }

            $row = [
                'role'       => $roleSlug,
                'menu_key'   => $menuKey,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            if ($hasActionsCol) {
                $row['actions_json'] = json_encode($cleanActions);
            }
            $insertBatch[] = $row;
        }

        // Baris penanda agar role yang sengaja dikosongkan tetap terdeteksi sudah dikustomisasi
        $markerRow = [
            'role'       => $roleSlug,
            'menu_key'   => '__configured__',
            'created_at' => $now,
            'updated_at' => $now,
        ];
        if ($hasActionsCol) {
            $markerRow['actions_json'] = '[]';
        }
        $insertBatch[] = $markerRow;

        $db->table($this->table)->insertBatch($insertBatch);

        $db->transComplete();
        self::clearCache();

        return $db->transStatus();
    }

    /**
     * Simpan matriks banyak role sekaligus (wrapper kompatibel).
     *
     * @param array<string, list<string>> $matrix
     */
    public function saveMatrix(array $matrix): bool
    {
        $config = config(AccessControl::class);
        foreach ($matrix as $role => $menuKeys) {
            $role = strtolower(trim((string) $role));
            if ($role === 'superadmin') {
                continue;
            }
            $modActions = [];
            foreach ((array) $menuKeys as $mKey) {
                $mKey = trim((string) $mKey);
                if ($mKey === '') {
                    continue;
                }
                $modActions[$mKey] = array_keys($config->moduleActions[$mKey] ?? ['view' => 'Lihat']);
            }
            if (! $this->saveRolePermissions($role, $modActions)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Kembalikan seluruh hak akses role menjadi kosong/default bawaan sistem (atau reset 1 role).
     */
    public function resetToDefault(?string $roleSlug = null): bool
    {
        $db = $this->db;
        $db->transStart();
        if ($roleSlug !== null && trim($roleSlug) !== '') {
            $db->table($this->table)->where('role', strtolower(trim($roleSlug)))->delete();
        } else {
            $db->table($this->table)->truncate();
        }
        $db->transComplete();

        self::clearCache();
        return $db->transStatus();
    }
}
