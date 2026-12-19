<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?>Katalog Biaya Lainnya<?= $this->endSection() ?>
<?= $this->section('page_heading') ?>Master Katalog Biaya Lainnya<?= $this->endSection() ?>

<?= $this->section('breadcrumb') ?>
    <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>" class="text-decoration-none">Dashboard</a></li>
    <li class="breadcrumb-item active">Katalog Biaya Lainnya</li>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$canCreate = can_do('other_cost_catalog', 'create');
$canEdit   = can_do('other_cost_catalog', 'edit');
$canToggle = can_do('other_cost_catalog', 'toggle');
$canDelete = can_do('other_cost_catalog', 'delete');
$fmtRp     = static fn (float $v): string => 'Rp ' . number_format($v, 0, ',', '.');

$actCnt = 0;
if ($search !== '') $actCnt++;
if ($selectedTax !== '') $actCnt++;
if ($selectedStatus !== '') $actCnt++;
?>

<?= view('partials/_filter_accordion', [
    'id'          => 'OtherCostCatalog',
    'title'       => 'Filter Katalog Biaya Lainnya',
    'action'      => base_url('other-cost-catalog'),
    'activeCount' => $actCnt,
    'fields'      => [
        ['type' => 'text', 'col' => 'col-12 col-md-5', 'label' => 'Kata Kunci', 'name' => 'q', 'value' => $search, 'placeholder' => 'Cari nama biaya atau keterangan...'],
        ['type' => 'select', 'col' => 'col-6 col-md-4', 'label' => 'Default PPN', 'name' => 'tax', 'value' => $selectedTax, 'placeholder' => 'Semua Opsi PPN', 'options' => ['' => 'Semua Opsi PPN', '1' => 'Kena PPN', '0' => 'Non-PPN']],
        ['type' => 'select', 'col' => 'col-6 col-md-3', 'label' => 'Status', 'name' => 'status', 'value' => $selectedStatus, 'placeholder' => 'Semua Status', 'options' => ['' => 'Semua Status', 'active' => 'Aktif', 'inactive' => 'Nonaktif']],
    ],
]) ?>

<div class="card border-0 shadow-sm rounded-3 overflow-hidden mb-4">
    <div class="card-header bg-white py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div>
            <h6 class="mb-0 fw-bold text-dark">Template Biaya Lainnya Reusable</h6>
            <small class="text-muted">Bisa langsung dimasukkan ke bagian Biaya Lainnya di Penawaran Harga atau Invoice.</small>
        </div>
        <?php if ($canCreate): ?>
            <button type="button" class="btn btn-primary btn-sm px-3" data-bs-toggle="modal" data-bs-target="#modalCreateOtherCost">
                <i class="bi bi-plus-lg me-1"></i>Tambah Biaya Lainnya
            </button>
        <?php endif; ?>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light text-uppercase text-muted" style="font-size:0.74rem;">
                <tr>
                    <th class="ps-3" style="width:50px;">No</th>
                    <th>Nama Biaya &amp; Keterangan</th>
                    <th class="text-end">Nominal Default</th>
                    <th class="text-center">Default PPN</th>
                    <th class="text-center">Status</th>
                    <th class="text-center pe-3" style="width:140px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($items)): ?>
                    <tr><td colspan="6" class="text-center py-5 text-muted">Belum ada template biaya lainnya.</td></tr>
                <?php else: ?>
                    <?php foreach ($items as $idx => $it): ?>
                        <?php
                        $taxOn  = ! empty($it['default_tax_enabled']);
                        $taxPct = rtrim(rtrim(number_format((float) ($it['default_tax_percent'] ?? 11), 2, '.', ''), '0'), '.');
                        ?>
                        <tr>
                            <td class="ps-3 text-muted"><?= $idx + 1 ?></td>
                            <td>
                                <div class="fw-bold text-dark"><?= esc($it['name']) ?></div>
                                <?php if (! empty($it['description'])): ?>
                                    <div class="text-muted" style="max-width:480px;"><?= esc($it['description']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="text-end fw-semibold text-dark"><?= esc($fmtRp((float) $it['default_amount'])) ?></td>
                            <td class="text-center">
                                <?php if ($taxOn): ?>
                                    <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">PPN <?= esc($taxPct) ?>%</span>
                                <?php else: ?>
                                    <span class="badge bg-light text-muted border">Non-PPN</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <span class="badge <?= $it['status'] === 'active' ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-secondary-subtle text-secondary border' ?>">
                                    <?= $it['status'] === 'active' ? 'Aktif' : 'Nonaktif' ?>
                                </span>
                            </td>
                            <td class="text-center pe-3">
                                <div class="btn-group btn-group-sm">
                                    <?php if ($canEdit): ?>
                                        <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalEditOtherCost<?= $it['id'] ?>" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                    <?php endif; ?>
                                    <?php if ($canToggle): ?>
                                        <form action="<?= base_url('other-cost-catalog/toggle-status/' . $it['id']) ?>" method="post" class="d-inline">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-outline-warning btn-sm rounded-0" title="Ubah Status">
                                                <i class="bi <?= $it['status'] === 'active' ? 'bi-slash-circle' : 'bi-check-circle' ?>"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if ($canDelete): ?>
                                        <form action="<?= base_url('other-cost-catalog/delete/' . $it['id']) ?>" method="post" class="d-inline" onsubmit="return confirm('Hapus biaya <?= esc($it['name']) ?>?')">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-outline-danger btn-sm rounded-0 rounded-end" title="Hapus">
                                                <i class="bi bi-trash"></i>
                                            </button>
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

<?php if ($canCreate): ?>
    <div class="modal fade" id="modalCreateOtherCost" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <form action="<?= base_url('other-cost-catalog/store') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="modal-header bg-light py-3">
                        <h6 class="modal-title fw-bold"><i class="bi bi-plus-square-dotted text-primary me-2"></i>Tambah Template Biaya Lainnya</h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Nama Biaya <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" placeholder="Contoh: Domain .com (1 Tahun)" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Keterangan / Deskripsi</label>
                            <textarea name="description" rows="2" class="form-control" placeholder="Rincian singkat biaya (opsional)..."></textarea>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-8">
                                <label class="form-label small fw-semibold">Nominal Default</label>
                                <div class="input-group">
                                    <span class="input-group-text">Rp</span>
                                    <input type="text" name="default_amount" value="0" class="form-control text-end input-ribuan">
                                </div>
                            </div>
                            <div class="col-4">
                                <label class="form-label small fw-semibold">Urutan</label>
                                <input type="number" name="sort_order" value="0" class="form-control">
                            </div>
                        </div>
                        <div class="p-3 rounded-3 bg-light border mb-3 d-flex align-items-center justify-content-between gap-2">
                            <div class="form-check form-switch mb-0">
                                <input type="hidden" name="default_tax_enabled" value="0">
                                <input class="form-check-input occ-tax-switch" type="checkbox" name="default_tax_enabled" value="1" id="createOccTax">
                                <label class="form-check-label small fw-semibold" for="createOccTax">Default Kena PPN</label>
                            </div>
                            <div class="input-group input-group-sm" style="max-width:110px;">
                                <input type="text" name="default_tax_percent" value="11" class="form-control text-end bg-white occ-tax-pct" readonly>
                                <span class="input-group-text">%</span>
                            </div>
                        </div>
                        <div class="mb-0">
                            <label class="form-label small fw-semibold">Status</label>
                            <select name="status" class="form-select">
                                <option value="active">Aktif</option>
                                <option value="inactive">Nonaktif</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer bg-light py-2">
                        <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-sm btn-primary px-3">Simpan Biaya</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php if ($canEdit): ?>
    <?php foreach ($items as $it): ?>
        <?php
        $taxOn  = ! empty($it['default_tax_enabled']);
        $taxPct = rtrim(rtrim(number_format((float) ($it['default_tax_percent'] ?? 11), 2, '.', ''), '0'), '.');
        ?>
        <div class="modal fade" id="modalEditOtherCost<?= $it['id'] ?>" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow">
                    <form action="<?= base_url('other-cost-catalog/update/' . $it['id']) ?>" method="post">
                        <?= csrf_field() ?>
                        <div class="modal-header bg-light py-3">
                            <h6 class="modal-title fw-bold"><i class="bi bi-pencil-square text-primary me-2"></i>Edit Template Biaya Lainnya</h6>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body p-4">
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Nama Biaya <span class="text-danger">*</span></label>
                                <input type="text" name="name" value="<?= esc($it['name']) ?>" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Keterangan / Deskripsi</label>
                                <textarea name="description" rows="2" class="form-control"><?= esc($it['description'] ?? '') ?></textarea>
                            </div>
                            <div class="row g-2 mb-3">
                                <div class="col-8">
                                    <label class="form-label small fw-semibold">Nominal Default</label>
                                    <div class="input-group">
                                        <span class="input-group-text">Rp</span>
                                        <input type="text" name="default_amount" value="<?= number_format((float) $it['default_amount'], 0, ',', '.') ?>" class="form-control text-end input-ribuan">
                                    </div>
                                </div>
                                <div class="col-4">
                                    <label class="form-label small fw-semibold">Urutan</label>
                                    <input type="number" name="sort_order" value="<?= (int) $it['sort_order'] ?>" class="form-control">
                                </div>
                            </div>
                            <div class="p-3 rounded-3 bg-light border mb-3 d-flex align-items-center justify-content-between gap-2">
                                <div class="form-check form-switch mb-0">
                                    <input type="hidden" name="default_tax_enabled" value="0">
                                    <input class="form-check-input occ-tax-switch" type="checkbox" name="default_tax_enabled" value="1" id="editOccTax<?= $it['id'] ?>" <?= $taxOn ? 'checked' : '' ?>>
                                    <label class="form-check-label small fw-semibold" for="editOccTax<?= $it['id'] ?>">Default Kena PPN</label>
                                </div>
                                <div class="input-group input-group-sm" style="max-width:110px;">
                                    <input type="text" name="default_tax_percent" value="<?= esc($taxPct) ?>" class="form-control text-end bg-white occ-tax-pct" <?= $taxOn ? '' : 'readonly' ?>>
                                    <span class="input-group-text">%</span>
                                </div>
                            </div>
                            <div class="mb-0">
                                <label class="form-label small fw-semibold">Status</label>
                                <select name="status" class="form-select">
                                    <option value="active" <?= $it['status'] === 'active' ? 'selected' : '' ?>>Aktif</option>
                                    <option value="inactive" <?= $it['status'] === 'inactive' ? 'selected' : '' ?>>Nonaktif</option>
                                </select>
                            </div>
                        </div>
                        <div class="modal-footer bg-light py-2">
                            <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-sm btn-primary px-3">Simpan Perubahan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('change', function (e) {
    if (! e.target.classList.contains('occ-tax-switch')) return;
    const modal = e.target.closest('.modal-body');
    const pct   = modal ? modal.querySelector('.occ-tax-pct') : null;
    if (pct) {
        pct.readOnly = ! e.target.checked;
    }
});
</script>
<?= $this->endSection() ?>
