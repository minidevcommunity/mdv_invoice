<?php

namespace App\Models;

use CodeIgniter\Model;

class InvoicePaymentModel extends Model
{
    protected $table            = 'invoice_payments';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $allowedFields    = [
        'invoice_id',
        'payment_date',
        'amount',
        'payment_method',
        'bank_account_id',
        'reference_no',
        'notes',
        'created_by',
        'created_at',
    ];

    protected $useTimestamps = false;

    /**
     * @return list<array<string, mixed>>
     */
    public function getByInvoice(int $invoiceId): array
    {
        return $this->where('invoice_id', $invoiceId)
            ->orderBy('payment_date', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();
    }
}
