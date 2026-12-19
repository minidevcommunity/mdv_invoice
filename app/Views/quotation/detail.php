<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?><?= esc($doc['quote_number']) ?><?= $this->endSection() ?>
<?= $this->section('page_heading') ?>Detail Penawaran<?= $this->endSection() ?>

<?= $this->section('breadcrumb') ?>
    <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>" class="text-decoration-none">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="<?= base_url('quotation') ?>" class="text-decoration-none">Penawaran</a></li>
    <li class="breadcrumb-item active"><?= esc($doc['quote_number']) ?></li>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
use App\Services\DocumentService;

$qs    = DocumentService::quotationStatusMeta((string) $doc['status']);
$fmtRp = static fn (float $v): string => 'Rp ' . number_format($v, 0, ',', '.');
?>

<!-- Toolbar Aksi -->
<div class="card border-0 shadow-sm rounded-3 mb-4">
    <div class="card-body py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <span class="font-monospace fw-bold fs-5 text-dark"><?= esc($doc['quote_number']) ?></span>
            <?php if ((int) $doc['revision_no'] > 0): ?>
                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Revisi R<?= (int) $doc['revision_no'] ?></span>
            <?php endif; ?>
            <span class="badge <?= esc($qs['class']) ?> px-2 py-1"><?= esc($qs['label']) ?></span>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <?php if (can_do('quotation', 'print')): ?>
                <a href="<?= base_url('quotation/print/' . $doc['id']) ?>" target="_blank" class="btn btn-dark btn-sm">
                    <i class="bi bi-printer me-1"></i>Print / PDF
                </a>
            <?php endif; ?>
            <?php if (can_do('quotation', 'edit')): ?>
                <a href="<?= base_url('quotation/edit/' . $doc['id']) ?>" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-pencil me-1"></i>Edit
                </a>
            <?php endif; ?>
            <?php if (can_do('quotation', 'revise')): ?>
                <form action="<?= base_url('quotation/revise/' . $doc['id']) ?>" method="post" class="d-inline" onsubmit="return confirm('Buat versi revisi baru dari penawaran ini?')">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-outline-warning btn-sm"><i class="bi bi-git me-1"></i>Buat Revisi</button>
                </form>
                <a href="<?= base_url('quotation/create?copy_from=' . $doc['id']) ?>" class="btn btn-outline-info btn-sm">
                    <i class="bi bi-files me-1"></i>Copy ke Project Lain
                </a>
            <?php endif; ?>
            <?php if (can_do('quotation', 'convert')): ?>
                <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#modalConvertInvoice">
                    <i class="bi bi-receipt-cutoff me-1"></i>Convert ke Invoice
                </button>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Kolom Kiri: Rincian Dokumen -->
    <div class="col-12 col-xl-8">
        <div class="card border-0 shadow-sm rounded-3 mb-4">
            <div class="card-body p-4">
                <div class="row g-3 pb-3 mb-3 border-bottom small">
                    <div class="col-12 col-md-6">
                        <div class="text-muted text-uppercase fw-bold" style="font-size:0.7rem;">Client &amp; Project</div>
                        <div class="fw-bold text-dark fs-6"><?= esc($doc['client_name'] ?? '-') ?></div>
                        <?php if (! empty($doc['client_pic'])): ?><div>PIC: <?= esc($doc['client_pic']) ?></div><?php endif; ?>
                        <?php if (! empty($doc['client_phone'])): ?><div class="text-muted"><?= esc($doc['client_phone']) ?></div><?php endif; ?>
                        <div class="mt-1">
                            <a href="<?= base_url('project/detail/' . $doc['project_id']) ?>" class="text-decoration-none fw-semibold">
                                <i class="bi bi-kanban me-1"></i><?= esc($doc['project_name'] ?? '-') ?>
                            </a>
                        </div>
                    </div>
                    <div class="col-12 col-md-6 text-md-end">
                        <div class="text-muted text-uppercase fw-bold" style="font-size:0.7rem;">Judul &amp; Tanggal</div>
                        <div class="fw-bold text-dark"><?= esc($doc['title'] ?: '-') ?></div>
                        <div class="text-muted">Tanggal: <?= esc(date('d M Y', strtotime($doc['quote_date']))) ?></div>
                        <?php if (! empty($doc['valid_until'])): ?>
                            <div class="text-muted">Berlaku hingga: <?= esc(date('d M Y', strtotime($doc['valid_until']))) ?></div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Grouped Items Table -->
                <div class="table-responsive">
                    <table class="table table-bordered align-middle small mb-0">
                        <thead class="table-light text-uppercase text-muted" style="font-size:0.72rem;">
                            <tr>
                                <th style="width:42px;" class="text-center">No</th>
                                <th>Fitur / Item</th>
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
                            <tr>
                                <th colspan="4" class="text-end text-muted">Subtotal</th>
                                <th class="text-end"><?= esc($fmtRp((float) $doc['subtotal'])) ?></th>
                            </tr>
                            <?php if ((float) $doc['discount_amount'] > 0): ?>
                                <tr>
                                    <th colspan="4" class="text-end text-muted">
                                        Diskon <?= $doc['discount_type'] === 'percent' ? '(' . rtrim(rtrim(number_format((float) $doc['discount_value'], 2, '.', ''), '0'), '.') . '%)' : '' ?>
                                    </th>
                                    <th class="text-end text-danger">- <?= esc($fmtRp((float) $doc['discount_amount'])) ?></th>
                                </tr>
                            <?php endif; ?>
                            <?php if (! empty($doc['tax_enabled'])): ?>
                                <tr>
                                    <th colspan="4" class="text-end text-muted">PPN Fitur / Item (<?= rtrim(rtrim(number_format((float) $doc['tax_percent'], 2, '.', ''), '0'), '.') ?>%)</th>
                                    <th class="text-end"><?= esc($fmtRp((float) $doc['tax_amount'])) ?></th>
                                </tr>
                            <?php endif; ?>
                            <?php if (! empty($otherCosts)): ?>
                                <tr>
                                    <th colspan="4" class="text-end text-muted">Subtotal Biaya Lainnya</th>
                                    <th class="text-end"><?= esc($fmtRp((float) ($doc['other_cost_subtotal'] ?? 0))) ?></th>
                                </tr>
                                <?php if ((float) ($doc['other_cost_tax_amount'] ?? 0) > 0): ?>
                                    <tr>
                                        <th colspan="4" class="text-end text-muted">PPN Biaya Lainnya</th>
                                        <th class="text-end"><?= esc($fmtRp((float) $doc['other_cost_tax_amount'])) ?></th>
                                    </tr>
                                <?php endif; ?>
                            <?php endif; ?>
                            <tr class="table-light">
                                <th colspan="4" class="text-end fs-6">GRAND TOTAL</th>
                                <th class="text-end fs-6 text-primary"><?= esc($fmtRp((float) $doc['total_amount'])) ?></th>
                            </tr>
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

                <?php if (! empty($doc['terms_conditions'])): ?>
                    <div class="mt-3 pt-3 border-top small">
                        <div class="fw-bold text-dark mb-1">Syarat &amp; Ketentuan</div>
                        <div class="text-muted" style="white-space:pre-line;"><?= esc($doc['terms_conditions']) ?></div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Invoice Terkait -->
        <?php if (! empty($linkedInvoices)): ?>
            <div class="card border-0 shadow-sm rounded-3 mb-4">
                <div class="card-header bg-white py-3">
                    <h6 class="mb-0 fw-bold"><i class="bi bi-receipt text-primary me-2"></i>Invoice dari Penawaran Ini (<?= count($linkedInvoices) ?>)</h6>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Nomor</th>
                                <th>Termin</th>
                                <th class="text-end">Total</th>
                                <th class="text-end">Terbayar</th>
                                <th class="text-center">Status Dokumen</th>
                                <th class="text-center pe-3">Status Bayar</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($linkedInvoices as $li):
                                $lis  = DocumentService::invoiceStatusMeta((string) $li['status']);
                                $lips = DocumentService::invoicePaymentStatusMeta((string) ($li['payment_status'] ?? 'unpaid'));
                            ?>
                                <tr>
                                    <td class="ps-3"><a href="<?= base_url('invoice/detail/' . $li['id']) ?>" class="fw-bold font-monospace text-decoration-none"><?= esc($li['invoice_number']) ?></a></td>
                                    <td><?= esc($li['term_label'] ?: '-') ?></td>
                                    <td class="text-end fw-semibold"><?= esc($fmtRp((float) $li['total_amount'])) ?></td>
                                    <td class="text-end text-success"><?= esc($fmtRp((float) $li['paid_amount'])) ?></td>
                                    <td class="text-center"><span class="badge <?= esc($lis['class']) ?>"><?= esc($lis['label']) ?></span></td>
                                    <td class="text-center pe-3"><span class="badge <?= esc($lips['class']) ?>"><?= esc($lips['label']) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Kolom Kanan: Status, TTD Online & Riwayat Revisi -->
    <div class="col-12 col-xl-4">
        <?php if (can_do('quotation', 'edit')): ?>
            <div class="card border-0 shadow-sm rounded-3 mb-4">
                <div class="card-header bg-white py-3"><h6 class="mb-0 fw-bold"><i class="bi bi-flag text-primary me-2"></i>Ubah Status</h6></div>
                <div class="card-body">
                    <form action="<?= base_url('quotation/update-status/' . $doc['id']) ?>" method="post">
                        <?= csrf_field() ?>
                        <select name="status" class="form-select form-select-sm mb-3">
                            <?php foreach ($statuses as $sk => $sl): ?>
                                <option value="<?= esc($sk) ?>" <?= $doc['status'] === $sk ? 'selected' : '' ?>><?= esc($sl) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="d-flex justify-content-end">
                            <button type="submit" class="btn btn-primary btn-sm px-3">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <!-- Panel Tanda Tangan Online (Owner & Client) -->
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
                            <input type="text" class="form-control bg-white font-monospace" value="<?= esc($slot['url']) ?>" readonly id="signUrl_<?= $rk ?>" style="font-size:0.72rem;">
                            <button type="button" class="btn btn-outline-primary btn-copy-link" data-target="#signUrl_<?= $rk ?>" title="Salin Link">
                                <i class="bi bi-clipboard"></i>
                            </button>
                            <a href="<?= esc($slot['url']) ?>" target="_blank" class="btn btn-outline-secondary" title="Buka Halaman TTD">
                                <i class="bi bi-box-arrow-up-right"></i>
                            </a>
                        </div>

                        <?php if (can_do('quotation', 'sign')): ?>
                            <div class="d-flex flex-wrap gap-1">
                                <?php if ($slot['canInternal']): ?>
                                    <button type="button" class="btn btn-primary btn-xs py-1 px-2" style="font-size:0.74rem;" data-bs-toggle="modal" data-bs-target="#modalInternalSign">
                                        <i class="bi bi-pen me-1"></i>TTD Sekarang
                                    </button>
                                <?php endif; ?>
                                <?php if ($isSigned): ?>
                                    <form action="<?= base_url('quotation/reset-sign/' . $doc['id'] . '/' . $rk) ?>" method="post" onsubmit="return confirm('Reset tanda tangan <?= esc($slot['label']) ?>?')">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-outline-danger btn-xs py-1 px-2" style="font-size:0.74rem;">Reset TTD</button>
                                    </form>
                                <?php endif; ?>
                                <form action="<?= base_url('quotation/regenerate-token/' . $doc['id'] . '/' . $rk) ?>" method="post" onsubmit="return confirm('Buat link baru? Link lama tidak akan berlaku lagi.')">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-outline-secondary btn-xs py-1 px-2" style="font-size:0.74rem;">Ganti Link</button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Riwayat Revisi -->
        <?php if (count($revisions) > 1): ?>
            <div class="card border-0 shadow-sm rounded-3 mb-4">
                <div class="card-header bg-white py-3"><h6 class="mb-0 fw-bold"><i class="bi bi-clock-history text-primary me-2"></i>Riwayat Revisi</h6></div>
                <div class="list-group list-group-flush small">
                    <?php foreach ($revisions as $rev):
                        $rs = DocumentService::quotationStatusMeta((string) $rev['status']);
                    ?>
                        <a href="<?= base_url('quotation/detail/' . $rev['id']) ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center <?= (int) $rev['id'] === (int) $doc['id'] ? 'active' : '' ?>">
                            <div>
                                <div class="fw-bold font-monospace"><?= esc($rev['quote_number']) ?></div>
                                <small class="<?= (int) $rev['id'] === (int) $doc['id'] ? 'text-white-50' : 'text-muted' ?>"><?= esc($fmtRp((float) $rev['total_amount'])) ?></small>
                            </div>
                            <span class="badge <?= (int) $rev['id'] === (int) $doc['id'] ? 'bg-white text-primary' : esc($rs['class']) ?>"><?= esc($rs['label']) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Convert ke Invoice -->
<?php if (can_do('quotation', 'convert')): ?>
    <div class="modal fade" id="modalConvertInvoice" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <form action="<?= base_url('quotation/convert-invoice/' . $doc['id']) ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="modal-header bg-light py-3">
                        <h6 class="modal-title fw-bold"><i class="bi bi-receipt-cutoff text-success me-2"></i>Convert Penawaran ke Invoice</h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="p-2 px-3 bg-light rounded border small mb-3 d-flex justify-content-between">
                            <span>Total Penawaran (<?= esc($doc['quote_number']) ?>)</span>
                            <strong class="text-primary"><?= esc($fmtRp((float) $doc['total_amount'])) ?></strong>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Mode Tagihan</label>
                            <select name="mode" id="convertMode" class="form-select">
                                <option value="term">Termin / DP / Pelunasan (Persen atau Nominal)</option>
                                <option value="full">Invoice Penuh (100% + Salin Semua Item)</option>
                            </select>
                        </div>

                        <div id="convertTermBox">
                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Label Termin</label>
                                <input type="text" name="term_label" value="DP 30%" class="form-control" placeholder="Mis. DP 30%, Termin 2, Pelunasan">
                            </div>
                            <div class="row g-2 mb-3">
                                <div class="col-5">
                                    <label class="form-label small fw-semibold">Persentase (%)</label>
                                    <input type="number" step="0.01" min="0" max="100" name="term_percent" value="30" class="form-control" id="convertPercent">
                                </div>
                                <div class="col-7">
                                    <label class="form-label small fw-semibold">Atau Nominal Custom (Rp)</label>
                                    <input type="text" name="custom_amount" value="0" class="form-control text-end input-ribuan" id="convertCustomAmt" placeholder="Kosong/0 = hitung dari %">
                                </div>
                            </div>
                            <div class="small text-muted mb-3">Estimasi nominal termin: <strong class="text-dark" id="convertPreview"><?= esc($fmtRp(round((float) $doc['total_amount'] * 0.30))) ?></strong></div>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Tanggal Invoice</label>
                                <input type="date" name="invoice_date" value="<?= date('Y-m-d') ?>" class="form-control" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Jatuh Tempo</label>
                                <input type="date" name="due_date" value="<?= date('Y-m-d', strtotime('+7 days')) ?>" class="form-control">
                            </div>
                        </div>

                        <div class="mb-0">
                            <label class="form-label small fw-semibold">Rekening Tujuan</label>
                            <select name="bank_account_id" class="form-select">
                                <option value="">-- Gunakan rekening penawaran / default --</option>
                                <?php foreach ($banks as $bk): ?>
                                    <option value="<?= $bk['id'] ?>" <?= (int) ($doc['bank_account_id'] ?? 0) === (int) $bk['id'] ? 'selected' : '' ?>>
                                        <?= esc($bk['bank_name']) ?> - <?= esc($bk['account_number']) ?> (<?= esc($bk['account_holder']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer bg-light py-2">
                        <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-sm btn-success px-3"><i class="bi bi-check2-circle me-1"></i>Terbitkan Invoice</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php if (can_do('quotation', 'sign')): ?>
    <?= view('partials/_sign_modal', [
        'actionUrl'    => base_url('quotation/sign-internal/' . $doc['id']),
        'defaultName'  => $doc['owner_sign_name'] ?: (session()->get('name') ?? ''),
        'defaultTitle' => $doc['owner_sign_title'] ?: 'Owner / Pimpinan',
        'modalId'      => 'modalInternalSign',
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

    const modeEl   = document.getElementById('convertMode');
    const termBox  = document.getElementById('convertTermBox');
    const pctEl    = document.getElementById('convertPercent');
    const cusEl    = document.getElementById('convertCustomAmt');
    const prevEl   = document.getElementById('convertPreview');
    const baseAmt  = <?= (float) $doc['total_amount'] ?>;

    function updateConvertPreview() {
        if (! modeEl || ! termBox) return;
        termBox.classList.toggle('d-none', modeEl.value !== 'term');
        const custom = window.unformatRibuan(cusEl?.value || '0');
        const pct    = parseFloat(pctEl?.value || '0') || 0;
        const val    = custom > 0 ? custom : Math.round(baseAmt * (pct / 100));
        if (prevEl) prevEl.textContent = 'Rp ' + val.toLocaleString('id-ID');
    }

    if (modeEl) modeEl.addEventListener('change', updateConvertPreview);
    if (pctEl)  pctEl.addEventListener('input', updateConvertPreview);
    if (cusEl)  cusEl.addEventListener('input', updateConvertPreview);
});
</script>
<?= $this->endSection() ?>
