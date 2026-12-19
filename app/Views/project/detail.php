<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?><?= esc($project['name']) ?><?= $this->endSection() ?>
<?= $this->section('page_heading') ?>Detail Project<?= $this->endSection() ?>

<?= $this->section('breadcrumb') ?>
    <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>" class="text-decoration-none">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="<?= base_url('project') ?>" class="text-decoration-none">Project</a></li>
    <li class="breadcrumb-item active"><?= esc($project['code'] ?: $project['name']) ?></li>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
use App\Services\DocumentService;

$st    = DocumentService::projectStatusMeta((string) $project['status']);
$fmtRp = static fn (float $v): string => 'Rp ' . number_format($v, 0, ',', '.');
?>

<div class="card border-0 shadow-sm rounded-3 mb-4">
    <div class="card-body p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
            <div>
                <div class="d-flex align-items-center gap-2 mb-1">
                    <span class="font-monospace small text-muted"><?= esc($project['code'] ?: '-') ?></span>
                    <span class="badge <?= esc($st['class']) ?>"><?= esc($st['label']) ?></span>
                </div>
                <h5 class="fw-bold text-dark mb-1"><?= esc($project['name']) ?></h5>
                <div class="small text-muted">
                    <i class="bi bi-building me-1"></i><strong><?= esc($project['client_name'] ?? '-') ?></strong>
                    <?php if (! empty($project['client_pic'])): ?> &bull; PIC: <?= esc($project['client_pic']) ?><?php endif; ?>
                    <?php if (! empty($project['client_phone'])): ?> &bull; <?= esc($project['client_phone']) ?><?php endif; ?>
                </div>
                <?php if (! empty($project['description'])): ?>
                    <p class="small text-secondary mt-2 mb-0"><?= nl2br(esc($project['description'])) ?></p>
                <?php endif; ?>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <?php if (can_do('quotation', 'create')): ?>
                    <a href="<?= base_url('quotation/create?project_id=' . $project['id']) ?>" class="btn btn-primary btn-sm">
                        <i class="bi bi-file-earmark-plus me-1"></i>Buat Penawaran
                    </a>
                <?php endif; ?>
                <?php if (can_do('invoice', 'create')): ?>
                    <a href="<?= base_url('invoice/create?project_id=' . $project['id']) ?>" class="btn btn-outline-primary btn-sm">
                        <i class="bi bi-receipt me-1"></i>Buat Invoice
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Ringkasan Keuangan Project -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-3 h-100"><div class="card-body">
            <div class="text-muted small">Penawaran Deal</div>
            <div class="fs-5 fw-bold text-primary"><?= esc($fmtRp((float) $dealTotal)) ?></div>
        </div></div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-3 h-100"><div class="card-body">
            <div class="text-muted small">Total Ditagihkan</div>
            <div class="fs-5 fw-bold text-dark"><?= esc($fmtRp((float) $totalInvoiced)) ?></div>
        </div></div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-3 h-100"><div class="card-body">
            <div class="text-muted small">Total Terbayar</div>
            <div class="fs-5 fw-bold text-success"><?= esc($fmtRp((float) $totalPaid)) ?></div>
        </div></div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-3 h-100"><div class="card-body">
            <div class="text-muted small">Sisa Tagihan</div>
            <div class="fs-5 fw-bold <?= $totalBalance > 0 ? 'text-danger' : 'text-success' ?>"><?= esc($fmtRp((float) $totalBalance)) ?></div>
        </div></div>
    </div>
</div>

<!-- Daftar Penawaran Harga -->
<div class="card border-0 shadow-sm rounded-3 overflow-hidden mb-4">
    <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between">
        <h6 class="mb-0 fw-bold"><i class="bi bi-file-earmark-richtext text-primary me-2"></i>Penawaran Harga (<?= count($quotations) ?>)</h6>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light text-uppercase text-muted" style="font-size:0.73rem;">
                <tr>
                    <th class="ps-3">Nomor</th>
                    <th>Tanggal</th>
                    <th class="text-center">Rev</th>
                    <th class="text-end">Total</th>
                    <th class="text-center">TTD</th>
                    <th class="text-center">Status</th>
                    <th class="text-center pe-3">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($quotations)): ?>
                    <tr><td colspan="7" class="text-center py-4 text-muted">Belum ada penawaran harga untuk project ini.</td></tr>
                <?php else: ?>
                    <?php foreach ($quotations as $q):
                        $qs = DocumentService::quotationStatusMeta((string) $q['status']);
                    ?>
                        <tr>
                            <td class="ps-3">
                                <a href="<?= base_url('quotation/detail/' . $q['id']) ?>" class="fw-bold font-monospace text-decoration-none"><?= esc($q['quote_number']) ?></a>
                                <?php if (! empty($q['title'])): ?><div class="text-muted"><?= esc($q['title']) ?></div><?php endif; ?>
                            </td>
                            <td><?= esc(date('d M Y', strtotime($q['quote_date']))) ?></td>
                            <td class="text-center"><span class="badge bg-light text-dark border">R<?= (int) $q['revision_no'] ?></span></td>
                            <td class="text-end fw-bold"><?= esc($fmtRp((float) $q['total_amount'])) ?></td>
                            <td class="text-center">
                                <span class="badge <?= ! empty($q['owner_signed_at']) ? 'bg-success-subtle text-success' : 'bg-light text-muted border' ?>" title="Owner">O</span>
                                <span class="badge <?= ! empty($q['client_signed_at']) ? 'bg-success-subtle text-success' : 'bg-light text-muted border' ?>" title="Client">C</span>
                            </td>
                            <td class="text-center"><span class="badge <?= esc($qs['class']) ?>"><?= esc($qs['label']) ?></span></td>
                            <td class="text-center pe-3">
                                <div class="btn-group btn-group-sm">
                                    <a href="<?= base_url('quotation/detail/' . $q['id']) ?>" class="btn btn-outline-primary" title="Detail"><i class="bi bi-eye"></i></a>
                                    <a href="<?= base_url('quotation/print/' . $q['id']) ?>" target="_blank" class="btn btn-outline-secondary" title="Cetak PDF"><i class="bi bi-printer"></i></a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Daftar Invoice -->
<div class="card border-0 shadow-sm rounded-3 overflow-hidden mb-4">
    <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between">
        <h6 class="mb-0 fw-bold"><i class="bi bi-receipt-cutoff text-primary me-2"></i>Invoice &amp; Termin (<?= count($invoices) ?>)</h6>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light text-uppercase text-muted" style="font-size:0.73rem;">
                <tr>
                    <th class="ps-3">Nomor</th>
                    <th>Termin</th>
                    <th>Tanggal</th>
                    <th class="text-end">Total</th>
                    <th class="text-end">Terbayar</th>
                    <th class="text-center">TTD</th>
                    <th class="text-center">Status Dokumen</th>
                    <th class="text-center">Status Bayar</th>
                    <th class="text-center pe-3">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($invoices)): ?>
                    <tr><td colspan="9" class="text-center py-4 text-muted">Belum ada invoice untuk project ini.</td></tr>
                <?php else: ?>
                    <?php foreach ($invoices as $inv):
                        $is = DocumentService::invoiceStatusMeta((string) $inv['status']);
                        $ps = DocumentService::invoicePaymentStatusMeta((string) ($inv['payment_status'] ?? 'unpaid'));
                    ?>
                        <tr>
                            <td class="ps-3">
                                <a href="<?= base_url('invoice/detail/' . $inv['id']) ?>" class="fw-bold font-monospace text-decoration-none"><?= esc($inv['invoice_number']) ?></a>
                                <?php if (! empty($inv['title'])): ?><div class="text-muted"><?= esc($inv['title']) ?></div><?php endif; ?>
                            </td>
                            <td><?= esc($inv['term_label'] ?: '-') ?></td>
                            <td><?= esc(date('d M Y', strtotime($inv['invoice_date']))) ?></td>
                            <td class="text-end fw-bold"><?= esc($fmtRp((float) $inv['total_amount'])) ?></td>
                            <td class="text-end text-success fw-semibold"><?= esc($fmtRp((float) $inv['paid_amount'])) ?></td>
                            <td class="text-center">
                                <span class="badge <?= ! empty($inv['owner_signed_at']) ? 'bg-success-subtle text-success' : 'bg-light text-muted border' ?>" title="Owner">O</span>
                                <span class="badge <?= ! empty($inv['client_signed_at']) ? 'bg-success-subtle text-success' : 'bg-light text-muted border' ?>" title="Client">C</span>
                            </td>
                            <td class="text-center"><span class="badge <?= esc($is['class']) ?>"><?= esc($is['label']) ?></span></td>
                            <td class="text-center"><span class="badge <?= esc($ps['class']) ?>"><?= esc($ps['label']) ?></span></td>
                            <td class="text-center pe-3">
                                <div class="btn-group btn-group-sm">
                                    <a href="<?= base_url('invoice/detail/' . $inv['id']) ?>" class="btn btn-outline-primary" title="Detail"><i class="bi bi-eye"></i></a>
                                    <a href="<?= base_url('invoice/print/' . $inv['id']) ?>" target="_blank" class="btn btn-outline-secondary" title="Cetak PDF"><i class="bi bi-printer"></i></a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
