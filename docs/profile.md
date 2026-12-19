# Fitur: Profile Pribadi

## File Terkait
- **Controller:** `app/Controllers/Profile.php`
- **Model:** `app/Models/UserModel.php`, `app/Models/RoleModel.php`
- **View:** `app/Views/profile/index.php`
- **Partial:** `app/Views/partials/_password_strength.php`

## Routes
| Method | URI | Action |
|---|---|---|
| GET | `/profile` | `Profile::index` (query opsional `?tab=profile` atau `?tab=password`) |
| POST | `/profile/update` | `Profile::update` — update `name`, `email`, `phone` & sync session `name`, `email` |
| POST | `/profile/update-password` | `Profile::updatePassword` — verifikasi `current_password`, update hash `PASSWORD_BCRYPT` |

## Aturan Akses
- Tidak ada pembatasan module key khusus di `AccessControl` — semua user yang sudah login (`filter: auth`) otomatis boleh mengakses dan mengubah profilnya sendiri.
- `email` divalidasi unik kecuali milik `user_id` sendiri (`is_unique[users.email,id,{userId}]`).
- `updatePassword()` wajib mencocokkan `current_password` dengan `password_verify()`, lalu minimal 6 karakter dan cocok dengan `confirm_password`.
