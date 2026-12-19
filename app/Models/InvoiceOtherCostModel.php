<?php

namespace App\Models;

use CodeIgniter\Model;

class InvoiceOtherCostModel extends Model
{
    protected $table            = 'invoice_other_costs';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $allowedFields    = [
        'invoice_id',
        'name',
        'description',
        'amount',
        'tax_enabled',
        'tax_percent',
        'tax_amount',
        'total',
        'sort_order',
    ];

    protected $useTimestamps = false;

    /**
     * @return list<array<string, mixed>>
     */
    public function getByInvoice(int $invoiceId): array
    {
        return $this->where('invoice_id', $invoiceId)
            ->orderBy('sort_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();
    }
}
