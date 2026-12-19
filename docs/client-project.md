# Fitur: Client & Project

## File Terkait
- **Controller:** `app/Controllers/Client.php`, `app/Controllers/Project.php`
- **Model:** `app/Models/ClientModel.php`, `app/Models/ProjectModel.php`
- **Views:** `app/Views/client/index.php`, `app/Views/project/index.php`, `app/Views/project/detail.php`

## Hirarki Data
`clients` (1) → `projects` (N) → `quotations` (N) & `invoices` (N)

## Routes & RBAC
| Method | URI | Handler | Izin |
|---|---|---|---|
| GET | `/client` | `Client::index` | `client.view` |
| POST | `/client/store` | `Client::store` | `client.create` |
| POST | `/client/update/(:num)` | `Client::update/$1` | `client.edit` |
| POST | `/client/toggle-status/(:num)` | `Client::toggleStatus/$1` | `client.toggle` |
| POST | `/client/delete/(:num)` | `Client::delete/$1` | `client.delete` |
| GET | `/project` | `Project::index` | `project.view` |
| GET | `/project/detail/(:num)` | `Project::detail/$1` | `project.view` |
| POST | `/project/store` | `Project::store` | `project.create` |
| POST | `/project/update/(:num)` | `Project::update/$1` | `project.edit` |
| POST | `/project/update-status/(:num)` | `Project::updateStatus/$1` | `project.edit` |
| POST | `/project/delete/(:num)` | `Project::delete/$1` | `project.delete` |

## Catatan Penting
- Client tidak dapat dihapus jika masih memiliki Project; Project tidak dapat dihapus jika masih memiliki Penawaran atau Invoice.
- Kode otomatis: `CL-001` (Client) dan `PRJ-YYYY-001` (Project).
- Halaman `/project/detail/{id}` menampilkan ringkasan Deal, Total Ditagihkan, Terbayar, Sisa Tagihan, serta seluruh daftar Penawaran dan Invoice dalam project tersebut.
