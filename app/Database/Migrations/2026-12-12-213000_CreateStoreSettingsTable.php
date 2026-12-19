<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateStoreSettingsTable extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('store_settings')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'store_name' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 120,
                    'default'    => 'MDV Invoice',
                ],
                'store_tagline' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 120,
                    'null'       => true,
                    'default'    => 'Sistem Manajemen Invoice',
                ],
                'store_address' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'store_phone' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 30,
                    'null'       => true,
                ],
                'store_email' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 120,
                    'null'       => true,
                ],
                'store_logo' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                ],
                'subscribe_price' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '15,2',
                    'default'    => 0,
                ],
                'first_used_at' => [
                    'type' => 'DATE',
                    'null' => true,
                ],
                'subscribe_years' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'default'    => 1,
                ],
                'subscribe_expires_at' => [
                    'type' => 'DATE',
                    'null' => true,
                ],
                'updated_by' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
                'updated_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->createTable('store_settings', true);
        }

        if ($this->db->table('store_settings')->countAllResults() === 0) {
            $today = date('Y-m-d');
            $now   = date('Y-m-d H:i:s');
            $this->db->table('store_settings')->insert([
                'store_name'           => 'MDV Invoice',
                'store_tagline'        => 'Sistem Manajemen Invoice',
                'store_address'        => null,
                'store_phone'          => null,
                'store_email'          => null,
                'store_logo'           => null,
                'subscribe_price'      => 0,
                'first_used_at'        => $today,
                'subscribe_years'      => 1,
                'subscribe_expires_at' => date('Y-m-d', strtotime('+1 year')),
                'created_at'           => $now,
                'updated_at'           => $now,
            ]);
        }
    }

    public function down()
    {
        $this->forge->dropTable('store_settings', true);
    }
}
