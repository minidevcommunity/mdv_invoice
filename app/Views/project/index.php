<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?>Project<?= $this->endSection() ?>
<?= $this->section('page_heading') ?>Project per Client<?= $this->endSection() ?>

<?= $this->section('breadcrumb') ?>
    <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>" class="text-decoration-none">Dashboard</a></li>
    <li class="breadcrumb-item active">Project</li>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
use App\Services\DocumentService;

$canCreate = can_do('project', 'create');
$canEdit   = can_do('project', 'edit');
$canDelete = can_do('project', 'delete');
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
    'id'          => 'Project',
    'title'       => 'Filter Project',
    'action'      => base_url('project'),
    'activeCount' => $actCnt,
    'fields'      => [
        ['type' => 'text', 'col' => 'col-12 col-md-4', 'label' => 'Kata Kunci', 'name' => 'q', 'value' => $search, 'placeholder' => 'Cari nama/kode project atau client...'],
        ['type' => 'select', 'col' => 'col-6 col-md-4', 'label' => 'Client', 'name' => 'client_id', 'value' => $selectedClient > 0 ? (string) $selectedClient : '', 'placeholder' => 'Semua Client', 'options' => $clientOpts],
        ['type' => 'select', 'col' => 'col-6 col-md-2', 'label' => 'Status', 'name' => 'status', 'value' => $selectedStatus, 'placeholder' => 'Semua Status', 'options' => array_merge(['' => 'Semua Status'], $statuses)],
    ],
]) ?>

<div class="card border-0 shadow-sm rounded-3 overflow-hidden mb-4">
    <div class="card-header bg-white py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <h6 class="mb-0 fw-bold text-dark">Daftar Project</h6>
        <?php if ($canCreate): ?>
            <button type="button" class="btn btn-primary btn-sm px-3" data-bs-toggle="modal" data-bs-target="#modalCreateProject" <?= empty($clients) ? 'disabled title="Tambahkan Client terlebih dahulu"' : '' ?>>
                <i class="bi bi-plus-lg me-1"></i>Tambah Project
            </button>
        <?php endif; ?>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light text-uppercase text-muted" style="font-size:0.74rem;">
                <tr>
                    <th class="ps-3" style="width:50px;">No</th>
                    <th>Project</th>
                    <th>Client</th>
                    <th class="text-center">Penawaran</th>
                    <th class="text-center">Invoice</th>
                    <th class="text-end">Nilai Deal</th>
                    <th class="text-end">Terbayar / Sisa</th>
                    <th class="text-center">Status</th>
                    <th class="text-center pe-3" style="width:140px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($projects)): ?>
                    <tr><td colspan="9" class="text-center py-5 text-muted">Belum ada data project. <?php if (empty($clients)): ?><a href="<?= base_url('client') ?>">Buat Client dulu</a>.<?php endif; ?></td></tr>
                <?php else: ?>
                    <?php foreach ($projects as $idx => $p):
                        $st = DocumentService::projectStatusMeta((string) $p['status']);
                    ?>
                        <tr>
                            <td class="ps-3 text-muted"><?= $idx + 1 ?></td>
                            <td>
                                <a href="<?= base_url('project/detail/' . $p['id']) ?>" class="fw-bold text-dark text-decoration-none"><?= esc($p['name']) ?></a>
                                <div class="text-muted font-monospace" style="font-size:0.73rem;"><?= esc($p['code'] ?: '-') ?></div>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark"><?= esc($p['client_name'] ?? '-') ?></div>
                                <small class="text-muted font-monospace"><?= esc($p['client_code'] ?? '') ?></small>
                            </td>
                            <td class="text-center"><span class="badge bg-info-subtle text-info-emphasis border border-info-subtle"><?= (int) $p['quote_count'] ?></span></td>
                            <td class="text-center"><span class="badge bg-primary-subtle text-primary border border-primary-subtle"><?= (int) $p['inv_count'] ?></span></td>
                            <td class="text-end fw-semibold text-success"><?= esc($fmtRp((float) $p['deal_amount'])) ?></td>
                            <td class="text-end">
                                <div class="fw-semibold text-dark"><?= esc($fmtRp((float) $p['inv_paid'])) ?></div>
                                <?php if ((float) $p['inv_balance'] > 0): ?>
                                    <div class="text-danger" style="font-size:0.73rem;">Sisa: <?= esc($fmtRp((float) $p['inv_balance'])) ?></div>
                                <?php elseif ((float) $p['inv_total'] > 0): ?>
                                    <div class="text-success" style="font-size:0.73rem;">Lunas</div>
                                <?php endif; ?>
                            </td>
                            <td class="text-center"><span class="badge <?= esc($st['class']) ?>"><?= esc($st['label']) ?></span></td>
                            <td class="text-center pe-3">
                                <div class="btn-group btn-group-sm">
                                    <a href="<?= base_url('project/detail/' . $p['id']) ?>" class="btn btn-outline-primary" title="Kelola Penawaran & Invoice">
                                        <i class="bi bi-folder2-open"></i>
                                    </a>
                                    <?php if ($canEdit): ?>
                                        <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modalEditProject<?= $p['id'] ?>" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                    <?php endif; ?>
                                    <?php if ($canDelete): ?>
                                        <form action="<?= base_url('project/delete/' . $p['id']) ?>" method="post" class="d-inline" onsubmit="return confirm('Hapus project <?= esc($p['name']) ?>?')">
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
    <div class="modal fade" id="modalCreateProject" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <form action="<?= base_url('project/store') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="modal-header bg-light py-3">
                        <h6 class="modal-title fw-bold"><i class="bi bi-kanban text-primary me-2"></i>Tambah Project Baru</h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="mb-3 position-relative">
                            <label class="form-label small fw-semibold">Client <span class="text-danger">*</span></label>
                            <select name="client_id" class="form-select select2" required>
                                <option value="">Pilih Client...</option>
                                <?php foreach ($clients as $cl): ?>
                                    <option value="<?= $cl['id'] ?>" <?= $selectedClient === (int) $cl['id'] ? 'selected' : '' ?>><?= esc($cl['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-5">
                                <label class="form-label small fw-semibold">Kode Project</label>
                                <input type="text" name="code" value="<?= esc(old('code', $nextCode)) ?>" class="form-control font-monospace">
                            </div>
                            <div class="col-7">
                                <label class="form-label small fw-semibold">Status</label>
                                <select name="status" class="form-select">
                                    <?php foreach ($statuses as $sk => $sl): ?>
                                        <option value="<?= esc($sk) ?>"><?= esc($sl) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Nama Project <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" placeholder="Contoh: Pembuatan Aplikasi Web Kasir & Inventory" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Deskripsi</label>
                            <textarea name="description" rows="2" class="form-control"></textarea>
                        </div>
                        <div class="mb-0">
                            <label class="form-label small fw-semibold">Catatan Internal</label>
                            <textarea name="notes" rows="2" class="form-control"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer bg-light py-2">
                        <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-sm btn-primary px-3">Buat Project</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php if ($canEdit): ?>
    <?php foreach ($projects as $p): ?>
        <div class="modal fade" id="modalEditProject<?= $p['id'] ?>" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow">
                    <form action="<?= base_url('project/update/' . $p['id']) ?>" method="post">
                        <?= csrf_field() ?>
                        <div class="modal-header bg-light py-3">
                            <h6 class="modal-title fw-bold"><i class="bi bi-pencil-square text-primary me-2"></i>Edit Project</h6>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body p-4">
                            <div class="mb-3 position-relative">
                                <label class="form-label small fw-semibold">Client <span class="text-danger">*</span></label>
                                <select name="client_id" class="form-select select2" required>
                                    <?php foreach ($clients as $cl): ?>
                                        <option value="<?= $cl['id'] ?>" <?= (int) $p['client_id'] === (int) $cl['id'] ? 'selected' : '' ?>><?= esc($cl['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="row g-2 mb-3">
                                <div class="col-5">
                                    <label class="form-label small fw-semibold">Kode Project</label>
                                    <input type="text" name="code" value="<?= esc($p['code'] ?? '') ?>" class="form-control font-monospace">
                                </div>
                                <div class="col-7">
                                    <label class="form-label small fw-semibold">Status</label>
                                    <select name="status" class="form-select">
                                        <?php foreach ($statuses as $sk => $sl): ?>
                                            <option value="<?= esc($sk) ?>" <?= $p['status'] === $sk ? 'selected' : '' ?>><?= esc($sl) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Nama Project <span class="text-danger">*</span></label>
                                <input type="text" name="name" value="<?= esc($p['name']) ?>" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Deskripsi</label>
                                <textarea name="description" rows="2" class="form-control"><?= esc($p['description'] ?? '') ?></textarea>
                            </div>
                            <div class="mb-0">
                                <label class="form-label small fw-semibold">Catatan Internal</label>
                                <textarea name="notes" rows="2" class="form-control"><?= esc($p['notes'] ?? '') ?></textarea>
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
