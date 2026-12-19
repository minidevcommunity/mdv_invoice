<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateDynamicRolesAndGranularRbac extends Migration
{
    public function up()
    {
        $now = date('Y-m-d H:i:s');

        // 1. Tabel Master Roles Dinamis
        if (! $this->db->tableExists('roles')) {
            $this->db->query("
                CREATE TABLE `roles` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `slug` VARCHAR(50) NOT NULL,
                    `name` VARCHAR(100) NOT NULL,
                    `description` VARCHAR(255) NULL,
                    `is_system` TINYINT(1) NOT NULL DEFAULT 0,
                    `is_global_scope` TINYINT(1) NOT NULL DEFAULT 0,
                    `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
                    `created_at` DATETIME NULL,
                    `updated_at` DATETIME NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uq_roles_slug` (`slug`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        }

        // Seed 4 role bawaan sistem MDV Invoice jika belum ada
        $defaultRoles = [
            [
                'slug'            => 'superadmin',
                'name'            => 'Superadmin (Penuh Sistem)',
                'description'     => 'Akses penuh ke seluruh menu, hak akses RBAC, data pengguna, dan seluruh pengaturan sistem.',
                'is_system'       => 1,
                'is_global_scope' => 1,
                'status'          => 'active',
            ],
            [
                'slug'            => 'owner',
                'name'            => 'Owner (Pemilik Usaha)',
                'description'     => 'Pemilik usaha dengan akses penuh pengelolaan bisnis, pengguna, dan pengaturan toko.',
                'is_system'       => 1,
                'is_global_scope' => 1,
                'status'          => 'active',
            ],
            [
                'slug'            => 'admin',
                'name'            => 'Admin',
                'description'     => 'Mengelola pengguna, hak akses, dan pengaturan operasional.',
                'is_system'       => 1,
                'is_global_scope' => 0,
                'status'          => 'active',
            ],
            [
                'slug'            => 'staff',
                'name'            => 'Staff',
                'description'     => 'Mengakses dashboard dan profil pribadi sesuai izin yang diberikan.',
                'is_system'       => 1,
                'is_global_scope' => 0,
                'status'          => 'active',
            ],
        ];

        foreach ($defaultRoles as $r) {
            $exists = $this->db->table('roles')->where('slug', $r['slug'])->countAllResults();
            if ($exists === 0) {
                $r['created_at'] = $now;
                $r['updated_at'] = $now;
                $this->db->table('roles')->insert($r);
            }
        }

        // 2. Tabel Pivot Multi-Role User (`user_roles`)
        if (! $this->db->tableExists('user_roles')) {
            $this->db->query("
                CREATE TABLE `user_roles` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `user_id` INT UNSIGNED NOT NULL,
                    `role_slug` VARCHAR(50) NOT NULL,
                    `is_primary` TINYINT(1) NOT NULL DEFAULT 0,
                    `created_at` DATETIME NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uq_user_role_slug` (`user_id`, `role_slug`),
                    KEY `idx_ur_user` (`user_id`),
                    KEY `idx_ur_slug` (`role_slug`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        }

        // Backfill user_roles dari users.role yang sudah ada
        if ($this->db->tableExists('users')) {
            $users = $this->db->table('users')->select('id, role')->get()->getResultArray();
            foreach ($users as $u) {
                $uid  = (int) ($u['id'] ?? 0);
                $slug = strtolower(trim((string) ($u['role'] ?? 'staff')));
                if ($uid <= 0 || $slug === '') {
                    continue;
                }
                $has = $this->db->table('user_roles')
                    ->where('user_id', $uid)
                    ->where('role_slug', $slug)
                    ->countAllResults();
                if ($has === 0) {
                    $this->db->table('user_roles')->insert([
                        'user_id'    => $uid,
                        'role_slug'  => $slug,
                        'is_primary' => 1,
                        'created_at' => $now,
                    ]);
                }
            }
        }

        // 3. Tambahkan kolom `actions_json` di `app_role_permissions` untuk izin tombol/aksi granular
        if ($this->db->tableExists('app_role_permissions') && ! $this->db->fieldExists('actions_json', 'app_role_permissions')) {
            $this->db->query("ALTER TABLE `app_role_permissions` ADD COLUMN `actions_json` TEXT NULL AFTER `menu_key`");
        }
    }

    public function down()
    {
        if ($this->db->tableExists('app_role_permissions') && $this->db->fieldExists('actions_json', 'app_role_permissions')) {
            $this->db->query("ALTER TABLE `app_role_permissions` DROP COLUMN `actions_json`");
        }
        if ($this->db->tableExists('user_roles')) {
            $this->db->query("DROP TABLE `user_roles`");
        }
        if ($this->db->tableExists('roles')) {
            $this->db->query("DROP TABLE `roles`");
        }
    }
}
