<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateStoreSubscriptionItemsTable extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('store_subscription_items')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'item_name' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 120,
                ],
                'amount' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '15,2',
                    'default'    => 0,
                ],
                'sort_order' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'default'    => 0,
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
            $this->forge->createTable('store_subscription_items', true);
        }

        if ($this->db->table('store_subscription_items')->countAllResults() === 0) {
            $now   = date('Y-m-d H:i:s');
            $price = 0.0;
            if ($this->db->tableExists('store_settings')) {
                $row = $this->db->table('store_settings')->orderBy('id', 'ASC')->get()->getRowArray();
                $price = (float) ($row['subscribe_price'] ?? 0);
            }

            if ($price > 0) {
                $this->db->table('store_subscription_items')->insert([
                    'item_name'  => 'Paket Subscribe',
                    'amount'     => $price,
                    'sort_order' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            } else {
                $this->db->table('store_subscription_items')->insertBatch([
                    [
                        'item_name'  => 'Hosting',
                        'amount'     => 0,
                        'sort_order' => 1,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ],
                    [
                        'item_name'  => 'Domain',
                        'amount'     => 0,
                        'sort_order' => 2,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ],
                    [
                        'item_name'  => 'Service',
                        'amount'     => 0,
                        'sort_order' => 3,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ],
                ]);
            }
        }
    }

    public function down()
    {
        $this->forge->dropTable('store_subscription_items', true);
    }
}
