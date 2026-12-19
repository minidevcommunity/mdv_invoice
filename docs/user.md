# Fitur: Manajemen Pengguna (User)

## File Terkait
- **Controller:** `app/Controllers/User.php`
- **Model:** `app/Models/UserModel.php`, `app/Models/RoleModel.php`, `app/Models/UserRoleModel.php`
- **View:** `app/Views/user/index.php`
- **Partials:** `app/Views/partials/_filter_accordion.php`, `app/Views/partials/_password_strength.php`

## Routes & RBAC Mapping
| Method | URI | Handler | RBAC Action |
|---|---|---|---|
| GET | `/user`, `/users` | `User::index` | `user.view` |
| POST | `/user/store` | `User::store` | `user.create` |
| POST | `/user/update/(:num)` | `User::update/$1` | `user.edit` |
| POST | `/user/toggle-status/(:num)` | `User::toggleStatus/$1` | `user.toggle` |
| POST | `/user/delete/(:num)` | `User::delete/$1` | `user.delete` |

## Fitur & Alur Penting
- **Filter GET:** `q` (nama/username/email/phone), `role` (cocok dengan `users.role` atau `user_roles.role_slug`), `status` (`active` / `inactive`).
- **Multi-Role:** Disimpan di tabel pivot `user_roles` via `UserRoleModel::syncUserRoles()`. Role pertama yang dipilih menjadi primary role (`users.role`).
- **Validasi Role:** Minimal 1 role aktif dari `roles` wajib dipilih (`parseAndValidateUserRoles()`).
- **Password:** Create wajib min. 6 karakter; Edit bersifat opsional (kosongkan jika tidak diubah). Hash menggunakan `PASSWORD_BCRYPT`.
- **Self-Protection:**
  - User yang sedang login tidak bisa menonaktifkan (`toggleStatus`) atau menghapus (`delete`) akunnya sendiri.
  - Saat user mengedit rolenya sendiri, session `role`, `roles`, dan `active_role_mode` langsung disinkronkan.
- **Audit Trail:** Mencatat `created_by`, `updated_by`, `created_at`, `updated_at`; nama creator/updater ditampilkan di modal Detail.
- **Hapus Permanen:** `User::delete()` menghapus relasi di `user_roles` lalu menghapus baris di `users`.

## Catatan Saat Modifikasi
- Field `email_verified_at` otomatis diisi saat user dibuat dari panel admin agar langsung bisa login.
- Tombol aksi di tabel dilindungi `can_do('user', 'create'|'edit'|'toggle'|'delete')`.
