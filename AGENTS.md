# AGENTS.md — Panduan AI untuk Project MDV Invoice

> Baca file ini terlebih dahulu. Jangan scan seluruh repo — langsung buka file dokumentasi fitur yang relevan di tabel bawah.

## 1. Ringkasan Project
- **Nama Aplikasi:** MDV Invoice
- **Framework:** CodeIgniter 4.7.x (PHP 8.2+, saat ini berjalan di PHP 8.3.30)
- **Database:** MySQL / MySQLi — nama database **`mdv_invoice`** (konfigurasi di `.env`; `app/Config/Database.php` otomatis ubah hostname `mysql` → `127.0.0.1` saat di luar Docker / Windows).
- **UI Stack:** AdminLTE v4 beta3, Bootstrap 5.3, Bootstrap Icons, Plus Jakarta Sans, jQuery 3.7, Select2, SweetAlert2, Flatpickr (semua di `app/Views/layouts/admin.php`).
- **Timezone:** `Asia/Jakarta` (`+07:00`, diset di `.env`, `Events.php`, dan `BaseController.php`).
- **Bahasa UI & Pesan:** Bahasa Indonesia.

## 2. Fitur Aktif Saat Ini
1. **Login & Logout** (+ Remember Me, Rate-limit lockout 5x gagal / 5 menit)
2. **Reset Password** (Forgot Password via SMTP email + token 1 jam)
3. **Dashboard** (ringkasan Penawaran Deal, Tagihan Invoice, Sudah Dibayar, Sisa Piutang, dokumen terbaru, akses cepat)
4. **Client & Project** (hirarki `Client → Project → Penawaran & Invoice`, ringkasan nilai deal & sisa tagihan per client/project)
5. **Katalog Fitur** (master template fitur/modul web reusable dengan kategori, deskripsi, satuan, & harga default)
6. **Katalog Biaya Lainnya** (master template biaya lainnya reusable dengan nominal default, opsi default PPN & persentase)
7. **Penawaran Harga (Quotation)** (item dinamis per grup, ambil dari katalog, copy dari penawaran lain, buat revisi `R1/R2`, diskon/PPN, biaya lainnya & biaya tahunan terpisah, cetak PDF A4, convert ke Invoice penuh/termin, TTD online)
8. **Invoice & Pembayaran** (manual atau dari Penawaran Deal, penuh/termin, pencatatan pembayaran cicilan, biaya lainnya terpisah, cetak PDF A4, TTD online)
9. **Tanda Tangan Online Publik** (canvas gambar TTD untuk slot **Owner** & **Client** via link token unik tanpa login, tanpa expired, tidak mengunci dokumen)
10. **User Management** (CRUD, multi-role, filter, toggle aktif/nonaktif, delete permanen, audit trail)
11. **RBAC** (Role dinamis, izin menu & tombol/aksi granular per role, switch role aktif)
12. **Profile** (ubah biodata & ubah password akun sendiri)
13. **Setting Toko** (profil toko, logo, multi rekening bank, template default T&C, subscribe khusus Superadmin)

## 3. Peta Dokumentasi Cepat (Baca Sesuai Kebutuhan)
| Tugas / Fitur yang Dikerjakan | File Panduan |
|---|---|
| Struktur file, semua route, helper & layout global | [ringkasan.md](ringkasan.md) |
| Login, Logout, Remember Me, Lockout, Reset Password, `AuthFilter` | [docs/auth.md](docs/auth.md) |
| Halaman Dashboard | [docs/dashboard.md](docs/dashboard.md) |
| Client & Project (hirarki & ringkasan keuangan) | [docs/client-project.md](docs/client-project.md) |
| Master Katalog Fitur reusable | [docs/feature-catalog.md](docs/feature-catalog.md) |
| Master Katalog Biaya Lainnya reusable | [docs/other-cost-catalog.md](docs/other-cost-catalog.md) |
| Penawaran Harga (Quotation), Revisi, Copy, Convert ke Invoice | [docs/quotation.md](docs/quotation.md) |
| Invoice, Termin, Pembayaran & Cetak PDF A4 | [docs/invoice.md](docs/invoice.md) |
| Tanda Tangan Online Publik (Owner & Client) | [docs/signature.md](docs/signature.md) |
| CRUD User & Multi-role User | [docs/user.md](docs/user.md) |
| Role dinamis, Matrix izin menu/tombol, Switch Role | [docs/rbac.md](docs/rbac.md) |
| Profile pribadi & ganti password sendiri | [docs/profile.md](docs/profile.md) |
| Setting toko, logo, rekening bank, template T&C, subscribe | [docs/store-setting.md](docs/store-setting.md) |
| Skema tabel `mdv_invoice`, migrasi, seeder, akun default | [docs/database.md](docs/database.md) |

## 4. Aturan & Konvensi Wajib
- **CSRF Global Aktif:** Semua form POST wajib menyertakan `<?= csrf_field() ?>`.
- **Proteksi Auth & RBAC:**
  - Semua route halaman internal wajib memakai `['filter' => 'auth']` di `app/Config/Routes.php` (kecuali login, forgot/reset password, dan `/sign/*` publik).
  - Setiap modul baru wajib didaftarkan di **2 tempat**:
    1. `app/Config/AccessControl.php` (`$routePermissions`, `$menus`, `$moduleActions`).
    2. `app/Helpers/access_helper.php` (`resolve_route_module_action()`).
  - Di view, gunakan `can_do('module_key', 'action_key')` untuk menyembunyikan tombol yang tidak diizinkan.
- **Multi-Role (Single Active Mode):** User bisa punya banyak role di tabel `user_roles`, tapi hanya **1 role aktif** (`active_role_mode` di session). Gunakan `current_user_roles()` / `can_do()`.
- **Superadmin:** Slug `superadmin` otomatis bypass seluruh pengecekan izin dan tidak boleh dimodifikasi/dihapus dari RBAC.
- **Kalkulasi & Penomoran Dokumen:** Gunakan `App\Services\DocumentService` untuk generate nomor `QUO/YYYY/MM/001` / `INV/YYYY/MM/001`, parse item, hitung diskon/PPN/total, sync `paid_amount`, dan simpan PNG tanda tangan.
- **Flash Message:** Key `message` (sukses), `error` (gagal), `errors` (array validasi).
- **Helpers Otomatis:** `BaseController` memuat `access`, `audit`, `store`. Fungsi `format_rupiah`, `format_ribuan`, `unformat_ribuan` ada di `app/Common.php`.
- **Tanpa Data Fiktif / Jangan Sentuh DB Lain:** Jangan pernah mengubah database selain `mdv_invoice`.

## 5. Perintah Penting (Windows PowerShell)
- Cek sintaks PHP: `php -l path\to\File.php`
- Cek route aktif: `php spark routes`
- Jalankan migrasi: `php spark migrate`
- Jalankan seeder: `php spark db:seed SuperadminSeeder; php spark db:seed UserSeeder; php spark db:seed FeatureCatalogSeeder; php spark db:seed OtherCostCatalogSeeder`
- Catatan PowerShell 5.1: jangan pakai `&&` atau `||`; gunakan `;` dan cek `$LASTEXITCODE`.
