<?php

namespace App\Models;

use CodeIgniter\Model;

class FeatureCatalogModel extends Model
{
    protected $table            = 'feature_catalogs';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $allowedFields    = [
        'category',
        'name',
        'description',
        'unit',
        'default_price',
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

    /**
     * @return list<string>
     */
    public function getDistinctCategories(): array
    {
        $rows = $this->select('category')
            ->distinct()
            ->where('category !=', '')
            ->orderBy('category', 'ASC')
            ->findAll();
        return array_values(array_filter(array_column($rows, 'category')));
    }
}
