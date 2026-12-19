<?php

namespace App\Models;

use CodeIgniter\Model;

class StoreSubscriptionItemModel extends Model
{
    protected $table            = 'store_subscription_items';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'item_name',
        'amount',
        'sort_order',
        'created_at',
        'updated_at',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * Ambil seluruh rincian item biaya subscribe berurutan.
     *
     * @return list<array<string, mixed>>
     */
    public function getAllOrdered(): array
    {
        try {
            if (! $this->db->tableExists($this->table)) {
                return [];
            }
            return $this->orderBy('sort_order', 'ASC')->orderBy('id', 'ASC')->findAll();
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Ganti seluruh rincian biaya subscribe dan kembalikan total nominalnya.
     *
     * @param list<array{item_name: string, amount: float}> $items
     */
    public function replaceItems(array $items): float
    {
        $now   = date('Y-m-d H:i:s');
        $batch = [];
        $total = 0.0;
        $order = 1;

        foreach ($items as $item) {
            $name   = trim((string) ($item['item_name'] ?? ''));
            $amount = max(0.0, (float) ($item['amount'] ?? 0));
            if ($name === '') {
                continue;
            }
            $total += $amount;
            $batch[] = [
                'item_name'  => mb_substr($name, 0, 120),
                'amount'     => $amount,
                'sort_order' => $order++,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        $this->db->table($this->table)->emptyTable();
        if (! empty($batch)) {
            $this->insertBatch($batch);
        }

        return $total;
    }
}
