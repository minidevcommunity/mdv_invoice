<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?><?= $isEdit ? 'Edit Penawaran' : 'Buat Penawaran' ?><?= $this->endSection() ?>
<?= $this->section('page_heading') ?><?= $isEdit ? 'Edit Penawaran Harga' : 'Buat Penawaran Harga Baru' ?><?= $this->endSection() ?>

<?= $this->section('breadcrumb') ?>
    <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>" class="text-decoration-none">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="<?= base_url('quotation') ?>" class="text-decoration-none">Penawaran</a></li>
    <li class="breadcrumb-item active"><?= $isEdit ? esc($doc['quote_number']) : 'Buat Baru' ?></li>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$actionUrl = $isEdit ? base_url('quotation/update/' . $doc['id']) : base_url('quotation/store');
?>

<?php if (! $isEdit && ! empty($allQuotes)): ?>
    <div class="card border-0 shadow-sm rounded-3 mb-3 bg-primary-subtle bg-opacity-25">
        <div class="card-body py-2 px-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="small fw-semibold text-primary">
                <i class="bi bi-files me-1"></i>Ingin menyalin item dari penawaran project sebelumnya?
            </div>
            <form method="get" action="<?= base_url('quotation/create') ?>" class="d-flex align-items-center gap-2">
                <?php if (! empty($doc['project_id'])): ?>
                    <input type="hidden" name="project_id" value="<?= (int) $doc['project_id'] ?>">
                <?php endif; ?>
                <select name="copy_from" class="form-select form-select-sm select2" style="min-width:260px;" data-placeholder="Pilih Penawaran sumber...">
                    <option value="">-- Pilih Penawaran Sumber --</option>
                    <?php foreach ($allQuotes as $aq): ?>
                        <option value="<?= $aq['id'] ?>" <?= (int) $copyFrom === (int) $aq['id'] ? 'selected' : '' ?>>
                            <?= esc($aq['quote_number']) ?> — <?= esc($aq['client_name']) ?> / <?= esc($aq['project_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-sm btn-primary text-nowrap"><i class="bi bi-download me-1"></i>Salin</button>
            </form>
        </div>
    </div>
<?php endif; ?>

<form action="<?= $actionUrl ?>" method="post" id="quotationForm">
    <?= csrf_field() ?>

    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-header bg-white py-3">
            <h6 class="mb-0 fw-bold"><i class="bi bi-file-earmark-text text-primary me-2"></i>Informasi Penawaran</h6>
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
                    <?php if (empty($projects)): ?>
                        <div class="small text-danger mt-1">Belum ada Project. <a href="<?= base_url('project') ?>">Buat Project terlebih dahulu</a>.</div>
                    <?php endif; ?>
                </div>
                <div class="col-12 col-sm-6 col-lg-3">
                    <label class="form-label small fw-semibold">Nomor Penawaran <span class="text-danger">*</span></label>
                    <input type="text" name="quote_number" value="<?= esc(old('quote_number', $doc['quote_number'])) ?>" class="form-control font-monospace" required>
                </div>
                <div class="col-12 col-sm-6 col-lg-3">
                    <label class="form-label small fw-semibold">Status</label>
                    <select name="status" class="form-select">
                        <?php foreach ($statuses as $sk => $sl): ?>
                            <option value="<?= esc($sk) ?>" <?= (string) old('status', $doc['status']) === $sk ? 'selected' : '' ?>><?= esc($sl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-12 col-lg-6">
                    <label class="form-label small fw-semibold">Judul Penawaran</label>
                    <input type="text" name="title" value="<?= esc(old('title', $doc['title'] ?? '')) ?>" class="form-control" placeholder="Contoh: Pembuatan Aplikasi Web ...">
                </div>
                <div class="col-6 col-lg-3">
                    <label class="form-label small fw-semibold">Tanggal Penawaran <span class="text-danger">*</span></label>
                    <input type="date" name="quote_date" value="<?= esc(old('quote_date', $doc['quote_date'])) ?>" class="form-control" required>
                </div>
                <div class="col-6 col-lg-3">
                    <label class="form-label small fw-semibold">Berlaku Hingga</label>
                    <input type="date" name="valid_until" value="<?= esc(old('valid_until', $doc['valid_until'] ?? '')) ?>" class="form-control">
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
                    <label class="form-label small fw-semibold">Rekening Pembayaran</label>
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
                    <input type="text" name="notes" value="<?= esc(old('notes', $doc['notes'] ?? '')) ?>" class="form-control" placeholder="Estimasi pengerjaan, bonus support, dll.">
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold">Syarat &amp; Ketentuan (T&amp;C)</label>
                    <textarea name="terms_conditions" rows="4" class="form-control small"><?= esc(old('terms_conditions', $doc['terms_conditions'] ?? '')) ?></textarea>
                </div>
            </div>
        </div>
        <div class="card-footer bg-light py-3 d-flex justify-content-end align-items-center gap-2">
            <a href="<?= $isEdit ? base_url('quotation/detail/' . $doc['id']) : base_url('quotation') ?>" class="btn btn-sm btn-secondary">Batal</a>
            <button type="submit" class="btn btn-primary btn-sm px-4">
                <i class="bi bi-check2-circle me-1"></i><?= $isEdit ? 'Simpan Perubahan' : 'Simpan Penawaran' ?>
            </button>
        </div>
    </div>
</form>
<?= $this->endSection() ?>
