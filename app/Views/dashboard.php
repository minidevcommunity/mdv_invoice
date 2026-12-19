<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?>Dashboard<?= $this->endSection() ?>
<?= $this->section('page_heading') ?>Dashboard<?= $this->endSection() ?>

<?= $this->section('breadcrumb') ?>
    <li class="breadcrumb-item active">Dashboard</li>
<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<style>
    .dash-card {
        border-radius: 14px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
        overflow: hidden;
    }
    .dash-stat-card {
        border-radius: 14px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        padding: 1.1rem 1.2rem;
        height: 100%;
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }
    .dash-stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.05);
    }
    .dash-icon-box {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
        flex-shrink: 0;
    }
    .dash-quick-link {
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 0.78rem 0.95rem;
        background: #ffffff;
        color: #1e293b;
        text-decoration: none;
        display: flex;
        align-items: center;
        gap: 0.75rem;
        transition: border-color 0.15s ease, background-color 0.15s ease;
    }
    .dash-quick-link:hover {
        border-color: #93c5fd;
        background: #f8fafc;
        color: #1d4ed8;
    }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
use App\Services\DocumentService;

$storeName = (string) ($storeSettings['store_name'] ?? 'MDV Invoice');
$userName  = (string) (session()->get('name') ?? session()->get('username') ?? 'User');
$userRoles = current_user_roles();
$fmtRp     = static fn (float $v): string => 'Rp ' . number_format($v, 0, ',', '.');
?>

<!-- Greeting Banner -->
<div class="dash-card p-4 mb-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div>
            <div class="mb-2">
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1 text-uppercase" style="font-size: 0.7rem;">
                    <i class="bi bi-person-badge me-1"></i><?= esc(implode(', ', $userRoles)) ?>
                </span>
            </div>
            <h5 class="fw-bold text-dark mb-1">Selamat Datang, <?= esc($userName) ?>!</h5>
            <p class="text-muted small mb-0">
                <?= esc($storeName) ?> &mdash; <?= number_format((int) ($totalClients ?? 0)) ?> Client &bull; <?= number_format((int) ($totalProjects ?? 0)) ?> Project &bull; <?= number_format((int) ($activeUsers ?? 0)) ?> User Aktif
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <?php if (can_do('quotation', 'create')): ?>
                <a href="<?= base_url('quotation/create') ?>" class="btn btn-primary btn-sm px-3"><i class="bi bi-file-earmark-plus me-1"></i>Penawaran Baru</a>
            <?php endif; ?>
            <?php if (can_do('invoice', 'create')): ?>
                <a href="<?= base_url('invoice/create') ?>" class="btn btn-outline-primary btn-sm px-3"><i class="bi bi-receipt me-1"></i>Invoice Baru</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Summary Billing Cards -->
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="dash-stat-card d-flex align-items-center gap-3">
            <div class="dash-icon-box bg-info-subtle text-info-emphasis"><i class="bi bi-file-earmark-check"></i></div>
            <div>
                <div class="text-muted small fw-medium">Penawaran Deal (<?= (int) ($quoteDealCount ?? 0) ?>)</div>
                <div class="fs-5 fw-bold text-dark"><?= esc($fmtRp((float) ($quoteDealTotal ?? 0))) ?></div>
                <small class="text-muted" style="font-size:0.72rem;"><?= (int) ($quoteSentCount ?? 0) ?> menunggu respons</small>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="dash-stat-card d-flex align-items-center gap-3">
            <div class="dash-icon-box bg-primary-subtle text-primary"><i class="bi bi-receipt-cutoff"></i></div>
            <div>
                <div class="text-muted small fw-medium">Total Tagihan Invoice</div>
                <div class="fs-5 fw-bold text-dark"><?= esc($fmtRp((float) ($invTotalAmount ?? 0))) ?></div>
                <small class="text-muted" style="font-size:0.72rem;"><?= (int) ($invUnpaidCount ?? 0) ?> invoice aktif</small>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="dash-stat-card d-flex align-items-center gap-3">
            <div class="dash-icon-box bg-success-subtle text-success"><i class="bi bi-cash-stack"></i></div>
            <div>
                <div class="text-muted small fw-medium">Sudah Dibayar</div>
                <div class="fs-5 fw-bold text-success"><?= esc($fmtRp((float) ($invPaidAmount ?? 0))) ?></div>
                <small class="text-muted" style="font-size:0.72rem;">Pembayaran tercatat</small>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="dash-stat-card d-flex align-items-center gap-3">
            <div class="dash-icon-box bg-danger-subtle text-danger"><i class="bi bi-hourglass-split"></i></div>
            <div>
                <div class="text-muted small fw-medium">Sisa Belum Dibayar</div>
                <div class="fs-5 fw-bold <?= ((float) ($invBalance ?? 0)) > 0 ? 'text-danger' : 'text-success' ?>"><?= esc($fmtRp((float) ($invBalance ?? 0))) ?></div>
                <small class="text-muted" style="font-size:0.72rem;">Piutang berjalan</small>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <!-- Penawaran Terbaru -->
    <div class="col-12 col-xl-6">
        <div class="dash-card h-100">
            <div class="px-4 py-3 border-bottom d-flex align-items-center justify-content-between">
                <h6 class="mb-0 fw-bold text-dark"><i class="bi bi-file-earmark-richtext text-primary me-2"></i>Penawaran Terbaru</h6>
                <?php if (can_do('quotation', 'view')): ?>
                    <a href="<?= base_url('quotation') ?>" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size: 0.75rem;">Lihat Semua</a>
                <?php endif; ?>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light text-uppercase text-muted" style="font-size:0.72rem;">
                        <tr><th class="ps-4">Nomor &amp; Client</th><th class="text-end">Total</th><th class="text-center pe-4">Status</th></tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentQuotes)): ?>
                            <tr><td colspan="3" class="text-center py-4 text-muted">Belum ada penawaran.</td></tr>
                        <?php else: ?>
                            <?php foreach ($recentQuotes as $rq):
                                $qs = DocumentService::quotationStatusMeta((string) $rq['status']);
                            ?>
                                <tr>
                                    <td class="ps-4">
                                        <a href="<?= base_url('quotation/detail/' . $rq['id']) ?>" class="fw-bold font-monospace text-decoration-none"><?= esc($rq['quote_number']) ?></a>
                                        <div class="text-muted" style="font-size:0.74rem;"><?= esc($rq['client_name'] ?? '-') ?></div>
                                    </td>
                                    <td class="text-end fw-semibold"><?= esc($fmtRp((float) $rq['total_amount'])) ?></td>
                                    <td class="text-center pe-4"><span class="badge <?= esc($qs['class']) ?>"><?= esc($qs['label']) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Invoice Terbaru -->
    <div class="col-12 col-xl-6">
        <div class="dash-card h-100">
            <div class="px-4 py-3 border-bottom d-flex align-items-center justify-content-between">
                <h6 class="mb-0 fw-bold text-dark"><i class="bi bi-receipt-cutoff text-primary me-2"></i>Invoice Terbaru</h6>
                <?php if (can_do('invoice', 'view')): ?>
                    <a href="<?= base_url('invoice') ?>" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size: 0.75rem;">Lihat Semua</a>
                <?php endif; ?>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light text-uppercase text-muted" style="font-size:0.72rem;">
                        <tr><th class="ps-4">Nomor &amp; Client</th><th class="text-end">Total</th><th class="text-center">Dokumen</th><th class="text-center pe-4">Pembayaran</th></tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentInvoices)): ?>
                            <tr><td colspan="4" class="text-center py-4 text-muted">Belum ada invoice.</td></tr>
                        <?php else: ?>
                            <?php foreach ($recentInvoices as $ri):
                                $is = DocumentService::invoiceStatusMeta((string) $ri['status']);
                                $ps = DocumentService::invoicePaymentStatusMeta((string) ($ri['payment_status'] ?? 'unpaid'));
                            ?>
                                <tr>
                                    <td class="ps-4">
                                        <a href="<?= base_url('invoice/detail/' . $ri['id']) ?>" class="fw-bold font-monospace text-decoration-none"><?= esc($ri['invoice_number']) ?></a>
                                        <div class="text-muted" style="font-size:0.74rem;"><?= esc($ri['client_name'] ?? '-') ?></div>
                                    </td>
                                    <td class="text-end fw-semibold"><?= esc($fmtRp((float) $ri['total_amount'])) ?></td>
                                    <td class="text-center"><span class="badge <?= esc($is['class']) ?>"><?= esc($is['label']) ?></span></td>
                                    <td class="text-center pe-4"><span class="badge <?= esc($ps['class']) ?>"><?= esc($ps['label']) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Akses Cepat & Info Sistem -->
<div class="row g-3">
    <div class="col-12 col-lg-7">
        <div class="dash-card h-100">
            <div class="px-4 py-3 border-bottom"><h6 class="mb-0 fw-bold text-dark"><i class="bi bi-lightning-charge text-primary me-2"></i>Akses Cepat</h6></div>
            <div class="p-3 row g-2">
                <?php if (can_do('client', 'view')): ?>
                    <div class="col-12 col-sm-6">
                        <a href="<?= base_url('client') ?>" class="dash-quick-link">
                            <div class="dash-icon-box bg-primary-subtle text-primary" style="width:36px;height:36px;font-size:1rem;"><i class="bi bi-building"></i></div>
                            <div><div class="fw-semibold small">Client</div><div class="text-muted" style="font-size:0.72rem;">Kelola data klien</div></div>
                        </a>
                    </div>
                <?php endif; ?>
                <?php if (can_do('project', 'view')): ?>
                    <div class="col-12 col-sm-6">
                        <a href="<?= base_url('project') ?>" class="dash-quick-link">
                            <div class="dash-icon-box bg-info-subtle text-info-emphasis" style="width:36px;height:36px;font-size:1rem;"><i class="bi bi-kanban"></i></div>
                            <div><div class="fw-semibold small">Project</div><div class="text-muted" style="font-size:0.72rem;">Kelola penawaran &amp; invoice</div></div>
                        </a>
                    </div>
                <?php endif; ?>
                <?php if (can_do('feature_catalog', 'view')): ?>
                    <div class="col-12 col-sm-6">
                        <a href="<?= base_url('feature-catalog') ?>" class="dash-quick-link">
                            <div class="dash-icon-box bg-success-subtle text-success" style="width:36px;height:36px;font-size:1rem;"><i class="bi bi-layers"></i></div>
                            <div><div class="fw-semibold small">Katalog Fitur</div><div class="text-muted" style="font-size:0.72rem;">Template fitur reusable</div></div>
                        </a>
                    </div>
                <?php endif; ?>
                <?php if (can_do('store_setting', 'view')): ?>
                    <div class="col-12 col-sm-6">
                        <a href="<?= base_url('store-setting?tab=bank') ?>" class="dash-quick-link">
                            <div class="dash-icon-box bg-warning-subtle text-warning-emphasis" style="width:36px;height:36px;font-size:1rem;"><i class="bi bi-bank"></i></div>
                            <div><div class="fw-semibold small">Rekening &amp; T&amp;C</div><div class="text-muted" style="font-size:0.72rem;">Info bank &amp; template</div></div>
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-5">
        <div class="dash-card h-100">
            <div class="px-4 py-3 border-bottom d-flex align-items-center justify-content-between">
                <h6 class="mb-0 fw-bold text-dark"><i class="bi bi-people text-primary me-2"></i>Pengguna Sistem</h6>
                <span class="badge <?= esc($subStatus['badge_class'] ?? 'bg-secondary-subtle text-secondary') ?> rounded-pill"><?= esc($subStatus['label'] ?? 'Belum Diatur') ?></span>
            </div>
            <div class="p-3 row g-2 text-center">
                <div class="col-4"><div class="p-2 rounded bg-light"><div class="fs-5 fw-bold text-dark"><?= (int) $totalUsers ?></div><div class="text-muted" style="font-size:0.72rem;">Total</div></div></div>
                <div class="col-4"><div class="p-2 rounded bg-light"><div class="fs-5 fw-bold text-success"><?= (int) $activeUsers ?></div><div class="text-muted" style="font-size:0.72rem;">Aktif</div></div></div>
                <div class="col-4"><div class="p-2 rounded bg-light"><div class="fs-5 fw-bold text-primary"><?= (int) $totalRoles ?></div><div class="text-muted" style="font-size:0.72rem;">Role</div></div></div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
