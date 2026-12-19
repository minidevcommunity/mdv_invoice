<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?>Penawaran Harga<?= $this->endSection() ?>
<?= $this->section('page_heading') ?>Penawaran Harga (Quotation)<?= $this->endSection() ?>

<?= $this->section('breadcrumb') ?>
    <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>" class="text-decoration-none">Dashboard</a></li>
    <li class="breadcrumb-item active">Penawaran</li>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
use App\Services\DocumentService;

$canCreate = can_do('quotation', 'create');
$canEdit   = can_do('quotation', 'edit');
$canRevise = can_do('quotation', 'revise');
$canPrint  = can_do('quotation', 'print');
$canDelete = can_do('quotation', 'delete');
$fmtRp     = static fn (float $v): string => 'Rp ' . number_format($v, 0, ',', '.');

$clientOpts = ['' => 'Semua Client'];
foreach ($clients as $cl) {
    $clientOpts[(string) $cl['id']] = $cl['name'];
}
$actCnt = 0;
if ($search !== '') $actCnt++;
if ($selectedClient > 0) $actCnt++;
if ($selectedStatus !== '') $actCnt++;
?>

<?= view('partials/_filter_accordion', [
    'id'          => 'Quotation',
    'title'       => 'Filter Penawaran',
    'action'      => base_url('quotation'),
    'activeCount' => $actCnt,
    'fields'      => [
        ['type' => 'text', 'col' => 'col-12 col-md-4', 'label' => 'Kata Kunci', 'name' => 'q', 'value' => $search, 'placeholder' => 'Cari nomor, judul, client, project...'],
        ['type' => 'select', 'col' => 'col-6 col-md-4', 'label' => 'Client', 'name' => 'client_id', 'value' => $selectedClient > 0 ? (string) $selectedClient : '', 'placeholder' => 'Semua Client', 'options' => $clientOpts],
        ['type' => 'select', 'col' => 'col-6 col-md-2', 'label' => 'Status', 'name' => 'status', 'value' => $selectedStatus, 'placeholder' => 'Semua Status', 'options' => array_merge(['' => 'Semua Status'], $statuses)],
    ],
]) ?>

<div class="card border-0 shadow-sm rounded-3 overflow-hidden mb-4">
    <div class="card-header bg-white py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <h6 class="mb-0 fw-bold text-dark">Daftar Penawaran Harga</h6>
        <?php if ($canCreate): ?>
            <a href="<?= base_url('quotation/create') ?>" class="btn btn-primary btn-sm px-3">
                <i class="bi bi-plus-lg me-1"></i>Buat Penawaran
            </a>
        <?php endif; ?>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light text-uppercase text-muted" style="font-size:0.73rem;">
                <tr>
                    <th class="ps-3">Nomor &amp; Judul</th>
                    <th>Client / Project</th>
                    <th>Tanggal</th>
                    <th class="text-end">Total</th>
                    <th class="text-center">TTD</th>
                    <th class="text-center">Status</th>
                    <th class="text-center pe-3" style="width:170px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($quotations)): ?>
                    <tr><td colspan="7" class="text-center py-5 text-muted">Belum ada penawaran harga.</td></tr>
                <?php else: ?>
                    <?php foreach ($quotations as $q):
                        $qs = DocumentService::quotationStatusMeta((string) $q['status']);
                    ?>
                        <tr>
                            <td class="ps-3">
                                <a href="<?= base_url('quotation/detail/' . $q['id']) ?>" class="fw-bold font-monospace text-decoration-none"><?= esc($q['quote_number']) ?></a>
                                <?php if ((int) $q['revision_no'] > 0): ?>
                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle ms-1" style="font-size:0.64rem;">R<?= (int) $q['revision_no'] ?></span>
                                <?php endif; ?>
                                <div class="text-muted"><?= esc($q['title'] ?: '-') ?></div>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark"><?= esc($q['client_name'] ?? '-') ?></div>
                                <a href="<?= base_url('project/detail/' . $q['project_id']) ?>" class="text-muted text-decoration-none" style="font-size:0.74rem;"><?= esc($q['project_name'] ?? '-') ?></a>
                            </td>
                            <td>
                                <div><?= esc(date('d M Y', strtotime($q['quote_date']))) ?></div>
                                <?php if (! empty($q['valid_until'])): ?>
                                    <small class="text-muted">s/d <?= esc(date('d M Y', strtotime($q['valid_until']))) ?></small>
                                <?php endif; ?>
                            </td>
                            <td class="text-end fw-bold text-dark"><?= esc($fmtRp((float) $q['total_amount'])) ?></td>
                            <td class="text-center">
                                <span class="badge <?= ! empty($q['owner_signed_at']) ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-light text-muted border' ?>" title="Owner: <?= ! empty($q['owner_signed_at']) ? 'Sudah TTD' : 'Belum' ?>">O</span>
                                <span class="badge <?= ! empty($q['client_signed_at']) ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-light text-muted border' ?>" title="Client: <?= ! empty($q['client_signed_at']) ? 'Sudah TTD' : 'Belum' ?>">C</span>
                            </td>
                            <td class="text-center"><span class="badge <?= esc($qs['class']) ?>"><?= esc($qs['label']) ?></span></td>
                            <td class="text-center pe-3">
                                <div class="btn-group btn-group-sm">
                                    <a href="<?= base_url('quotation/detail/' . $q['id']) ?>" class="btn btn-outline-primary" title="Detail & Link TTD"><i class="bi bi-eye"></i></a>
                                    <?php if ($canEdit): ?>
                                        <a href="<?= base_url('quotation/edit/' . $q['id']) ?>" class="btn btn-outline-secondary" title="Edit"><i class="bi bi-pencil"></i></a>
                                    <?php endif; ?>
                                    <?php if ($canRevise): ?>
                                        <a href="<?= base_url('quotation/create?copy_from=' . $q['id']) ?>" class="btn btn-outline-info" title="Copy ke Project Lain"><i class="bi bi-files"></i></a>
                                    <?php endif; ?>
                                    <?php if ($canPrint): ?>
                                        <a href="<?= base_url('quotation/print/' . $q['id']) ?>" target="_blank" class="btn btn-outline-dark" title="Cetak PDF"><i class="bi bi-printer"></i></a>
                                    <?php endif; ?>
                                    <?php if ($canDelete): ?>
                                        <form action="<?= base_url('quotation/delete/' . $q['id']) ?>" method="post" class="d-inline" onsubmit="return confirm('Hapus penawaran <?= esc($q['quote_number']) ?>?')">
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
