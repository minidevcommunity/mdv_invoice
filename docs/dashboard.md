# Fitur: Dashboard

## File Terkait
- **Controller:** `app/Controllers/Dashboard.php`
- **View:** `app/Views/dashboard.php`
- **Layout:** `app/Views/layouts/admin.php`
- **Model/Helper:** `App\Models\UserModel`, `App\Models\RoleModel`, `store_helper`, `access_helper`

## Route
- `GET /dashboard` → `Dashboard::index` (filter: `auth`, RBAC key: `dashboard` / `view`)

## Data yang Dikirim ke View
- `totalUsers`, `activeUsers`, `inactiveUsers` — agregat dari tabel `users`.
- `totalRoles`, `rolesList` — role aktif dari `RoleModel::getAllBySlug(true)`.
- `recentUsers` — 5 user terbaru (`orderBy('id', 'DESC')->findAll(5)`).
- `storeSettings`, `subStatus` — identitas toko dan status langganan dari `store_helper`.

## Catatan Pengembangan
- Query statistik dibungkus `try/catch` agar halaman tidak crash jika tabel belum dimigrasi.
- Kartu **Akses Cepat** memeriksa izin dengan `can_do('<module>', 'view')`.
- Saat modul Invoice nanti ditambahkan, tambahkan ringkasan metrik invoice di `Dashboard::index()` dan tampilkan di `app/Views/dashboard.php`.
