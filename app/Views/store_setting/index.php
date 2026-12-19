<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?>Setting Toko<?= $this->endSection() ?>
<?= $this->section('page_heading') ?>Setting Toko<?= $this->endSection() ?>

<?= $this->section('breadcrumb') ?>
    <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>" class="text-decoration-none">Dashboard</a></li>
    <li class="breadcrumb-item active">Setting Toko</li>
<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<style>
    .setting-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
    }
    .store-logo-preview {
        width: 84px;
        height: 84px;
        border-radius: 14px;
        border: 1px dashed #cbd5e1;
        background: #f8fafc;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        flex-shrink: 0;
    }
    .store-logo-preview img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$hasLogo    = ! empty($settings['store_logo_url']);
$subPrice   = (float) ($settings['subscribe_price'] ?? 0);
$subItems   = $settings['subscribe_items'] ?? [];
$firstUsed  = (string) ($settings['first_used_at'] ?? date('Y-m-d'));
$subYears   = (int) ($settings['subscribe_years'] ?? 1);
$subExpires = (string) ($settings['subscribe_expires_at'] ?? '');
$tabActive  = in_array($activeTab ?? 'store', ['store', 'bank', 'subscribe'], true) ? $activeTab : 'store';
$fmtRp      = static fn (float $v): string => 'Rp ' . number_format($v, 0, ',', '.');
$banksList  = $banks ?? [];
?>

<div class="setting-card shadow-sm overflow-hidden mb-4">
    <!-- Top Tabs: Profil Toko & Subscribe -->
    <div class="app-tabs-bar d-flex flex-wrap align-items-center justify-content-between gap-2">
        <ul class="nav nav-pills app-tabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button
                    class="nav-link <?= $tabActive === 'store' ? 'active' : '' ?>"
                    id="tabBtnStoreProfile"
                    data-bs-toggle="tab"
                    data-bs-target="#tabPaneStoreProfile"
                    type="button"
                    role="tab"
                >
                    <i class="bi bi-shop-window"></i>
                    <span>Profil Toko</span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button
                    class="nav-link <?= $tabActive === 'bank' ? 'active' : '' ?>"
                    id="tabBtnStoreBank"
                    data-bs-toggle="tab"
                    data-bs-target="#tabPaneStoreBank"
                    type="button"
                    role="tab"
                >
                    <i class="bi bi-bank"></i>
                    <span>Rekening &amp; T&amp;C</span>
                    <span class="badge bg-light text-secondary border ms-1"><?= count($banksList) ?></span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button
                    class="nav-link <?= $tabActive === 'subscribe' ? 'active' : '' ?>"
                    id="tabBtnStoreSubscribe"
                    data-bs-toggle="tab"
                    data-bs-target="#tabPaneStoreSubscribe"
                    type="button"
                    role="tab"
                >
                    <i class="bi bi-calendar-check"></i>
                    <span>Subscribe</span>
                    <span class="badge <?= esc($subStatus['badge_class']) ?> rounded-pill ms-1" style="font-size: 0.68rem;">
                        <?= esc($subStatus['label']) ?>
                    </span>
                </button>
            </li>
        </ul>
    </div>

    <div class="tab-content">
        <!-- TAB 1: PROFIL TOKO -->
        <div class="tab-pane fade <?= $tabActive === 'store' ? 'show active' : '' ?>" id="tabPaneStoreProfile" role="tabpanel">
            <form action="<?= base_url('store-setting/update') ?>" method="post" enctype="multipart/form-data" class="p-4">
                <?= csrf_field() ?>

                <div class="row g-4">
                    <div class="col-12 col-lg-8">
                        <!-- Logo Toko -->
                        <div class="d-flex flex-wrap align-items-center gap-3 mb-4 pb-3 border-bottom">
                            <div class="store-logo-preview" id="storeLogoPreviewBox">
                                <?php if ($hasLogo): ?>
                                    <img src="<?= esc($settings['store_logo_url']) ?>" alt="Logo Toko" id="storeLogoPreviewImg">
                                <?php else: ?>
                                    <i class="bi bi-receipt fs-2 text-primary" id="storeLogoPlaceholder"></i>
                                <?php endif; ?>
                            </div>
                            <div class="flex-grow-1">
                                <label class="form-label small fw-semibold mb-1">Logo Toko</label>
                                <?php if ($canEditStore): ?>
                                    <input type="file" name="store_logo" id="inputStoreLogo" class="form-control form-control-sm mb-2" accept="image/png,image/jpeg,image/webp">
                                    <div class="d-flex align-items-center justify-content-between gap-2">
                                        <small class="text-muted">PNG/JPG/WEBP, maks 2 MB</small>
                                        <?php if ($hasLogo): ?>
                                            <div class="form-check mb-0">
                                                <input class="form-check-input" type="checkbox" name="remove_logo" value="1" id="checkRemoveLogo">
                                                <label class="form-check-label small text-danger" for="checkRemoveLogo">Hapus logo</label>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="small text-muted"><?= $hasLogo ? 'Logo terpasang' : 'Belum ada logo' ?></div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-12 col-sm-7">
                                <label class="form-label small fw-semibold">Nama Toko <span class="text-danger">*</span></label>
                                <input
                                    type="text"
                                    name="store_name"
                                    value="<?= esc(old('store_name', $settings['store_name'])) ?>"
                                    class="form-control"
                                    required
                                    <?= $canEditStore ? '' : 'readonly' ?>
                                >
                            </div>
                            <div class="col-12 col-sm-5">
                                <label class="form-label small fw-semibold">Tagline</label>
                                <input
                                    type="text"
                                    name="store_tagline"
                                    value="<?= esc(old('store_tagline', $settings['store_tagline'] ?? '')) ?>"
                                    class="form-control"
                                    placeholder="Point of Sale"
                                    <?= $canEditStore ? '' : 'readonly' ?>
                                >
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label small fw-semibold">Telepon</label>
                                <input
                                    type="text"
                                    name="store_phone"
                                    value="<?= esc(old('store_phone', $settings['store_phone'] ?? '')) ?>"
                                    class="form-control"
                                    placeholder="08xxxxxxxxxx"
                                    <?= $canEditStore ? '' : 'readonly' ?>
                                >
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label small fw-semibold">Email</label>
                                <input
                                    type="email"
                                    name="store_email"
                                    value="<?= esc(old('store_email', $settings['store_email'] ?? '')) ?>"
                                    class="form-control"
                                    placeholder="toko@email.com"
                                    <?= $canEditStore ? '' : 'readonly' ?>
                                >
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Alamat</label>
                                <textarea
                                    name="store_address"
                                    rows="3"
                                    class="form-control"
                                    placeholder="Alamat lengkap toko..."
                                    <?= $canEditStore ? '' : 'readonly' ?>
                                ><?= esc(old('store_address', $settings['store_address'] ?? '')) ?></textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if ($canEditStore): ?>
                    <div class="d-flex justify-content-end mt-4 pt-3 border-top">
                        <button type="submit" class="btn btn-primary btn-sm px-4">
                            <i class="bi bi-check2-circle me-1"></i>Simpan Profil Toko
                        </button>
                    </div>
                <?php else: ?>
                    <div class="alert alert-light border small text-muted mt-4 mb-0">
                        Hanya tampilan baca. Hubungi Admin/Owner untuk mengubah profil toko.
                    </div>
                <?php endif; ?>
            </form>
        </div>

        <!-- TAB 2: REKENING & TEMPLATE T&C -->
        <div class="tab-pane fade <?= $tabActive === 'bank' ? 'show active' : '' ?>" id="tabPaneStoreBank" role="tabpanel">
            <div class="p-4">
                <div class="row g-4">
                    <div class="col-12 col-xl-7">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div>
                                <h6 class="fw-bold mb-0"><i class="bi bi-bank text-primary me-1"></i>Daftar Rekening Pembayaran</h6>
                                <small class="text-muted">Ditampilkan pada Penawaran Harga, Invoice, dan cetak PDF.</small>
                            </div>
                            <?php if ($canEditStore): ?>
                                <button type="button" class="btn btn-primary btn-sm px-3" data-bs-toggle="modal" data-bs-target="#modalAddBank">
                                    <i class="bi bi-plus-lg me-1"></i>Tambah Rekening
                                </button>
                            <?php endif; ?>
                        </div>

                        <div class="table-responsive border rounded-3">
                            <table class="table table-hover align-middle mb-0 small">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-3">Bank</th>
                                        <th>No. Rekening &amp; Atas Nama</th>
                                        <th class="text-center">Status</th>
                                        <?php if ($canEditStore): ?>
                                            <th class="text-center pe-3" style="width: 100px;">Aksi</th>
                                        <?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($banksList)): ?>
                                        <tr>
                                            <td colspan="<?= $canEditStore ? 4 : 3 ?>" class="text-center py-4 text-muted">Belum ada rekening bank. Klik "Tambah Rekening".</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($banksList as $bk): ?>
                                            <tr>
                                                <td class="ps-3">
                                                    <div class="fw-bold text-dark">
                                                        <?= esc($bk['bank_name']) ?>
                                                        <?php if (! empty($bk['is_default'])): ?>
                                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle ms-1" style="font-size: 0.65rem;">Default</span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <?php if (! empty($bk['branch'])): ?>
                                                        <small class="text-muted"><?= esc($bk['branch']) ?></small>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div class="font-monospace fw-semibold text-dark"><?= esc($bk['account_number']) ?></div>
                                                    <small class="text-muted">a.n. <?= esc($bk['account_holder']) ?></small>
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge <?= ($bk['status'] ?? 'active') === 'active' ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-secondary-subtle text-secondary border' ?>">
                                                        <?= ($bk['status'] ?? 'active') === 'active' ? 'Aktif' : 'Nonaktif' ?>
                                                    </span>
                                                </td>
                                                <?php if ($canEditStore): ?>
                                                    <td class="text-center pe-3">
                                                        <div class="btn-group btn-group-sm">
                                                            <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalEditBank<?= $bk['id'] ?>" title="Edit">
                                                                <i class="bi bi-pencil"></i>
                                                            </button>
                                                            <form action="<?= base_url('store-setting/bank/delete/' . $bk['id']) ?>" method="post" onsubmit="return confirm('Hapus rekening <?= esc($bk['bank_name']) ?>?')">
                                                                <?= csrf_field() ?>
                                                                <button type="submit" class="btn btn-outline-danger btn-sm rounded-0 rounded-end" title="Hapus">
                                                                    <i class="bi bi-trash"></i>
                                                                </button>
                                                            </form>
                                                        </div>
                                                    </td>
                                                <?php endif; ?>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="col-12 col-xl-5">
                        <form action="<?= base_url('store-setting/update-tc') ?>" method="post" class="p-3 border rounded-3 bg-light bg-opacity-50">
                            <?= csrf_field() ?>
                            <h6 class="fw-bold mb-2"><i class="bi bi-file-text text-primary me-1"></i>Template Default T&amp;C</h6>
                            <p class="small text-muted mb-3">Otomatis terisi saat membuat Penawaran/Invoice baru (tetap bisa diedit per dokumen).</p>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">T&amp;C Penawaran Harga</label>
                                <textarea name="default_quotation_tc" rows="5" class="form-control bg-white small" <?= $canEditStore ? '' : 'readonly' ?>><?= esc($settings['default_quotation_tc'] ?? '') ?></textarea>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">T&amp;C Invoice</label>
                                <textarea name="default_invoice_tc" rows="5" class="form-control bg-white small" <?= $canEditStore ? '' : 'readonly' ?>><?= esc($settings['default_invoice_tc'] ?? '') ?></textarea>
                            </div>
                            <?php if ($canEditStore): ?>
                                <div class="d-flex justify-content-end">
                                    <button type="submit" class="btn btn-primary btn-sm px-3">
                                        <i class="bi bi-check2-circle me-1"></i>Simpan Template T&amp;C
                                    </button>
                                </div>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB 3: SUBSCRIBE -->
        <div class="tab-pane fade <?= $tabActive === 'subscribe' ? 'show active' : '' ?>" id="tabPaneStoreSubscribe" role="tabpanel">
            <div class="p-4">
                <div class="row g-4 align-items-start">
                    <!-- Ringkasan Status -->
                    <div class="col-12 <?= $canManageSub ? 'col-lg-5' : 'col-lg-7' ?>">
                        <div class="p-3 bg-light rounded-3 border mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                                <span class="small fw-bold text-dark">Status Langganan</span>
                                <span class="badge <?= esc($subStatus['badge_class']) ?> rounded-pill px-2 py-1">
                                    <?= esc($subStatus['label']) ?>
                                </span>
                            </div>

                            <?php if (! empty($subItems)): ?>
                                <div class="mb-2 pb-2 border-bottom">
                                    <div class="text-muted small fw-semibold mb-1">Rincian Biaya / Tahun</div>
                                    <?php foreach ($subItems as $si): ?>
                                        <div class="d-flex justify-content-between align-items-center small py-1">
                                            <span class="text-dark"><?= esc($si['item_name']) ?></span>
                                            <span class="fw-medium text-dark"><?= esc($fmtRp((float) $si['amount'])) ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-muted small fw-semibold">Total Biaya / Tahun</span>
                                <span class="fw-bold text-primary fs-6"><?= esc($fmtRp($subPrice)) ?></span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-muted small">Mulai Digunakan</span>
                                <span class="fw-semibold text-dark small">
                                    <?= $firstUsed && strtotime($firstUsed) ? date('d M Y', strtotime($firstUsed)) : '-' ?>
                                </span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-muted small">Masa Berlaku</span>
                                <span class="fw-semibold text-dark small"><?= $subYears ?> Tahun</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                                <span class="text-muted small">Jatuh Tempo</span>
                                <span class="fw-bold <?= $subStatus['status'] === 'expired' ? 'text-danger' : ($subStatus['status'] === 'expiring_soon' ? 'text-warning-emphasis' : 'text-success') ?>">
                                    <?= $subExpires && strtotime($subExpires) ? date('d M Y', strtotime($subExpires)) : '-' ?>
                                </span>
                            </div>
                        </div>

                        <?php if ($subStatus['status'] === 'expired' || $subStatus['status'] === 'expiring_soon'): ?>
                            <div class="alert <?= esc($subStatus['alert_class']) ?> py-2 px-3 small mb-0">
                                <i class="bi bi-exclamation-triangle-fill me-1"></i>
                                <?= esc($subStatus['message']) ?>
                            </div>
                        <?php elseif ($subStatus['days_left'] !== null): ?>
                            <div class="small text-muted">
                                <i class="bi bi-clock me-1"></i>Sisa masa aktif: <strong><?= (int) $subStatus['days_left'] ?> hari</strong>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Form Edit Subscribe (Khusus Superadmin) -->
                    <?php if ($canManageSub): ?>
                        <?php
                            $editItems = ! empty($subItems) ? $subItems : [
                                ['item_name' => 'Hosting', 'amount' => 0],
                                ['item_name' => 'Domain', 'amount' => 0],
                                ['item_name' => 'Service', 'amount' => 0],
                            ];
                        ?>
                        <div class="col-12 col-lg-7">
                            <form action="<?= base_url('store-setting/update-subscription') ?>" method="post" class="p-3 border rounded-3 bg-white" id="formSubscriptionItems">
                                <?= csrf_field() ?>
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <label class="form-label small fw-semibold mb-0">Rincian Biaya / Tahun <span class="text-danger">*</span></label>
                                    <button type="button" class="btn btn-outline-primary btn-xs py-0 px-2" id="btnAddSubItem" style="font-size: 0.74rem;">
                                        <i class="bi bi-plus-lg me-1"></i>Tambah Jenis
                                    </button>
                                </div>

                                <div id="subItemsContainer" class="d-flex flex-column gap-2 mb-2">
                                    <?php foreach ($editItems as $ei): ?>
                                        <div class="sub-item-row d-flex align-items-center gap-2">
                                            <input
                                                type="text"
                                                name="item_names[]"
                                                value="<?= esc($ei['item_name']) ?>"
                                                class="form-control form-control-sm"
                                                placeholder="Jenis biaya (mis. Hosting)"
                                                required
                                            >
                                            <div class="input-group input-group-sm" style="max-width: 170px;">
                                                <span class="input-group-text">Rp</span>
                                                <input
                                                    type="text"
                                                    name="item_amounts[]"
                                                    value="<?= number_format((float) ($ei['amount'] ?? 0), 0, ',', '.') ?>"
                                                    class="form-control text-end input-ribuan sub-item-amount"
                                                    placeholder="0"
                                                    required
                                                >
                                            </div>
                                            <button type="button" class="btn btn-outline-danger btn-sm px-2 btn-remove-sub-item" title="Hapus">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    <?php endforeach; ?>
                                </div>

                                <div class="d-flex justify-content-between align-items-center px-3 py-2 bg-light rounded border mb-3">
                                    <span class="small fw-semibold text-muted">Total Subscribe / Tahun</span>
                                    <span class="fw-bold text-primary" id="subTotalPreview"><?= esc($fmtRp($subPrice)) ?></span>
                                </div>

                                <div class="row g-2 mb-3">
                                    <div class="col-12 col-sm-4">
                                        <label class="form-label small fw-semibold">Mulai Pertama Kali <span class="text-danger">*</span></label>
                                        <input
                                            type="text"
                                            name="first_used_at"
                                            id="inputFirstUsedAt"
                                            value="<?= esc(old('first_used_at', $firstUsed)) ?>"
                                            class="form-control bg-white"
                                            required
                                        >
                                    </div>
                                    <div class="col-12 col-sm-3">
                                        <label class="form-label small fw-semibold">Durasi (Tahun) <span class="text-danger">*</span></label>
                                        <input
                                            type="number"
                                            name="subscribe_years"
                                            id="inputSubscribeYears"
                                            value="<?= esc(old('subscribe_years', (string) $subYears)) ?>"
                                            class="form-control"
                                            min="1"
                                            max="20"
                                            required
                                        >
                                    </div>
                                    <div class="col-12 col-sm-5">
                                        <label class="form-label small fw-semibold">Tanggal Kadaluarsa <span class="text-danger">*</span></label>
                                        <input
                                            type="text"
                                            name="subscribe_expires_at"
                                            id="inputSubscribeExpiresAt"
                                            value="<?= esc(old('subscribe_expires_at', $subExpires ?: date('Y-m-d', strtotime($firstUsed . ' +' . $subYears . ' years')))) ?>"
                                            class="form-control bg-white"
                                            required
                                        >
                                    </div>
                                </div>

                                <div class="d-flex justify-content-end pt-2 border-top">
                                    <button type="submit" class="btn btn-primary btn-sm px-4">
                                        <i class="bi bi-check2-circle me-1"></i>Simpan Subscribe
                                    </button>
                                </div>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($canEditStore): ?>
    <!-- Modal Tambah Rekening -->
    <div class="modal fade" id="modalAddBank" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <form action="<?= base_url('store-setting/bank/store') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="modal-header bg-light py-3">
                        <h6 class="modal-title fw-bold"><i class="bi bi-bank text-primary me-2"></i>Tambah Rekening Bank</h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Nama Bank / E-Wallet <span class="text-danger">*</span></label>
                            <input type="text" name="bank_name" class="form-control" placeholder="Contoh: BCA, Mandiri, BNI" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Nomor Rekening <span class="text-danger">*</span></label>
                            <input type="text" name="account_number" class="form-control font-monospace" placeholder="1234567890" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Atas Nama <span class="text-danger">*</span></label>
                            <input type="text" name="account_holder" class="form-control" placeholder="Nama pemilik rekening" required>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-7">
                                <label class="form-label small fw-semibold">Cabang (Opsional)</label>
                                <input type="text" name="branch" class="form-control" placeholder="KCP ...">
                            </div>
                            <div class="col-5">
                                <label class="form-label small fw-semibold">Status</label>
                                <select name="status" class="form-select">
                                    <option value="active">Aktif</option>
                                    <option value="inactive">Nonaktif</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="is_default" value="1" id="addBankDefault">
                            <label class="form-check-label small" for="addBankDefault">Jadikan rekening default</label>
                        </div>
                    </div>
                    <div class="modal-footer bg-light py-2">
                        <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-sm btn-primary px-3">Simpan Rekening</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php foreach ($banksList as $bk): ?>
        <div class="modal fade" id="modalEditBank<?= $bk['id'] ?>" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow">
                    <form action="<?= base_url('store-setting/bank/update/' . $bk['id']) ?>" method="post">
                        <?= csrf_field() ?>
                        <div class="modal-header bg-light py-3">
                            <h6 class="modal-title fw-bold"><i class="bi bi-pencil-square text-primary me-2"></i>Edit Rekening Bank</h6>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body p-4">
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Nama Bank / E-Wallet <span class="text-danger">*</span></label>
                                <input type="text" name="bank_name" value="<?= esc($bk['bank_name']) ?>" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Nomor Rekening <span class="text-danger">*</span></label>
                                <input type="text" name="account_number" value="<?= esc($bk['account_number']) ?>" class="form-control font-monospace" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Atas Nama <span class="text-danger">*</span></label>
                                <input type="text" name="account_holder" value="<?= esc($bk['account_holder']) ?>" class="form-control" required>
                            </div>
                            <div class="row g-2 mb-3">
                                <div class="col-7">
                                    <label class="form-label small fw-semibold">Cabang (Opsional)</label>
                                    <input type="text" name="branch" value="<?= esc($bk['branch'] ?? '') ?>" class="form-control">
                                </div>
                                <div class="col-5">
                                    <label class="form-label small fw-semibold">Status</label>
                                    <select name="status" class="form-select">
                                        <option value="active" <?= ($bk['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Aktif</option>
                                        <option value="inactive" <?= ($bk['status'] ?? 'active') === 'inactive' ? 'selected' : '' ?>>Nonaktif</option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_default" value="1" id="editBankDefault<?= $bk['id'] ?>" <?= ! empty($bk['is_default']) ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="editBankDefault<?= $bk['id'] ?>">Jadikan rekening default</label>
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
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/id.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const logoInput  = document.getElementById('inputStoreLogo');
    const previewBox = document.getElementById('storeLogoPreviewBox');
    if (logoInput && previewBox) {
        logoInput.addEventListener('change', function (e) {
            const file = e.target.files && e.target.files[0];
            if (! file) return;
            const reader = new FileReader();
            reader.onload = function (ev) {
                previewBox.innerHTML = `<img src="${ev.target.result}" alt="Preview Logo">`;
            };
            reader.readAsDataURL(file);
        });
    }

    if (typeof flatpickr !== 'undefined') {
        const localeCfg = (flatpickr.l10ns && flatpickr.l10ns.id) ? flatpickr.l10ns.id : {};
        const firstEl   = document.getElementById('inputFirstUsedAt');
        const yearsEl   = document.getElementById('inputSubscribeYears');
        const expEl     = document.getElementById('inputSubscribeExpiresAt');

        let expPicker = null;
        if (expEl) {
            expPicker = flatpickr(expEl, {
                dateFormat: 'Y-m-d',
                altInput: true,
                altFormat: 'd M Y',
                locale: localeCfg,
            });
        }

        function recalcExpiry() {
            if (! firstEl || ! yearsEl || ! firstEl.value) return;
            const yrs = parseInt(yearsEl.value || '1', 10);
            if (isNaN(yrs) || yrs < 1) return;
            const parts = firstEl.value.split('-');
            if (parts.length !== 3) return;
            const d = new Date(parseInt(parts[0], 10) + yrs, parseInt(parts[1], 10) - 1, parseInt(parts[2], 10));
            const yyyy = d.getFullYear();
            const mm   = String(d.getMonth() + 1).padStart(2, '0');
            const dd   = String(d.getDate()).padStart(2, '0');
            const newDate = `${yyyy}-${mm}-${dd}`;
            if (expPicker) {
                expPicker.setDate(newDate, true);
            } else if (expEl) {
                expEl.value = newDate;
            }
        }

        if (firstEl) {
            flatpickr(firstEl, {
                dateFormat: 'Y-m-d',
                altInput: true,
                altFormat: 'd M Y',
                locale: localeCfg,
                onChange: recalcExpiry,
            });
        }
        if (yearsEl) {
            yearsEl.addEventListener('change', recalcExpiry);
            yearsEl.addEventListener('input', recalcExpiry);
        }
    }

    const subContainer = document.getElementById('subItemsContainer');
    const subTotalEl   = document.getElementById('subTotalPreview');
    const btnAddSub    = document.getElementById('btnAddSubItem');

    function recalcSubTotal() {
        if (! subContainer || ! subTotalEl) return;
        let sum = 0;
        subContainer.querySelectorAll('.sub-item-amount').forEach(function (inp) {
            sum += (typeof window.unformatRibuan === 'function')
                ? window.unformatRibuan(inp.value)
                : (parseInt((inp.value || '').replace(/[^0-9]/g, ''), 10) || 0);
        });
        subTotalEl.textContent = 'Rp ' + sum.toLocaleString('id-ID');
    }

    if (btnAddSub && subContainer) {
        btnAddSub.addEventListener('click', function () {
            const row = document.createElement('div');
            row.className = 'sub-item-row d-flex align-items-center gap-2';
            row.innerHTML = `
                <input type="text" name="item_names[]" class="form-control form-control-sm" placeholder="Jenis biaya (mis. Maintenance)" required>
                <div class="input-group input-group-sm" style="max-width: 170px;">
                    <span class="input-group-text">Rp</span>
                    <input type="text" name="item_amounts[]" value="0" class="form-control text-end input-ribuan sub-item-amount" placeholder="0" required>
                </div>
                <button type="button" class="btn btn-outline-danger btn-sm px-2 btn-remove-sub-item" title="Hapus">
                    <i class="bi bi-trash"></i>
                </button>
            `;
            subContainer.appendChild(row);
            row.querySelector('input[name="item_names[]"]').focus();
            recalcSubTotal();
        });
    }

    if (subContainer) {
        subContainer.addEventListener('input', function (e) {
            if (e.target && e.target.classList.contains('sub-item-amount')) {
                recalcSubTotal();
            }
        });
        subContainer.addEventListener('click', function (e) {
            const rmBtn = e.target.closest('.btn-remove-sub-item');
            if (! rmBtn) return;
            const rows = subContainer.querySelectorAll('.sub-item-row');
            if (rows.length <= 1) {
                const inpName = rows[0].querySelector('input[name="item_names[]"]');
                const inpAmt  = rows[0].querySelector('.sub-item-amount');
                if (inpName) inpName.value = '';
                if (inpAmt) inpAmt.value = '0';
                recalcSubTotal();
                return;
            }
            rmBtn.closest('.sub-item-row').remove();
            recalcSubTotal();
        });
    }
});
</script>
<?= $this->endSection() ?>
