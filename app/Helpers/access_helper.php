<?php

use App\Models\RolePermissionModel;
use App\Models\UserRoleModel;
use Config\AccessControl;

if (! function_exists('user_all_roles')) {
    /**
     * Mengambil seluruh slug role yang benar-benar dimiliki pengguna di DB / session (multi-role).
     * Mengutamakan data `user_roles` di DB agar perubahan role langsung efektif, namun kompatibel dengan override session.
     *
     * @return list<string>
     */
    function user_all_roles(): array
    {
        $session      = session();
        $userId       = (int) ($session->get('user_id') ?? 0);
        $sessionRole  = strtolower(trim((string) ($session->get('role') ?? '')));
        $sessionRoles = $session->get('roles');

        $cleanList = static function (array $items): array {
            $out = [];
            foreach ($items as $it) {
                $s = strtolower(trim((string) $it));
                if ($s !== '' && ! in_array($s, $out, true)) {
                    $out[] = $s;
                }
            }
            return $out;
        };

        if ($userId > 0) {
            $urModel = new UserRoleModel();
            $dbRoles = $urModel->getRolesByUser($userId, null);

            if (! empty($dbRoles)) {
                if ($sessionRole !== '' && ! in_array($sessionRole, $dbRoles, true) && ! is_array($sessionRoles)) {
                    return [$sessionRole];
                }
                return $cleanList($dbRoles);
            }
        }

        if (is_array($sessionRoles) && ! empty($sessionRoles)) {
            return $cleanList($sessionRoles);
        }

        if ($sessionRole !== '') {
            return [$sessionRole];
        }

        return ['staff'];
    }
}

if (! function_exists('active_role_mode')) {
    /**
     * Mengambil 1 slug role yang sedang aktif berlaku (selalu 1 role terpilih, bukan gabungan).
     */
    function active_role_mode(): string
    {
        $all  = user_all_roles();
        $mode = strtolower(trim((string) (session()->get('active_role_mode') ?? '')));

        if ($mode !== '' && $mode !== 'all' && in_array($mode, $all, true)) {
            return $mode;
        }

        $sessRole = strtolower(trim((string) (session()->get('role') ?? '')));
        if ($sessRole !== '' && in_array($sessRole, $all, true)) {
            return $sessRole;
        }

        return $all[0] ?? 'staff';
    }
}

if (! function_exists('user_can_switch_roles')) {
    /**
     * Apakah user memiliki lebih dari 1 role sehingga dapat berpindah POV role di navbar.
     */
    function user_can_switch_roles(): bool
    {
        return count(user_all_roles()) > 1;
    }
}

if (! function_exists('current_user_roles')) {
    /**
     * Mengambil role aktif pengguna (selalu 1 role terpilih, bukan gabungan).
     *
     * @return list<string>
     */
    function current_user_roles(): array
    {
        return [active_role_mode()];
    }
}

if (! function_exists('current_user_role')) {
    /**
     * Mengambil role utama pengguna yang sedang login saat ini.
     */
    function current_user_role(): string
    {
        $roles = current_user_roles();
        return $roles[0] ?? 'staff';
    }
}

if (! function_exists('is_superadmin')) {
    /**
     * Memeriksa apakah pengguna (atau role yang diberikan) berstatus superadmin.
     *
     * @param string|array<int, string>|null $role
     */
    function is_superadmin(string|array|null $role = null): bool
    {
        $config    = config(AccessControl::class);
        $superRole = strtolower((string) ($config->superRole ?? 'superadmin'));

        if ($role === null) {
            return in_array($superRole, current_user_roles(), true);
        }

        if (is_array($role)) {
            $normalized = array_map(static fn ($r): string => strtolower(trim((string) $r)), $role);
            return in_array($superRole, $normalized, true);
        }

        return strtolower(trim($role)) === $superRole;
    }
}

if (! function_exists('has_role')) {
    /**
     * Memeriksa apakah pengguna memiliki salah satu role yang ditentukan.
     *
     * @param string|list<string>       $roles
     * @param string|list<string>|null  $userRole
     */
    function has_role(string|array $roles, string|array|null $userRole = null): bool
    {
        $currentRoles = $userRole === null
            ? current_user_roles()
            : array_map(static fn ($r): string => strtolower(trim((string) $r)), (array) $userRole);

        if (is_superadmin($currentRoles)) {
            return true;
        }

        $targets = array_map(static fn ($r): string => strtolower(trim((string) $r)), (array) $roles);
        return ! empty(array_intersect($currentRoles, $targets));
    }
}

if (! function_exists('can_do')) {
    /**
     * Mengecek apakah user dengan role aktif saat ini diizinkan melakukan aksi tertentu pada sebuah modul.
     *
     * @param list<string>|null $rolesOverride
     */
    function can_do(string $moduleKey, string $action = 'view', ?array $rolesOverride = null): bool
    {
        $roles = $rolesOverride ?? current_user_roles();
        if (empty($roles)) {
            return false;
        }

        $moduleKey = trim($moduleKey);
        $action    = strtolower(trim($action));

        if (is_superadmin($roles)) {
            return true;
        }

        if ($moduleKey === '') {
            return true;
        }

        $config    = config(AccessControl::class);
        $permModel = new RolePermissionModel();
        $hasCustom = $permModel->hasCustomPermissions();
        $actionMap = $hasCustom ? $permModel->getActionPermissionsMap() : [];

        foreach ($roles as $r) {
            $r = strtolower(trim((string) $r));
            if ($r === '') {
                continue;
            }

            if ($hasCustom && array_key_exists($r, $actionMap)) {
                $roleModules = $actionMap[$r];
                if (isset($roleModules[$moduleKey]) && in_array($action, $roleModules[$moduleKey], true)) {
                    return true;
                }
                continue;
            }

            $defaultActions = $config->getDefaultActionsForRoleModule($r, $moduleKey);
            if (in_array($action, $defaultActions, true)) {
                return true;
            }
        }

        return false;
    }
}

if (! function_exists('resolve_route_module_action')) {
    /**
     * Memetakan URI route ke pasangan [moduleKey, actionKey] untuk penegakan backend RBAC.
     *
     * @return array{0: string, 1: string}|null
     */
    function resolve_route_module_action(string $uri, string $method = 'GET', array $postData = []): ?array
    {
        $uri      = strtolower(trim($uri, '/'));
        $method   = strtoupper(trim($method));
        $segments = $uri === '' ? [''] : explode('/', $uri);
        $seg0     = $segments[0] ?? '';
        $seg1     = $segments[1] ?? '';

        if ($seg0 === '' || str_starts_with($seg0, 'dashboard')) {
            return ['dashboard', 'view'];
        }

        $prefixToKey = [
            'client'          => 'client',
            'project'         => 'project',
            'feature-catalog'    => 'feature_catalog',
            'other-cost-catalog' => 'other_cost_catalog',
            'quotation'       => 'quotation',
            'invoice'         => 'invoice',
            'user'            => 'user',
            'users'           => 'user',
            'rbac'            => 'rbac',
            'store-setting'   => 'store_setting',
        ];

        if (! isset($prefixToKey[$seg0])) {
            return null;
        }

        $moduleKey = $prefixToKey[$seg0];

        if ($method === 'GET' && ($seg1 === '' || $seg1 === 'index')) {
            return [$moduleKey, 'view'];
        }

        if ($moduleKey === 'quotation') {
            return match ($seg1) {
                'create', 'store'                   => ['quotation', 'create'],
                'edit', 'update', 'update-status'   => ['quotation', 'edit'],
                'revise', 'duplicate'               => ['quotation', 'revise'],
                'convert-invoice'                   => ['quotation', 'convert'],
                'sign-internal', 'reset-sign', 'regenerate-token' => ['quotation', 'sign'],
                'print'                             => ['quotation', 'print'],
                'delete'                            => ['quotation', 'delete'],
                default                             => ['quotation', 'view'],
            };
        }

        if ($moduleKey === 'invoice') {
            return match ($seg1) {
                'create', 'store', 'duplicate'      => ['invoice', 'create'],
                'edit', 'update', 'update-status'   => ['invoice', 'edit'],
                'payment'                           => ['invoice', 'payment'],
                'sign-internal', 'reset-sign', 'regenerate-token' => ['invoice', 'sign'],
                'print'                             => ['invoice', 'print'],
                'delete'                            => ['invoice', 'delete'],
                default                             => ['invoice', 'view'],
            };
        }

        if ($moduleKey === 'project') {
            return match ($seg1) {
                'store'                  => ['project', 'create'],
                'update', 'update-status'=> ['project', 'edit'],
                'delete'                 => ['project', 'delete'],
                default                  => ['project', 'view'],
            };
        }

        if ($moduleKey === 'rbac') {
            return match ($seg1) {
                'role-store', 'role-update', 'role-delete' => ['rbac', 'manage_roles'],
                'save'                                     => ['rbac', 'save'],
                'reset'                                    => ['rbac', 'reset'],
                default                                    => ['rbac', 'view'],
            };
        }

        if ($moduleKey === 'store_setting') {
            return match ($seg1) {
                'update', 'update-tc', 'bank' => ['store_setting', 'edit'],
                default                       => ['store_setting', 'view'],
            };
        }

        return match ($seg1) {
            'store'         => [$moduleKey, 'create'],
            'update'        => [$moduleKey, 'edit'],
            'toggle-status' => [$moduleKey, 'toggle'],
            'delete'        => [$moduleKey, 'delete'],
            default         => [$moduleKey, 'view'],
        };
    }
}

if (! function_exists('can_access_route')) {
    /**
     * Memeriksa apakah user saat ini diizinkan mengakses URI & aksi route tertentu.
     *
     * @param string|list<string>|null $userRole
     */
    function can_access_route(string $uri, string|array|null $userRole = null, string $method = 'GET', array $postData = []): bool
    {
        $roles = $userRole === null
            ? current_user_roles()
            : array_map(static fn ($r): string => strtolower(trim((string) $r)), (array) $userRole);

        if (is_superadmin($roles)) {
            return true;
        }

        $uri = trim($uri, '/');
        if ($uri === 'dashboard' || str_starts_with($uri, 'dashboard') || $uri === '') {
            return true;
        }

        $resolved = resolve_route_module_action($uri, $method, $postData);
        if ($resolved !== null) {
            [$modKey, $actKey] = $resolved;
            return can_do($modKey, $actKey, $roles);
        }

        $config       = config(AccessControl::class);
        $segments     = explode('/', $uri);
        $firstSegment = $segments[0] ?? '';

        if (isset($config->routePermissions[$firstSegment])) {
            $allowedRoles = array_map('strtolower', (array) $config->routePermissions[$firstSegment]);
            return ! empty(array_intersect($roles, $allowedRoles));
        }

        return true;
    }
}

if (! function_exists('is_pattern_active')) {
    /**
     * Memeriksa apakah URI saat ini cocok dengan pola URL aktif.
     *
     * @param string|array $patterns
     */
    function is_pattern_active($patterns): bool
    {
        $currentUri = trim(uri_string(), '/');
        $patterns   = (array) $patterns;

        foreach ($patterns as $pattern) {
            $pattern = trim($pattern, '/');

            if ($pattern === $currentUri) {
                return true;
            }

            if (str_ends_with($pattern, '*')) {
                $prefix = rtrim($pattern, '*');
                $prefix = rtrim($prefix, '/');

                if ($prefix === '' || $currentUri === $prefix || str_starts_with($currentUri, $prefix . '/')) {
                    return true;
                }
            }
        }

        return false;
    }
}

if (! function_exists('get_allowed_sidebar_menus')) {
    /**
     * Mengambil daftar menu navigasi yang telah difilter sesuai role aktif pengguna.
     *
     * @param string|list<string>|null $userRole
     * @return list<array<string, mixed>>
     */
    function get_allowed_sidebar_menus(string|array|null $userRole = null): array
    {
        $roles = $userRole === null
            ? current_user_roles()
            : array_map(static fn ($r): string => strtolower(trim((string) $r)), (array) $userRole);

        $config = config(AccessControl::class);
        $menus  = $config->menus ?? [];

        if (is_superadmin($roles)) {
            return $menus;
        }

        $allowedMenus = [];
        foreach ($menus as $menu) {
            $menuKey = (string) ($menu['key'] ?? '');

            if (! empty($menu['submenus']) && is_array($menu['submenus'])) {
                $filteredSubs = [];
                foreach ($menu['submenus'] as $sub) {
                    $subKey = (string) ($sub['key'] ?? '');
                    if ($subKey !== '' && can_do($subKey, 'view', $roles)) {
                        $filteredSubs[] = $sub;
                    }
                }

                if (! empty($filteredSubs)) {
                    $menu['submenus'] = $filteredSubs;
                    $allowedMenus[]   = $menu;
                }
                continue;
            }

            if ($menuKey !== '' && can_do($menuKey, 'view', $roles)) {
                $allowedMenus[] = $menu;
            }
        }

        return $allowedMenus;
    }
}

if (! function_exists('get_users_by_role_slug')) {
    /**
     * Mengambil daftar user yang memiliki role tertentu (mendukung multi-role di `user_roles` maupun fallback `users.role`).
     *
     * @return list<array<string, mixed>>
     */
    function get_users_by_role_slug(string $roleSlug, bool $activeOnly = true, ?int $onlyUserId = null): array
    {
        $slug = strtolower(trim($roleSlug));
        if ($slug === '') {
            return [];
        }

        $urModel = new UserRoleModel();
        $roleIds = $urModel->getUserIdsByRole($slug);

        $userModel = new \App\Models\UserModel();
        if ($onlyUserId !== null && $onlyUserId > 0) {
            $userModel->where('id', $onlyUserId);
        }
        if ($activeOnly) {
            $userModel->where('status', 'active');
        }

        $userModel->groupStart()->where('role', $slug);
        if (! empty($roleIds)) {
            $userModel->orWhereIn('id', $roleIds);
        }
        $userModel->groupEnd();

        return $userModel->orderBy('name', 'ASC')->findAll();
    }
}
