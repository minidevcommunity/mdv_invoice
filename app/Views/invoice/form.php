<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?><?= $isEdit ? 'Edit Invoice' : 'Buat Invoice' ?><?= $this->endSection() ?>
<?= $this->section('page_heading') ?><?= $isEdit ? 'Edit Invoice' : 'Buat Invoice Baru' ?><?= $this->endSection() ?>

<?= $this->section('breadcrumb') ?>
    <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>" class="text-decoration-none">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="<?= base_url('invoice') ?>" class="text-decoration-none">Invoice</a></li>
    <li class="breadcrumb-item active"><?= $isEdit ? esc($doc['invoice_number']) : 'Buat Baru' ?></li>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$actionUrl = $isEdit ? base_url('invoice/update/' . $doc['id']) : base_url('invoice/store');
?>

<?php if (! $isEdit && ! empty($allInvoices)): ?>
    <div class="card border-0 shadow-sm rounded-3 mb-3 bg-primary-subtle bg-opacity-25">
        <div class="card-body py-2 px-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="small fw-semibold text-primary">
                <i class="bi bi-files me-1"></i>Salin item dari invoice lain?
            </div>
            <form method="get" action="<?= base_url('invoice/create') ?>" class="d-flex align-items-center gap-2">
                <?php if (! empty($doc['project_id'])): ?>
                    <input type="hidden" name="project_id" value="<?= (int) $doc['project_id'] ?>">
                <?php endif; ?>
                <select name="copy_from" class="form-select form-select-sm select2" style="min-width:260px;">
                    <option value="">-- Pilih Invoice Sumber --</option>
                    <?php foreach ($allInvoices as $ai): ?>
                        <option value="<?= $ai['id'] ?>" <?= (int) $copyFrom === (int) $ai['id'] ? 'selected' : '' ?>>
                            <?= esc($ai['invoice_number']) ?> — <?= esc($ai['client_name']) ?> / <?= esc($ai['project_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-sm btn-primary text-nowrap"><i class="bi bi-download me-1"></i>Salin</button>
            </form>
        </div>
    </div>
<?php endif; ?>

<form action="<?= $actionUrl ?>" method="post" id="invoiceForm">
    <?= csrf_field() ?>
    <?php if (! empty($doc['quotation_id'])): ?>
        <input type="hidden" name="quotation_id" value="<?= (int) $doc['quotation_id'] ?>">
    <?php endif; ?>

    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-header bg-white py-3">
            <h6 class="mb-0 fw-bold"><i class="bi bi-receipt text-primary me-2"></i>Informasi Invoice</h6>
        </div>
        <div class="card-body p-4">
            <div class="row g-3">
                <div class="col-12 col-lg-6 position-relative">
                    <label class="form-label small fw-semibold">Project (Client) <span class="text-danger">*</span></label>
                    <select name="project_id" class="form-select select2" required>
                        <option value="">Pilih Project...</option>
                        <?php foreach ($projects as $pr): ?>
                            <option value="<?= $pr['id'] ?>" <?= (int) ($doc['project_id'] ?? 0) === (int) $pr['id'] ? 'selected' : '' ?>>
                                <?= esc($pr['client_name']) ?> — <?= esc($pr['name']) ?> (<?= esc($pr['code']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-lg-3">
                    <label class="form-label small fw-semibold">Nomor Invoice <span class="text-danger">*</span></label>
                    <input type="text" name="invoice_number" value="<?= esc(old('invoice_number', $doc['invoice_number'])) ?>" class="form-control font-monospace" required>
                </div>
                <div class="col-12 col-sm-6 col-lg-3">
                    <label class="form-label small fw-semibold">Status Dokumen</label>
                    <select name="status" class="form-select">
                        <?php foreach ($statuses as $sk => $sl): ?>
                            <option value="<?= esc($sk) ?>" <?= (string) old('status', $doc['status']) === $sk ? 'selected' : '' ?>><?= esc($sl) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($isEdit):
                        $payMeta = \App\Services\DocumentService::invoicePaymentStatusMeta((string) ($doc['payment_status'] ?? 'unpaid'));
                    ?>
                        <div class="small text-muted mt-1">
                            Status Pembayaran: <span class="badge <?= esc($payMeta['class']) ?>"><?= esc($payMeta['label']) ?></span>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="col-12 col-lg-4">
                    <label class="form-label small fw-semibold">Judul Invoice</label>
                    <input type="text" name="title" value="<?= esc(old('title', $doc['title'] ?? '')) ?>" class="form-control" placeholder="Invoice Pembuatan Aplikasi Web ...">
                </div>
                <div class="col-12 col-sm-4 col-lg-2">
                    <label class="form-label small fw-semibold">Label Termin</label>
                    <input type="text" name="term_label" value="<?= esc(old('term_label', $doc['term_label'] ?? '')) ?>" class="form-control" placeholder="DP 30% / Lunas">
                </div>
                <div class="col-6 col-sm-4 col-lg-3">
                    <label class="form-label small fw-semibold">Tanggal Invoice <span class="text-danger">*</span></label>
                    <input type="date" name="invoice_date" value="<?= esc(old('invoice_date', $doc['invoice_date'])) ?>" class="form-control" required>
                </div>
                <div class="col-6 col-sm-4 col-lg-3">
                    <label class="form-label small fw-semibold">Jatuh Tempo</label>
                    <input type="date" name="due_date" value="<?= esc(old('due_date', $doc['due_date'] ?? '')) ?>" class="form-control">
                </div>
            </div>
        </div>
    </div>

    <?= view('partials/_doc_items_editor', [
        'items'             => $items,
        'otherCosts'        => $otherCosts ?? [],
        'catalogs'          => $catalogs,
        'otherCostCatalogs' => $otherCostCatalogs ?? [],
        'categories'        => $categories,
        'doc'               => $doc,
    ]) ?>

    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-body p-4">
            <div class="row g-3">
                <div class="col-12 col-lg-4">
                    <label class="form-label small fw-semibold">Rekening Tujuan Pembayaran</label>
                    <select name="bank_account_id" class="form-select">
                        <option value="">-- Tidak ditampilkan / Default --</option>
                        <?php foreach ($banks as $bk): ?>
                            <option value="<?= $bk['id'] ?>" <?= (int) ($doc['bank_account_id'] ?? 0) === (int) $bk['id'] ? 'selected' : '' ?>>
                                <?= esc($bk['bank_name']) ?> - <?= esc($bk['account_number']) ?> (<?= esc($bk['account_holder']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-lg-8">
                    <label class="form-label small fw-semibold">Catatan Tambahan</label>
                    <input type="text" name="notes" value="<?= esc(old('notes', $doc['notes'] ?? '')) ?>" class="form-control" placeholder="Catatan pembayaran atau informasi tambahan">
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold">Syarat &amp; Ketentuan (T&amp;C)</label>
                    <textarea name="terms_conditions" rows="4" class="form-control small"><?= esc(old('terms_conditions', $doc['terms_conditions'] ?? '')) ?></textarea>
                </div>
            </div>
        </div>
        <div class="card-footer bg-light py-3 d-flex justify-content-end align-items-center gap-2">
            <a href="<?= $isEdit ? base_url('invoice/detail/' . $doc['id']) : base_url('invoice') ?>" class="btn btn-sm btn-secondary">Batal</a>
            <button type="submit" class="btn btn-primary btn-sm px-4">
                <i class="bi bi-check2-circle me-1"></i><?= $isEdit ? 'Simpan Perubahan' : 'Simpan Invoice' ?>
            </button>
        </div>
    </div>
</form>
<?= $this->endSection() ?>
