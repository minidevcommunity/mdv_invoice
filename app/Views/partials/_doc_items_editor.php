<?php
/**
 * Shared Dynamic Document Items & Separate Other Costs Editor (used by Quotation & Invoice forms).
 * Expected vars:
 * - $items (array)
 * - $otherCosts (array)
 * - $catalogs (array)
 * - $otherCostCatalogs (array)
 * - $categories (array)
 * - $doc (array)
 */
$editorItems     = ! empty($items) ? $items : [];
$editorOthers    = ! empty($otherCosts) ? $otherCosts : [];
$editorCats      = (array) ($categories ?? []);
$editorCata      = (array) ($catalogs ?? []);
$editorOtherCata = (array) ($otherCostCatalogs ?? []);
$discType     = (string) ($doc['discount_type'] ?? 'amount');
$discValRaw   = (float) ($doc['discount_value'] ?? 0);
$discDisplay  = $discType === 'percent'
    ? rtrim(rtrim(number_format($discValRaw, 2, '.', ''), '0'), '.')
    : number_format($discValRaw, 0, ',', '.');
$taxOn        = ! empty($doc['tax_enabled']);
$taxPct       = (float) ($doc['tax_percent'] ?? 11);
?>

<!-- DAFTAR FITUR / ITEM & BIAYA LAINNYA (1 CARD) -->
<div class="card border-0 shadow-sm rounded-3 mb-4">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-dark"><i class="bi bi-list-check text-primary me-2"></i>Daftar Fitur / Item &amp; Biaya Lainnya</h6>
        <small class="text-muted">Atur rincian fitur/modul berdasarkan kategori dan tambahkan biaya lainnya (dengan opsi PPN per baris) dalam satu formulir.</small>
    </div>
    <div class="card-body p-3 p-md-4">
        <!-- BAGIAN 1: DAFTAR FITUR / ITEM -->
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <div>
                <h6 class="mb-0 fw-bold text-dark small text-uppercase"><i class="bi bi-layers text-primary me-1"></i>Daftar Fitur / Item</h6>
                <small class="text-muted">Kelompokkan item berdasarkan kategori/grup (contoh: Modul Autentikasi, Modul Transaksi).</small>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalPickCatalog">
                    <i class="bi bi-layers me-1"></i>Ambil dari Katalog Fitur
                </button>
                <button type="button" class="btn btn-primary btn-sm" id="btnAddDocItemRow">
                    <i class="bi bi-plus-lg me-1"></i>Tambah Item Manual
                </button>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered align-middle mb-0 small" id="docItemsTable">
                <thead class="table-light text-uppercase text-muted" style="font-size:0.72rem;">
                    <tr>
                        <th style="width:170px;">Kategori / Grup</th>
                        <th>Nama Fitur &amp; Deskripsi</th>
                        <th style="width:75px;" class="text-center">Qty</th>
                        <th style="width:100px;">Satuan</th>
                        <th style="width:145px;" class="text-end">Harga Satuan</th>
                        <th style="width:135px;" class="text-end">Subtotal</th>
                        <th style="width:46px;" class="text-center"><i class="bi bi-trash"></i></th>
                    </tr>
                </thead>
                <tbody id="docItemsTbody"></tbody>
            </table>
        </div>
        <div id="docItemsEmptyHint" class="text-center py-4 text-muted small border border-top-0 rounded-bottom d-none">
            Belum ada item. Klik <strong>Ambil dari Katalog Fitur</strong> atau <strong>Tambah Item Manual</strong>.
        </div>

        <div class="d-flex justify-content-end mt-3">
            <div class="p-3 rounded-3 bg-light border w-100" style="max-width:460px;">
                <div class="d-flex justify-content-between align-items-center mb-2 small">
                    <span class="text-muted fw-semibold">Subtotal Fitur / Item</span>
                    <span class="fw-bold text-dark" id="calcSubtotal">Rp 0</span>
                </div>
                <div class="row g-2 align-items-center mb-2">
                    <div class="col-5">
                        <select name="discount_type" id="calcDiscountType" class="form-select form-select-sm bg-white">
                            <option value="amount" <?= $discType === 'amount' ? 'selected' : '' ?>>Diskon (Rp)</option>
                            <option value="percent" <?= $discType === 'percent' ? 'selected' : '' ?>>Diskon (%)</option>
                        </select>
                    </div>
                    <div class="col-7">
                        <input type="text" name="discount_value" id="calcDiscountValue" value="<?= esc($discDisplay) ?>" class="form-control form-control-sm text-end bg-white" placeholder="0">
                    </div>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-2 small">
                    <span class="text-muted">Potongan Diskon</span>
                    <span class="text-danger fw-semibold" id="calcDiscountAmount">- Rp 0</span>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div class="form-check form-switch mb-0">
                        <input type="hidden" name="tax_enabled" value="0">
                        <input class="form-check-input" type="checkbox" name="tax_enabled" value="1" id="calcTaxEnabled" <?= $taxOn ? 'checked' : '' ?>>
                        <label class="form-check-label small fw-semibold" for="calcTaxEnabled">PPN Fitur / Item</label>
                    </div>
                    <div class="input-group input-group-sm" style="max-width:110px;">
                        <input type="text" name="tax_percent" id="calcTaxPercent" value="<?= esc(rtrim(rtrim(number_format($taxPct, 2, '.', ''), '0'), '.')) ?>" class="form-control text-end bg-white">
                        <span class="input-group-text">%</span>
                    </div>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-2 small">
                    <span class="text-muted">Nominal PPN Fitur / Item</span>
                    <span class="text-dark fw-semibold" id="calcTaxAmount">Rp 0</span>
                </div>
                <div class="d-flex justify-content-between align-items-center pt-2 border-top small">
                    <span class="fw-bold text-dark">Total Fitur / Item</span>
                    <span class="fw-bold text-primary" id="calcItemsTotal">Rp 0</span>
                </div>
            </div>
        </div>

        <hr class="my-4">

        <!-- BAGIAN 2: BIAYA LAINNYA (DENGAN OPSI PPN PER ITEM) -->
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <div>
                <h6 class="mb-0 fw-bold text-dark small text-uppercase"><i class="bi bi-plus-square-dotted text-warning me-1"></i>Biaya Lainnya</h6>
                <small class="text-muted">Terpisah dari perhitungan diskon/PPN fitur (contoh: Domain, Hosting, Biaya Transport, Materai). Atur opsi PPN per baris.</small>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#modalPickOtherCostCatalog">
                    <i class="bi bi-collection me-1"></i>Ambil dari Katalog Biaya
                </button>
                <button type="button" class="btn btn-outline-warning text-dark btn-sm" id="btnAddOtherCostRow">
                    <i class="bi bi-plus-lg me-1"></i>Tambah Biaya Lainnya
                </button>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered align-middle mb-0 small" id="otherCostsTable">
                <thead class="table-light text-uppercase text-muted" style="font-size:0.72rem;">
                    <tr>
                        <th>Nama Biaya &amp; Keterangan</th>
                        <th style="width:160px;" class="text-end">Nominal (Rp)</th>
                        <th style="width:170px;" class="text-center">Opsi PPN</th>
                        <th style="width:130px;" class="text-end">Nilai PPN</th>
                        <th style="width:140px;" class="text-end">Subtotal</th>
                        <th style="width:46px;" class="text-center"><i class="bi bi-trash"></i></th>
                    </tr>
                </thead>
                <tbody id="otherCostsTbody"></tbody>
            </table>
        </div>
        <div id="otherCostsEmptyHint" class="text-center py-3 text-muted small border border-top-0 rounded-bottom">
            Tidak ada biaya lainnya. Klik <strong>Ambil dari Katalog Biaya</strong> atau <strong>Tambah Biaya Lainnya</strong> jika diperlukan.
        </div>

        <!-- RINGKASAN GRAND TOTAL -->
        <div class="d-flex justify-content-end mt-4 pt-3 border-top">
            <div class="p-3 rounded-3 bg-primary-subtle bg-opacity-25 border border-primary-subtle w-100" style="max-width:460px;">
                <div class="d-flex justify-content-between align-items-center mb-1 small">
                    <span class="text-muted fw-semibold">Total Fitur / Item (Net)</span>
                    <span class="fw-semibold text-dark" id="summaryItemsTotal">Rp 0</span>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-1 small">
                    <span class="text-muted">Subtotal Biaya Lainnya</span>
                    <span class="fw-semibold text-dark" id="calcOtherSubtotal">Rp 0</span>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-2 small">
                    <span class="text-muted">Total PPN Biaya Lainnya</span>
                    <span class="fw-semibold text-dark" id="calcOtherTaxAmount">Rp 0</span>
                </div>
                <div class="d-flex justify-content-between align-items-center pt-2 border-top border-primary-subtle">
                    <span class="fw-bold text-dark">GRAND TOTAL</span>
                    <span class="fs-4 fw-bold text-primary" id="calcGrandTotal">Rp 0</span>
                </div>
            </div>
        </div>
    </div>
</div>

<datalist id="docCategoryDatalist">
    <?php foreach ($editorCats as $cat): ?>
        <option value="<?= esc($cat) ?>">
    <?php endforeach; ?>
</datalist>

<!-- Modal Pilih dari Katalog Fitur -->
<div class="modal fade" id="modalPickCatalog" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light py-3">
                <h6 class="modal-title fw-bold"><i class="bi bi-layers text-primary me-2"></i>Pilih Fitur dari Master Katalog</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-3">
                <div class="mb-3">
                    <input type="text" id="catalogSearchInput" class="form-control form-control-sm" placeholder="Cari kategori atau nama fitur...">
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle small mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width:40px;" class="text-center">
                                    <input type="checkbox" class="form-check-input" id="catalogCheckAll">
                                </th>
                                <th>Kategori &amp; Fitur</th>
                                <th class="text-center">Satuan</th>
                                <th class="text-end">Harga Default</th>
                            </tr>
                        </thead>
                        <tbody id="catalogPickerBody">
                            <?php if (empty($editorCata)): ?>
                                <tr><td colspan="4" class="text-center py-4 text-muted">Belum ada item katalog aktif.</td></tr>
                            <?php else: ?>
                                <?php foreach ($editorCata as $ci): ?>
                                    <tr class="catalog-pick-row" data-search="<?= esc(strtolower($ci['category'] . ' ' . $ci['name'] . ' ' . ($ci['description'] ?? ''))) ?>">
                                        <td class="text-center">
                                            <input type="checkbox" class="form-check-input catalog-pick-cb"
                                                data-category="<?= esc($ci['category']) ?>"
                                                data-name="<?= esc($ci['name']) ?>"
                                                data-description="<?= esc($ci['description'] ?? '') ?>"
                                                data-unit="<?= esc($ci['unit']) ?>"
                                                data-price="<?= (float) $ci['default_price'] ?>">
                                        </td>
                                        <td>
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle mb-1" style="font-size:0.65rem;"><?= esc($ci['category']) ?></span>
                                            <div class="fw-semibold text-dark"><?= esc($ci['name']) ?></div>
                                            <?php if (! empty($ci['description'])): ?>
                                                <div class="text-muted" style="font-size:0.74rem;"><?= esc($ci['description']) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center"><?= esc($ci['unit']) ?></td>
                                        <td class="text-end fw-semibold">Rp <?= number_format((float) $ci['default_price'], 0, ',', '.') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Tutup</button>
                <button type="button" class="btn btn-sm btn-primary px-3" id="btnInsertSelectedCatalog">
                    <i class="bi bi-plus-circle me-1"></i>Masukkan Fitur Terpilih
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Pilih dari Katalog Biaya Lainnya -->
<div class="modal fade" id="modalPickOtherCostCatalog" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light py-3">
                <h6 class="modal-title fw-bold"><i class="bi bi-plus-square-dotted text-warning me-2"></i>Pilih Biaya dari Master Katalog</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-3">
                <div class="mb-3">
                    <input type="text" id="ocCatalogSearchInput" class="form-control form-control-sm" placeholder="Cari nama biaya atau keterangan...">
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle small mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width:40px;" class="text-center">
                                    <input type="checkbox" class="form-check-input" id="ocCatalogCheckAll">
                                </th>
                                <th>Nama Biaya &amp; Keterangan</th>
                                <th class="text-center">Default PPN</th>
                                <th class="text-end">Nominal Default</th>
                            </tr>
                        </thead>
                        <tbody id="ocCatalogPickerBody">
                            <?php if (empty($editorOtherCata)): ?>
                                <tr><td colspan="4" class="text-center py-4 text-muted">Belum ada template biaya lainnya aktif.</td></tr>
                            <?php else: ?>
                                <?php foreach ($editorOtherCata as $oc): ?>
                                    <?php
                                    $ocTaxOn  = ! empty($oc['default_tax_enabled']) ? 1 : 0;
                                    $ocTaxPct = (float) ($oc['default_tax_percent'] ?? 11);
                                    $ocTaxLbl = rtrim(rtrim(number_format($ocTaxPct, 2, '.', ''), '0'), '.');
                                    ?>
                                    <tr class="oc-catalog-pick-row" data-search="<?= esc(strtolower($oc['name'] . ' ' . ($oc['description'] ?? ''))) ?>">
                                        <td class="text-center">
                                            <input type="checkbox" class="form-check-input oc-catalog-pick-cb"
                                                data-name="<?= esc($oc['name']) ?>"
                                                data-description="<?= esc($oc['description'] ?? '') ?>"
                                                data-amount="<?= (float) $oc['default_amount'] ?>"
                                                data-tax-enabled="<?= $ocTaxOn ?>"
                                                data-tax-percent="<?= $ocTaxPct ?>">
                                        </td>
                                        <td>
                                            <div class="fw-semibold text-dark"><?= esc($oc['name']) ?></div>
                                            <?php if (! empty($oc['description'])): ?>
                                                <div class="text-muted" style="font-size:0.74rem;"><?= esc($oc['description']) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <?php if ($ocTaxOn === 1): ?>
                                                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">PPN <?= esc($ocTaxLbl) ?>%</span>
                                            <?php else: ?>
                                                <span class="badge bg-light text-muted border">Non-PPN</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end fw-semibold">Rp <?= number_format((float) $oc['default_amount'], 0, ',', '.') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Tutup</button>
                <button type="button" class="btn btn-sm btn-primary px-3" id="btnInsertSelectedOcCatalog">
                    <i class="bi bi-plus-circle me-1"></i>Masukkan Biaya Terpilih
                </button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const initialItems  = <?= json_encode(array_values($editorItems)) ?>;
    const initialOthers = <?= json_encode(array_values($editorOthers)) ?>;
    const tbody         = document.getElementById('docItemsTbody');
    const emptyHint     = document.getElementById('docItemsEmptyHint');
    const ocTbody       = document.getElementById('otherCostsTbody');
    const ocEmptyHint   = document.getElementById('otherCostsEmptyHint');

    function escAttr(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/"/g, '&quot;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');
    }

    function fmtRpId(n) {
        const val = Math.round(Number(n) || 0);
        return 'Rp ' + val.toLocaleString('id-ID');
    }

    function addRow(data = {}) {
        const tr = document.createElement('tr');
        tr.className = 'doc-item-row';
        const priceNum = Number(data.unit_price ?? data.default_price ?? 0) || 0;
        const qtyNum   = Number(data.qty ?? 1) || 1;
        tr.innerHTML = `
            <td>
                <input type="text" name="item_category[]" list="docCategoryDatalist" value="${escAttr(data.category || 'Umum')}" class="form-control form-control-sm" placeholder="Kategori">
            </td>
            <td>
                <input type="text" name="item_name[]" value="${escAttr(data.name || '')}" class="form-control form-control-sm fw-semibold mb-1" placeholder="Nama fitur / item" required>
                <textarea name="item_description[]" rows="2" class="form-control form-control-sm text-muted" placeholder="Deskripsi / sub-fitur (opsional)">${escAttr(data.description || '')}</textarea>
            </td>
            <td>
                <input type="number" step="0.01" min="0.01" name="item_qty[]" value="${qtyNum}" class="form-control form-control-sm text-center doc-item-qty">
            </td>
            <td>
                <input type="text" name="item_unit[]" value="${escAttr(data.unit || 'Modul')}" class="form-control form-control-sm" placeholder="Modul">
            </td>
            <td>
                <input type="text" name="item_price[]" value="${priceNum > 0 ? Math.round(priceNum).toLocaleString('id-ID') : '0'}" class="form-control form-control-sm text-end input-ribuan doc-item-price">
            </td>
            <td class="text-end fw-bold text-dark doc-item-subtotal">Rp 0</td>
            <td class="text-center">
                <button type="button" class="btn btn-sm btn-outline-danger py-0 px-1 btn-remove-doc-row" title="Hapus">
                    <i class="bi bi-x-lg"></i>
                </button>
            </td>
        `;
        tbody.appendChild(tr);
        recalcAll();
    }

    function addOtherCostRow(data = {}) {
        const tr = document.createElement('tr');
        tr.className = 'other-cost-row';
        const amtNum = Number(data.amount ?? 0) || 0;
        const taxOn  = Number(data.tax_enabled ?? 0) === 1;
        const taxPct = Number(data.tax_percent ?? 11) || 11;
        tr.innerHTML = `
            <td>
                <input type="text" name="other_name[]" value="${escAttr(data.name || '')}" class="form-control form-control-sm fw-semibold mb-1" placeholder="Contoh: Domain .com, Biaya Transport, Materai">
                <input type="text" name="other_description[]" value="${escAttr(data.description || '')}" class="form-control form-control-sm text-muted" placeholder="Keterangan singkat (opsional)">
            </td>
            <td>
                <input type="text" name="other_amount[]" value="${amtNum > 0 ? Math.round(amtNum).toLocaleString('id-ID') : '0'}" class="form-control form-control-sm text-end input-ribuan oc-amount">
            </td>
            <td>
                <div class="d-flex align-items-center justify-content-center gap-2">
                    <input type="hidden" name="other_tax_enabled[]" value="${taxOn ? '1' : '0'}" class="oc-tax-hidden">
                    <div class="form-check form-switch mb-0">
                        <input class="form-check-input oc-tax-toggle" type="checkbox" ${taxOn ? 'checked' : ''} title="Centang jika biaya ini kena PPN">
                        <label class="form-check-label small">PPN</label>
                    </div>
                    <div class="input-group input-group-sm" style="max-width:78px;">
                        <input type="text" name="other_tax_percent[]" value="${taxPct}" class="form-control text-end oc-tax-percent" ${taxOn ? '' : 'readonly'}>
                        <span class="input-group-text px-1">%</span>
                    </div>
                </div>
            </td>
            <td class="text-end text-muted oc-tax-amount">Rp 0</td>
            <td class="text-end fw-bold text-dark oc-row-total">Rp 0</td>
            <td class="text-center">
                <button type="button" class="btn btn-sm btn-outline-danger py-0 px-1 btn-remove-oc-row" title="Hapus">
                    <i class="bi bi-x-lg"></i>
                </button>
            </td>
        `;
        ocTbody.appendChild(tr);
        recalcAll();
    }

    function recalcAll() {
        const rows = tbody.querySelectorAll('.doc-item-row');
        emptyHint.classList.toggle('d-none', rows.length > 0);

        let subtotal = 0;
        rows.forEach(function (tr) {
            const qty   = parseFloat((tr.querySelector('.doc-item-qty')?.value || '1').replace(',', '.')) || 0;
            const price = window.unformatRibuan(tr.querySelector('.doc-item-price')?.value || '0');
            const sub   = Math.round(qty * price);
            subtotal += sub;
            const subCell = tr.querySelector('.doc-item-subtotal');
            if (subCell) subCell.textContent = fmtRpId(sub);
        });

        const discTypeEl = document.getElementById('calcDiscountType');
        const discValEl  = document.getElementById('calcDiscountValue');
        const taxOnEl    = document.getElementById('calcTaxEnabled');
        const taxPctEl   = document.getElementById('calcTaxPercent');

        const dType = discTypeEl ? discTypeEl.value : 'amount';
        let dVal    = 0;
        if (dType === 'percent') {
            dVal = Math.min(100, Math.max(0, parseFloat((discValEl?.value || '0').replace(',', '.')) || 0));
        } else {
            dVal = Math.max(0, window.unformatRibuan(discValEl?.value || '0'));
        }
        const dAmt      = dType === 'percent' ? Math.round(subtotal * (dVal / 100)) : Math.min(subtotal, dVal);
        const dpp       = Math.max(0, subtotal - dAmt);
        const taxPct    = Math.min(100, Math.max(0, parseFloat((taxPctEl?.value || '11').replace(',', '.')) || 0));
        const taxAmt    = (taxOnEl && taxOnEl.checked) ? Math.round(dpp * (taxPct / 100)) : 0;
        const itemTotal = dpp + taxAmt;

        // Biaya Lainnya
        const ocRows = ocTbody.querySelectorAll('.other-cost-row');
        ocEmptyHint.classList.toggle('d-none', ocRows.length > 0);

        let ocSubtotal = 0;
        let ocTaxTotal = 0;
        ocRows.forEach(function (tr) {
            const amt    = window.unformatRibuan(tr.querySelector('.oc-amount')?.value || '0');
            const toggle = tr.querySelector('.oc-tax-toggle');
            const hidden = tr.querySelector('.oc-tax-hidden');
            const pctEl  = tr.querySelector('.oc-tax-percent');
            const isOn   = Boolean(toggle && toggle.checked);
            if (hidden) hidden.value = isOn ? '1' : '0';
            if (pctEl) pctEl.readOnly = !isOn;

            const pct    = Math.min(100, Math.max(0, parseFloat((pctEl?.value || '11').replace(',', '.')) || 0));
            const rTax   = isOn ? Math.round(amt * (pct / 100)) : 0;
            const rTotal = amt + rTax;
            ocSubtotal += amt;
            ocTaxTotal += rTax;

            const taxCell = tr.querySelector('.oc-tax-amount');
            const totCell = tr.querySelector('.oc-row-total');
            if (taxCell) taxCell.textContent = fmtRpId(rTax);
            if (totCell) totCell.textContent = fmtRpId(rTotal);
        });

        const grandTotal = itemTotal + ocSubtotal + ocTaxTotal;

        document.getElementById('calcSubtotal').textContent       = fmtRpId(subtotal);
        document.getElementById('calcDiscountAmount').textContent = '- ' + fmtRpId(dAmt);
        document.getElementById('calcTaxAmount').textContent      = fmtRpId(taxAmt);
        document.getElementById('calcItemsTotal').textContent     = fmtRpId(itemTotal);
        document.getElementById('summaryItemsTotal').textContent  = fmtRpId(itemTotal);
        document.getElementById('calcOtherSubtotal').textContent  = fmtRpId(ocSubtotal);
        document.getElementById('calcOtherTaxAmount').textContent = fmtRpId(ocTaxTotal);
        document.getElementById('calcGrandTotal').textContent     = fmtRpId(grandTotal);
    }

    if (initialItems.length > 0) {
        initialItems.forEach(it => addRow(it));
    } else {
        addRow({ category: 'Umum', name: '', unit: 'Modul', qty: 1, unit_price: 0 });
    }

    if (initialOthers.length > 0) {
        initialOthers.forEach(oc => addOtherCostRow(oc));
    }

    document.getElementById('btnAddDocItemRow').addEventListener('click', function () {
        addRow({ category: 'Umum', name: '', unit: 'Modul', qty: 1, unit_price: 0 });
        const lastInput = tbody.querySelector('.doc-item-row:last-child input[name="item_name[]"]');
        if (lastInput) lastInput.focus();
    });

    document.getElementById('btnAddOtherCostRow').addEventListener('click', function () {
        addOtherCostRow({ name: '', amount: 0, tax_enabled: 0, tax_percent: 11 });
        const lastInput = ocTbody.querySelector('.other-cost-row:last-child input[name="other_name[]"]');
        if (lastInput) lastInput.focus();
    });

    tbody.addEventListener('input', function (e) {
        if (e.target.classList.contains('doc-item-qty') || e.target.classList.contains('doc-item-price')) {
            recalcAll();
        }
    });
    tbody.addEventListener('click', function (e) {
        const btn = e.target.closest('.btn-remove-doc-row');
        if (! btn) return;
        btn.closest('.doc-item-row').remove();
        recalcAll();
    });

    ocTbody.addEventListener('input', function (e) {
        if (e.target.classList.contains('oc-amount') || e.target.classList.contains('oc-tax-percent')) {
            recalcAll();
        }
    });
    ocTbody.addEventListener('change', function (e) {
        if (e.target.classList.contains('oc-tax-toggle')) {
            recalcAll();
        }
    });
    ocTbody.addEventListener('click', function (e) {
        const btn = e.target.closest('.btn-remove-oc-row');
        if (! btn) return;
        btn.closest('.other-cost-row').remove();
        recalcAll();
    });

    ['calcDiscountType', 'calcDiscountValue', 'calcTaxEnabled', 'calcTaxPercent'].forEach(function (id) {
        const el = document.getElementById(id);
        if (el) {
            el.addEventListener('input', recalcAll);
            el.addEventListener('change', recalcAll);
        }
    });

    // Search & Insert from Catalog Modal
    const searchInput = document.getElementById('catalogSearchInput');
    if (searchInput) {
        searchInput.addEventListener('input', function () {
            const kw = (this.value || '').toLowerCase().trim();
            document.querySelectorAll('.catalog-pick-row').forEach(function (row) {
                const hay = row.getAttribute('data-search') || '';
                row.style.display = (kw === '' || hay.includes(kw)) ? '' : 'none';
            });
        });
    }

    const checkAll = document.getElementById('catalogCheckAll');
    if (checkAll) {
        checkAll.addEventListener('change', function () {
            const checked = this.checked;
            document.querySelectorAll('.catalog-pick-row').forEach(function (row) {
                if (row.style.display === 'none') return;
                const cb = row.querySelector('.catalog-pick-cb');
                if (cb) cb.checked = checked;
            });
        });
    }

    const btnInsert = document.getElementById('btnInsertSelectedCatalog');
    if (btnInsert) {
        btnInsert.addEventListener('click', function () {
            const existingRows = tbody.querySelectorAll('.doc-item-row');
            if (existingRows.length === 1) {
                const nm = existingRows[0].querySelector('input[name="item_name[]"]')?.value.trim();
                if (! nm) existingRows[0].remove();
            }

            let inserted = 0;
            document.querySelectorAll('.catalog-pick-cb:checked').forEach(function (cb) {
                addRow({
                    category: cb.dataset.category || 'Umum',
                    name: cb.dataset.name || '',
                    description: cb.dataset.description || '',
                    unit: cb.dataset.unit || 'Modul',
                    qty: 1,
                    unit_price: Number(cb.dataset.price || 0),
                });
                cb.checked = false;
                inserted++;
            });
            if (checkAll) checkAll.checked = false;

            const modalEl = document.getElementById('modalPickCatalog');
            if (modalEl && typeof bootstrap !== 'undefined') {
                bootstrap.Modal.getOrCreateInstance(modalEl).hide();
            }
            if (inserted > 0) recalcAll();
        });
    }

    // Search & Insert from Other Cost Catalog Modal
    const ocSearchInput = document.getElementById('ocCatalogSearchInput');
    if (ocSearchInput) {
        ocSearchInput.addEventListener('input', function () {
            const kw = (this.value || '').toLowerCase().trim();
            document.querySelectorAll('.oc-catalog-pick-row').forEach(function (row) {
                const hay = row.getAttribute('data-search') || '';
                row.style.display = (kw === '' || hay.includes(kw)) ? '' : 'none';
            });
        });
    }

    const ocCheckAll = document.getElementById('ocCatalogCheckAll');
    if (ocCheckAll) {
        ocCheckAll.addEventListener('change', function () {
            const checked = this.checked;
            document.querySelectorAll('.oc-catalog-pick-row').forEach(function (row) {
                if (row.style.display === 'none') return;
                const cb = row.querySelector('.oc-catalog-pick-cb');
                if (cb) cb.checked = checked;
            });
        });
    }

    const btnInsertOc = document.getElementById('btnInsertSelectedOcCatalog');
    if (btnInsertOc) {
        btnInsertOc.addEventListener('click', function () {
            let inserted = 0;
            document.querySelectorAll('.oc-catalog-pick-cb:checked').forEach(function (cb) {
                addOtherCostRow({
                    name: cb.dataset.name || '',
                    description: cb.dataset.description || '',
                    amount: Number(cb.dataset.amount || 0),
                    tax_enabled: Number(cb.dataset.taxEnabled || 0),
                    tax_percent: Number(cb.dataset.taxPercent || 11),
                });
                cb.checked = false;
                inserted++;
            });
            if (ocCheckAll) ocCheckAll.checked = false;

            const modalEl = document.getElementById('modalPickOtherCostCatalog');
            if (modalEl && typeof bootstrap !== 'undefined') {
                bootstrap.Modal.getOrCreateInstance(modalEl).hide();
            }
            if (inserted > 0) recalcAll();
        });
    }
});
</script>
