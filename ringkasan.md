# Ringkasan Struktur Project — MDV Invoice

Aplikasi web **CodeIgniter 4** dengan database **`mdv_invoice`** (MySQL/MySQLi). Berisi fondasi autentikasi, RBAC granular dinamis, manajemen pengguna, dashboard, profil pribadi, dan pengaturan toko.

## 1. Struktur Folder & File Utama

```text
mdv_invoice/
├── .env                          # Environment aktif (DB: mdv_invoice, SMTP, baseURL)
├── .env.example                  # Template environment
├── AGENTS.md                     # Panduan cepat untuk AI coding agent
├── ringkasan.md                  # File ini (peta struktur & route)
├── docs/                         # Dokumentasi spesifik per fitur/controller
│   ├── auth.md                   # Auth (Login, Logout, Remember Me, Lockout, Reset Password)
│   ├── dashboard.md              # Dashboard
│   ├── client-project.md         # Client & Project (hirarki dokumen)
│   ├── feature-catalog.md        # Master Katalog Fitur reusable
│   ├── other-cost-catalog.md     # Master Katalog Biaya Lainnya reusable
│   ├── quotation.md              # Penawaran Harga, Revisi, Copy & Convert ke Invoice
│   ├── invoice.md                # Invoice, Termin, Pembayaran & Cetak PDF A4
│   ├── signature.md              # Tanda Tangan Online Publik (Owner & Client)
│   ├── user.md                   # Manajemen Pengguna
│   ├── rbac.md                   # RBAC & Role Dinamis + Switch Role
│   ├── profile.md                # Profil Pribadi & Ubah Password
│   ├── store-setting.md          # Setting Toko, Logo, Rekening Bank, T&C & Subscribe
│   └── database.md               # Skema tabel, migrasi, seeder & akun default
├── public/
│   ├── index.php                 # Entry point web
│   └── uploads/store/            # Folder upload logo toko (dibuat otomatis saat upload)
└── app/
    ├── Common.php                # Helper global: format_rupiah(), format_ribuan(), unformat_ribuan()
    ├── Config/
    │   ├── AccessControl.php     # Konfigurasi role default, menu sidebar, routePermissions, moduleActions
    │   ├── App.php               # Base URL & konfigurasi aplikasi
    │   ├── Autoload.php          # Auto-load helper `access`
    │   ├── Database.php          # Konfigurasi DB (+ auto mysql -> 127.0.0.1 di Windows/non-Docker)
    │   ├── Email.php             # Default konfigurasi SMTP
    │   ├── Events.php            # Set timezone Asia/Jakarta & debug toolbar
    │   ├── Filters.php           # Alias filter `auth` => AuthFilter & CSRF global
    │   └── Routes.php            # Seluruh definisi route aplikasi
    ├── Controllers/
    │   ├── BaseController.php    # Parent controller (preload helpers: access, audit, store; DB tz +07:00)
    │   ├── Auth.php              # Login, authenticate, logout, forgot/reset password
    │   ├── Dashboard.php         # Dashboard utama
    │   ├── User.php              # CRUD user, multi-role, filter, toggle status, delete
    │   ├── Rbac.php              # Kelola role dinamis & izin menu/aksi per role
    │   ├── RoleSelection.php     # Switch role aktif untuk user multi-role
    │   ├── Profile.php           # Update profil pribadi & password sendiri
    │   └── StoreSetting.php      # Update profil toko, logo, dan subscribe
    ├── Filters/
    │   └── AuthFilter.php        # Proteksi session, auto-login remember_token, enforcement RBAC route/POST
    ├── Helpers/
    │   ├── access_helper.php     # Role aktif, is_superadmin, has_role, can_do, can_access_route, sidebar menu
    │   ├── audit_helper.php      # Cache user audit & formatter waktu WIB
    │   └── store_helper.php      # get_store_settings, get_subscription_status, favicon & title ticker
    ├── Models/
    │   ├── UserModel.php                 # Tabel `users`
    │   ├── RoleModel.php                 # Tabel `roles` (cache statis)
    │   ├── UserRoleModel.php             # Tabel `user_roles` (multi-role pivot, cache statis)
    │   ├── RolePermissionModel.php       # Tabel `app_role_permissions` (actions_json, cache statis)
    │   ├── StoreSettingModel.php         # Tabel `store_settings` (cache statis)
    │   └── StoreSubscriptionItemModel.php# Tabel `store_subscription_items`
    ├── Services/
    │   └── AuthService.php       # Logika auth murni: verifikasi password, remember token, reset token
    ├── Traits/
    │   └── AuditableTrait.php    # Trait opsional otomatis isi `created_by` & `updated_by`
    ├── Database/
    │   ├── Migrations/           # 12 migrasi untuk users, password_resets, rbac, store_settings
    │   └── Seeds/
    │       ├── SuperadminSeeder.php
    │       └── UserSeeder.php
    └── Views/
        ├── layouts/admin.php     # Layout utama AdminLTE v4 (navbar, role switcher, sidebar, SweetAlert2, Select2, Flatpickr)
        ├── partials/
        │   ├── _filter_accordion.php   # Komponen accordion filter reusable + persistensi localStorage
        │   └── _password_strength.php  # Komponen indikator kekuatan password & toggle mata
        ├── auth/
        │   ├── login.php
        │   ├── forgot_password.php
        │   └── reset_password.php
        ├── emails/
        │   └── reset_password.php      # Template HTML email reset password
        ├── dashboard.php
        ├── user/index.php
        ├── rbac/index.php
        ├── profile/index.php
        ├── store_setting/index.php
        └── errors/                     # Halaman error standar CI4
```

## 2. Daftar Route Aktif

| Method | URI | Handler | Filter |
|---|---|---|---|
| GET | `/` | Redirect → `/login` | - |
| GET | `/login` | `Auth::login` | `csrf` |
| POST | `/login` | `Auth::authenticate` | `csrf` |
| POST | `/logout` | `Auth::logout` | `csrf` |
| GET | `/forgot-password` | `Auth::forgotPassword` | `csrf` |
| POST | `/forgot-password` | `Auth::sendResetLink` | `csrf` |
| GET | `/reset-password` | `Auth::resetPassword` | `csrf` |
| GET | `/reset-password/(:any)` | `Auth::resetPassword/$1` | `csrf` |
| POST | `/reset-password` | `Auth::updatePassword` | `csrf` |
| GET | `/dashboard` | `Dashboard::index` | `csrf`, `auth` |
| POST | `/switch-role` | `RoleSelection::set` | `csrf`, `auth` |
| GET | `/user`, `/users` | `User::index` | `csrf`, `auth` |
| POST | `/user/store` | `User::store` | `csrf`, `auth` |
| POST | `/user/update/(:num)` | `User::update/$1` | `csrf`, `auth` |
| POST | `/user/toggle-status/(:num)` | `User::toggleStatus/$1` | `csrf`, `auth` |
| POST | `/user/delete/(:num)` | `User::delete/$1` | `csrf`, `auth` |
| GET | `/rbac` | `Rbac::index` | `csrf`, `auth` |
| POST | `/rbac/save` | `Rbac::save` | `csrf`, `auth` |
| POST | `/rbac/reset` | `Rbac::reset` | `csrf`, `auth` |
| POST | `/rbac/role-store` | `Rbac::storeRole` | `csrf`, `auth` |
| POST | `/rbac/role-update/(:num)` | `Rbac::updateRole/$1` | `csrf`, `auth` |
| POST | `/rbac/role-delete/(:num)` | `Rbac::deleteRole/$1` | `csrf`, `auth` |
| GET | `/store-setting` | `StoreSetting::index` | `csrf`, `auth` |
| POST | `/store-setting/update` | `StoreSetting::update` | `csrf`, `auth` |
| POST | `/store-setting/update-subscription` | `StoreSetting::updateSubscription` | `csrf`, `auth` |
| GET | `/profile` | `Profile::index` | `csrf`, `auth` |
| POST | `/profile/update` | `Profile::update` | `csrf`, `auth` |
| POST | `/profile/update-password` | `Profile::updatePassword` | `csrf`, `auth` |

## 3. Tabel Database `mdv_invoice`
- `users`, `password_resets`, `roles`, `user_roles`, `app_role_permissions`, `store_settings`, `store_subscription_items`, `migrations` (core)
- `store_bank_accounts` — multi rekening pembayaran toko
- `clients` — data klien
- `projects` — project per klien (wadah penawaran & invoice)
- `feature_catalogs` — master template fitur reusable
- `other_cost_catalogs` — master template biaya lainnya reusable (nominal & opsi PPN default)
- `quotations`, `quotation_items`, `quotation_other_costs` — penawaran harga, revisi, item per grup, & biaya lainnya terpisah
- `invoices`, `invoice_items`, `invoice_other_costs`, `invoice_payments` — invoice penuh/termin, item, biaya lainnya terpisah, dan riwayat pembayaran

Detail kolom & seeder: [docs/database.md](docs/database.md).

## 4. Fitur Layout Global (`app/Views/layouts/admin.php`)
- **Sidebar & Navbar:** Menu sidebar dinamis dari `get_allowed_sidebar_menus()`. Section `Sistem` menampilkan Setting Toko (jika `can_do('store_setting', 'view')`), Ubah Profile, dan Logout.
- **Switcher Role:** Muncul otomatis di navbar & dropdown akun jika user memiliki > 1 role.
- **Banner Pengingat Subscribe:** Muncul untuk `superadmin` / `owner` saat status subscribe `expiring_soon` (≤ 30 hari) atau `expired`.
- **Utility JS Global:** `window.formatRibuan()`, `window.formatRupiah()`, `window.unformatRibuan()`, `window.confirmLogoutForm(formId)`, `window.initGlobalSelect2(context)`.
- **Key `localStorage`:** `mdv_invoice_sidebar_collapse`, `mdv_invoice_filter_<id>`, `mdv_invoice_filter_open_<id>`.
- **Partials Reusable:**
  - `partials/_filter_accordion.php`: accordion filter otomatis dengan Flatpickr date range & persistensi URL/localStorage.
  - `partials/_password_strength.php`: indikator kekuatan password & tombol show/hide password (`.btn-toggle-pwd`).
