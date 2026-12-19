<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateOtherCostsTables extends Migration
{
    public function up()
    {
        // 1. Tambah kolom ringkasan biaya lainnya pada quotations
        if ($this->db->tableExists('quotations')) {
            $cols = [];
            if (! $this->db->fieldExists('other_cost_subtotal', 'quotations')) {
                $cols['other_cost_subtotal'] = ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0, 'after' => 'tax_amount'];
            }
            if (! $this->db->fieldExists('other_cost_tax_amount', 'quotations')) {
                $cols['other_cost_tax_amount'] = ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0, 'after' => 'other_cost_subtotal'];
            }
            if (! $this->db->fieldExists('other_cost_total', 'quotations')) {
                $cols['other_cost_total'] = ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0, 'after' => 'other_cost_tax_amount'];
            }
            if (! empty($cols)) {
                $this->forge->addColumn('quotations', $cols);
            }
        }

        // 2. Tambah kolom ringkasan biaya lainnya pada invoices
        if ($this->db->tableExists('invoices')) {
            $cols = [];
            if (! $this->db->fieldExists('other_cost_subtotal', 'invoices')) {
                $cols['other_cost_subtotal'] = ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0, 'after' => 'tax_amount'];
            }
            if (! $this->db->fieldExists('other_cost_tax_amount', 'invoices')) {
                $cols['other_cost_tax_amount'] = ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0, 'after' => 'other_cost_subtotal'];
            }
            if (! $this->db->fieldExists('other_cost_total', 'invoices')) {
                $cols['other_cost_total'] = ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0, 'after' => 'other_cost_tax_amount'];
            }
            if (! empty($cols)) {
                $this->forge->addColumn('invoices', $cols);
            }
        }

        // 3. quotation_other_costs (biaya lainnya terpisah dari daftar fitur/item, masing-masing punya opsi PPN)
        if (! $this->db->tableExists('quotation_other_costs')) {
            $this->forge->addField([
                'id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'quotation_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'name'         => ['type' => 'VARCHAR', 'constraint' => 180],
                'description'  => ['type' => 'TEXT', 'null' => true],
                'amount'       => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
                'tax_enabled'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'tax_percent'  => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 11],
                'tax_amount'   => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
                'total'        => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
                'sort_order'   => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('quotation_id');
            $this->forge->createTable('quotation_other_costs', true);
        }

        // 4. invoice_other_costs
        if (! $this->db->tableExists('invoice_other_costs')) {
            $this->forge->addField([
                'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'invoice_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'name'        => ['type' => 'VARCHAR', 'constraint' => 180],
                'description' => ['type' => 'TEXT', 'null' => true],
                'amount'      => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
                'tax_enabled' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'tax_percent' => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 11],
                'tax_amount'  => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
                'total'       => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
                'sort_order'  => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('invoice_id');
            $this->forge->createTable('invoice_other_costs', true);
        }
    }

    public function down()
    {
        $this->forge->dropTable('invoice_other_costs', true);
        $this->forge->dropTable('quotation_other_costs', true);

        foreach (['quotations', 'invoices'] as $tbl) {
            if (! $this->db->tableExists($tbl)) {
                continue;
            }
            foreach (['other_cost_subtotal', 'other_cost_tax_amount', 'other_cost_total'] as $col) {
                if ($this->db->fieldExists($col, $tbl)) {
                    $this->forge->dropColumn($tbl, $col);
                }
            }
        }
    }
}
