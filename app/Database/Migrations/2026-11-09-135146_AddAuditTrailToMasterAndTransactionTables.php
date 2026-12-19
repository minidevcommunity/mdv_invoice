<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddAuditTrailToMasterAndTransactionTables extends Migration
{
    protected array $targetTables = [
        'users',
    ];

    public function up()
    {
        foreach ($this->targetTables as $tableName) {
            if (! $this->db->tableExists($tableName)) {
                continue;
            }

            $fields = [];
            if (! $this->db->fieldExists('created_by', $tableName)) {
                $fields['created_by'] = [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ];
            }
            if (! $this->db->fieldExists('updated_by', $tableName)) {
                $fields['updated_by'] = [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ];
            }

            if (! empty($fields)) {
                $this->forge->addColumn($tableName, $fields);
            }
        }
    }

    public function down()
    {
        foreach ($this->targetTables as $tableName) {
            if (! $this->db->tableExists($tableName)) {
                continue;
            }

            if ($this->db->fieldExists('created_by', $tableName)) {
                $this->forge->dropColumn($tableName, 'created_by');
            }
            if ($this->db->fieldExists('updated_by', $tableName)) {
                $this->forge->dropColumn($tableName, 'updated_by');
            }
        }
    }
}
