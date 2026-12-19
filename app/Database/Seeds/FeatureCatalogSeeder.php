<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class FeatureCatalogSeeder extends Seeder
{
    public function run()
    {
        $now = date('Y-m-d H:i:s');

        if ($this->db->tableExists('feature_catalogs') && $this->db->table('feature_catalogs')->countAllResults() === 0) {
            $items = [
                [
                    'category'      => 'Modul Autentikasi & Akses',
                    'name'          => 'Login, Logout & Remember Me',
                    'description'   => 'Autentikasi aman menggunakan username/email & password, session regeneration, rate-limit lockout, dan opsi Ingat Saya.',
                    'unit'          => 'Modul',
                    'default_price' => 750000,
                    'sort_order'    => 1,
                ],
                [
                    'category'      => 'Modul Autentikasi & Akses',
                    'name'          => 'Reset Password via Email (SMTP)',
                    'description'   => 'Halaman Lupa Password, kirim tautan reset token sekali pakai (expired 1 jam) ke email, dan form ubah password baru.',
                    'unit'          => 'Modul',
                    'default_price' => 500000,
                    'sort_order'    => 2,
                ],
                [
                    'category'      => 'Modul Autentikasi & Akses',
                    'name'          => 'Manajemen Pengguna (User CRUD)',
                    'description'   => 'Tambah, edit, filter, aktif/nonaktif akun, hapus permanen, multi-role, serta audit trail pembuat/pengubah.',
                    'unit'          => 'Modul',
                    'default_price' => 750000,
                    'sort_order'    => 3,
                ],
                [
                    'category'      => 'Modul Autentikasi & Akses',
                    'name'          => 'Role & Hak Akses Dinamis (RBAC)',
                    'description'   => 'Tambah role kustom dan pengaturan izin menu serta tombol aksi granular per role.',
                    'unit'          => 'Modul',
                    'default_price' => 1000000,
                    'sort_order'    => 4,
                ],
                [
                    'category'      => 'Modul Dasar Sistem',
                    'name'          => 'Dashboard Ringkasan',
                    'description'   => 'Halaman utama dengan kartu metrik, akses cepat, dan ringkasan aktivitas terbaru.',
                    'unit'          => 'Modul',
                    'default_price' => 600000,
                    'sort_order'    => 5,
                ],
                [
                    'category'      => 'Modul Dasar Sistem',
                    'name'          => 'Profile Pribadi & Ubah Password',
                    'description'   => 'Pengguna dapat memperbarui biodata dan mengganti password akunnya sendiri.',
                    'unit'          => 'Modul',
                    'default_price' => 350000,
                    'sort_order'    => 6,
                ],
                [
                    'category'      => 'Modul Dasar Sistem',
                    'name'          => 'Setting Toko / Identitas Aplikasi',
                    'description'   => 'Kelola nama, tagline, kontak, alamat, upload logo, dan favicon otomatis.',
                    'unit'          => 'Modul',
                    'default_price' => 450000,
                    'sort_order'    => 7,
                ],
                [
                    'category'      => 'Fitur Pendukung',
                    'name'          => 'Cetak / Export PDF',
                    'description'   => 'Layout cetak dokumen A4 profesional siap Print atau Save as PDF.',
                    'unit'          => 'Modul',
                    'default_price' => 500000,
                    'sort_order'    => 8,
                ],
                [
                    'category'      => 'Infrastruktur & Deployment',
                    'name'          => 'Setup Hosting, Domain & SSL',
                    'description'   => 'Konfigurasi server produksi, deploy aplikasi, koneksi database, dan aktivasi HTTPS.',
                    'unit'          => 'Paket',
                    'default_price' => 500000,
                    'sort_order'    => 9,
                ],
            ];

            foreach ($items as &$row) {
                $row['status']     = 'active';
                $row['created_at'] = $now;
                $row['updated_at'] = $now;
            }
            unset($row);

            $this->db->table('feature_catalogs')->insertBatch($items);
        }

        // Default T&C pada store_settings jika masih kosong
        if ($this->db->tableExists('store_settings')) {
            $setting = $this->db->table('store_settings')->orderBy('id', 'ASC')->get()->getRowArray();
            if ($setting) {
                $updates = [];
                if (empty($setting['default_quotation_tc']) && $this->db->fieldExists('default_quotation_tc', 'store_settings')) {
                    $updates['default_quotation_tc'] = "1. Harga berlaku hingga tanggal masa berlaku penawaran.\n2. Pengerjaan dimulai setelah penawaran disetujui dan DP diterima.\n3. Perubahan ruang lingkup (scope) di luar daftar fitur akan dihitung sebagai revisi / add-on terpisah.\n4. Biaya hosting, domain, dan maintenance tahunan bersifat opsional/terpisah kecuali disebutkan lain.";
                }
                if (empty($setting['default_invoice_tc']) && $this->db->fieldExists('default_invoice_tc', 'store_settings')) {
                    $updates['default_invoice_tc'] = "1. Harap melakukan transfer sesuai nominal tagihan ke rekening resmi yang tertera.\n2. Mohon kirimkan bukti transfer atau konfirmasi setelah melakukan pembayaran.\n3. Pembayaran dianggap sah setelah dana terverifikasi masuk ke rekening kami.\n4. Invoice ini berlaku sebagai bukti tagihan/pelunasan resmi.";
                }
                if (! empty($updates)) {
                    $this->db->table('store_settings')->where('id', (int) $setting['id'])->update($updates);
                }
            }
        }
    }
}
