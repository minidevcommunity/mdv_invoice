<?php
$storeName    = (string) ($storeCfg['store_name'] ?? 'MDV Invoice');
$storeLogoUrl = (string) ($storeCfg['store_logo_url'] ?? '');
$fmtRp        = static fn (float $v): string => 'Rp ' . number_format($v, 0, ',', '.');
$defaultName  = (string) ($doc[$role . '_sign_name'] ?? ($role === 'client' ? ($doc['client_pic'] ?? $doc['client_name'] ?? '') : ''));
$defaultTitle = (string) ($doc[$role . '_sign_title'] ?? ($role === 'owner' ? 'Owner / Pimpinan' : 'Client'));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tanda Tangan <?= esc($docTitle) ?> - <?= esc($docNumber) ?></title>
    <?= render_store_favicon_links($storeCfg) ?>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: #f1f5f9; color: #1e293b; }
        .sign-shell { max-width: 760px; margin: 24px auto; padding: 0 12px; }
        .sign-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 16px; box-shadow: 0 8px 24px rgba(15, 23, 42, 0.06); overflow: hidden; }
        .canvas-wrap { border: 2px dashed #94a3b8; border-radius: 12px; background: #fff; touch-action: none; overflow: hidden; }
        .canvas-wrap.active { border-color: #2563eb; border-style: solid; }
    </style>
</head>
<body>
    <div class="sign-shell">
        <div class="sign-card">
            <div class="p-4 bg-primary text-white d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div class="d-flex align-items-center gap-3">
                    <?php if ($storeLogoUrl !== ''): ?>
                        <img src="<?= esc($storeLogoUrl) ?>" alt="Logo" class="rounded-3 bg-white p-1" style="width:48px;height:48px;object-fit:cover;">
                    <?php else: ?>
                        <div class="rounded-3 bg-white text-primary d-flex align-items-center justify-content-center" style="width:48px;height:48px;font-size:1.4rem;">
                            <i class="bi bi-pen"></i>
                        </div>
                    <?php endif; ?>
                    <div>
                        <div class="small opacity-75"><?= esc($storeName) ?></div>
                        <h5 class="mb-0 fw-bold">Persetujuan <?= esc($docTitle) ?></h5>
                    </div>
                </div>
                <span class="badge bg-white text-primary px-3 py-2 font-monospace"><?= esc($docNumber) ?></span>
            </div>

            <div class="p-4">
                <?php if (session()->getFlashdata('message')): ?>
                    <div class="alert alert-success d-flex align-items-center gap-2">
                        <i class="bi bi-check-circle-fill fs-5"></i>
                        <div><?= esc(session()->getFlashdata('message')) ?></div>
                    </div>
                <?php endif; ?>
                <?php if (session()->getFlashdata('error')): ?>
                    <div class="alert alert-danger d-flex align-items-center gap-2">
                        <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                        <div><?= esc(session()->getFlashdata('error')) ?></div>
                    </div>
                <?php endif; ?>

                <div class="row g-2 p-3 rounded-3 bg-light border mb-4 small">
                    <div class="col-6 col-md-4"><div class="text-muted">Client</div><strong><?= esc($doc['client_name'] ?? '-') ?></strong></div>
                    <div class="col-6 col-md-4"><div class="text-muted">Project</div><strong><?= esc($doc['project_name'] ?? '-') ?></strong></div>
                    <div class="col-12 col-md-4 text-md-end"><div class="text-muted">Total</div><strong class="text-primary fs-6"><?= esc($fmtRp((float) $doc['total_amount'])) ?></strong></div>
                </div>

                <!-- Ringkasan Item -->
                <div class="mb-4">
                    <button class="btn btn-sm btn-outline-secondary w-100 d-flex justify-content-between align-items-center" type="button" data-bs-toggle="collapse" data-bs-target="#collapseDocItems">
                        <span><i class="bi bi-list-ul me-1"></i>Lihat Rincian Item &amp; Harga</span>
                        <i class="bi bi-chevron-down"></i>
                    </button>
                    <div class="collapse mt-2" id="collapseDocItems">
                        <div class="table-responsive border rounded-3">
                            <table class="table table-sm small mb-0">
                                <thead class="table-light">
                                    <tr><th>Item</th><th class="text-center">Qty</th><th class="text-end">Subtotal</th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($groupedItems as $cat => $catItems): ?>
                                        <tr class="table-primary bg-opacity-25"><td colspan="3" class="fw-bold text-primary"><?= esc($cat) ?></td></tr>
                                        <?php foreach ($catItems as $it): ?>
                                            <tr>
                                                <td>
                                                    <div class="fw-semibold"><?= esc($it['name']) ?></div>
                                                    <?php if (! empty($it['description'])): ?><div class="text-muted" style="font-size:0.75rem;"><?= esc($it['description']) ?></div><?php endif; ?>
                                                </td>
                                                <td class="text-center"><?= rtrim(rtrim(number_format((float) $it['qty'], 2, '.', ''), '0'), '.') ?> <?= esc($it['unit']) ?></td>
                                                <td class="text-end fw-semibold"><?= esc($fmtRp((float) $it['subtotal'])) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot class="table-light">
                                    <?php if (! empty($otherCosts)): ?>
                                        <tr class="table-warning bg-opacity-25"><td colspan="3" class="fw-bold text-dark">Biaya Lainnya (Terpisah)</td></tr>
                                        <?php foreach ($otherCosts as $oc): ?>
                                            <tr>
                                                <td colspan="2">
                                                    <div class="fw-semibold"><?= esc($oc['name']) ?></div>
                                                    <?php if (! empty($oc['description'])): ?><div class="text-muted" style="font-size:0.75rem;"><?= esc($oc['description']) ?></div><?php endif; ?>
                                                    <?php if (! empty($oc['tax_enabled'])): ?><div class="text-info-emphasis" style="font-size:0.72rem;">Termasuk PPN <?= rtrim(rtrim(number_format((float) $oc['tax_percent'], 2, '.', ''), '0'), '.') ?>% (<?= esc($fmtRp((float) $oc['tax_amount'])) ?>)</div><?php else: ?><div class="text-muted" style="font-size:0.72rem;">Non-PPN</div><?php endif; ?>
                                                </td>
                                                <td class="text-end fw-semibold"><?= esc($fmtRp((float) $oc['total'])) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                    <tr><th colspan="2" class="text-end">GRAND TOTAL</th><th class="text-end text-primary"><?= esc($fmtRp((float) $doc['total_amount'])) ?></th></tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>

                <?php if ($isSigned && ! empty($doc[$role . '_sign_image'])): ?>
                    <div class="p-3 mb-4 rounded-3 bg-success-subtle border border-success-subtle text-center">
                        <div class="small fw-bold text-success mb-2"><i class="bi bi-patch-check-fill me-1"></i>Tanda Tangan Saat Ini Sudah Tersimpan</div>
                        <img src="<?= esc(base_url($doc[$role . '_sign_image'])) ?>" alt="TTD" class="bg-white border rounded p-2" style="max-height:90px;max-width:100%;">
                        <div class="small fw-semibold text-dark mt-2"><?= esc($doc[$role . '_sign_name']) ?></div>
                        <div class="text-muted" style="font-size:0.75rem;"><?= esc($doc[$role . '_sign_title'] ?? '') ?> &bull; <?= esc(date('d M Y, H:i', strtotime($doc[$role . '_signed_at']))) ?> WIB</div>
                        <div class="small text-muted mt-1" style="font-size:0.73rem;">Anda dapat memperbarui tanda tangan dengan menggambar ulang di bawah ini.</div>
                    </div>
                <?php endif; ?>

                <form action="<?= esc($submitUrl) ?>" method="post" id="publicSignForm">
                    <?= csrf_field() ?>
                    <input type="hidden" name="signature_data" id="publicSignData">

                    <div class="mb-2">
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Slot Tanda Tangan: <?= esc($roleLabel) ?></span>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-12 col-sm-7">
                            <label class="form-label small fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" name="signer_name" value="<?= esc($defaultName) ?>" class="form-control" placeholder="Nama penandatangan" required>
                        </div>
                        <div class="col-12 col-sm-5">
                            <label class="form-label small fw-semibold">Jabatan</label>
                            <input type="text" name="signer_title" value="<?= esc($defaultTitle) ?>" class="form-control" placeholder="Contoh: Owner / Direktur">
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label small fw-semibold mb-0">Goreskan Tanda Tangan <span class="text-danger">*</span></label>
                        <button type="button" class="btn btn-link btn-sm text-danger p-0" id="btnClearPublicCanvas">
                            <i class="bi bi-eraser me-1"></i>Bersihkan Canvas
                        </button>
                    </div>
                    <div class="canvas-wrap mb-3" id="canvasWrap">
                        <canvas id="publicSignCanvas" class="w-100 d-block" height="220" style="cursor:crosshair;"></canvas>
                    </div>

                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary px-4 py-2 fw-semibold">
                            <i class="bi bi-check2-circle me-1"></i><?= $isSigned ? 'Perbarui Tanda Tangan' : 'Simpan & Setujui Dokumen' ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
        <div class="text-center text-muted small mt-3"><?= esc($storeName) ?> &bull; <?= date('Y') ?></div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    (function () {
        const canvas = document.getElementById('publicSignCanvas');
        const wrap   = document.getElementById('canvasWrap');
        const clear  = document.getElementById('btnClearPublicCanvas');
        const input  = document.getElementById('publicSignData');
        const form   = document.getElementById('publicSignForm');
        const ctx    = canvas.getContext('2d');
        let drawing = false;
        let hasStroke = false;

        function setup() {
            const rect = canvas.getBoundingClientRect();
            const ratio = Math.max(window.devicePixelRatio || 1, 1);
            canvas.width  = rect.width * ratio;
            canvas.height = 220 * ratio;
            ctx.scale(ratio, ratio);
            ctx.lineWidth   = 2.4;
            ctx.lineCap     = 'round';
            ctx.lineJoin    = 'round';
            ctx.strokeStyle = '#0f172a';
        }
        setup();

        function pos(e) {
            const rect = canvas.getBoundingClientRect();
            const pt   = e.touches ? e.touches[0] : e;
            return { x: pt.clientX - rect.left, y: pt.clientY - rect.top };
        }
        function start(e) {
            drawing = true; hasStroke = true;
            wrap.classList.add('active');
            const p = pos(e);
            ctx.beginPath(); ctx.moveTo(p.x, p.y);
            e.preventDefault();
        }
        function move(e) {
            if (! drawing) return;
            const p = pos(e);
            ctx.lineTo(p.x, p.y); ctx.stroke();
            e.preventDefault();
        }
        function end() { drawing = false; }

        canvas.addEventListener('mousedown', start);
        canvas.addEventListener('mousemove', move);
        window.addEventListener('mouseup', end);
        canvas.addEventListener('touchstart', start, { passive: false });
        canvas.addEventListener('touchmove', move, { passive: false });
        window.addEventListener('touchend', end);

        clear.addEventListener('click', function () {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            wrap.classList.remove('active');
            hasStroke = false;
            input.value = '';
        });

        form.addEventListener('submit', function (e) {
            if (! hasStroke) {
                e.preventDefault();
                alert('Silakan goreskan tanda tangan pada canvas terlebih dahulu.');
                return;
            }
            input.value = canvas.toDataURL('image/png');
        });
    })();
    </script>
</body>
</html>
