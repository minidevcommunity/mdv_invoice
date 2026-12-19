# Fitur: Autentikasi & Reset Password

## File Terkait
- **Controller:** `app/Controllers/Auth.php`
- **Service:** `app/Services/AuthService.php`
- **Filter:** `app/Filters/AuthFilter.php`
- **Views:**
  - `app/Views/auth/login.php`
  - `app/Views/auth/forgot_password.php`
  - `app/Views/auth/reset_password.php`
  - `app/Views/emails/reset_password.php`
- **Model/Tabel:** `App\Models\UserModel` (`users`), `App\Models\UserRoleModel` (`user_roles`), tabel `password_resets`

## Routes & Method
| Method | URI | Action |
|---|---|---|
| GET | `/login` | `Auth::login` — redirect ke `/dashboard` jika sudah login atau `remember_token` valid |
| POST | `/login` | `Auth::authenticate` — validasi, rate limit, set session & cookie |
| POST | `/logout` | `Auth::logout` — hapus `remember_token` di DB/cookie, destroy session |
| GET | `/forgot-password` | `Auth::forgotPassword` — tampilkan form input username/email |
| POST | `/forgot-password` | `Auth::sendResetLink` — buat token reset & kirim email SMTP |
| GET | `/reset-password` / `/reset-password/(:any)` | `Auth::resetPassword` — validasi token lalu tampilkan form password baru |
| POST | `/reset-password` | `Auth::updatePassword` — simpan password baru, hapus token & remember token |

## Alur Login (`Auth::authenticate`)
1. Cek lockout di Cache (`login_lockout_<md5(login_ip)>` dan `login_lockout_ip_<md5(ip)>`).
2. Validasi input `login` dan `password` wajib diisi.
3. Panggil `AuthService::authenticate($login, $password)` (mencocokkan username/email, `password_verify`, dan `status === 'active'`).
4. Jika gagal: counter percobaan gagal +1 (cache 5 menit). Jika mencapai **5x gagal**, kunci selama **300 detik (5 menit)** dan kirim flash `lockout_seconds` (frontend menampilkan countdown timer dan menyimpan ke `localStorage`).
5. Jika berhasil: bersihkan counter & lockout, `session()->regenerate()`, muat roles dari `UserRoleModel::getRolesByUser()`.
6. Set session: `user_id`, `username`, `email`, `name`, `role` (primary), `roles` (array), `active_role_mode` (primary), `isLoggedIn` (`true`).
7. Jika checkbox `remember` dicentang: simpan token format `userId:rawToken` ke cookie `remember_token` (30 hari, HttpOnly, Lax) dan hash SHA-256-nya di `users.remember_token`.
8. Redirect ke `/dashboard`.

## Alur Reset Password
1. `AuthService::generatePasswordReset($identity)` hanya menerima user dengan `status === 'active'`.
2. Token mentah `bin2hex(random_bytes(32))`; yang disimpan ke DB (`password_resets` & fallback kolom `users.reset_token`) adalah `hash('sha256', $rawToken)` dengan masa berlaku **1 jam** (`+3600` detik).
3. `Auth::sendResetLink()` mengirim email HTML (`views/emails/reset_password.php`) via `service('email')` dengan identitas toko dari `get_store_settings()`.
4. `AuthService::validateResetToken()` cek tabel `password_resets` terlebih dahulu, lalu fallback kolom `users.reset_token`.
5. `AuthService::resetPassword()` memperbarui hash password (`password_hash(..., PASSWORD_DEFAULT)`), menghapus `reset_token`, `reset_expires_at`, `remember_token`, dan membersihkan seluruh baris `password_resets` milik email tersebut.

## Cara Kerja `AuthFilter`
- Jika `session('isLoggedIn')` aktif:
  1. Cek argumen role opsional pada filter (misal `auth:superadmin`).
  2. Panggil `can_access_route($uri, $userRoles, $method, $postData)`. Jika ditolak: AJAX → HTTP 403 JSON; non-AJAX → redirect dengan flash `error`.
- Jika belum login tapi punya cookie `remember_token`: coba auto-login via `AuthService::validateRememberToken()`.
- Selain itu: redirect ke `/login`.

## Catatan Saat Modifikasi
- `AuthService` sengaja tidak menyentuh Session/Redirect/View agar reusable (misal untuk API nanti).
- Pengiriman email menggunakan config `.env` (`email.*`). Saat testing lokal pastikan kredensial SMTP valid di `.env`.
