<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class SplitInvoiceDocumentAndPaymentStatus extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('invoices')) {
            return;
        }

        if (! $this->db->fieldExists('payment_status', 'invoices')) {
            $this->forge->addColumn('invoices', [
                'payment_status' => [
                    'type'       => 'ENUM',
                    'constraint' => ['unpaid', 'partial', 'paid', 'overdue'],
                    'default'    => 'unpaid',
                    'null'       => false,
                    'after'      => 'status',
                ],
            ]);
        }

        // Backfill data lama sebelum mengubah ENUM status dokumen
        $rows = $this->db->table('invoices')
            ->select('id, status, total_amount, paid_amount, due_date')
            ->get()
            ->getResultArray();

        $today = date('Y-m-d');
        foreach ($rows as $row) {
            $oldStatus = (string) ($row['status'] ?? 'draft');
            $total     = (float) ($row['total_amount'] ?? 0);
            $paid      = (float) ($row['paid_amount'] ?? 0);
            $dueDate   = (string) ($row['due_date'] ?? '');

            $newDocStatus = in_array($oldStatus, ['draft', 'sent', 'cancelled'], true) ? $oldStatus : 'sent';

            if ($oldStatus === 'paid' || ($total > 0 && $paid >= $total)) {
                $newPayStatus = 'paid';
            } elseif ($oldStatus === 'partial' || $paid > 0) {
                $newPayStatus = 'partial';
            } elseif ($oldStatus === 'overdue' || ($newDocStatus !== 'cancelled' && $dueDate !== '' && $dueDate < $today)) {
                $newPayStatus = 'overdue';
            } else {
                $newPayStatus = 'unpaid';
            }

            $this->db->table('invoices')
                ->where('id', (int) $row['id'])
                ->update([
                    'status'         => $newDocStatus,
                    'payment_status' => $newPayStatus,
                ]);
        }

        $this->db->query("ALTER TABLE `invoices` MODIFY `status` ENUM('draft','sent','cancelled') NOT NULL DEFAULT 'draft'");
    }

    public function down()
    {
        if (! $this->db->tableExists('invoices')) {
            return;
        }

        $this->db->query("ALTER TABLE `invoices` MODIFY `status` ENUM('draft','sent','partial','paid','overdue','cancelled') NOT NULL DEFAULT 'draft'");

        if ($this->db->fieldExists('payment_status', 'invoices')) {
            $rows = $this->db->table('invoices')
                ->select('id, status, payment_status')
                ->get()
                ->getResultArray();

            foreach ($rows as $row) {
                $docStatus = (string) ($row['status'] ?? 'draft');
                $payStatus = (string) ($row['payment_status'] ?? 'unpaid');
                $merged    = $docStatus;
                if ($docStatus !== 'cancelled' && in_array($payStatus, ['paid', 'partial', 'overdue'], true)) {
                    $merged = $payStatus;
                }
                $this->db->table('invoices')
                    ->where('id', (int) $row['id'])
                    ->update(['status' => $merged]);
            }

            $this->forge->dropColumn('invoices', 'payment_status');
        }
    }
}
