<?php

namespace App\Models;

use CodeIgniter\Model;

class ProjectModel extends Model
{
    protected $table            = 'projects';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $allowedFields    = [
        'client_id',
        'code',
        'name',
        'description',
        'status',
        'notes',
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
        return 'PRJ-' . date('Y') . '-' . str_pad((string) $next, 3, '0', STR_PAD_LEFT);
    }
}
