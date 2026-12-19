<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?><?= esc($doc['invoice_number']) ?><?= $this->endSection() ?>
<?= $this->section('page_heading') ?>Detail Invoice<?= $this->endSection() ?>

<?= $this->section('breadcrumb') ?>
    <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>" class="text-decoration-none">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="<?= base_url('invoice') ?>" class="text-decoration-none">Invoice</a></li>
    <li class="breadcrumb-item active"><?= esc($doc['invoice_number']) ?></li>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
use App\Services\DocumentService;

$is    = DocumentService::invoiceStatusMeta((string) $doc['status']);
$ps    = DocumentService::invoicePaymentStatusMeta((string) ($doc['payment_status'] ?? 'unpaid'));
$fmtRp = static fn (float $v): string => 'Rp ' . number_format($v, 0, ',', '.');
?>

<div class="card border-0 shadow-sm rounded-3 mb-4">
    <div class="card-body py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <span class="font-monospace fw-bold fs-5 text-dark"><?= esc($doc['invoice_number']) ?></span>
            <?php if (! empty($doc['term_label'])): ?>
                <span class="badge bg-light text-dark border"><?= esc($doc['term_label']) ?></span>
            <?php endif; ?>
            <span class="badge <?= esc($is['class']) ?> px-2 py-1" title="Status Dokumen">Dokumen: <?= esc($is['label']) ?></span>
            <span class="badge <?= esc($ps['class']) ?> px-2 py-1" title="Status Pembayaran">Bayar: <?= esc($ps['label']) ?></span>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <?php if (can_do('invoice', 'print')): ?>
                <a href="<?= base_url('invoice/print/' . $doc['id']) ?>" target="_blank" class="btn btn-dark btn-sm">
                    <i class="bi bi-printer me-1"></i>Print / PDF
                </a>
            <?php endif; ?>
            <?php if (can_do('invoice', 'edit')): ?>
                <a href="<?= base_url('invoice/edit/' . $doc['id']) ?>" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-pencil me-1"></i>Edit
                </a>
            <?php endif; ?>
            <?php if (can_do('invoice', 'payment')): ?>
                <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#modalAddPayment">
                    <i class="bi bi-cash-coin me-1"></i>Catat Pembayaran
                </button>
            <?php endif; ?>
            <?php if (can_do('invoice', 'create')): ?>
                <a href="<?= base_url('invoice/create?copy_from=' . $doc['id']) ?>" class="btn btn-outline-info btn-sm">
                    <i class="bi bi-files me-1"></i>Copy
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-12 col-xl-8">
        <div class="card border-0 shadow-sm rounded-3 mb-4">
            <div class="card-body p-4">
                <div class="row g-3 pb-3 mb-3 border-bottom small">
                    <div class="col-12 col-md-6">
                        <div class="text-muted text-uppercase fw-bold" style="font-size:0.7rem;">Client &amp; Project</div>
                        <div class="fw-bold text-dark fs-6"><?= esc($doc['client_name'] ?? '-') ?></div>
                        <?php if (! empty($doc['client_pic'])): ?><div>PIC: <?= esc($doc['client_pic']) ?></div><?php endif; ?>
                        <div class="mt-1">
                            <a href="<?= base_url('project/detail/' . $doc['project_id']) ?>" class="text-decoration-none fw-semibold">
                                <i class="bi bi-kanban me-1"></i><?= esc($doc['project_name'] ?? '-') ?>
                            </a>
                        </div>
                        <?php if (! empty($doc['quotation_id']) && ! empty($doc['quote_number'])): ?>
                            <div class="mt-1 text-muted">
                                Ref. Penawaran: <a href="<?= base_url('quotation/detail/' . $doc['quotation_id']) ?>" class="font-monospace text-decoration-none"><?= esc($doc['quote_number']) ?></a>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="col-12 col-md-6 text-md-end">
                        <div class="text-muted text-uppercase fw-bold" style="font-size:0.7rem;">Judul &amp; Tanggal</div>
                        <div class="fw-bold text-dark"><?= esc($doc['title'] ?: '-') ?></div>
                        <div class="text-muted">Tanggal: <?= esc(date('d M Y', strtotime($doc['invoice_date']))) ?></div>
                        <?php if (! empty($doc['due_date'])): ?>
                            <div class="text-muted">Jatuh Tempo: <?= esc(date('d M Y', strtotime($doc['due_date']))) ?></div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered align-middle small mb-0">
                        <thead class="table-light text-uppercase text-muted" style="font-size:0.72rem;">
                            <tr>
                                <th style="width:42px;" class="text-center">No</th>
                                <th>Item Tagihan</th>
                                <th style="width:90px;" class="text-center">Qty</th>
                                <th style="width:130px;" class="text-end">Harga</th>
                                <th style="width:135px;" class="text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $no = 1; foreach ($groupedItems as $cat => $catItems): ?>
                                <tr class="table-primary bg-opacity-25">
                                    <td colspan="5" class="fw-bold text-primary py-2"><i class="bi bi-folder2 me-1"></i><?= esc($cat) ?></td>
                                </tr>
                                <?php foreach ($catItems as $it): ?>
                                    <tr>
                                        <td class="text-center text-muted"><?= $no++ ?></td>
                                        <td>
                                            <div class="fw-semibold text-dark"><?= esc($it['name']) ?></div>
                                            <?php if (! empty($it['description'])): ?>
                                                <div class="text-muted" style="white-space:pre-line;"><?= esc($it['description']) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center"><?= rtrim(rtrim(number_format((float) $it['qty'], 2, '.', ''), '0'), '.') ?> <?= esc($it['unit']) ?></td>
                                        <td class="text-end"><?= esc($fmtRp((float) $it['unit_price'])) ?></td>
                                        <td class="text-end fw-semibold"><?= esc($fmtRp((float) $it['subtotal'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr><th colspan="4" class="text-end text-muted">Subtotal</th><th class="text-end"><?= esc($fmtRp((float) $doc['subtotal'])) ?></th></tr>
                            <?php if ((float) $doc['discount_amount'] > 0): ?>
                                <tr><th colspan="4" class="text-end text-muted">Diskon</th><th class="text-end text-danger">- <?= esc($fmtRp((float) $doc['discount_amount'])) ?></th></tr>
                            <?php endif; ?>
                            <?php if (! empty($doc['tax_enabled'])): ?>
                                <tr><th colspan="4" class="text-end text-muted">PPN Fitur / Item (<?= rtrim(rtrim(number_format((float) $doc['tax_percent'], 2, '.', ''), '0'), '.') ?>%)</th><th class="text-end"><?= esc($fmtRp((float) $doc['tax_amount'])) ?></th></tr>
                            <?php endif; ?>
                            <?php if (! empty($otherCosts)): ?>
                                <tr><th colspan="4" class="text-end text-muted">Subtotal Biaya Lainnya</th><th class="text-end"><?= esc($fmtRp((float) ($doc['other_cost_subtotal'] ?? 0))) ?></th></tr>
                                <?php if ((float) ($doc['other_cost_tax_amount'] ?? 0) > 0): ?>
                                    <tr><th colspan="4" class="text-end text-muted">PPN Biaya Lainnya</th><th class="text-end"><?= esc($fmtRp((float) $doc['other_cost_tax_amount'])) ?></th></tr>
                                <?php endif; ?>
                            <?php endif; ?>
                            <tr class="table-light"><th colspan="4" class="text-end fs-6">TOTAL TAGIHAN</th><th class="text-end fs-6 text-primary"><?= esc($fmtRp((float) $doc['total_amount'])) ?></th></tr>
                            <tr><th colspan="4" class="text-end text-muted">Sudah Dibayar</th><th class="text-end text-success"><?= esc($fmtRp((float) $doc['paid_amount'])) ?></th></tr>
                            <tr><th colspan="4" class="text-end"><?= $balance > 0 ? 'SISA TAGIHAN' : 'STATUS' ?></th><th class="text-end <?= $balance > 0 ? 'text-danger' : 'text-success' ?>"><?= $balance > 0 ? esc($fmtRp($balance)) : 'LUNAS' ?></th></tr>
                        </tfoot>
                    </table>
                </div>

                <?php if (! empty($otherCosts)): ?>
                    <div class="mt-3">
                        <h6 class="small fw-bold text-dark mb-2"><i class="bi bi-plus-square-dotted text-warning me-1"></i>Rincian Biaya Lainnya (Terpisah)</h6>
                        <div class="table-responsive">
                            <table class="table table-bordered align-middle small mb-0">
                                <thead class="table-light text-uppercase text-muted" style="font-size:0.72rem;">
                                    <tr>
                                        <th style="width:42px;" class="text-center">No</th>
                                        <th>Nama Biaya</th>
                                        <th style="width:125px;" class="text-end">Nominal</th>
                                        <th style="width:110px;" class="text-center">PPN</th>
                                        <th style="width:135px;" class="text-end">Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($otherCosts as $ocIdx => $oc): ?>
                                        <tr>
                                            <td class="text-center text-muted"><?= $ocIdx + 1 ?></td>
                                            <td>
                                                <div class="fw-semibold text-dark"><?= esc($oc['name']) ?></div>
                                                <?php if (! empty($oc['description'])): ?>
                                                    <div class="text-muted"><?= esc($oc['description']) ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-end"><?= esc($fmtRp((float) $oc['amount'])) ?></td>
                                            <td class="text-center">
                                                <?php if (! empty($oc['tax_enabled'])): ?>
                                                    <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle"><?= rtrim(rtrim(number_format((float) $oc['tax_percent'], 2, '.', ''), '0'), '.') ?>%</span>
                                                    <div class="text-muted" style="font-size:0.72rem;"><?= esc($fmtRp((float) $oc['tax_amount'])) ?></div>
                                                <?php else: ?>
                                                    <span class="text-muted">Non-PPN</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-end fw-semibold"><?= esc($fmtRp((float) $oc['total'])) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot class="table-light">
                                    <tr>
                                        <th colspan="4" class="text-end">Total Biaya Lainnya</th>
                                        <th class="text-end text-primary"><?= esc($fmtRp((float) ($doc['other_cost_total'] ?? 0))) ?></th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (! empty($bank)): ?>
                    <div class="alert alert-light border mt-3 mb-0 small">
                        <div class="fw-bold text-dark mb-1"><i class="bi bi-bank text-primary me-1"></i>Rekening Pembayaran</div>
                        <strong><?= esc($bank['bank_name']) ?></strong> &bull; <span class="font-monospace fw-bold"><?= esc($bank['account_number']) ?></span> &bull; a.n. <?= esc($bank['account_holder']) ?>
                    </div>
                <?php endif; ?>

                <?php if (! empty($doc['terms_conditions'])): ?>
                    <div class="mt-3 pt-3 border-top small">
                        <div class="fw-bold text-dark mb-1">Syarat &amp; Ketentuan</div>
                        <div class="text-muted" style="white-space:pre-line;"><?= esc($doc['terms_conditions']) ?></div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Riwayat Pembayaran -->
        <div class="card border-0 shadow-sm rounded-3 mb-4">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-bold"><i class="bi bi-cash-stack text-success me-2"></i>Riwayat Pembayaran (<?= count($payments) ?>)</h6>
                <?php if (can_do('invoice', 'payment')): ?>
                    <button type="button" class="btn btn-outline-success btn-sm py-0 px-2" data-bs-toggle="modal" data-bs-target="#modalAddPayment">
                        <i class="bi bi-plus-lg me-1"></i>Tambah
                    </button>
                <?php endif; ?>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Tanggal</th>
                            <th>Metode &amp; Referensi</th>
                            <th>Catatan</th>
                            <th class="text-end">Nominal</th>
                            <?php if (can_do('invoice', 'payment')): ?><th class="text-center pe-3" style="width:60px;">Hapus</th><?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($payments)): ?>
                            <tr><td colspan="5" class="text-center py-4 text-muted">Belum ada pembayaran tercatat.</td></tr>
                        <?php else: ?>
                            <?php foreach ($payments as $pay): ?>
                                <tr>
                                    <td class="ps-3"><?= esc(date('d M Y', strtotime($pay['payment_date']))) ?></td>
                                    <td>
                                        <div class="fw-semibold"><?= esc($pay['payment_method']) ?></div>
                                        <?php if (! empty($pay['reference_no'])): ?><small class="font-monospace text-muted"><?= esc($pay['reference_no']) ?></small><?php endif; ?>
                                    </td>
                                    <td class="text-muted"><?= esc($pay['notes'] ?: '-') ?></td>
                                    <td class="text-end fw-bold text-success"><?= esc($fmtRp((float) $pay['amount'])) ?></td>
                                    <?php if (can_do('invoice', 'payment')): ?>
                                        <td class="text-center pe-3">
                                            <form action="<?= base_url('invoice/payment/delete/' . $doc['id'] . '/' . $pay['id']) ?>" method="post" onsubmit="return confirm('Hapus catatan pembayaran ini?')">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-1"><i class="bi bi-trash"></i></button>
                                            </form>
                                        </td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-4">
        <div class="card border-0 shadow-sm rounded-3 mb-4">
            <div class="card-header bg-white py-3"><h6 class="mb-0 fw-bold"><i class="bi bi-flag text-primary me-2"></i>Status Dokumen &amp; Pembayaran</h6></div>
            <div class="card-body">
                <div class="p-2 px-3 rounded-3 bg-light border mb-3 d-flex align-items-center justify-content-between small">
                    <span class="text-muted fw-semibold">Status Pembayaran</span>
                    <span class="badge <?= esc($ps['class']) ?>"><?= esc($ps['label']) ?></span>
                </div>
                <div class="text-muted mb-3" style="font-size:0.74rem;">
                    Status pembayaran otomatis mengikuti riwayat pembayaran yang dicatat dan tanggal jatuh tempo invoice.
                </div>
                <?php if (can_do('invoice', 'edit')): ?>
                    <form action="<?= base_url('invoice/update-status/' . $doc['id']) ?>" method="post">
                        <?= csrf_field() ?>
                        <label class="form-label small fw-semibold mb-1">Ubah Status Dokumen</label>
                        <select name="status" class="form-select form-select-sm mb-3">
                            <?php foreach ($statuses as $sk => $sl): ?>
                                <option value="<?= esc($sk) ?>" <?= $doc['status'] === $sk ? 'selected' : '' ?>><?= esc($sl) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="d-flex justify-content-end">
                            <button type="submit" class="btn btn-primary btn-sm px-3">Simpan</button>
                        </div>
                    </form>
                <?php else: ?>
                    <div class="p-2 px-3 rounded-3 bg-light border d-flex align-items-center justify-content-between small">
                        <span class="text-muted fw-semibold">Status Dokumen</span>
                        <span class="badge <?= esc($is['class']) ?>"><?= esc($is['label']) ?></span>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Panel TTD Online -->
        <div class="card border-0 shadow-sm rounded-3 mb-4">
            <div class="card-header bg-white py-3"><h6 class="mb-0 fw-bold"><i class="bi bi-pen text-primary me-2"></i>Tanda Tangan Online</h6></div>
            <div class="card-body d-flex flex-column gap-3">
                <?php foreach ([
                    ['role' => 'owner',  'label' => 'Owner / Perusahaan', 'url' => $ownerSignUrl,  'canInternal' => true],
                    ['role' => 'client', 'label' => 'Client / Klien',     'url' => $clientSignUrl, 'canInternal' => false],
                ] as $slot):
                    $rk       = $slot['role'];
                    $isSigned = ! empty($doc[$rk . '_signed_at']);
                    $imgPath  = (string) ($doc[$rk . '_sign_image'] ?? '');
                ?>
                    <div class="p-3 rounded-3 border bg-light bg-opacity-50">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-bold small text-dark"><?= esc($slot['label']) ?></span>
                            <span class="badge <?= $isSigned ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-secondary-subtle text-secondary border' ?>">
                                <?= $isSigned ? 'Sudah TTD' : 'Belum TTD' ?>
                            </span>
                        </div>
                        <?php if ($isSigned && $imgPath !== ''): ?>
                            <div class="bg-white border rounded p-2 text-center mb-2">
                                <img src="<?= esc(base_url($imgPath)) ?>" alt="TTD <?= esc($slot['label']) ?>" style="max-height:70px;max-width:100%;">
                                <div class="small fw-semibold text-dark mt-1"><?= esc($doc[$rk . '_sign_name']) ?></div>
                                <div class="text-muted" style="font-size:0.7rem;"><?= esc($doc[$rk . '_sign_title'] ?: '') ?> &bull; <?= esc(date('d M Y H:i', strtotime($doc[$rk . '_signed_at']))) ?></div>
                            </div>
                        <?php endif; ?>
                        <div class="input-group input-group-sm mb-2">
                            <input type="text" class="form-control bg-white font-monospace" value="<?= esc($slot['url']) ?>" readonly id="invSignUrl_<?= $rk ?>" style="font-size:0.72rem;">
                            <button type="button" class="btn btn-outline-primary btn-copy-link" data-target="#invSignUrl_<?= $rk ?>" title="Salin Link"><i class="bi bi-clipboard"></i></button>
                            <a href="<?= esc($slot['url']) ?>" target="_blank" class="btn btn-outline-secondary" title="Buka Halaman TTD"><i class="bi bi-box-arrow-up-right"></i></a>
                        </div>
                        <?php if (can_do('invoice', 'sign')): ?>
                            <div class="d-flex flex-wrap gap-1">
                                <?php if ($slot['canInternal']): ?>
                                    <button type="button" class="btn btn-primary btn-xs py-1 px-2" style="font-size:0.74rem;" data-bs-toggle="modal" data-bs-target="#modalInvInternalSign">
                                        <i class="bi bi-pen me-1"></i>TTD Sekarang
                                    </button>
                                <?php endif; ?>
                                <?php if ($isSigned): ?>
                                    <form action="<?= base_url('invoice/reset-sign/' . $doc['id'] . '/' . $rk) ?>" method="post" onsubmit="return confirm('Reset tanda tangan <?= esc($slot['label']) ?>?')">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-outline-danger btn-xs py-1 px-2" style="font-size:0.74rem;">Reset TTD</button>
                                    </form>
                                <?php endif; ?>
                                <form action="<?= base_url('invoice/regenerate-token/' . $doc['id'] . '/' . $rk) ?>" method="post" onsubmit="return confirm('Buat link baru? Link lama tidak akan berlaku lagi.')">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-outline-secondary btn-xs py-1 px-2" style="font-size:0.74rem;">Ganti Link</button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<?php if (can_do('invoice', 'payment')): ?>
    <div class="modal fade" id="modalAddPayment" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <form action="<?= base_url('invoice/payment/store/' . $doc['id']) ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="modal-header bg-light py-3">
                        <h6 class="modal-title fw-bold"><i class="bi bi-cash-coin text-success me-2"></i>Catat Pembayaran</h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="p-2 px-3 bg-light rounded border small mb-3 d-flex justify-content-between">
                            <span>Sisa Tagihan Saat Ini</span>
                            <strong class="<?= $balance > 0 ? 'text-danger' : 'text-success' ?>"><?= esc($fmtRp($balance)) ?></strong>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-5">
                                <label class="form-label small fw-semibold">Tanggal Bayar</label>
                                <input type="date" name="payment_date" value="<?= date('Y-m-d') ?>" class="form-control" required>
                            </div>
                            <div class="col-7">
                                <label class="form-label small fw-semibold">Nominal <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text">Rp</span>
                                    <input type="text" name="amount" value="<?= $balance > 0 ? number_format($balance, 0, ',', '.') : '0' ?>" class="form-control text-end input-ribuan" required>
                                </div>
                            </div>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Metode</label>
                                <input type="text" name="payment_method" value="Transfer Bank" class="form-control">
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">No. Referensi</label>
                                <input type="text" name="reference_no" class="form-control" placeholder="Opsional">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Rekening Penerima</label>
                            <select name="bank_account_id" class="form-select">
                                <option value="">-- Pilih Rekening --</option>
                                <?php foreach ($banks as $bk): ?>
                                    <option value="<?= $bk['id'] ?>" <?= (int) ($doc['bank_account_id'] ?? 0) === (int) $bk['id'] ? 'selected' : '' ?>>
                                        <?= esc($bk['bank_name']) ?> - <?= esc($bk['account_number']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-0">
                            <label class="form-label small fw-semibold">Catatan</label>
                            <textarea name="notes" rows="2" class="form-control"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer bg-light py-2">
                        <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-sm btn-success px-3">Simpan Pembayaran</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php if (can_do('invoice', 'sign')): ?>
    <?= view('partials/_sign_modal', [
        'actionUrl'    => base_url('invoice/sign-internal/' . $doc['id']),
        'defaultName'  => $doc['owner_sign_name'] ?: (session()->get('name') ?? ''),
        'defaultTitle' => $doc['owner_sign_title'] ?: 'Owner / Pimpinan',
        'modalId'      => 'modalInvInternalSign',
    ]) ?>
<?php endif; ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.btn-copy-link').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const inp = document.querySelector(btn.dataset.target);
            if (! inp) return;
            navigator.clipboard?.writeText(inp.value).then(function () {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Link tanda tangan disalin!', timer: 1800, showConfirmButton: false });
                }
            }).catch(function () {
                inp.select();
                document.execCommand('copy');
            });
        });
    });
});
</script>
<?= $this->endSection() ?>
