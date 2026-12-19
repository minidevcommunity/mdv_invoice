<?php
use App\Services\DocumentService;

$storeName    = (string) ($storeCfg['store_name'] ?? 'MDV Invoice');
$storeTagline = (string) ($storeCfg['store_tagline'] ?? '');
$storeLogoUrl = (string) ($storeCfg['store_logo_url'] ?? '');
$storeAddress = (string) ($storeCfg['store_address'] ?? '');
$storePhone   = (string) ($storeCfg['store_phone'] ?? '');
$storeEmail   = (string) ($storeCfg['store_email'] ?? '');
$fmtRp        = static fn (float $v): string => 'Rp ' . number_format($v, 0, ',', '.');
$isInvoice    = ($docType === 'invoice');
$statusMeta   = $isInvoice
    ? DocumentService::invoiceStatusMeta((string) ($doc['status'] ?? 'draft'))
    : DocumentService::quotationStatusMeta((string) ($doc['status'] ?? 'draft'));
$payStatusMeta = $isInvoice
    ? DocumentService::invoicePaymentStatusMeta((string) ($doc['payment_status'] ?? 'unpaid'))
    : null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($docTitle) ?> - <?= esc($docNumber) ?></title>
    <?= render_store_favicon_links($storeCfg) ?>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            background: #e2e8f0;
            color: #1e293b;
            margin: 0;
            padding: 24px 12px;
            font-size: 12.5px;
            line-height: 1.5;
        }
        .print-toolbar {
            max-width: 210mm;
            margin: 0 auto 14px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
        }
        .btn-tool {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            background: #fff;
            color: #0f172a;
            font-weight: 600;
            font-size: 13px;
            cursor: pointer;
            text-decoration: none;
        }
        .btn-tool.primary {
            background: #2563eb;
            color: #fff;
            border-color: #2563eb;
        }
        .sheet {
            width: 210mm;
            min-height: 297mm;
            margin: 0 auto;
            background: #fff;
            padding: 16mm 15mm;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.12);
            border-radius: 4px;
        }
        .doc-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 20px;
            padding-bottom: 14px;
            border-bottom: 2.5px solid #2563eb;
            margin-bottom: 16px;
        }
        .brand-box { display: flex; gap: 12px; align-items: flex-start; }
        .brand-logo {
            width: 54px; height: 54px; border-radius: 10px;
            object-fit: cover; border: 1px solid #e2e8f0;
        }
        .brand-logo-fallback {
            width: 54px; height: 54px; border-radius: 10px;
            background: #2563eb; color: #fff;
            display: flex; align-items: center; justify-content: center;
            font-size: 24px; flex-shrink: 0;
        }
        .company-name { font-size: 17px; font-weight: 800; color: #0f172a; margin: 0; }
        .company-meta { font-size: 11px; color: #64748b; margin-top: 2px; }
        .doc-title-box { text-align: right; }
        .doc-title { font-size: 20px; font-weight: 800; color: #2563eb; letter-spacing: 0.04em; margin: 0; }
        .doc-number { font-size: 13px; font-weight: 700; color: #0f172a; margin-top: 2px; font-family: ui-monospace, SFMono-Regular, monospace; }
        .status-pill {
            display: inline-block; margin-top: 5px; padding: 2px 10px;
            border-radius: 999px; font-size: 10.5px; font-weight: 700;
            border: 1px solid #cbd5e1; background: #f8fafc; color: #334155;
            text-transform: uppercase;
        }
        .meta-grid {
            display: grid;
            grid-template-columns: 1.2fr 1fr;
            gap: 16px;
            margin-bottom: 16px;
        }
        .meta-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 10px 13px;
        }
        .meta-label { font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b; margin-bottom: 3px; }
        .meta-row { display: flex; justify-content: space-between; font-size: 12px; padding: 2px 0; }
        table.items {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        table.items th {
            background: #0f172a;
            color: #fff;
            font-size: 10.5px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            padding: 8px 9px;
            text-align: left;
        }
        table.items td {
            padding: 7px 9px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: top;
            font-size: 11.8px;
        }
        table.items tr.group-row td {
            background: #eff6ff;
            color: #1d4ed8;
            font-weight: 700;
            font-size: 11.5px;
            padding: 6px 9px;
            border-bottom: 1px solid #bfdbfe;
        }
        .text-end { text-align: right; }
        .text-center { text-align: center; }
        .item-desc { color: #64748b; font-size: 10.8px; margin-top: 2px; white-space: pre-line; }
        .summary-grid {
            display: grid;
            grid-template-columns: 1.25fr 1fr;
            gap: 16px;
            margin-top: 8px;
            align-items: start;
        }
        .totals-box {
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            overflow: hidden;
        }
        .totals-row {
            display: flex;
            justify-content: space-between;
            padding: 6px 12px;
            font-size: 12px;
            border-bottom: 1px solid #f1f5f9;
        }
        .totals-row.grand {
            background: #2563eb;
            color: #fff;
            font-weight: 800;
            font-size: 13.5px;
            padding: 9px 12px;
            border-bottom: 0;
        }
        .totals-row.balance {
            background: #fef2f2;
            color: #b91c1c;
            font-weight: 700;
            border-bottom: 0;
        }
        .totals-row.paid-ok {
            background: #ecfdf5;
            color: #047857;
            font-weight: 700;
            border-bottom: 0;
        }
        .info-box {
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 9px 12px;
            background: #f8fafc;
            font-size: 11px;
            margin-bottom: 10px;
        }
        .info-box strong { color: #0f172a; }
        .sig-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
            margin-top: 22px;
            page-break-inside: avoid;
        }
        .sig-box {
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 12px;
            text-align: center;
        }
        .sig-role { font-size: 11px; color: #64748b; font-weight: 600; text-transform: uppercase; letter-spacing: 0.04em; }
        .sig-area { height: 78px; display: flex; align-items: center; justify-content: center; margin: 6px 0; }
        .sig-area img { max-height: 72px; max-width: 100%; }
        .sig-line { border-top: 1px solid #334155; padding-top: 5px; font-weight: 700; color: #0f172a; font-size: 12px; }
        .sig-meta { font-size: 10px; color: #64748b; }
        .footer-note {
            margin-top: 18px;
            padding-top: 8px;
            border-top: 1px solid #e2e8f0;
            text-align: center;
            font-size: 10.2px;
            color: #94a3b8;
        }
        @page { size: A4 portrait; margin: 10mm; }
        @media print {
            body { background: #fff; padding: 0; }
            .print-toolbar { display: none !important; }
            .sheet { width: 100%; min-height: 0; margin: 0; padding: 4mm; box-shadow: none; border-radius: 0; }
        }
    </style>
</head>
<body>
    <div class="print-toolbar">
        <a href="<?= base_url(($isInvoice ? 'invoice' : 'quotation') . '/detail/' . $doc['id']) ?>" class="btn-tool">
            <i class="bi bi-arrow-left"></i> Kembali ke Detail
        </a>
        <button type="button" onclick="window.print()" class="btn-tool primary">
            <i class="bi bi-printer"></i> Print / Save as PDF
        </button>
    </div>

    <div class="sheet">
        <div class="doc-header">
            <div class="brand-box">
                <?php if ($storeLogoUrl !== ''): ?>
                    <img src="<?= esc($storeLogoUrl) ?>" alt="Logo" class="brand-logo">
                <?php else: ?>
                    <div class="brand-logo-fallback"><i class="bi bi-receipt"></i></div>
                <?php endif; ?>
                <div>
                    <h1 class="company-name"><?= esc($storeName) ?></h1>
                    <?php if ($storeTagline !== ''): ?>
                        <div class="company-meta"><?= esc($storeTagline) ?></div>
                    <?php endif; ?>
                    <div class="company-meta">
                        <?= esc($storeAddress) ?>
                        <?php if ($storePhone !== ''): ?> &bull; <?= esc($storePhone) ?><?php endif; ?>
                        <?php if ($storeEmail !== ''): ?> &bull; <?= esc($storeEmail) ?><?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="doc-title-box">
                <h2 class="doc-title"><?= esc($docTitle) ?></h2>
                <div class="doc-number"><?= esc($docNumber) ?></div>
                <div style="display:flex;gap:6px;justify-content:flex-end;flex-wrap:wrap;margin-top:4px;">
                    <span class="status-pill"><?= $isInvoice ? 'Dokumen: ' : '' ?><?= esc($statusMeta['label']) ?></span>
                    <?php if ($isInvoice && $payStatusMeta): ?>
                        <span class="status-pill">Bayar: <?= esc($payStatusMeta['label']) ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="meta-grid">
            <div class="meta-card">
                <div class="meta-label">Kepada Yth. (Client)</div>
                <div style="font-weight:700;font-size:13.5px;color:#0f172a;"><?= esc($doc['client_name'] ?? '-') ?></div>
                <?php if (! empty($doc['client_pic'])): ?><div>UP: <?= esc($doc['client_pic']) ?></div><?php endif; ?>
                <?php if (! empty($doc['client_address'])): ?><div style="color:#475569;"><?= nl2br(esc($doc['client_address'])) ?></div><?php endif; ?>
                <div style="color:#64748b;font-size:11px;margin-top:2px;">
                    <?= esc($doc['client_phone'] ?? '') ?>
                    <?php if (! empty($doc['client_phone']) && ! empty($doc['client_email'])): ?> &bull; <?php endif; ?>
                    <?= esc($doc['client_email'] ?? '') ?>
                </div>
            </div>
            <div class="meta-card">
                <div class="meta-label">Detail Dokumen</div>
                <div class="meta-row"><span>Project:</span><strong><?= esc($doc['project_name'] ?? '-') ?></strong></div>
                <?php if (! empty($doc['title'])): ?>
                    <div class="meta-row"><span>Judul:</span><strong><?= esc($doc['title']) ?></strong></div>
                <?php endif; ?>
                <?php if ($isInvoice && ! empty($doc['term_label'])): ?>
                    <div class="meta-row"><span>Termin:</span><strong><?= esc($doc['term_label']) ?></strong></div>
                <?php endif; ?>
                <div class="meta-row"><span>Tanggal:</span><strong><?= esc(date('d M Y', strtotime($docDate))) ?></strong></div>
                <?php if (! empty($docSecondVal)): ?>
                    <div class="meta-row"><span><?= esc($docSecondLbl) ?>:</span><strong><?= esc(date('d M Y', strtotime($docSecondVal))) ?></strong></div>
                <?php endif; ?>
                <?php if ($isInvoice && ! empty($doc['quote_number'])): ?>
                    <div class="meta-row"><span>Ref. Penawaran:</span><strong><?= esc($doc['quote_number']) ?></strong></div>
                <?php endif; ?>
            </div>
        </div>

        <table class="items">
            <thead>
                <tr>
                    <th style="width:36px;" class="text-center">No</th>
                    <th>Deskripsi Fitur / Item</th>
                    <th style="width:82px;" class="text-center">Qty</th>
                    <th style="width:110px;" class="text-end">Harga</th>
                    <th style="width:118px;" class="text-end">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; foreach ($groupedItems as $cat => $catItems): ?>
                    <tr class="group-row">
                        <td colspan="5"><?= esc($cat) ?></td>
                    </tr>
                    <?php foreach ($catItems as $it): ?>
                        <tr>
                            <td class="text-center"><?= $no++ ?></td>
                            <td>
                                <strong><?= esc($it['name']) ?></strong>
                                <?php if (! empty($it['description'])): ?>
                                    <div class="item-desc"><?= esc($it['description']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="text-center"><?= rtrim(rtrim(number_format((float) $it['qty'], 2, '.', ''), '0'), '.') ?> <?= esc($it['unit']) ?></td>
                            <td class="text-end"><?= esc($fmtRp((float) $it['unit_price'])) ?></td>
                            <td class="text-end"><strong><?= esc($fmtRp((float) $it['subtotal'])) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            </tbody>
        </table>

        <?php if (! empty($otherCosts)): ?>
            <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.04em;color:#475569;margin:10px 0 4px;">Biaya Lainnya (Terpisah)</div>
            <table class="items">
                <thead>
                    <tr>
                        <th style="width:36px;" class="text-center">No</th>
                        <th>Nama Biaya &amp; Keterangan</th>
                        <th style="width:110px;" class="text-end">Nominal</th>
                        <th style="width:100px;" class="text-center">PPN</th>
                        <th style="width:118px;" class="text-end">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($otherCosts as $ocIdx => $oc): ?>
                        <tr>
                            <td class="text-center"><?= $ocIdx + 1 ?></td>
                            <td>
                                <strong><?= esc($oc['name']) ?></strong>
                                <?php if (! empty($oc['description'])): ?>
                                    <div class="item-desc"><?= esc($oc['description']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="text-end"><?= esc($fmtRp((float) $oc['amount'])) ?></td>
                            <td class="text-center">
                                <?php if (! empty($oc['tax_enabled'])): ?>
                                    <?= rtrim(rtrim(number_format((float) $oc['tax_percent'], 2, '.', ''), '0'), '.') ?>%<br>
                                    <span style="color:#64748b;font-size:10px;"><?= esc($fmtRp((float) $oc['tax_amount'])) ?></span>
                                <?php else: ?>
                                    <span style="color:#64748b;">Non-PPN</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end"><strong><?= esc($fmtRp((float) $oc['total'])) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <div class="summary-grid">
            <div>
                <?php
                $displayBanks = ! empty($activeBanks) ? $activeBanks : (! empty($bank) ? [$bank] : []);
                if (! empty($displayBanks)):
                ?>
                    <div class="info-box">
                        <div class="meta-label">Informasi Pembayaran</div>
                        <?php foreach ($displayBanks as $bIdx => $bk): ?>
                            <div style="<?= $bIdx > 0 ? 'margin-top:8px;padding-top:8px;border-top:1px dashed #cbd5e1;' : '' ?>">
                                <div>
                                    <strong><?= esc($bk['bank_name']) ?></strong><?php if (! empty($bk['branch'])): ?> (<?= esc($bk['branch']) ?>)<?php endif; ?>
                                </div>
                                <div style="font-family:ui-monospace,SFMono-Regular,monospace;font-size:13px;font-weight:700;color:#0f172a;margin:2px 0;"><?= esc($bk['account_number']) ?></div>
                                <div>a.n. <?= esc($bk['account_holder']) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if (! empty($doc['notes'])): ?>
                    <div class="info-box">
                        <div class="meta-label">Catatan</div>
                        <div><?= nl2br(esc($doc['notes'])) ?></div>
                    </div>
                <?php endif; ?>
            </div>

            <div>
                <div class="totals-box">
                    <div class="totals-row"><span>Subtotal</span><strong><?= esc($fmtRp((float) $doc['subtotal'])) ?></strong></div>
                    <?php if ((float) $doc['discount_amount'] > 0): ?>
                        <div class="totals-row">
                            <span>Diskon <?= $doc['discount_type'] === 'percent' ? '(' . rtrim(rtrim(number_format((float) $doc['discount_value'], 2, '.', ''), '0'), '.') . '%)' : '' ?></span>
                            <strong style="color:#b91c1c;">- <?= esc($fmtRp((float) $doc['discount_amount'])) ?></strong>
                        </div>
                    <?php endif; ?>
                    <?php if (! empty($doc['tax_enabled'])): ?>
                        <div class="totals-row">
                            <span>PPN Fitur / Item (<?= rtrim(rtrim(number_format((float) $doc['tax_percent'], 2, '.', ''), '0'), '.') ?>%)</span>
                            <strong><?= esc($fmtRp((float) $doc['tax_amount'])) ?></strong>
                        </div>
                    <?php endif; ?>
                    <?php if (! empty($otherCosts)): ?>
                        <div class="totals-row">
                            <span>Subtotal Biaya Lainnya</span>
                            <strong><?= esc($fmtRp((float) ($doc['other_cost_subtotal'] ?? 0))) ?></strong>
                        </div>
                        <?php if ((float) ($doc['other_cost_tax_amount'] ?? 0) > 0): ?>
                            <div class="totals-row">
                                <span>PPN Biaya Lainnya</span>
                                <strong><?= esc($fmtRp((float) $doc['other_cost_tax_amount'])) ?></strong>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                    <div class="totals-row grand">
                        <span>TOTAL</span>
                        <span><?= esc($fmtRp((float) $doc['total_amount'])) ?></span>
                    </div>
                    <?php if ($isInvoice):
                        $paid    = (float) ($doc['paid_amount'] ?? 0);
                        $balance = max(0.0, (float) $doc['total_amount'] - $paid);
                    ?>
                        <div class="totals-row"><span>Sudah Dibayar</span><strong style="color:#047857;"><?= esc($fmtRp($paid)) ?></strong></div>
                        <div class="totals-row <?= $balance > 0 ? 'balance' : 'paid-ok' ?>">
                            <span><?= $balance > 0 ? 'Sisa Tagihan' : 'Status' ?></span>
                            <span><?= $balance > 0 ? esc($fmtRp($balance)) : 'LUNAS' ?></span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php if (! empty($doc['terms_conditions'])): ?>
            <div class="info-box" style="margin-top:12px;">
                <div class="meta-label">Syarat &amp; Ketentuan</div>
                <div style="white-space:pre-line;color:#334155;"><?= esc($doc['terms_conditions']) ?></div>
            </div>
        <?php endif; ?>

        <div class="sig-grid">
            <div class="sig-box">
                <div class="sig-role">Hormat Kami / Owner</div>
                <div class="sig-area">
                    <?php if (! empty($doc['owner_sign_image'])): ?>
                        <img src="<?= esc(base_url($doc['owner_sign_image'])) ?>" alt="TTD Owner">
                    <?php endif; ?>
                </div>
                <div class="sig-line"><?= esc($doc['owner_sign_name'] ?: '________________________') ?></div>
                <div class="sig-meta">
                    <?= esc($doc['owner_sign_title'] ?: $storeName) ?>
                    <?php if (! empty($doc['owner_signed_at'])): ?>
                        <br>Ditandatangani: <?= esc(date('d M Y, H:i', strtotime($doc['owner_signed_at']))) ?> WIB
                    <?php endif; ?>
                </div>
            </div>
            <div class="sig-box">
                <div class="sig-role">Disetujui Oleh / Client</div>
                <div class="sig-area">
                    <?php if (! empty($doc['client_sign_image'])): ?>
                        <img src="<?= esc(base_url($doc['client_sign_image'])) ?>" alt="TTD Client">
                    <?php endif; ?>
                </div>
                <div class="sig-line"><?= esc($doc['client_sign_name'] ?: '________________________') ?></div>
                <div class="sig-meta">
                    <?= esc($doc['client_sign_title'] ?: ($doc['client_name'] ?? 'Client')) ?>
                    <?php if (! empty($doc['client_signed_at'])): ?>
                        <br>Ditandatangani: <?= esc(date('d M Y, H:i', strtotime($doc['client_signed_at']))) ?> WIB
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="footer-note">
            Dokumen ini diterbitkan secara elektronik oleh <?= esc($storeName) ?> &bull; <?= esc($docNumber) ?>
        </div>
    </div>
</body>
</html>
