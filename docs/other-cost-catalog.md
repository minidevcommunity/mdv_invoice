# Fitur: Master Katalog Biaya Lainnya

## File Terkait
- **Controller:** `app/Controllers/OtherCostCatalog.php`
- **Model:** `app/Models/OtherCostCatalogModel.php`
- **Migration:** `app/Database/Migrations/2026-12-19-215500_CreateOtherCostCatalogsTable.php`
- **Seeder:** `app/Database/Seeds/OtherCostCatalogSeeder.php`
- **View:** `app/Views/other_cost_catalog/index.php`
- **Picker Modal:** `app/Views/partials/_doc_items_editor.php` (`#modalPickOtherCostCatalog`)

## Routes & RBAC
| Method | URI | Handler | Izin |
|---|---|---|---|
| GET | `/other-cost-catalog` | `OtherCostCatalog::index` | `other_cost_catalog.view` |
| GET | `/other-cost-catalog/json` | `OtherCostCatalog::json` | `other_cost_catalog.view` |
| POST | `/other-cost-catalog/store` | `OtherCostCatalog::store` | `other_cost_catalog.create` |
| POST | `/other-cost-catalog/update/(:num)` | `OtherCostCatalog::update/$1` | `other_cost_catalog.edit` |
| POST | `/other-cost-catalog/toggle-status/(:num)` | `OtherCostCatalog::toggleStatus/$1` | `other_cost_catalog.toggle` |
| POST | `/other-cost-catalog/delete/(:num)` | `OtherCostCatalog::delete/$1` | `other_cost_catalog.delete` |

## Cara Kerja
- Menyimpan template biaya lainnya reusable (nama biaya, keterangan, nominal default, opsi default kena PPN beserta persentase PPN, urutan, & status) yang terpisah dari Katalog Fitur.
- Pada form Penawaran Harga (`Quotation::buildFormViewData()`) dan Invoice (`Invoice::buildFormViewData()`), daftar item aktif dikirim sebagai `$otherCostCatalogs` ke `app/Views/partials/_doc_items_editor.php`.
- Pengguna dapat mencentang beberapa item sekaligus melalui tombol **Ambil dari Katalog Biaya** → modal `#modalPickOtherCostCatalog` → **Masukkan Biaya Terpilih**; setiap item yang dimasukkan otomatis mengisi nominal & toggle PPN default dan tetap dapat diubah per dokumen.
- `OtherCostCatalogSeeder` mengisi 6 template awal: Domain .com (1 Tahun), Hosting / Cloud VPS (1 Tahun), SSL / Keamanan HTTPS, Biaya Transport & Kunjungan, Biaya Materai & Administrasi, dan Training & Pendampingan.
