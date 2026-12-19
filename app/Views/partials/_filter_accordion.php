<?php
/**
 * Shared Collapsible Filter Accordion Partial (Design Seragam dengan Halaman Transaksi)
 *
 * Parameter yang didukung:
 * - id          : string (unik, misal 'Customer', 'Service', 'Product')
 * - title       : string (misal 'Filter Customer')
 * - action      : string URL form GET
 * - resetUrl    : string URL reset (default sama dengan action)
 * - formId      : string optional ID form
 * - activeCount : int jumlah filter aktif
 * - fields      : array<int, array<string, mixed>> daftar field ('text' | 'select' | 'date_range')
 */
$filterId    = (string) ($id ?? 'Main');
$filterTitle = (string) ($title ?? 'Filter Data');
$actionUrl   = (string) ($action ?? current_url());
$resetLink   = (string) ($resetUrl ?? $actionUrl);
$formHtmlId  = (string) ($formId ?? ('filterForm' . $filterId));
$activeCnt   = (int) ($activeCount ?? 0);
$isOpen      = $activeCnt > 0;
$fieldItems  = (array) ($fields ?? []);
?>

<div class="accordion mb-3 shadow-sm app-filter-accordion" id="accordionFilter<?= esc($filterId) ?>" data-filter-id="<?= esc($filterId) ?>">
    <div class="accordion-item border-0">
        <div class="accordion-header d-flex flex-wrap align-items-center justify-content-between gap-2 bg-white px-3 py-2" id="headingFilter<?= esc($filterId) ?>">
            <button
                class="accordion-button <?= $isOpen ? '' : 'collapsed' ?> bg-transparent fw-bold text-dark py-2 px-1 flex-grow-1 w-auto shadow-none border-0"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#collapseFilter<?= esc($filterId) ?>"
                aria-expanded="<?= $isOpen ? 'true' : 'false' ?>"
                aria-controls="collapseFilter<?= esc($filterId) ?>"
            >
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="rounded-2 bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center" style="width: 30px; height: 30px;">
                        <i class="bi bi-funnel-fill"></i>
                    </span>
                    <span><?= esc($filterTitle) ?></span>
                    <span class="badge bg-primary text-white rounded-pill <?= $activeCnt > 0 ? '' : 'd-none' ?>">
                        <?= $activeCnt ?> filter aktif
                    </span>
                </div>
            </button>

            <div class="d-flex align-items-center gap-2 flex-shrink-0 ms-auto">
                <button
                    type="submit"
                    form="<?= esc($formHtmlId) ?>"
                    class="btn btn-primary btn-sm px-3 d-inline-flex align-items-center gap-1"
                >
                    <i class="bi bi-funnel-fill"></i>
                    <span>Filter</span>
                </button>
                <a
                    href="<?= esc($resetLink) ?>"
                    class="btn btn-outline-secondary btn-sm px-2 d-inline-flex align-items-center gap-1 app-filter-reset-btn <?= $activeCnt > 0 ? '' : 'd-none' ?>"
                    data-filter-id="<?= esc($filterId) ?>"
                    data-reset-url="<?= esc($resetLink) ?>"
                    title="Reset Filter"
                >
                    <i class="bi bi-arrow-counterclockwise"></i>
                    <span>Reset</span>
                </a>
            </div>
        </div>
        <div
            id="collapseFilter<?= esc($filterId) ?>"
            class="accordion-collapse collapse <?= $isOpen ? 'show' : '' ?>"
            aria-labelledby="headingFilter<?= esc($filterId) ?>"
            data-bs-parent="#accordionFilter<?= esc($filterId) ?>"
        >
            <div class="accordion-body bg-light bg-opacity-50 border-top p-3">
                <form
                    action="<?= esc($actionUrl) ?>"
                    method="get"
                    id="<?= esc($formHtmlId) ?>"
                    class="app-filter-form"
                    data-filter-id="<?= esc($filterId) ?>"
                    data-action-url="<?= esc($actionUrl) ?>"
                    data-reset-url="<?= esc($resetLink) ?>"
                >
                    <div class="row g-2 align-items-end">
                        <?php foreach ($fieldItems as $f): ?>
                            <?php
                                $fType = (string) ($f['type'] ?? 'text');
                                $fCol  = (string) ($f['col'] ?? 'col-12 col-md-3');
                                $fLbl  = (string) ($f['label'] ?? '');
                                $fName = (string) ($f['name'] ?? '');
                                $fVal  = (string) ($f['value'] ?? '');
                                $fPh   = (string) ($f['placeholder'] ?? '');
                            ?>
                            <?php if ($fType === 'text'): ?>
                                <div class="<?= esc($fCol) ?>">
                                    <?php if ($fLbl !== ''): ?>
                                        <label class="form-label small fw-semibold text-muted mb-1"><?= esc($fLbl) ?></label>
                                    <?php endif; ?>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0 text-muted">
                                            <i class="bi bi-search"></i>
                                        </span>
                                        <input
                                            type="text"
                                            name="<?= esc($fName) ?>"
                                            value="<?= esc($fVal) ?>"
                                            class="form-control border-start-0 ps-0 bg-white"
                                            placeholder="<?= esc($fPh) ?>"
                                        >
                                    </div>
                                </div>
                            <?php elseif ($fType === 'select'): ?>
                                <div class="<?= esc($fCol) ?>">
                                    <?php if ($fLbl !== ''): ?>
                                        <label class="form-label small fw-semibold text-muted mb-1"><?= esc($fLbl) ?></label>
                                    <?php endif; ?>
                                    <select name="<?= esc($fName) ?>" class="form-select select2" data-allow-clear="false" data-placeholder="<?= esc($fPh) ?>">
                                        <?php foreach ((array) ($f['options'] ?? []) as $optVal => $optLabel): ?>
                                            <option value="<?= esc((string) $optVal) ?>" <?= ($fVal === (string) $optVal) ? 'selected' : '' ?>>
                                                <?= esc((string) $optLabel) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            <?php elseif ($fType === 'date_range'): ?>
                                <?php
                                    $df = (string) ($f['date_from'] ?? '');
                                    $dt = (string) ($f['date_to'] ?? '');
                                    $rangeDisplay = ($df !== '' && $dt !== '') ? ($df . ' to ' . $dt) : ($df !== '' ? $df : $dt);
                                ?>
                                <div class="<?= esc($fCol) ?> app-filter-daterange-wrap">
                                    <?php if ($fLbl !== ''): ?>
                                        <label class="form-label small fw-semibold text-muted mb-1"><?= esc($fLbl) ?></label>
                                    <?php endif; ?>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0 text-primary">
                                            <i class="bi bi-calendar-range"></i>
                                        </span>
                                        <input
                                            type="text"
                                            value="<?= esc($rangeDisplay) ?>"
                                            class="form-control border-start-0 bg-white app-filter-daterange"
                                            placeholder="<?= esc($fPh ?: 'Pilih rentang tanggal...') ?>"
                                            autocomplete="off"
                                        >
                                        <button
                                            type="button"
                                            class="btn btn-outline-secondary bg-white border-start-0 app-filter-date-clear <?= ($df !== '' || $dt !== '') ? '' : 'd-none' ?>"
                                            title="Hapus rentang tanggal"
                                        >
                                            <i class="bi bi-x-lg"></i>
                                        </button>
                                    </div>
                                    <input type="hidden" name="date_from" class="app-filter-date-from" value="<?= esc($df) ?>">
                                    <input type="hidden" name="date_to" class="app-filter-date-to" value="<?= esc($dt) ?>">
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
