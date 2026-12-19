# Fitur: Setting Toko & Subscribe

## File Terkait
- **Controller:** `app/Controllers/StoreSetting.php`
- **Model:** `app/Models/StoreSettingModel.php`, `app/Models/StoreSubscriptionItemModel.php`
- **Helper:** `app/Helpers/store_helper.php`
- **View:** `app/Views/store_setting/index.php`
- **Upload Dir:** `public/uploads/store/` (dibuat otomatis saat upload logo)

## Routes & Hak Akses
| Method | URI | Action | Izin |
|---|---|---|---|
| GET | `/store-setting` | `StoreSetting::index` (`?tab=store` / `?tab=subscribe`) | `store_setting.view` |
| POST | `/store-setting/update` | `StoreSetting::update` | `store_setting.edit` |
| POST | `/store-setting/update-subscription` | `StoreSetting::updateSubscription` | Khusus `is_superadmin()` |

## Profil Toko (`store_settings`)
- Tabel single-row (selalu ambil baris pertama `orderBy('id', 'ASC')->first()`).
- Field: `store_name`, `store_tagline`, `store_phone`, `store_email`, `store_address`, `store_logo`.
- **Upload Logo:** PNG/JPG/JPEG/WEBP, maks. **2 MB**, disimpan ke `public/uploads/store/<randomName>`. Checkbox `remove_logo=1` menghapus file lama.
- **Fungsi Helper (`store_helper.php`):**
  - `get_store_settings()` — mengambil profil + `store_logo_url` + `subscribe_items` (dicache di `StoreSettingModel`).
  - `get_store_contact_line()` — string gabungan alamat, telepon, email untuk header cetak/PDF.
  - `get_store_favicon_url()` / `render_store_favicon_links()` — favicon tab browser otomatis mengikuti logo toko (fallback SVG icon invoice).
  - `get_subscription_status()` — menghitung status: `active`, `expiring_soon` (≤ 30 hari), `expired`, atau `unset`.

## Rincian Biaya Subscribe (`store_subscription_items`)
- Hanya dapat diubah oleh **Superadmin**.
- `item_names[]` dan `item_amounts[]` menggantikan seluruh isi tabel via `StoreSubscriptionItemModel::replaceItems()`, lalu totalnya disimpan ke `store_settings.subscribe_price`.
- Selalu panggil `StoreSettingModel::clearCache()` setelah update agar perubahan langsung tampil di navbar/sidebar/login.
