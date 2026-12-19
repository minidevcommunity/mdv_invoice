<?php

namespace App\Models;

use CodeIgniter\Model;
use Config\AccessControl;

class RoleModel extends Model
{
    protected $table            = 'roles';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'slug',
        'name',
        'description',
        'is_system',
        'is_global_scope',
        'status',
        'created_at',
        'updated_at',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /** @var array<string, array<string, mixed>>|null */
    protected static ?array $cachedRolesBySlug = null;

    public static function clearCache(): void
    {
        self::$cachedRolesBySlug = null;
    }

    /**
     * Ambil seluruh role (key = slug), fallback ke Config\AccessControl jika tabel belum dimigrasi.
     *
     * @return array<string, array<string, mixed>>
     */
    public function getAllBySlug(bool $activeOnly = false): array
    {
        if (self::$cachedRolesBySlug === null) {
            $map = [];
            try {
                if ($this->db->tableExists($this->table)) {
                    $rows = $this->orderBy('is_system', 'DESC')->orderBy('id', 'ASC')->findAll();
                    foreach ($rows as $row) {
                        $slug = strtolower(trim((string) ($row['slug'] ?? '')));
                        if ($slug !== '') {
                            $map[$slug] = $row;
                        }
                    }
                }
            } catch (\Throwable $e) {
                $map = [];
            }

            if (empty($map)) {
                $cfg = config(AccessControl::class);
                foreach (($cfg->roles ?? []) as $slug => $label) {
                    $slug = strtolower((string) $slug);
                    $map[$slug] = [
                        'id'              => 0,
                        'slug'            => $slug,
                        'name'            => $label,
                        'description'     => $cfg->roleDescriptions[$slug] ?? '',
                        'is_system'       => 1,
                        'is_global_scope' => in_array($slug, ['superadmin', 'owner'], true) ? 1 : 0,
                        'status'          => 'active',
                    ];
                }
            }

            self::$cachedRolesBySlug = $map;
        }

        if (! $activeOnly) {
            return self::$cachedRolesBySlug;
        }

        return array_filter(
            self::$cachedRolesBySlug,
            static fn (array $r): bool => ($r['status'] ?? 'active') === 'active'
        );
    }

    /**
     * Mengembalikan daftar [slug => name] untuk dropdown / badge.
     *
     * @return array<string, string>
     */
    public function getRoleOptions(bool $activeOnly = true): array
    {
        $out = [];
        foreach ($this->getAllBySlug($activeOnly) as $slug => $row) {
            $out[$slug] = (string) ($row['name'] ?? $slug);
        }
        return $out;
    }

    public function findBySlug(string $slug): ?array
    {
        $slug = strtolower(trim($slug));
        $all  = $this->getAllBySlug(false);
        return $all[$slug] ?? null;
    }

    public function hasGlobalScope(array $roleSlugs): bool
    {
        $all = $this->getAllBySlug(true);
        foreach ($roleSlugs as $slug) {
            $s = strtolower(trim((string) $slug));
            if ($s === 'superadmin') {
                return true;
            }
            if (isset($all[$s]) && ! empty($all[$s]['is_global_scope'])) {
                return true;
            }
        }
        return false;
    }
}
