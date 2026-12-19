<?php

namespace App\Services;

use App\Models\InvoiceModel;
use App\Models\InvoicePaymentModel;
use App\Models\QuotationModel;

class DocumentService
{
    /**
     * Generate nomor dokumen otomatis: QUO/YYYY/MM/001 atau INV/YYYY/MM/001.
     */
    public function generateNumber(string $prefix, string $table, string $column, ?string $date = null): string
    {
        $ts      = $date && strtotime($date) ? strtotime($date) : time();
        $ym      = date('Y/m', $ts);
        $pattern = "{$prefix}/{$ym}/";

        $db   = \Config\Database::connect();
        $rows = $db->table($table)
            ->select($column)
            ->like($column, $pattern, 'after')
            ->get()
            ->getResultArray();

        $maxSeq = 0;
        foreach ($rows as $row) {
            $num = (string) ($row[$column] ?? '');
            if (preg_match('/^' . preg_quote($pattern, '/') . '(\d+)/', $num, $m)) {
                $seq = (int) $m[1];
                if ($seq > $maxSeq) {
                    $maxSeq = $seq;
                }
            }
        }

        return $pattern . str_pad((string) ($maxSeq + 1), 3, '0', STR_PAD_LEFT);
    }

    public function generateToken(): string
    {
        return bin2hex(random_bytes(24));
    }

    /**
     * Parse input array item dari form menjadi list item bersih & terhitung subtotalnya.
     *
     * @param array<string, mixed> $post
     * @return list<array<string, mixed>>
     */
    public function parseItemsFromPost(array $post): array
    {
        $categories = (array) ($post['item_category'] ?? []);
        $names      = (array) ($post['item_name'] ?? []);
        $descs      = (array) ($post['item_description'] ?? []);
        $qtys       = (array) ($post['item_qty'] ?? []);
        $units      = (array) ($post['item_unit'] ?? []);
        $prices     = (array) ($post['item_price'] ?? []);

        $items = [];
        $order = 1;

        foreach ($names as $idx => $rawName) {
            $name = trim((string) $rawName);
            if ($name === '') {
                continue;
            }
            $cat   = trim((string) ($categories[$idx] ?? 'Umum')) ?: 'Umum';
            $desc  = trim((string) ($descs[$idx] ?? ''));
            $qty   = max(0.01, (float) str_replace(',', '.', (string) ($qtys[$idx] ?? 1)));
            $unit  = trim((string) ($units[$idx] ?? 'Modul')) ?: 'Modul';
            $price = max(0.0, (float) unformat_ribuan($prices[$idx] ?? 0));
            $sub   = round($qty * $price, 2);

            $items[] = [
                'category'    => mb_substr($cat, 0, 80),
                'name'        => mb_substr($name, 0, 180),
                'description' => $desc !== '' ? $desc : null,
                'qty'         => $qty,
                'unit'        => mb_substr($unit, 0, 40),
                'unit_price'  => $price,
                'subtotal'    => $sub,
                'sort_order'  => $order++,
            ];
        }

        return $items;
    }

    /**
     * Parse input array Biaya Lainnya dari form (masing-masing bisa memiliki opsi PPN sendiri).
     *
     * @param array<string, mixed> $post
     * @return list<array<string, mixed>>
     */
    public function parseOtherCostsFromPost(array $post): array
    {
        $names   = (array) ($post['other_name'] ?? []);
        $descs   = (array) ($post['other_description'] ?? []);
        $amounts = (array) ($post['other_amount'] ?? []);
        $taxOns  = (array) ($post['other_tax_enabled'] ?? []);
        $taxPcts = (array) ($post['other_tax_percent'] ?? []);

        $costs = [];
        $order = 1;

        foreach ($names as $idx => $rawName) {
            $name = trim((string) $rawName);
            if ($name === '') {
                continue;
            }
            $desc   = trim((string) ($descs[$idx] ?? ''));
            $amount = round(max(0.0, (float) unformat_ribuan($amounts[$idx] ?? 0)), 2);
            $taxOn  = ((string) ($taxOns[$idx] ?? '0')) === '1';
            $taxPct = max(0.0, min(100.0, (float) str_replace(',', '.', (string) ($taxPcts[$idx] ?? 11))));
            $taxAmt = $taxOn ? round($amount * ($taxPct / 100.0), 2) : 0.0;
            $total  = round($amount + $taxAmt, 2);

            $costs[] = [
                'name'        => mb_substr($name, 0, 180),
                'description' => $desc !== '' ? $desc : null,
                'amount'      => $amount,
                'tax_enabled' => $taxOn ? 1 : 0,
                'tax_percent' => $taxPct,
                'tax_amount'  => $taxAmt,
                'total'       => $total,
                'sort_order'  => $order++,
            ];
        }

        return $costs;
    }

    /**
     * Hitung subtotal, diskon, PPN fitur/item, subtotal/PPN/total biaya lainnya, dan grand total.
     *
     * @param list<array<string, mixed>> $items
     * @param list<array<string, mixed>> $otherCosts
     * @return array{subtotal:float,discount_type:string,discount_value:float,discount_amount:float,tax_enabled:int,tax_percent:float,tax_amount:float,other_cost_subtotal:float,other_cost_tax_amount:float,other_cost_total:float,total_amount:float}
     */
    public function calculateTotals(array $items, string $discountType, float $discountValue, bool $taxEnabled, float $taxPercent, array $otherCosts = []): array
    {
        $subtotal = 0.0;
        foreach ($items as $it) {
            $subtotal += (float) ($it['subtotal'] ?? 0);
        }
        $subtotal = round($subtotal, 2);

        $discountType  = in_array($discountType, ['percent', 'amount'], true) ? $discountType : 'amount';
        $discountValue = max(0.0, $discountValue);

        if ($discountType === 'percent') {
            $discountValue  = min(100.0, $discountValue);
            $discountAmount = round($subtotal * ($discountValue / 100.0), 2);
        } else {
            $discountAmount = round(min($subtotal, $discountValue), 2);
        }

        $dpp        = max(0.0, $subtotal - $discountAmount);
        $taxPercent = max(0.0, min(100.0, $taxPercent));
        $taxAmount  = $taxEnabled ? round($dpp * ($taxPercent / 100.0), 2) : 0.0;
        $itemTotal  = round($dpp + $taxAmount, 2);

        $otherSubtotal = 0.0;
        $otherTaxAmt   = 0.0;
        foreach ($otherCosts as $oc) {
            $otherSubtotal += (float) ($oc['amount'] ?? 0);
            $otherTaxAmt   += (float) ($oc['tax_amount'] ?? 0);
        }
        $otherSubtotal = round($otherSubtotal, 2);
        $otherTaxAmt   = round($otherTaxAmt, 2);
        $otherTotal    = round($otherSubtotal + $otherTaxAmt, 2);

        $grandTotal = round($itemTotal + $otherTotal, 2);

        return [
            'subtotal'              => $subtotal,
            'discount_type'         => $discountType,
            'discount_value'        => $discountValue,
            'discount_amount'       => $discountAmount,
            'tax_enabled'           => $taxEnabled ? 1 : 0,
            'tax_percent'           => $taxPercent,
            'tax_amount'            => $taxAmount,
            'other_cost_subtotal'   => $otherSubtotal,
            'other_cost_tax_amount' => $otherTaxAmt,
            'other_cost_total'      => $otherTotal,
            'total_amount'          => $grandTotal,
        ];
    }

    /**
     * Kelompokkan item berdasarkan kolom `category` menjaga urutan kemunculan.
     *
     * @param list<array<string, mixed>> $items
     * @return array<string, list<array<string, mixed>>>
     */
    public static function groupItemsByCategory(array $items): array
    {
        $grouped = [];
        foreach ($items as $it) {
            $cat = trim((string) ($it['category'] ?? '')) ?: 'Umum';
            $grouped[$cat][] = $it;
        }
        return $grouped;
    }

    /**
     * Simpan gambar tanda tangan base64 PNG ke `public/uploads/signatures/`.
     * Mengembalikan relative path (mis. `uploads/signatures/sig_xxx.png`) atau null jika invalid.
     */
    public function saveSignatureDataUrl(string $dataUrl, string $prefix = 'sig', ?string $oldRelPath = null): ?string
    {
        if (! str_starts_with($dataUrl, 'data:image/png;base64,')) {
            return null;
        }

        $raw = base64_decode(substr($dataUrl, strlen('data:image/png;base64,')), true);
        if ($raw === false || strlen($raw) < 100 || strlen($raw) > 2 * 1024 * 1024) {
            return null;
        }

        // Validasi header PNG
        if (! str_starts_with($raw, "\x89PNG\r\n\x1a\n")) {
            return null;
        }

        $dir = FCPATH . 'uploads/signatures';
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $safePrefix = preg_replace('/[^a-zA-Z0-9_-]/', '', $prefix) ?: 'sig';
        $fileName   = $safePrefix . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.png';
        $fullPath   = $dir . DIRECTORY_SEPARATOR . $fileName;

        if (file_put_contents($fullPath, $raw) === false) {
            return null;
        }

        if ($oldRelPath) {
            $this->deleteSignatureFile($oldRelPath);
        }

        return 'uploads/signatures/' . $fileName;
    }

    public function deleteSignatureFile(?string $relPath): void
    {
        if (! $relPath) {
            return;
        }
        $clean = ltrim(str_replace('\\', '/', $relPath), '/');
        if (! str_starts_with($clean, 'uploads/signatures/')) {
            return;
        }
        $full = FCPATH . $clean;
        if (is_file($full)) {
            @unlink($full);
        }
    }

    /**
     * Hitung status pembayaran invoice berdasarkan total, pembayaran tercatat, dan jatuh tempo.
     */
    public static function computeInvoicePaymentStatus(float $totalAmount, float $paidAmount, ?string $dueDate = null, string $docStatus = 'sent'): string
    {
        if ($totalAmount > 0 && $paidAmount >= $totalAmount) {
            return 'paid';
        }
        if ($paidAmount > 0) {
            return 'partial';
        }
        if ($docStatus !== 'cancelled' && ! empty($dueDate) && strtotime($dueDate) !== false && date('Y-m-d', strtotime($dueDate)) < date('Y-m-d')) {
            return 'overdue';
        }
        return 'unpaid';
    }

    /**
     * Hitung ulang `paid_amount` dan `payment_status` dari tabel `invoice_payments` lalu simpan ke `invoices`.
     */
    public function syncInvoicePaidAmount(int $invoiceId): float
    {
        $payModel = new InvoicePaymentModel();
        $invModel = new InvoiceModel();
        $inv      = $invModel->find($invoiceId);
        $payments = $payModel->where('invoice_id', $invoiceId)->findAll();
        $sum      = 0.0;
        foreach ($payments as $p) {
            $sum += (float) ($p['amount'] ?? 0);
        }
        $sum       = round($sum, 2);
        $payStatus = self::computeInvoicePaymentStatus(
            (float) ($inv['total_amount'] ?? 0),
            $sum,
            $inv['due_date'] ?? null,
            (string) ($inv['status'] ?? 'draft')
        );
        $invModel->update($invoiceId, [
            'paid_amount'    => $sum,
            'payment_status' => $payStatus,
        ]);
        return $sum;
    }

    /**
     * Sinkronkan hanya `payment_status` invoice berdasarkan `total_amount`, `paid_amount`, `due_date`, dan `status`.
     */
    public function syncInvoicePaymentStatus(int $invoiceId): string
    {
        $invModel = new InvoiceModel();
        $inv      = $invModel->find($invoiceId);
        if (! $inv) {
            return 'unpaid';
        }
        $payStatus = self::computeInvoicePaymentStatus(
            (float) ($inv['total_amount'] ?? 0),
            (float) ($inv['paid_amount'] ?? 0),
            $inv['due_date'] ?? null,
            (string) ($inv['status'] ?? 'draft')
        );
        $invModel->update($invoiceId, ['payment_status' => $payStatus]);
        return $payStatus;
    }

    /**
     * @return array{label:string,class:string}
     */
    public static function quotationStatusMeta(string $status): array
    {
        return match ($status) {
            'draft'    => ['label' => 'Draft',    'class' => 'bg-secondary-subtle text-secondary border'],
            'sent'     => ['label' => 'Terkirim', 'class' => 'bg-info-subtle text-info-emphasis border border-info-subtle'],
            'revised'  => ['label' => 'Revisi',   'class' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle'],
            'deal'     => ['label' => 'Deal',     'class' => 'bg-success-subtle text-success border border-success-subtle'],
            'rejected' => ['label' => 'Ditolak',  'class' => 'bg-danger-subtle text-danger border border-danger-subtle'],
            default    => ['label' => ucfirst($status), 'class' => 'bg-light text-dark border'],
        };
    }

    /**
     * Metadata status dokumen invoice (`draft`, `sent`, `cancelled`).
     *
     * @return array{label:string,class:string}
     */
    public static function invoiceStatusMeta(string $status): array
    {
        return match ($status) {
            'draft'     => ['label' => 'Draft',    'class' => 'bg-secondary-subtle text-secondary border'],
            'sent'      => ['label' => 'Terkirim', 'class' => 'bg-info-subtle text-info-emphasis border border-info-subtle'],
            'cancelled' => ['label' => 'Batal',    'class' => 'bg-dark-subtle text-dark border'],
            default     => ['label' => ucfirst($status), 'class' => 'bg-light text-dark border'],
        };
    }

    /**
     * Metadata status pembayaran invoice (`unpaid`, `partial`, `paid`, `overdue`).
     *
     * @return array{label:string,class:string}
     */
    public static function invoicePaymentStatusMeta(string $paymentStatus): array
    {
        return match ($paymentStatus) {
            'unpaid'  => ['label' => 'Belum Dibayar', 'class' => 'bg-secondary-subtle text-secondary border'],
            'partial' => ['label' => 'Sebagian',      'class' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle'],
            'paid'    => ['label' => 'Lunas',         'class' => 'bg-success-subtle text-success border border-success-subtle'],
            'overdue' => ['label' => 'Jatuh Tempo',   'class' => 'bg-danger-subtle text-danger border border-danger-subtle'],
            default   => ['label' => ucfirst($paymentStatus), 'class' => 'bg-light text-dark border'],
        };
    }

    /**
     * @return array{label:string,class:string}
     */
    public static function projectStatusMeta(string $status): array
    {
        return match ($status) {
            'prospect'    => ['label' => 'Prospek',  'class' => 'bg-info-subtle text-info-emphasis border border-info-subtle'],
            'in_progress' => ['label' => 'Berjalan', 'class' => 'bg-primary-subtle text-primary border border-primary-subtle'],
            'completed'   => ['label' => 'Selesai',  'class' => 'bg-success-subtle text-success border border-success-subtle'],
            'on_hold'     => ['label' => 'Tertunda', 'class' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle'],
            'cancelled'   => ['label' => 'Batal',    'class' => 'bg-danger-subtle text-danger border border-danger-subtle'],
            default       => ['label' => ucfirst($status), 'class' => 'bg-light text-dark border'],
        };
    }

    /**
     * Ambil seluruh label status untuk dropdown.
     *
     * @return array<string, string>
     */
    public static function quotationStatuses(): array
    {
        return [
            'draft'    => 'Draft',
            'sent'     => 'Terkirim',
            'revised'  => 'Revisi',
            'deal'     => 'Deal',
            'rejected' => 'Ditolak',
        ];
    }

    /**
     * Daftar status dokumen invoice.
     *
     * @return array<string, string>
     */
    public static function invoiceStatuses(): array
    {
        return [
            'draft'     => 'Draft',
            'sent'      => 'Terkirim',
            'cancelled' => 'Batal',
        ];
    }

    /**
     * Daftar status pembayaran invoice.
     *
     * @return array<string, string>
     */
    public static function invoicePaymentStatuses(): array
    {
        return [
            'unpaid'  => 'Belum Dibayar',
            'partial' => 'Sebagian',
            'paid'    => 'Lunas',
            'overdue' => 'Jatuh Tempo',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function projectStatuses(): array
    {
        return [
            'prospect'    => 'Prospek',
            'in_progress' => 'Berjalan',
            'completed'   => 'Selesai',
            'on_hold'     => 'Tertunda',
            'cancelled'   => 'Batal',
        ];
    }

    public function getParentQuoteForRevision(QuotationModel $model, int $quoteId): int
    {
        $row = $model->find($quoteId);
        if (! $row) {
            return $quoteId;
        }
        return ! empty($row['parent_quote_id']) ? (int) $row['parent_quote_id'] : (int) $row['id'];
    }
}
