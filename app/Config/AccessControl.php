<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * AccessControl Configuration
 *
 * Mengatur hak akses role (RBAC) terhadap route, menu sidebar, dan aksi/tombol granular.
 */
class AccessControl extends BaseConfig
{
    /**
     * Daftar role bawaan sistem MDV Invoice (fallback jika tabel `roles` belum dimigrasi).
     *
     * @var array<string, string>
     */
    public array $roles = [
        'superadmin' => 'Superadmin (Penuh Sistem)',
        'owner'      => 'Owner (Pemilik Usaha)',
        'admin'      => 'Admin',
        'staff'      => 'Staff',
    ];

    /**
     * Deskripsi default masing-masing role.
     *
     * @var array<string, string>
     */
    public array $roleDescriptions = [
        'superadmin' => 'Akses penuh ke seluruh menu, hak akses RBAC, data pengguna, dan seluruh pengaturan sistem.',
        'owner'      => 'Pemilik usaha dengan akses penuh pengelolaan bisnis, penawaran, invoice, tanda tangan, pengguna, dan pengaturan toko.',
        'admin'      => 'Mengelola klien, project, katalog fitur, penawaran, invoice, pengguna, dan pengaturan operasional.',
        'staff'      => 'Mengakses dashboard, melihat/membuat dokumen sesuai izin, dan profil pribadi.',
    ];

    /**
     * Role Utama (Super User) yang otomatis diizinkan di seluruh modul.
     */
    public string $superRole = 'superadmin';

    /**
     * Pemetaan Hak Akses Route (Prefix URL).
     *
     * @var array<string, list<string>>
     */
    public array $routePermissions = [
        'dashboard'       => ['superadmin', 'owner', 'admin', 'staff'],
        'client'          => ['superadmin', 'owner', 'admin', 'staff'],
        'project'         => ['superadmin', 'owner', 'admin', 'staff'],
        'feature-catalog'    => ['superadmin', 'owner', 'admin'],
        'other-cost-catalog' => ['superadmin', 'owner', 'admin'],
        'quotation'       => ['superadmin', 'owner', 'admin', 'staff'],
        'invoice'         => ['superadmin', 'owner', 'admin', 'staff'],
        'user'            => ['superadmin', 'owner', 'admin'],
        'users'           => ['superadmin', 'owner', 'admin'],
        'rbac'            => ['superadmin', 'owner', 'admin'],
        'store-setting'   => ['superadmin', 'owner', 'admin'],
    ];

    /**
     * Struktur Menu Navigasi Sidebar.
     *
     * @var list<array<string, mixed>>
     */
    public array $menus = [
        [
            'key'         => 'dashboard',
            'title'       => 'Dashboard',
            'icon'        => 'bi bi-speedometer2',
            'url'         => 'dashboard',
            'pattern'     => 'dashboard',
            'description' => 'Ringkasan sistem, penawaran, invoice, pengguna, dan status langganan.',
            'roles'       => ['superadmin', 'owner', 'admin', 'staff'],
        ],
        [
            'key'         => 'client',
            'title'       => 'Client',
            'icon'        => 'bi bi-building',
            'url'         => 'client',
            'pattern'     => ['client*'],
            'description' => 'Data klien dan ringkasan project, penawaran, serta tagihan per klien.',
            'roles'       => ['superadmin', 'owner', 'admin', 'staff'],
        ],
        [
            'key'         => 'project',
            'title'       => 'Project',
            'icon'        => 'bi bi-kanban',
            'url'         => 'project',
            'pattern'     => ['project*'],
            'description' => 'Pengelompokan penawaran harga & invoice termin per project klien.',
            'roles'       => ['superadmin', 'owner', 'admin', 'staff'],
        ],
        [
            'key'         => 'quotation',
            'title'       => 'Penawaran',
            'icon'        => 'bi bi-file-earmark-richtext',
            'url'         => 'quotation',
            'pattern'     => ['quotation*'],
            'description' => 'Generator penawaran harga web dinamis, revisi, TTD online, & cetak PDF.',
            'roles'       => ['superadmin', 'owner', 'admin', 'staff'],
        ],
        [
            'key'         => 'invoice',
            'title'       => 'Invoice',
            'icon'        => 'bi bi-receipt-cutoff',
            'url'         => 'invoice',
            'pattern'     => ['invoice*'],
            'description' => 'Penerbitan invoice penuh/termin, pencatatan pembayaran, TTD online, & cetak PDF.',
            'roles'       => ['superadmin', 'owner', 'admin', 'staff'],
        ],
        [
            'key'         => 'feature_catalog',
            'title'       => 'Katalog Fitur',
            'icon'        => 'bi bi-layers',
            'url'         => 'feature-catalog',
            'pattern'     => ['feature-catalog*'],
            'description' => 'Template master fitur/modul web reusable untuk penawaran & invoice.',
            'roles'       => ['superadmin', 'owner', 'admin'],
        ],
        [
            'key'         => 'other_cost_catalog',
            'title'       => 'Katalog Biaya Lain',
            'icon'        => 'bi bi-plus-square-dotted',
            'url'         => 'other-cost-catalog',
            'pattern'     => ['other-cost-catalog*'],
            'description' => 'Template master biaya lainnya reusable (default nominal & opsi PPN).',
            'roles'       => ['superadmin', 'owner', 'admin'],
        ],
        [
            'key'      => 'user_group',
            'title'    => 'User',
            'icon'     => 'bi bi-people-fill',
            'url'      => '#',
            'pattern'  => ['user*', 'users*', 'rbac*'],
            'roles'    => ['superadmin', 'owner', 'admin'],
            'submenus' => [
                [
                    'key'         => 'user',
                    'title'       => 'Data Pengguna',
                    'icon'        => 'bi bi-person-lines-fill',
                    'url'         => 'user',
                    'pattern'     => ['user', 'user/*', 'users*'],
                    'description' => 'Kelola akun pengguna, multi-role, dan status akun.',
                    'roles'       => ['superadmin', 'owner', 'admin'],
                ],
                [
                    'key'         => 'rbac',
                    'title'       => 'Hak Akses (RBAC)',
                    'icon'        => 'bi bi-shield-check',
                    'url'         => 'rbac',
                    'pattern'     => ['rbac*'],
                    'description' => 'Pengaturan role dinamis dan izin modul per-role.',
                    'roles'       => ['superadmin', 'owner', 'admin'],
                ],
            ],
        ],
        [
            'key'         => 'store_setting',
            'title'       => 'Setting Toko',
            'icon'        => 'bi bi-shop-window',
            'url'         => 'store-setting',
            'pattern'     => ['store-setting*'],
            'description' => 'Pengaturan profil toko, logo, rekening bank, template T&C, dan subscribe.',
            'roles'       => ['superadmin', 'owner', 'admin'],
        ],
    ];

    /**
     * Katalog Aksi / Tombol Spesifik per Modul untuk Pengaturan RBAC Granular.
     *
     * @var array<string, array<string, string>>
     */
    public array $moduleActions = [
        'dashboard' => [
            'view' => 'Lihat',
        ],
        'client' => [
            'view'   => 'Lihat',
            'create' => 'Tambah',
            'edit'   => 'Edit',
            'toggle' => 'Aktif / Nonaktif',
            'delete' => 'Hapus',
        ],
        'project' => [
            'view'   => 'Lihat',
            'create' => 'Tambah',
            'edit'   => 'Edit',
            'delete' => 'Hapus',
        ],
        'feature_catalog' => [
            'view'   => 'Lihat',
            'create' => 'Tambah',
            'edit'   => 'Edit',
            'toggle' => 'Aktif / Nonaktif',
            'delete' => 'Hapus',
        ],
        'other_cost_catalog' => [
            'view'   => 'Lihat',
            'create' => 'Tambah',
            'edit'   => 'Edit',
            'toggle' => 'Aktif / Nonaktif',
            'delete' => 'Hapus',
        ],
        'quotation' => [
            'view'    => 'Lihat',
            'create'  => 'Tambah',
            'edit'    => 'Edit / Ubah Status',
            'revise'  => 'Revisi / Copy',
            'convert' => 'Convert ke Invoice',
            'sign'    => 'TTD Internal / Kelola Link',
            'print'   => 'Cetak PDF',
            'delete'  => 'Hapus',
        ],
        'invoice' => [
            'view'    => 'Lihat',
            'create'  => 'Tambah',
            'edit'    => 'Edit / Ubah Status',
            'payment' => 'Catat Pembayaran',
            'sign'    => 'TTD Internal / Kelola Link',
            'print'   => 'Cetak PDF',
            'delete'  => 'Hapus',
        ],
        'user' => [
            'view'   => 'Lihat',
            'create' => 'Tambah',
            'edit'   => 'Edit',
            'toggle' => 'Aktif / Nonaktif',
            'delete' => 'Hapus',
        ],
        'rbac' => [
            'view'         => 'Lihat',
            'manage_roles' => 'Kelola Role',
            'save'         => 'Simpan',
            'reset'        => 'Reset',
        ],
        'store_setting' => [
            'view' => 'Lihat',
            'edit' => 'Ubah Profil / Rekening / T&C',
        ],
    ];

    /**
     * Peta default aksi per role jika RBAC database belum dikustomisasi.
     *
     * @return list<string>
     */
    public function getDefaultActionsForRoleModule(string $roleSlug, string $moduleKey): array
    {
        $roleSlug   = strtolower(trim($roleSlug));
        $allActions = array_keys($this->moduleActions[$moduleKey] ?? ['view' => 'Lihat Halaman']);

        if ($roleSlug === 'superadmin' || $roleSlug === 'owner') {
            return $allActions;
        }

        $defaultRoles = $this->findDefaultRolesForKey($moduleKey);
        if (! in_array($roleSlug, $defaultRoles, true)) {
            return [];
        }

        if ($roleSlug === 'admin') {
            return $allActions;
        }

        return ['view'];
    }

    /**
     * @return list<string>
     */
    public function findDefaultRolesForKey(string $moduleKey): array
    {
        foreach ($this->menus as $m) {
            if (($m['key'] ?? '') === $moduleKey) {
                return array_map('strtolower', (array) ($m['roles'] ?? []));
            }
            foreach ($m['submenus'] ?? [] as $sub) {
                if (($sub['key'] ?? '') === $moduleKey) {
                    return array_map('strtolower', (array) ($sub['roles'] ?? ($m['roles'] ?? [])));
                }
            }
        }
        return [];
    }
}
