<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class OtherCostCatalogSeeder extends Seeder
{
    public function run()
    {
        if (! $this->db->tableExists('other_cost_catalogs')) {
            return;
        }

        if ($this->db->table('other_cost_catalogs')->countAllResults() > 0) {
            return;
        }

        $now   = date('Y-m-d H:i:s');
        $items = [
            [
                'name'                => 'Domain .com (1 Tahun)',
                'description'         => 'Registrasi / perpanjangan nama domain .com selama 1 tahun.',
                'default_amount'      => 200000,
                'default_tax_enabled' => 1,
                'default_tax_percent' => 11,
                'sort_order'          => 1,
            ],
            [
                'name'                => 'Hosting / Cloud VPS (1 Tahun)',
                'description'         => 'Sewa server hosting / cloud VPS untuk produksi selama 1 tahun.',
                'default_amount'      => 1500000,
                'default_tax_enabled' => 1,
                'default_tax_percent' => 11,
                'sort_order'          => 2,
            ],
            [
                'name'                => 'SSL / Keamanan HTTPS',
                'description'         => 'Konfigurasi sertifikat SSL untuk keamanan akses HTTPS.',
                'default_amount'      => 0,
                'default_tax_enabled' => 0,
                'default_tax_percent' => 11,
                'sort_order'          => 3,
            ],
            [
                'name'                => 'Biaya Transport & Kunjungan',
                'description'         => 'Akomodasi rapat offline, survey, atau instalasi di lokasi klien.',
                'default_amount'      => 250000,
                'default_tax_enabled' => 0,
                'default_tax_percent' => 11,
                'sort_order'          => 4,
            ],
            [
                'name'                => 'Biaya Materai & Administrasi',
                'description'         => 'Biaya materai fisik/e-meterai dan administrasi dokumen kontrak.',
                'default_amount'      => 12000,
                'default_tax_enabled' => 0,
                'default_tax_percent' => 11,
                'sort_order'          => 5,
            ],
            [
                'name'                => 'Training & Pendampingan',
                'description'         => 'Sesi pelatihan penggunaan aplikasi untuk tim klien.',
                'default_amount'      => 500000,
                'default_tax_enabled' => 1,
                'default_tax_percent' => 11,
                'sort_order'          => 6,
            ],
        ];

        foreach ($items as &$row) {
            $row['status']     = 'active';
            $row['created_at'] = $now;
            $row['updated_at'] = $now;
        }
        unset($row);

        $this->db->table('other_cost_catalogs')->insertBatch($items);
    }
}
