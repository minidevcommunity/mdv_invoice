<?php

namespace App\Models;

use CodeIgniter\Model;

class StoreSettingModel extends Model
{
    protected $table            = 'store_settings';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'store_name',
        'store_tagline',
        'store_address',
        'store_phone',
        'store_email',
        'store_logo',
        'subscribe_price',
        'first_used_at',
        'subscribe_years',
        'subscribe_expires_at',
        'default_quotation_tc',
        'default_invoice_tc',
        'updated_by',
        'created_at',
        'updated_at',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /** @var array<string, mixed>|null */
    protected static ?array $cachedSetting = null;

    public static function clearCache(): void
    {
        self::$cachedSetting = null;
    }

    /**
     * Ambil profil toko & status subscribe tunggal dengan fallback aman.
     *
     * @return array<string, mixed>
     */
    public function getSettings(): array
    {
        if (self::$cachedSetting !== null) {
            return self::$cachedSetting;
        }

        $defaults = [
            'id'                   => 0,
            'store_name'           => 'MDV Invoice',
            'store_tagline'        => 'Sistem Manajemen Invoice',
            'store_address'        => '',
            'store_phone'          => '',
            'store_email'          => '',
            'store_logo'           => '',
            'subscribe_price'      => 0.0,
            'subscribe_items'      => [],
            'first_used_at'        => null,
            'subscribe_years'      => 1,
            'subscribe_expires_at' => null,
        ];

        $itemModel = new StoreSubscriptionItemModel();
        $subItems  = $itemModel->getAllOrdered();

        try {
            if ($this->db->tableExists($this->table)) {
                $row = $this->orderBy('id', 'ASC')->first();
                if (is_array($row)) {
                    $merged = array_merge($defaults, $row);
                    $merged['store_name']      = trim((string) ($merged['store_name'] ?? '')) ?: $defaults['store_name'];
                    $merged['store_tagline']   = trim((string) ($merged['store_tagline'] ?? ''));
                    $merged['subscribe_items'] = $subItems;
                    $merged['subscribe_price'] = ! empty($subItems)
                        ? array_sum(array_map(static fn ($it): float => (float) ($it['amount'] ?? 0), $subItems))
                        : (float) ($merged['subscribe_price'] ?? 0);
                    $merged['subscribe_years'] = max(1, (int) ($merged['subscribe_years'] ?? 1));
                    self::$cachedSetting       = $merged;
                    return $merged;
                }
            }
        } catch (\Throwable $e) {
            // Gunakan default bila tabel belum siap
        }

        $defaults['subscribe_items'] = $subItems;
        self::$cachedSetting = $defaults;
        return $defaults;
    }
}
