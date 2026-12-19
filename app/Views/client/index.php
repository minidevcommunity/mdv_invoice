<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?>Client<?= $this->endSection() ?>
<?= $this->section('page_heading') ?>Daftar Client<?= $this->endSection() ?>

<?= $this->section('breadcrumb') ?>
    <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>" class="text-decoration-none">Dashboard</a></li>
    <li class="breadcrumb-item active">Client</li>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$canCreate = can_do('client', 'create');
$canEdit   = can_do('client', 'edit');
$canToggle = can_do('client', 'toggle');
$canDelete = can_do('client', 'delete');
$fmtRp     = static fn (float $v): string => 'Rp ' . number_format($v, 0, ',', '.');
?>

<div class="row g-3 mb-4">
    <div class="col-12 col-sm-4">
        <div class="card border-0 shadow-sm rounded-3 h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="rounded-3 bg-primary-subtle text-primary d-flex align-items-center justify-content-center" style="width:44px;height:44px;font-size:1.25rem;">
                    <i class="bi bi-building"></i>
                </div>
                <div>
                    <div class="text-muted small">Total Client</div>
                    <div class="fs-4 fw-bold text-dark"><?= number_format((int) $totalClients) ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-4">
        <div class="card border-0 shadow-sm rounded-3 h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="rounded-3 bg-success-subtle text-success d-flex align-items-center justify-content-center" style="width:44px;height:44px;font-size:1.25rem;">
                    <i class="bi bi-check-circle"></i>
                </div>
                <div>
                    <div class="text-muted small">Client Aktif</div>
                    <div class="fs-4 fw-bold text-dark"><?= number_format((int) $activeClients) ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-4">
        <div class="card border-0 shadow-sm rounded-3 h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="rounded-3 bg-warning-subtle text-warning-emphasis d-flex align-items-center justify-content-center" style="width:44px;height:44px;font-size:1.25rem;">
                    <i class="bi bi-wallet2"></i>
                </div>
                <div>
                    <div class="text-muted small">Sisa Tagihan (List)</div>
                    <div class="fs-5 fw-bold text-dark"><?= esc($fmtRp(array_sum(array_column($clients, 'invoice_balance')))) ?></div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$actCnt = 0;
if ($search !== '') $actCnt++;
if ($selectedStatus !== '') $actCnt++;
?>
<?= view('partials/_filter_accordion', [
    'id'          => 'Client',
    'title'       => 'Filter Client',
    'action'      => base_url('client'),
    'activeCount' => $actCnt,
    'fields'      => [
        ['type' => 'text', 'col' => 'col-12 col-md-7', 'label' => 'Kata Kunci', 'name' => 'q', 'value' => $search, 'placeholder' => 'Cari kode, nama, PIC, telepon, email...'],
        ['type' => 'select', 'col' => 'col-12 col-md-3', 'label' => 'Status', 'name' => 'status', 'value' => $selectedStatus, 'placeholder' => 'Semua Status', 'options' => ['' => 'Semua Status', 'active' => 'Aktif', 'inactive' => 'Nonaktif']],
    ],
]) ?>

<div class="card border-0 shadow-sm rounded-3 overflow-hidden mb-4">
    <div class="card-header bg-white py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <h6 class="mb-0 fw-bold text-dark">Daftar Client</h6>
        <?php if ($canCreate): ?>
            <button type="button" class="btn btn-primary btn-sm px-3" data-bs-toggle="modal" data-bs-target="#modalCreateClient">
                <i class="bi bi-plus-lg me-1"></i>Tambah Client
            </button>
        <?php endif; ?>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light text-uppercase text-muted" style="font-size:0.74rem;">
                <tr>
                    <th class="ps-3" style="width:50px;">No</th>
                    <th>Client &amp; PIC</th>
                    <th>Kontak</th>
                    <th class="text-center">Project</th>
                    <th class="text-end">Total Deal</th>
                    <th class="text-end">Tagihan / Sisa</th>
                    <th class="text-center">Status</th>
                    <th class="text-center pe-3" style="width:150px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($clients)): ?>
                    <tr><td colspan="8" class="text-center py-5 text-muted">Belum ada data client.</td></tr>
                <?php else: ?>
                    <?php foreach ($clients as $idx => $c): ?>
                        <tr>
                            <td class="ps-3 text-muted"><?= $idx + 1 ?></td>
                            <td>
                                <div class="fw-bold text-dark"><?= esc($c['name']) ?></div>
                                <div class="text-muted">
                                    <span class="font-monospace"><?= esc($c['code'] ?: '-') ?></span>
                                    <?php if (! empty($c['pic_name'])): ?> &bull; PIC: <?= esc($c['pic_name']) ?><?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <?php if (! empty($c['phone'])): ?><div><i class="bi bi-telephone me-1 text-muted"></i><?= esc($c['phone']) ?></div><?php endif; ?>
                                <?php if (! empty($c['email'])): ?><div class="text-muted"><i class="bi bi-envelope me-1"></i><?= esc($c['email']) ?></div><?php endif; ?>
                                <?php if (empty($c['phone']) && empty($c['email'])): ?><span class="text-muted">-</span><?php endif; ?>
                            </td>
                            <td class="text-center">
                                <a href="<?= base_url('project?client_id=' . $c['id']) ?>" class="badge bg-primary-subtle text-primary border border-primary-subtle text-decoration-none px-2 py-1">
                                    <?= (int) $c['project_count'] ?> project
                                </a>
                            </td>
                            <td class="text-end fw-semibold text-success"><?= esc($fmtRp((float) $c['deal_total'])) ?></td>
                            <td class="text-end">
                                <div class="fw-semibold text-dark"><?= esc($fmtRp((float) $c['invoice_total'])) ?></div>
                                <?php if ((float) $c['invoice_balance'] > 0): ?>
                                    <div class="text-danger" style="font-size:0.74rem;">Sisa: <?= esc($fmtRp((float) $c['invoice_balance'])) ?></div>
                                <?php elseif ((float) $c['invoice_total'] > 0): ?>
                                    <div class="text-success" style="font-size:0.74rem;">Lunas</div>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <span class="badge <?= $c['status'] === 'active' ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-secondary-subtle text-secondary border' ?>">
                                    <?= $c['status'] === 'active' ? 'Aktif' : 'Nonaktif' ?>
                                </span>
                            </td>
                            <td class="text-center pe-3">
                                <div class="btn-group btn-group-sm">
                                    <a href="<?= base_url('project?client_id=' . $c['id']) ?>" class="btn btn-outline-secondary" title="Lihat Project">
                                        <i class="bi bi-kanban"></i>
                                    </a>
                                    <?php if ($canEdit): ?>
                                        <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalEditClient<?= $c['id'] ?>" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                    <?php endif; ?>
                                    <?php if ($canToggle): ?>
                                        <form action="<?= base_url('client/toggle-status/' . $c['id']) ?>" method="post" class="d-inline">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-outline-warning btn-sm rounded-0" title="<?= $c['status'] === 'active' ? 'Nonaktifkan' : 'Aktifkan' ?>">
                                                <i class="bi <?= $c['status'] === 'active' ? 'bi-slash-circle' : 'bi-check-circle' ?>"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if ($canDelete): ?>
                                        <form action="<?= base_url('client/delete/' . $c['id']) ?>" method="post" class="d-inline" onsubmit="return confirm('Hapus client <?= esc($c['name']) ?>?')">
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
    <div class="modal fade" id="modalCreateClient" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <form action="<?= base_url('client/store') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="modal-header bg-light py-3">
                        <h6 class="modal-title fw-bold"><i class="bi bi-building-add text-primary me-2"></i>Tambah Client Baru</h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="row g-2 mb-3">
                            <div class="col-4">
                                <label class="form-label small fw-semibold">Kode</label>
                                <input type="text" name="code" value="<?= esc(old('code', $nextCode)) ?>" class="form-control font-monospace">
                            </div>
                            <div class="col-8">
                                <label class="form-label small fw-semibold">Nama Client / Perusahaan <span class="text-danger">*</span></label>
                                <input type="text" name="name" value="<?= esc(old('name')) ?>" class="form-control" placeholder="PT Contoh Sukses" required>
                            </div>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Nama PIC</label>
                                <input type="text" name="pic_name" value="<?= esc(old('pic_name')) ?>" class="form-control" placeholder="Bapak/Ibu ...">
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Telepon / WA</label>
                                <input type="text" name="phone" value="<?= esc(old('phone')) ?>" class="form-control" placeholder="08xxxxxxxxxx">
                            </div>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-8">
                                <label class="form-label small fw-semibold">Email</label>
                                <input type="email" name="email" value="<?= esc(old('email')) ?>" class="form-control" placeholder="client@email.com">
                            </div>
                            <div class="col-4">
                                <label class="form-label small fw-semibold">Status</label>
                                <select name="status" class="form-select">
                                    <option value="active">Aktif</option>
                                    <option value="inactive">Nonaktif</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Alamat</label>
                            <textarea name="address" rows="2" class="form-control"><?= esc(old('address')) ?></textarea>
                        </div>
                        <div class="mb-0">
                            <label class="form-label small fw-semibold">Catatan</label>
                            <textarea name="notes" rows="2" class="form-control"><?= esc(old('notes')) ?></textarea>
                        </div>
                    </div>
                    <div class="modal-footer bg-light py-2">
                        <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-sm btn-primary px-3">Simpan Client</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php if ($canEdit): ?>
    <?php foreach ($clients as $c): ?>
        <div class="modal fade" id="modalEditClient<?= $c['id'] ?>" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow">
                    <form action="<?= base_url('client/update/' . $c['id']) ?>" method="post">
                        <?= csrf_field() ?>
                        <div class="modal-header bg-light py-3">
                            <h6 class="modal-title fw-bold"><i class="bi bi-pencil-square text-primary me-2"></i>Edit Client</h6>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body p-4">
                            <div class="row g-2 mb-3">
                                <div class="col-4">
                                    <label class="form-label small fw-semibold">Kode</label>
                                    <input type="text" name="code" value="<?= esc($c['code'] ?? '') ?>" class="form-control font-monospace">
                                </div>
                                <div class="col-8">
                                    <label class="form-label small fw-semibold">Nama Client / Perusahaan <span class="text-danger">*</span></label>
                                    <input type="text" name="name" value="<?= esc($c['name']) ?>" class="form-control" required>
                                </div>
                            </div>
                            <div class="row g-2 mb-3">
                                <div class="col-6">
                                    <label class="form-label small fw-semibold">Nama PIC</label>
                                    <input type="text" name="pic_name" value="<?= esc($c['pic_name'] ?? '') ?>" class="form-control">
                                </div>
                                <div class="col-6">
                                    <label class="form-label small fw-semibold">Telepon / WA</label>
                                    <input type="text" name="phone" value="<?= esc($c['phone'] ?? '') ?>" class="form-control">
                                </div>
                            </div>
                            <div class="row g-2 mb-3">
                                <div class="col-8">
                                    <label class="form-label small fw-semibold">Email</label>
                                    <input type="email" name="email" value="<?= esc($c['email'] ?? '') ?>" class="form-control">
                                </div>
                                <div class="col-4">
                                    <label class="form-label small fw-semibold">Status</label>
                                    <select name="status" class="form-select">
                                        <option value="active" <?= $c['status'] === 'active' ? 'selected' : '' ?>>Aktif</option>
                                        <option value="inactive" <?= $c['status'] === 'inactive' ? 'selected' : '' ?>>Nonaktif</option>
                                    </select>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Alamat</label>
                                <textarea name="address" rows="2" class="form-control"><?= esc($c['address'] ?? '') ?></textarea>
                            </div>
                            <div class="mb-0">
                                <label class="form-label small fw-semibold">Catatan</label>
                                <textarea name="notes" rows="2" class="form-control"><?= esc($c['notes'] ?? '') ?></textarea>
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
