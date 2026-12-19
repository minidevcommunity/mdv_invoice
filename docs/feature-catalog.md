# Fitur: Master Katalog Fitur

## File Terkait
- **Controller:** `app/Controllers/FeatureCatalog.php`
- **Model:** `app/Models/FeatureCatalogModel.php`
- **Seeder:** `app/Database/Seeds/FeatureCatalogSeeder.php`
- **View:** `app/Views/feature_catalog/index.php`

## Routes & RBAC
| Method | URI | Handler | Izin |
|---|---|---|---|
| GET | `/feature-catalog` | `FeatureCatalog::index` | `feature_catalog.view` |
| GET | `/feature-catalog/json` | `FeatureCatalog::json` | `feature_catalog.view` |
| POST | `/feature-catalog/store` | `FeatureCatalog::store` | `feature_catalog.create` |
| POST | `/feature-catalog/update/(:num)` | `FeatureCatalog::update/$1` | `feature_catalog.edit` |
| POST | `/feature-catalog/toggle-status/(:num)` | `FeatureCatalog::toggleStatus/$1` | `feature_catalog.toggle` |
| POST | `/feature-catalog/delete/(:num)` | `FeatureCatalog::delete/$1` | `feature_catalog.delete` |

## Cara Kerja
- Menyimpan template item/fitur aplikasi web (kategori/grup, nama, deskripsi/sub-fitur, satuan, harga default) yang dapat dicentang & dimasukkan sekaligus dari modal **Ambil dari Katalog Fitur** di form Penawaran maupun Invoice (`app/Views/partials/_doc_items_editor.php`).
- `FeatureCatalogSeeder` mengisi 9 template awal (Login/Remember Me, Reset Password, User CRUD, RBAC, Dashboard, Profile, Setting Toko, Cetak PDF, Setup Hosting/Domain/SSL) dan default T&C di `store_settings`.
