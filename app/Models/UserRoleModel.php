<?php

namespace App\Models;

use CodeIgniter\Model;

class UserRoleModel extends Model
{
    protected $table            = 'user_roles';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $allowedFields    = [
        'user_id',
        'role_slug',
        'is_primary',
        'created_at',
    ];

    protected $useTimestamps = false;

    /** @var array<int, list<string>> */
    protected static array $cachedUserRoles = [];

    public static function clearCache(?int $userId = null): void
    {
        if ($userId !== null) {
            unset(self::$cachedUserRoles[$userId]);
        } else {
            self::$cachedUserRoles = [];
        }
    }

    /**
     * Ambil list slug role yang dimiliki user (terurut primary dulu).
     *
     * @return list<string>
     */
    public function getRolesByUser(int $userId, ?string $fallbackRole = null): array
    {
        if ($userId <= 0) {
            return $fallbackRole ? [strtolower(trim($fallbackRole))] : [];
        }

        if (isset(self::$cachedUserRoles[$userId])) {
            return self::$cachedUserRoles[$userId];
        }

        $slugs = [];
        try {
            if ($this->db->tableExists($this->table)) {
                $rows = $this->where('user_id', $userId)
                    ->orderBy('is_primary', 'DESC')
                    ->orderBy('id', 'ASC')
                    ->findAll();
                foreach ($rows as $row) {
                    $s = strtolower(trim((string) ($row['role_slug'] ?? '')));
                    if ($s !== '' && ! in_array($s, $slugs, true)) {
                        $slugs[] = $s;
                    }
                }
            }
        } catch (\Throwable $e) {
            $slugs = [];
        }

        if (empty($slugs) && $fallbackRole !== null && trim($fallbackRole) !== '') {
            $slugs = [strtolower(trim($fallbackRole))];
        }

        self::$cachedUserRoles[$userId] = $slugs;
        return $slugs;
    }

    /**
     * Ambil mapping role untuk banyak user sekaligus (`[user_id => ['kasir', 'barber']]`).
     *
     * @param list<int> $userIds
     * @return array<int, list<string>>
     */
    public function getRolesMapForUsers(array $userIds): array
    {
        $userIds = array_values(array_unique(array_filter(array_map('intval', $userIds))));
        if (empty($userIds)) {
            return [];
        }

        $map = [];
        try {
            if ($this->db->tableExists($this->table)) {
                $rows = $this->whereIn('user_id', $userIds)
                    ->orderBy('is_primary', 'DESC')
                    ->orderBy('id', 'ASC')
                    ->findAll();
                foreach ($rows as $row) {
                    $uid = (int) ($row['user_id'] ?? 0);
                    $s   = strtolower(trim((string) ($row['role_slug'] ?? '')));
                    if ($uid > 0 && $s !== '') {
                        $map[$uid] ??= [];
                        if (! in_array($s, $map[$uid], true)) {
                            $map[$uid][] = $s;
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            $map = [];
        }

        return $map;
    }

    /**
     * Simpan multi-role untuk seorang user (`sync`).
     *
     * @param list<string> $roleSlugs
     */
    public function syncUserRoles(int $userId, array $roleSlugs, ?string $primarySlug = null): ?string
    {
        $cleanSlugs = [];
        foreach ($roleSlugs as $rs) {
            $s = strtolower(trim((string) $rs));
            if ($s !== '' && ! in_array($s, $cleanSlugs, true)) {
                $cleanSlugs[] = $s;
            }
        }

        if (empty($cleanSlugs)) {
            return null;
        }

        $primary = $primarySlug !== null ? strtolower(trim($primarySlug)) : $cleanSlugs[0];
        if (! in_array($primary, $cleanSlugs, true)) {
            $primary = $cleanSlugs[0];
        }

        if ($this->db->tableExists($this->table)) {
            $this->where('user_id', $userId)->delete();
            $now   = date('Y-m-d H:i:s');
            $batch = [];
            foreach ($cleanSlugs as $s) {
                $batch[] = [
                    'user_id'    => $userId,
                    'role_slug'  => $s,
                    'is_primary' => ($s === $primary) ? 1 : 0,
                    'created_at' => $now,
                ];
            }
            $this->insertBatch($batch);
        }

        self::clearCache($userId);
        return $primary;
    }

    /**
     * Ambil daftar user_id yang memiliki role tertentu.
     *
     * @return list<int>
     */
    public function getUserIdsByRole(string $roleSlug): array
    {
        $slug = strtolower(trim($roleSlug));
        if ($slug === '') {
            return [];
        }

        $ids = [];
        try {
            if ($this->db->tableExists($this->table)) {
                $rows = $this->select('user_id')->where('role_slug', $slug)->findAll();
                foreach ($rows as $r) {
                    $ids[] = (int) $r['user_id'];
                }
            }
        } catch (\Throwable $e) {
            $ids = [];
        }

        return array_values(array_unique(array_filter($ids)));
    }
}
