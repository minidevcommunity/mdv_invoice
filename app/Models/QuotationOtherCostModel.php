<?php

namespace App\Models;

use CodeIgniter\Model;

class QuotationOtherCostModel extends Model
{
    protected $table            = 'quotation_other_costs';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $allowedFields    = [
        'quotation_id',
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
    public function getByQuotation(int $quotationId): array
    {
        return $this->where('quotation_id', $quotationId)
            ->orderBy('sort_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();
    }
}
