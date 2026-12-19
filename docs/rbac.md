# Fitur: RBAC (Role Dinamis & Hak Akses Granular)

## File Terkait
- **Controller:** `app/Controllers/Rbac.php`, `app/Controllers/RoleSelection.php`
- **Config:** `app/Config/AccessControl.php`
- **Helper:** `app/Helpers/access_helper.php` (auto-loaded di `Config/Autoload.php` & `BaseController`)
- **Model:** `app/Models/RoleModel.php`, `app/Models/RolePermissionModel.php`, `app/Models/UserRoleModel.php`
- **View:** `app/Views/rbac/index.php`

## Routes & RBAC Mapping
| Method | URI | Handler | RBAC Action |
|---|---|---|---|
| GET | `/rbac` | `Rbac::index` | `rbac.view` |
| POST | `/rbac/save` | `Rbac::save` | `rbac.save` |
| POST | `/rbac/reset` | `Rbac::reset` | `rbac.reset` |
| POST | `/rbac/role-store` | `Rbac::storeRole` | `rbac.manage_roles` |
| POST | `/rbac/role-update/(:num)` | `Rbac::updateRole/$1` | `rbac.manage_roles` |
| POST | `/rbac/role-delete/(:num)` | `Rbac::deleteRole/$1` | `rbac.manage_roles` |
| POST | `/switch-role` | `RoleSelection::set` | auth only (semua user multi-role) |

## Konsep Inti
- **Single Active Role Mode:** Walaupun user punya >1 role di `user_roles`, yang berlaku saat ini hanya 1 (`active_role_mode` di session). User bisa berpindah lewat dropdown role di navbar (`POST /switch-role`).
- **Role Bawaan Sistem (`is_system = 1`):** `superadmin`, `owner`, `admin`, `staff`. Role sistem tidak bisa dihapus; role `superadmin` tidak bisa dimodifikasi izinnya dan otomatis bypass semua pengecekan.
- **Fallback Default:** Jika belum ada baris untuk suatu role di `app_role_permissions`, izin otomatis diambil dari `Config\AccessControl::getDefaultActionsForRoleModule()`.
- **Marker Row `__configured__`:** Saat menyimpan izin untuk 1 role (`saveRolePermissions()`), model menulis baris penanda `menu_key = '__configured__'` agar role yang sengaja dikosongkan tetap terdeteksi sudah dikustomisasi (tidak fallback ke default).
- **Auto-Enable `view`:** Jika sebuah aksi selain `view` dicentang saat simpan, `view` otomatis ikut aktif supaya halaman tetap bisa dibuka.
- **Cache Statis:** `RoleModel`, `RolePermissionModel`, dan `UserRoleModel` memakai static property cache per-request; selalu panggil `::clearCache()` setelah mutasi data.

## Daftar Module Key & Action Key Saat Ini
- `dashboard`: `view`
- `user`: `view`, `create`, `edit`, `toggle`, `delete`
- `rbac`: `view`, `manage_roles`, `save`, `reset`
- `store_setting`: `view`, `edit`

## Cara Menambah Modul Baru ke RBAC
1. Tambahkan entry menu di `AccessControl::$menus`.
2. Tambahkan prefix URL di `AccessControl::$routePermissions`.
3. Tambahkan daftar aksi tombol di `AccessControl::$moduleActions`.
4. Tambahkan mapping URI → `[module_key, action_key]` di `resolve_route_module_action()` pada `app/Helpers/access_helper.php`.
5. Lindungi tombol di view dengan `can_do('module_key', 'action_key')`.

## Hapus Role Kustom (`Rbac::deleteRole`)
- Dijalankan dalam DB transaction: hapus `app_role_permissions`, hapus relasi `user_roles`.
- Jika ada user yang kehilangan seluruh rolenya, otomatis di-fallback ke role `staff`.
