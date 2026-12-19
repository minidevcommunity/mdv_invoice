# Fitur: Invoice, Pembayaran & Cetak PDF

## File Terkait
- **Controller:** `app/Controllers/Invoice.php`
- **Service:** `app/Services/DocumentService.php`
- **Model:** `app/Models/InvoiceModel.php`, `app/Models/InvoiceItemModel.php`, `app/Models/InvoicePaymentModel.php`
- **Views:** `app/Views/invoice/index.php`, `app/Views/invoice/form.php`, `app/Views/invoice/detail.php`
- **Print A4:** `app/Views/print/document.php` (dipakai bersama oleh Penawaran & Invoice)

## Routes & RBAC
| Method | URI | Handler | Izin |
|---|---|---|---|
| GET | `/invoice` | `Invoice::index` | `invoice.view` |
| GET | `/invoice/create` | `Invoice::create` (`?project_id=`, `?copy_from=`) | `invoice.create` |
| POST | `/invoice/store` | `Invoice::store` | `invoice.create` |
| GET | `/invoice/edit/(:num)` | `Invoice::edit/$1` | `invoice.edit` |
| POST | `/invoice/update/(:num)` | `Invoice::update/$1` | `invoice.edit` |
| POST | `/invoice/update-status/(:num)` | `Invoice::updateStatus/$1` | `invoice.edit` |
| GET | `/invoice/detail/(:num)` | `Invoice::detail/$1` | `invoice.view` |
| GET | `/invoice/print/(:num)` | `Invoice::printView/$1` | `invoice.print` |
| POST | `/invoice/payment/store/(:num)` | `Invoice::storePayment/$1` | `invoice.payment` |
| POST | `/invoice/payment/delete/(:num)/(:num)` | `Invoice::deletePayment/$1/$2` | `invoice.payment` |
| POST | `/invoice/duplicate/(:num)` | `Invoice::duplicate/$1` | `invoice.create` |
| POST | `/invoice/sign-internal/(:num)` | `Invoice::signInternal/$1` | `invoice.sign` |
| POST | `/invoice/reset-sign/(:num)/(:alpha)` | `Invoice::resetSignature/$1/$2` | `invoice.sign` |
| POST | `/invoice/regenerate-token/(:num)/(:alpha)` | `Invoice::regenerateToken/$1/$2` | `invoice.sign` |
| POST | `/invoice/delete/(:num)` | `Invoice::delete/$1` | `invoice.delete` |

## Pembayaran & Status
- Pembayaran disimpan di `invoice_payments`; setiap tambah/hapus pembayaran memanggil `DocumentService::syncInvoicePaidAmount($invoiceId)` untuk memperbarui `invoices.paid_amount` dan menyinkronkan `invoices.payment_status`.
- Status invoice dipisah menjadi 2:
  - **Status Dokumen (`status`):** `draft`, `sent`, `cancelled` (diubah manual oleh admin).
  - **Status Pembayaran (`payment_status`):** `unpaid`, `partial`, `paid`, `overdue` (otomatis dihitung oleh `DocumentService::computeInvoicePaymentStatus()` dari `total_amount`, `paid_amount`, `due_date`, dan `status`).
- Cetak PDF menggunakan HTML Print A4 (`window.print()` / Save as PDF) di `app/Views/print/document.php` tanpa library PDF eksternal.
