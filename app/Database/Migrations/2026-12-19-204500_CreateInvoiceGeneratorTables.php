<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateInvoiceGeneratorTables extends Migration
{
    public function up()
    {
        // 1. Tambah template T&C default di store_settings
        if ($this->db->tableExists('store_settings')) {
            $cols = [];
            if (! $this->db->fieldExists('default_quotation_tc', 'store_settings')) {
                $cols['default_quotation_tc'] = [
                    'type' => 'TEXT',
                    'null' => true,
                ];
            }
            if (! $this->db->fieldExists('default_invoice_tc', 'store_settings')) {
                $cols['default_invoice_tc'] = [
                    'type' => 'TEXT',
                    'null' => true,
                ];
            }
            if (! empty($cols)) {
                $this->forge->addColumn('store_settings', $cols);
            }
        }

        // 2. store_bank_accounts (multi rekening pembayaran toko)
        if (! $this->db->tableExists('store_bank_accounts')) {
            $this->forge->addField([
                'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'bank_name'      => ['type' => 'VARCHAR', 'constraint' => 80],
                'account_number' => ['type' => 'VARCHAR', 'constraint' => 60],
                'account_holder' => ['type' => 'VARCHAR', 'constraint' => 120],
                'branch'         => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
                'is_default'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'status'         => ['type' => 'ENUM', 'constraint' => ['active', 'inactive'], 'default' => 'active'],
                'sort_order'     => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'created_at'     => ['type' => 'DATETIME', 'null' => true],
                'updated_at'     => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->createTable('store_bank_accounts', true);
        }

        // 3. clients
        if (! $this->db->tableExists('clients')) {
            $this->forge->addField([
                'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'code'       => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
                'name'       => ['type' => 'VARCHAR', 'constraint' => 150],
                'pic_name'   => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
                'phone'      => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
                'email'      => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'address'    => ['type' => 'TEXT', 'null' => true],
                'notes'      => ['type' => 'TEXT', 'null' => true],
                'status'     => ['type' => 'ENUM', 'constraint' => ['active', 'inactive'], 'default' => 'active'],
                'created_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->createTable('clients', true);
        }

        // 4. projects
        if (! $this->db->tableExists('projects')) {
            $this->forge->addField([
                'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'client_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'code'        => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
                'name'        => ['type' => 'VARCHAR', 'constraint' => 180],
                'description' => ['type' => 'TEXT', 'null' => true],
                'status'      => ['type' => 'ENUM', 'constraint' => ['prospect', 'in_progress', 'completed', 'on_hold', 'cancelled'], 'default' => 'prospect'],
                'notes'       => ['type' => 'TEXT', 'null' => true],
                'created_by'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'  => ['type' => 'DATETIME', 'null' => true],
                'updated_at'  => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('client_id');
            $this->forge->createTable('projects', true);
        }

        // 5. feature_catalogs (master katalog fitur reusable)
        if (! $this->db->tableExists('feature_catalogs')) {
            $this->forge->addField([
                'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'category'      => ['type' => 'VARCHAR', 'constraint' => 80, 'default' => 'Umum'],
                'name'          => ['type' => 'VARCHAR', 'constraint' => 160],
                'description'   => ['type' => 'TEXT', 'null' => true],
                'unit'          => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'Modul'],
                'default_price' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
                'status'        => ['type' => 'ENUM', 'constraint' => ['active', 'inactive'], 'default' => 'active'],
                'sort_order'    => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'created_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'    => ['type' => 'DATETIME', 'null' => true],
                'updated_at'    => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('category');
            $this->forge->createTable('feature_catalogs', true);
        }

        // 6. quotations (penawaran harga)
        if (! $this->db->tableExists('quotations')) {
            $this->forge->addField([
                'id'                  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'client_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'project_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'parent_quote_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'revision_no'         => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'quote_number'        => ['type' => 'VARCHAR', 'constraint' => 60, 'unique' => true],
                'title'               => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true],
                'quote_date'          => ['type' => 'DATE'],
                'valid_until'         => ['type' => 'DATE', 'null' => true],
                'status'              => ['type' => 'ENUM', 'constraint' => ['draft', 'sent', 'revised', 'deal', 'rejected'], 'default' => 'draft'],
                'subtotal'            => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
                'discount_type'       => ['type' => 'ENUM', 'constraint' => ['percent', 'amount'], 'default' => 'amount'],
                'discount_value'      => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
                'discount_amount'     => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
                'tax_enabled'         => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'tax_percent'         => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 11],
                'tax_amount'          => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
                'total_amount'        => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
                'annual_cost_note'    => ['type' => 'TEXT', 'null' => true],
                'annual_cost_amount'  => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
                'bank_account_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'terms_conditions'    => ['type' => 'TEXT', 'null' => true],
                'notes'               => ['type' => 'TEXT', 'null' => true],
                'owner_sign_token'    => ['type' => 'VARCHAR', 'constraint' => 80, 'unique' => true],
                'owner_sign_name'     => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
                'owner_sign_title'    => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
                'owner_sign_image'    => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'owner_signed_at'     => ['type' => 'DATETIME', 'null' => true],
                'owner_signed_ip'     => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
                'client_sign_token'   => ['type' => 'VARCHAR', 'constraint' => 80, 'unique' => true],
                'client_sign_name'    => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
                'client_sign_title'   => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
                'client_sign_image'   => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'client_signed_at'    => ['type' => 'DATETIME', 'null' => true],
                'client_signed_ip'    => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
                'created_by'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'          => ['type' => 'DATETIME', 'null' => true],
                'updated_at'          => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('client_id');
            $this->forge->addKey('project_id');
            $this->forge->addKey('parent_quote_id');
            $this->forge->createTable('quotations', true);
        }

        // 7. quotation_items
        if (! $this->db->tableExists('quotation_items')) {
            $this->forge->addField([
                'id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'quotation_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'category'     => ['type' => 'VARCHAR', 'constraint' => 80, 'default' => 'Umum'],
                'name'         => ['type' => 'VARCHAR', 'constraint' => 180],
                'description'  => ['type' => 'TEXT', 'null' => true],
                'qty'          => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => 1],
                'unit'         => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'Modul'],
                'unit_price'   => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
                'subtotal'     => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
                'sort_order'   => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('quotation_id');
            $this->forge->createTable('quotation_items', true);
        }

        // 8. invoices
        if (! $this->db->tableExists('invoices')) {
            $this->forge->addField([
                'id'                  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'client_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'project_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'quotation_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'invoice_number'      => ['type' => 'VARCHAR', 'constraint' => 60, 'unique' => true],
                'title'               => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true],
                'term_label'          => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
                'term_percent'        => ['type' => 'DECIMAL', 'constraint' => '5,2', 'null' => true],
                'invoice_date'        => ['type' => 'DATE'],
                'due_date'            => ['type' => 'DATE', 'null' => true],
                'status'              => ['type' => 'ENUM', 'constraint' => ['draft', 'sent', 'partial', 'paid', 'overdue', 'cancelled'], 'default' => 'draft'],
                'subtotal'            => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
                'discount_type'       => ['type' => 'ENUM', 'constraint' => ['percent', 'amount'], 'default' => 'amount'],
                'discount_value'      => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
                'discount_amount'     => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
                'tax_enabled'         => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'tax_percent'         => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 11],
                'tax_amount'          => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
                'total_amount'        => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
                'paid_amount'         => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
                'annual_cost_note'    => ['type' => 'TEXT', 'null' => true],
                'annual_cost_amount'  => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
                'bank_account_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'terms_conditions'    => ['type' => 'TEXT', 'null' => true],
                'notes'               => ['type' => 'TEXT', 'null' => true],
                'owner_sign_token'    => ['type' => 'VARCHAR', 'constraint' => 80, 'unique' => true],
                'owner_sign_name'     => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
                'owner_sign_title'    => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
                'owner_sign_image'    => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'owner_signed_at'     => ['type' => 'DATETIME', 'null' => true],
                'owner_signed_ip'     => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
                'client_sign_token'   => ['type' => 'VARCHAR', 'constraint' => 80, 'unique' => true],
                'client_sign_name'    => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
                'client_sign_title'   => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
                'client_sign_image'   => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'client_signed_at'    => ['type' => 'DATETIME', 'null' => true],
                'client_signed_ip'    => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
                'created_by'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'          => ['type' => 'DATETIME', 'null' => true],
                'updated_at'          => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('client_id');
            $this->forge->addKey('project_id');
            $this->forge->addKey('quotation_id');
            $this->forge->createTable('invoices', true);
        }

        // 9. invoice_items
        if (! $this->db->tableExists('invoice_items')) {
            $this->forge->addField([
                'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'invoice_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'category'    => ['type' => 'VARCHAR', 'constraint' => 80, 'default' => 'Umum'],
                'name'        => ['type' => 'VARCHAR', 'constraint' => 180],
                'description' => ['type' => 'TEXT', 'null' => true],
                'qty'         => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => 1],
                'unit'        => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'Modul'],
                'unit_price'  => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
                'subtotal'    => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
                'sort_order'  => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('invoice_id');
            $this->forge->createTable('invoice_items', true);
        }

        // 10. invoice_payments
        if (! $this->db->tableExists('invoice_payments')) {
            $this->forge->addField([
                'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'invoice_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'payment_date'    => ['type' => 'DATE'],
                'amount'          => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
                'payment_method'  => ['type' => 'VARCHAR', 'constraint' => 80, 'default' => 'Transfer Bank'],
                'bank_account_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'reference_no'    => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
                'notes'           => ['type' => 'TEXT', 'null' => true],
                'created_by'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'      => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('invoice_id');
            $this->forge->createTable('invoice_payments', true);
        }
    }

    public function down()
    {
        foreach ([
            'invoice_payments',
            'invoice_items',
            'invoices',
            'quotation_items',
            'quotations',
            'feature_catalogs',
            'projects',
            'clients',
            'store_bank_accounts',
        ] as $tbl) {
            $this->forge->dropTable($tbl, true);
        }

        if ($this->db->tableExists('store_settings')) {
            foreach (['default_quotation_tc', 'default_invoice_tc'] as $c) {
                if ($this->db->fieldExists($c, 'store_settings')) {
                    $this->forge->dropColumn('store_settings', $c);
                }
            }
        }
    }
}
