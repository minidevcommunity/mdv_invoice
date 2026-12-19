<?php

namespace App\Models;

use CodeIgniter\Model;

class OtherCostCatalogModel extends Model
{
    protected $table            = 'other_cost_catalogs';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $allowedFields    = [
        'name',
        'description',
        'default_amount',
        'default_tax_enabled',
        'default_tax_percent',
        'status',
        'sort_order',
        'created_by',
        'updated_by',
        'created_at',
        'updated_at',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
}
