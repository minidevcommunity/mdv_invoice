# Fitur: Penawaran Harga (Quotation)

## File Terkait
- **Controller:** `app/Controllers/Quotation.php`
- **Service:** `app/Services/DocumentService.php`
- **Model:** `app/Models/QuotationModel.php`, `app/Models/QuotationItemModel.php`
- **Views:** `app/Views/quotation/index.php`, `app/Views/quotation/form.php`, `app/Views/quotation/detail.php`
- **Partials & Print:** `app/Views/partials/_doc_items_editor.php`, `app/Views/partials/_sign_modal.php`, `app/Views/print/document.php`

## Routes & RBAC
| Method | URI | Handler | Izin |
|---|---|---|---|
| GET | `/quotation` | `Quotation::index` | `quotation.view` |
| GET | `/quotation/create` | `Quotation::create` (`?project_id=`, `?copy_from=`) | `quotation.create` |
| POST | `/quotation/store` | `Quotation::store` | `quotation.create` |
| GET | `/quotation/edit/(:num)` | `Quotation::edit/$1` | `quotation.edit` |
| POST | `/quotation/update/(:num)` | `Quotation::update/$1` | `quotation.edit` |
| POST | `/quotation/update-status/(:num)` | `Quotation::updateStatus/$1` | `quotation.edit` |
| GET | `/quotation/detail/(:num)` | `Quotation::detail/$1` | `quotation.view` |
| GET | `/quotation/print/(:num)` | `Quotation::printView/$1` | `quotation.print` |
| POST | `/quotation/revise/(:num)` | `Quotation::revise/$1` | `quotation.revise` |
| POST | `/quotation/duplicate/(:num)` | `Quotation::duplicate/$1` | `quotation.revise` |
| POST | `/quotation/convert-invoice/(:num)` | `Quotation::convertToInvoice/$1` | `quotation.convert` |
| POST | `/quotation/sign-internal/(:num)` | `Quotation::signInternal/$1` | `quotation.sign` |
| POST | `/quotation/reset-sign/(:num)/(:alpha)` | `Quotation::resetSignature/$1/$2` | `quotation.sign` |
| POST | `/quotation/regenerate-token/(:num)/(:alpha)` | `Quotation::regenerateToken/$1/$2` | `quotation.sign` |
| POST | `/quotation/delete/(:num)` | `Quotation::delete/$1` | `quotation.delete` |

## Alur Penting
- **Nomor Otomatis:** `QUO/YYYY/MM/001`.
- **Copy ke Project Lain:** Gunakan `?copy_from={id}` (atau dropdown salin di halaman create) untuk menyalin item, diskon, PPN, catatan biaya tahunan, dan T&C.
- **Revisi (`revise`):** Mengkloning penawaran jadi versi baru dengan `parent_quote_id`, `revision_no + 1`, dan akhiran `-R1`, `-R2`, dst. Versi lama ditandai `revised` jika sebelumnya `draft`/`sent`.
- **Convert ke Invoice:**
  - Mode `full`: salin seluruh item, diskon, PPN, dan total.
  - Mode `term`: buat 1 baris tagihan termin berdasarkan persentase (`term_percent`) atau nominal custom (`custom_amount`).
- **Status:** `draft`, `sent`, `revised`, `deal`, `rejected` (diubah manual oleh admin). Status TTD ditampilkan terpisah (`O` Owner / `C` Client).
