<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?>Katalog Fitur<?= $this->endSection() ?>
<?= $this->section('page_heading') ?>Master Katalog Fitur<?= $this->endSection() ?>

<?= $this->section('breadcrumb') ?>
    <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>" class="text-decoration-none">Dashboard</a></li>
    <li class="breadcrumb-item active">Katalog Fitur</li>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$canCreate = can_do('feature_catalog', 'create');
$canEdit   = can_do('feature_catalog', 'edit');
$canToggle = can_do('feature_catalog', 'toggle');
$canDelete = can_do('feature_catalog', 'delete');
$fmtRp     = static fn (float $v): string => 'Rp ' . number_format($v, 0, ',', '.');

$catOpts = ['' => 'Semua Kategori'];
foreach ($categories as $cat) {
    $catOpts[$cat] = $cat;
}
$actCnt = 0;
if ($search !== '') $actCnt++;
if ($selectedCategory !== '') $actCnt++;
if ($selectedStatus !== '') $actCnt++;
?>

<?= view('partials/_filter_accordion', [
    'id'          => 'Catalog',
    'title'       => 'Filter Katalog Fitur',
    'action'      => base_url('feature-catalog'),
    'activeCount' => $actCnt,
    'fields'      => [
        ['type' => 'text', 'col' => 'col-12 col-md-5', 'label' => 'Kata Kunci', 'name' => 'q', 'value' => $search, 'placeholder' => 'Cari nama fitur atau deskripsi...'],
        ['type' => 'select', 'col' => 'col-6 col-md-4', 'label' => 'Kategori', 'name' => 'category', 'value' => $selectedCategory, 'placeholder' => 'Semua Kategori', 'options' => $catOpts],
        ['type' => 'select', 'col' => 'col-6 col-md-3', 'label' => 'Status', 'name' => 'status', 'value' => $selectedStatus, 'placeholder' => 'Semua Status', 'options' => ['' => 'Semua Status', 'active' => 'Aktif', 'inactive' => 'Nonaktif']],
    ],
]) ?>

<div class="card border-0 shadow-sm rounded-3 overflow-hidden mb-4">
    <div class="card-header bg-white py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div>
            <h6 class="mb-0 fw-bold text-dark">Template Fitur / Modul Reusable</h6>
            <small class="text-muted">Bisa langsung dimasukkan ke Penawaran Harga atau Invoice.</small>
        </div>
        <?php if ($canCreate): ?>
            <button type="button" class="btn btn-primary btn-sm px-3" data-bs-toggle="modal" data-bs-target="#modalCreateCatalog">
                <i class="bi bi-plus-lg me-1"></i>Tambah Fitur
            </button>
        <?php endif; ?>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light text-uppercase text-muted" style="font-size:0.74rem;">
                <tr>
                    <th class="ps-3" style="width:50px;">No</th>
                    <th>Kategori</th>
                    <th>Nama Fitur &amp; Deskripsi</th>
                    <th class="text-center">Satuan</th>
                    <th class="text-end">Harga Default</th>
                    <th class="text-center">Status</th>
                    <th class="text-center pe-3" style="width:140px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($items)): ?>
                    <tr><td colspan="7" class="text-center py-5 text-muted">Belum ada template fitur.</td></tr>
                <?php else: ?>
                    <?php foreach ($items as $idx => $it): ?>
                        <tr>
                            <td class="ps-3 text-muted"><?= $idx + 1 ?></td>
                            <td><span class="badge bg-primary-subtle text-primary border border-primary-subtle"><?= esc($it['category']) ?></span></td>
                            <td>
                                <div class="fw-bold text-dark"><?= esc($it['name']) ?></div>
                                <?php if (! empty($it['description'])): ?>
                                    <div class="text-muted" style="max-width:460px;"><?= esc($it['description']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="text-center"><?= esc($it['unit']) ?></td>
                            <td class="text-end fw-semibold text-dark"><?= esc($fmtRp((float) $it['default_price'])) ?></td>
                            <td class="text-center">
                                <span class="badge <?= $it['status'] === 'active' ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-secondary-subtle text-secondary border' ?>">
                                    <?= $it['status'] === 'active' ? 'Aktif' : 'Nonaktif' ?>
                                </span>
                            </td>
                            <td class="text-center pe-3">
                                <div class="btn-group btn-group-sm">
                                    <?php if ($canEdit): ?>
                                        <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalEditCatalog<?= $it['id'] ?>" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                    <?php endif; ?>
                                    <?php if ($canToggle): ?>
                                        <form action="<?= base_url('feature-catalog/toggle-status/' . $it['id']) ?>" method="post" class="d-inline">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-outline-warning btn-sm rounded-0" title="Ubah Status">
                                                <i class="bi <?= $it['status'] === 'active' ? 'bi-slash-circle' : 'bi-check-circle' ?>"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if ($canDelete): ?>
                                        <form action="<?= base_url('feature-catalog/delete/' . $it['id']) ?>" method="post" class="d-inline" onsubmit="return confirm('Hapus fitur <?= esc($it['name']) ?>?')">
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

<datalist id="catalogCategoryList">
    <?php foreach ($categories as $cat): ?>
        <option value="<?= esc($cat) ?>">
    <?php endforeach; ?>
</datalist>

<?php if ($canCreate): ?>
    <div class="modal fade" id="modalCreateCatalog" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <form action="<?= base_url('feature-catalog/store') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="modal-header bg-light py-3">
                        <h6 class="modal-title fw-bold"><i class="bi bi-layers text-primary me-2"></i>Tambah Template Fitur</h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Kategori / Grup <span class="text-danger">*</span></label>
                            <input type="text" name="category" list="catalogCategoryList" class="form-control" placeholder="Contoh: Modul Autentikasi & Akses" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Nama Fitur <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" placeholder="Contoh: Login & Remember Me" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Deskripsi / Sub-fitur</label>
                            <textarea name="description" rows="3" class="form-control" placeholder="Rincian singkat cakupan fitur..."></textarea>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-4">
                                <label class="form-label small fw-semibold">Satuan <span class="text-danger">*</span></label>
                                <input type="text" name="unit" value="Modul" class="form-control" required>
                            </div>
                            <div class="col-5">
                                <label class="form-label small fw-semibold">Harga Default</label>
                                <div class="input-group">
                                    <span class="input-group-text">Rp</span>
                                    <input type="text" name="default_price" value="0" class="form-control text-end input-ribuan">
                                </div>
                            </div>
                            <div class="col-3">
                                <label class="form-label small fw-semibold">Urutan</label>
                                <input type="number" name="sort_order" value="0" class="form-control">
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
                        <button type="submit" class="btn btn-sm btn-primary px-3">Simpan Fitur</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php if ($canEdit): ?>
    <?php foreach ($items as $it): ?>
        <div class="modal fade" id="modalEditCatalog<?= $it['id'] ?>" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow">
                    <form action="<?= base_url('feature-catalog/update/' . $it['id']) ?>" method="post">
                        <?= csrf_field() ?>
                        <div class="modal-header bg-light py-3">
                            <h6 class="modal-title fw-bold"><i class="bi bi-pencil-square text-primary me-2"></i>Edit Template Fitur</h6>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body p-4">
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Kategori / Grup <span class="text-danger">*</span></label>
                                <input type="text" name="category" list="catalogCategoryList" value="<?= esc($it['category']) ?>" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Nama Fitur <span class="text-danger">*</span></label>
                                <input type="text" name="name" value="<?= esc($it['name']) ?>" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Deskripsi / Sub-fitur</label>
                                <textarea name="description" rows="3" class="form-control"><?= esc($it['description'] ?? '') ?></textarea>
                            </div>
                            <div class="row g-2 mb-3">
                                <div class="col-4">
                                    <label class="form-label small fw-semibold">Satuan <span class="text-danger">*</span></label>
                                    <input type="text" name="unit" value="<?= esc($it['unit']) ?>" class="form-control" required>
                                </div>
                                <div class="col-5">
                                    <label class="form-label small fw-semibold">Harga Default</label>
                                    <div class="input-group">
                                        <span class="input-group-text">Rp</span>
                                        <input type="text" name="default_price" value="<?= number_format((float) $it['default_price'], 0, ',', '.') ?>" class="form-control text-end input-ribuan">
                                    </div>
                                </div>
                                <div class="col-3">
                                    <label class="form-label small fw-semibold">Urutan</label>
                                    <input type="number" name="sort_order" value="<?= (int) $it['sort_order'] ?>" class="form-control">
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
