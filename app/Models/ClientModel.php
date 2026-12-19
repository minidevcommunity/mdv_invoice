<?php

namespace App\Models;

use CodeIgniter\Model;

class ClientModel extends Model
{
    protected $table            = 'clients';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $allowedFields    = [
        'code',
        'name',
        'pic_name',
        'phone',
        'email',
        'address',
        'notes',
        'status',
        'created_by',
        'updated_by',
        'created_at',
        'updated_at',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function generateCode(): string
    {
        $last = $this->select('id')->orderBy('id', 'DESC')->first();
        $next = ((int) ($last['id'] ?? 0)) + 1;
        return 'CL-' . str_pad((string) $next, 3, '0', STR_PAD_LEFT);
    }
}
