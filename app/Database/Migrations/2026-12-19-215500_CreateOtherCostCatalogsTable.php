<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateOtherCostCatalogsTable extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('other_cost_catalogs')) {
            $this->forge->addField([
                'id'                  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'name'                => ['type' => 'VARCHAR', 'constraint' => 160],
                'description'         => ['type' => 'TEXT', 'null' => true],
                'default_amount'      => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
                'default_tax_enabled' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'default_tax_percent' => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 11],
                'status'              => ['type' => 'ENUM', 'constraint' => ['active', 'inactive'], 'default' => 'active'],
                'sort_order'          => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'created_by'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'          => ['type' => 'DATETIME', 'null' => true],
                'updated_at'          => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->createTable('other_cost_catalogs', true);
        }
    }

    public function down()
    {
        $this->forge->dropTable('other_cost_catalogs', true);
    }
}
