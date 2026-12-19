<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?>Invoice<?= $this->endSection() ?>
<?= $this->section('page_heading') ?>Daftar Invoice<?= $this->endSection() ?>

<?= $this->section('breadcrumb') ?>
    <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>" class="text-decoration-none">Dashboard</a></li>
    <li class="breadcrumb-item active">Invoice</li>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
use App\Services\DocumentService;

$canCreate = can_do('invoice', 'create');
$canEdit   = can_do('invoice', 'edit');
$canPrint  = can_do('invoice', 'print');
$canDelete = can_do('invoice', 'delete');
$fmtRp     = static fn (float $v): string => 'Rp ' . number_format($v, 0, ',', '.');

$clientOpts = ['' => 'Semua Client'];
foreach ($clients as $cl) {
    $clientOpts[(string) $cl['id']] = $cl['name'];
}
$actCnt = 0;
if ($search !== '') $actCnt++;
if ($selectedClient > 0) $actCnt++;
if ($selectedStatus !== '') $actCnt++;
if (($selectedPaymentStatus ?? '') !== '') $actCnt++;
?>

<div class="row g-3 mb-4">
    <div class="col-12 col-sm-4">
        <div class="card border-0 shadow-sm rounded-3 h-100"><div class="card-body">
            <div class="text-muted small">Total Tagihan (Aktif)</div>
            <div class="fs-5 fw-bold text-dark"><?= esc($fmtRp((float) $totalTagihan)) ?></div>
        </div></div>
    </div>
    <div class="col-12 col-sm-4">
        <div class="card border-0 shadow-sm rounded-3 h-100"><div class="card-body">
            <div class="text-muted small">Total Terbayar</div>
            <div class="fs-5 fw-bold text-success"><?= esc($fmtRp((float) $totalPaid)) ?></div>
        </div></div>
    </div>
    <div class="col-12 col-sm-4">
        <div class="card border-0 shadow-sm rounded-3 h-100"><div class="card-body">
            <div class="text-muted small">Sisa Belum Dibayar</div>
            <div class="fs-5 fw-bold <?= $totalBalance > 0 ? 'text-danger' : 'text-success' ?>"><?= esc($fmtRp((float) $totalBalance)) ?></div>
        </div></div>
    </div>
</div>

<?= view('partials/_filter_accordion', [
    'id'          => 'Invoice',
    'title'       => 'Filter Invoice',
    'action'      => base_url('invoice'),
    'activeCount' => $actCnt,
    'fields'      => [
        ['type' => 'text', 'col' => 'col-12 col-md-4', 'label' => 'Kata Kunci', 'name' => 'q', 'value' => $search, 'placeholder' => 'Cari nomor, judul, termin, client...'],
        ['type' => 'select', 'col' => 'col-6 col-md-3', 'label' => 'Client', 'name' => 'client_id', 'value' => $selectedClient > 0 ? (string) $selectedClient : '', 'placeholder' => 'Semua Client', 'options' => $clientOpts],
        ['type' => 'select', 'col' => 'col-6 col-md-2', 'label' => 'Status Dokumen', 'name' => 'status', 'value' => $selectedStatus, 'placeholder' => 'Semua', 'options' => array_merge(['' => 'Semua'], $statuses)],
        ['type' => 'select', 'col' => 'col-6 col-md-3', 'label' => 'Status Pembayaran', 'name' => 'payment_status', 'value' => (string) ($selectedPaymentStatus ?? ''), 'placeholder' => 'Semua', 'options' => array_merge(['' => 'Semua'], $paymentStatuses ?? [])],
    ],
]) ?>

<div class="card border-0 shadow-sm rounded-3 overflow-hidden mb-4">
    <div class="card-header bg-white py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <h6 class="mb-0 fw-bold text-dark">Daftar Invoice</h6>
        <?php if ($canCreate): ?>
            <a href="<?= base_url('invoice/create') ?>" class="btn btn-primary btn-sm px-3">
                <i class="bi bi-plus-lg me-1"></i>Buat Invoice
            </a>
        <?php endif; ?>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light text-uppercase text-muted" style="font-size:0.73rem;">
                <tr>
                    <th class="ps-3">Nomor &amp; Termin</th>
                    <th>Client / Project</th>
                    <th>Tanggal</th>
                    <th class="text-end">Total</th>
                    <th class="text-end">Terbayar / Sisa</th>
                    <th class="text-center">TTD</th>
                    <th class="text-center">Status Dokumen</th>
                    <th class="text-center">Status Pembayaran</th>
                    <th class="text-center pe-3" style="width:165px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($invoices)): ?>
                    <tr><td colspan="9" class="text-center py-5 text-muted">Belum ada invoice.</td></tr>
                <?php else: ?>
                    <?php foreach ($invoices as $inv):
                        $is      = DocumentService::invoiceStatusMeta((string) $inv['status']);
                        $ps      = DocumentService::invoicePaymentStatusMeta((string) ($inv['payment_status'] ?? 'unpaid'));
                        $balance = max(0.0, (float) $inv['total_amount'] - (float) $inv['paid_amount']);
                    ?>
                        <tr>
                            <td class="ps-3">
                                <a href="<?= base_url('invoice/detail/' . $inv['id']) ?>" class="fw-bold font-monospace text-decoration-none"><?= esc($inv['invoice_number']) ?></a>
                                <?php if (! empty($inv['term_label'])): ?>
                                    <span class="badge bg-light text-dark border ms-1" style="font-size:0.65rem;"><?= esc($inv['term_label']) ?></span>
                                <?php endif; ?>
                                <div class="text-muted"><?= esc($inv['title'] ?: '-') ?></div>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark"><?= esc($inv['client_name'] ?? '-') ?></div>
                                <a href="<?= base_url('project/detail/' . $inv['project_id']) ?>" class="text-muted text-decoration-none" style="font-size:0.74rem;"><?= esc($inv['project_name'] ?? '-') ?></a>
                            </td>
                            <td>
                                <div><?= esc(date('d M Y', strtotime($inv['invoice_date']))) ?></div>
                                <?php if (! empty($inv['due_date'])): ?>
                                    <small class="text-muted">JT: <?= esc(date('d M Y', strtotime($inv['due_date']))) ?></small>
                                <?php endif; ?>
                            </td>
                            <td class="text-end fw-bold text-dark"><?= esc($fmtRp((float) $inv['total_amount'])) ?></td>
                            <td class="text-end">
                                <div class="text-success fw-semibold"><?= esc($fmtRp((float) $inv['paid_amount'])) ?></div>
                                <?php if ($balance > 0 && $inv['status'] !== 'cancelled'): ?>
                                    <div class="text-danger" style="font-size:0.73rem;">Sisa: <?= esc($fmtRp($balance)) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <span class="badge <?= ! empty($inv['owner_signed_at']) ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-light text-muted border' ?>" title="Owner: <?= ! empty($inv['owner_signed_at']) ? 'Sudah TTD' : 'Belum' ?>">O</span>
                                <span class="badge <?= ! empty($inv['client_signed_at']) ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-light text-muted border' ?>" title="Client: <?= ! empty($inv['client_signed_at']) ? 'Sudah TTD' : 'Belum' ?>">C</span>
                            </td>
                            <td class="text-center"><span class="badge <?= esc($is['class']) ?>"><?= esc($is['label']) ?></span></td>
                            <td class="text-center"><span class="badge <?= esc($ps['class']) ?>"><?= esc($ps['label']) ?></span></td>
                            <td class="text-center pe-3">
                                <div class="btn-group btn-group-sm">
                                    <a href="<?= base_url('invoice/detail/' . $inv['id']) ?>" class="btn btn-outline-primary" title="Detail & Pembayaran"><i class="bi bi-eye"></i></a>
                                    <?php if ($canEdit): ?>
                                        <a href="<?= base_url('invoice/edit/' . $inv['id']) ?>" class="btn btn-outline-secondary" title="Edit"><i class="bi bi-pencil"></i></a>
                                    <?php endif; ?>
                                    <?php if ($canPrint): ?>
                                        <a href="<?= base_url('invoice/print/' . $inv['id']) ?>" target="_blank" class="btn btn-outline-dark" title="Cetak PDF"><i class="bi bi-printer"></i></a>
                                    <?php endif; ?>
                                    <?php if ($canDelete): ?>
                                        <form action="<?= base_url('invoice/delete/' . $inv['id']) ?>" method="post" class="d-inline" onsubmit="return confirm('Hapus invoice <?= esc($inv['invoice_number']) ?>?')">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-outline-danger btn-sm rounded-0 rounded-end" title="Hapus"><i class="bi bi-trash"></i></button>
                                        </form>
                                    <?php endif; ?>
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
