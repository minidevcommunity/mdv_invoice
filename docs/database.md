# Database: `mdv_invoice`

## Koneksi
- Dikonfigurasi di `.env`:
  ```ini
  database.default.hostname = mysql
  database.default.database = mdv_invoice
  database.default.username = root
  database.default.password = root
  database.default.DBDriver = MySQLi
  database.default.port = 3306
  ```
- Di `app/Config/Database.php`, hostname `mysql` otomatis diubah ke `127.0.0.1` jika berjalan di Windows / di luar Docker.

## Daftar Tabel (20 Tabel)
| Tabel | Fungsi |
|---|---|
| `users` | Akun pengguna, kredensial, status (`active`/`inactive`/`pending`), remember & reset token, audit (`created_by`, `updated_by`) |
| `password_resets` | Riwayat token reset password (`email`, `token` SHA-256, `expires_at`, `created_at`) |
| `roles` | Master role dinamis (`slug` unik, `name`, `description`, `is_system`, `is_global_scope`, `status`) |
| `user_roles` | Pivot multi-role (`user_id`, `role_slug`, `is_primary`) |
| `app_role_permissions` | Izin granular per `(role, menu_key)` dengan daftar aksi di `actions_json` |
| `store_settings` | Pengaturan profil toko tunggal, logo, default T&C, & periode subscribe |
| `store_subscription_items` | Rincian item biaya subscribe tahunan (`item_name`, `amount`, `sort_order`) |
| `store_bank_accounts` | Multi rekening bank pembayaran |
| `clients` | Data klien |
| `projects` | Project per klien (`client_id`) |
| `feature_catalogs` | Master katalog fitur reusable |
| `other_cost_catalogs` | Master katalog biaya lainnya reusable (`default_amount`, `default_tax_enabled`, `default_tax_percent`) |
| `quotations` | Penawaran harga (`parent_quote_id`, `revision_no`, `other_cost_*`, `owner_sign_*`, `client_sign_*`) |
| `quotation_items` | Item penawaran terkelompok per `category` |
| `quotation_other_costs` | Biaya lainnya terpisah pada penawaran (opsi PPN per baris) |
| `invoices` | Invoice penuh/termin (`quotation_id`, `status` dokumen, `payment_status` bayar, `other_cost_*`, `paid_amount`, `owner_sign_*`, `client_sign_*`) |
| `invoice_items` | Item invoice terkelompok per `category` |
| `invoice_other_costs` | Biaya lainnya terpisah pada invoice (opsi PPN per baris) |
| `invoice_payments` | Riwayat pembayaran/cicilan per invoice |
| `migrations` | Tracking riwayat migrasi CodeIgniter 4 |

## Daftar Migrasi Aktif (`app/Database/Migrations/`)
1. `2026-10-03-154522_CreateUsersTable.php`
2. `2026-10-06-144552_AddRememberTokenToUsersTable.php`
3. `2026-10-06-155500_AddResetPasswordColumnsToUsersTable.php`
4. `2026-10-07-160000_CreatePasswordResetsTable.php`
5. `2026-10-07-170000_AddBusinessFieldsToUsersTable.php`
6. `2026-10-08-180000_AddEmailVerificationToUsersTable.php`
7. `2026-10-16-220000_AddRoleToUsersTable.php`
8. `2026-10-25-220000_CreateRolePermissionsTable.php`
9. `2026-11-09-135146_AddAuditTrailToMasterAndTransactionTables.php` (hanya menarget `users`)
10. `2026-12-11-232000_CreateDynamicRolesAndGranularRbac.php` (membuat `roles`, `user_roles`, seed 4 role bawaan, tambah kolom `actions_json`)
11. `2026-12-12-213000_CreateStoreSettingsTable.php` (membuat `store_settings` + row default `MDV Invoice`)
12. `2026-12-12-222000_CreateStoreSubscriptionItemsTable.php` (membuat `store_subscription_items` + item default Hosting/Domain/Service)
13. `2026-12-19-204500_CreateInvoiceGeneratorTables.php` (membuat 9 tabel generator penawaran/invoice + kolom `default_quotation_tc` & `default_invoice_tc` di `store_settings`)
14. `2026-12-19-211500_CreateOtherCostsTables.php` (membuat `quotation_other_costs`, `invoice_other_costs`, dan kolom ringkasan `other_cost_*` di `quotations` & `invoices`)
15. `2026-12-19-215500_CreateOtherCostCatalogsTable.php` (membuat tabel `other_cost_catalogs`)
16. `2026-12-19-230000_SplitInvoiceDocumentAndPaymentStatus.php` (memisahkan `status` dokumen & `payment_status` pembayaran pada tabel `invoices`)

## Seeders (`app/Database/Seeds/`)
- `SuperadminSeeder`: membuat/memperbarui user `superadmin` (`superadmin@mdvinvoice.local`, role `superadmin`, aktif & terverifikasi).
- `UserSeeder`: membuat user contoh `admin` (role `admin`, aktif) dan `inactive_user` (role `staff`, nonaktif) beserta relasi di `user_roles`.
- `FeatureCatalogSeeder`: mengisi 9 template fitur aplikasi web awal di `feature_catalogs` dan default T&C di `store_settings`.
- `OtherCostCatalogSeeder`: mengisi 6 template biaya lainnya awal di `other_cost_catalogs`.
- Lihat nilai password awal langsung di file seeder masing-masing.

## Perintah Setup DB Baru
```powershell
php spark migrate
php spark db:seed SuperadminSeeder
php spark db:seed UserSeeder
```
