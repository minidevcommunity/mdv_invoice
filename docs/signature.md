# Fitur: Tanda Tangan Online Publik (Owner & Client)

## File Terkait
- **Controller:** `app/Controllers/Signature.php` (publik, tanpa filter `auth`)
- **Service:** `app/Services/DocumentService.php` (`saveSignatureDataUrl()`, `deleteSignatureFile()`, `generateToken()`)
- **Views:** `app/Views/signature/sign.php`, `app/Views/signature/not_found.php`, `app/Views/partials/_sign_modal.php` (TTD internal Owner)
- **Folder File TTD:** `public/uploads/signatures/` (otomatis dibuat saat TTD pertama)

## Routes Publik (Tanpa Login)
| Method | URI | Handler |
|---|---|---|
| GET | `/sign/quotation/(:alpha)/(:segment)` | `Signature::show/quotation/$1/$2` |
| POST | `/sign/quotation/(:alpha)/(:segment)` | `Signature::submit/quotation/$1/$2` |
| GET | `/sign/invoice/(:alpha)/(:segment)` | `Signature::show/invoice/$1/$2` |
| POST | `/sign/invoice/(:alpha)/(:segment)` | `Signature::submit/invoice/$1/$2` |

Parameter `:alpha` adalah `owner` atau `client`; `:segment` adalah token acak (`owner_sign_token` / `client_sign_token`).

## Perilaku Sesuai Desain
- Setiap Penawaran & Invoice memiliki **2 slot token terpisah** (Owner & Client).
- Menggunakan **canvas gambar TTD** (support mouse desktop & touch HP/tablet) yang dikirim sebagai `data:image/png;base64,...` dan divalidasi header PNG lalu disimpan sebagai file `.png`.
- **Tidak ada masa berlaku token** dan **tidak mengunci dokumen otomatis** setelah ditandatangani.
- Admin dapat mengganti link (`regenerate-token`) atau mereset TTD (`reset-sign`) dari halaman detail dokumen.
- Status TTD (`owner_signed_at`, `client_signed_at`) disimpan terpisah dari status dokumen dan tampil di tabel, detail, serta cetak PDF A4.
