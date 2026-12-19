<?php

namespace App\Models;

use CodeIgniter\Model;

class StoreBankAccountModel extends Model
{
    protected $table            = 'store_bank_accounts';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $allowedFields    = [
        'bank_name',
        'account_number',
        'account_holder',
        'branch',
        'is_default',
        'status',
        'sort_order',
        'created_at',
        'updated_at',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * @return list<array<string, mixed>>
     */
    public function getActiveOrdered(): array
    {
        try {
            if (! $this->db->tableExists($this->table)) {
                return [];
            }
            return $this->where('status', 'active')
                ->orderBy('is_default', 'DESC')
                ->orderBy('sort_order', 'ASC')
                ->orderBy('id', 'ASC')
                ->findAll();
        } catch (\Throwable $e) {
            return [];
        }
    }
}
