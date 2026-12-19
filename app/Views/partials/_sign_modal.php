<?php
/**
 * Shared Internal Signature Modal (Canvas Drawing)
 * Vars:
 * - $actionUrl: string
 * - $defaultName: string
 * - $defaultTitle: string
 * - $modalId: string (default 'modalInternalSign')
 */
$mId = (string) ($modalId ?? 'modalInternalSign');
?>
<div class="modal fade" id="<?= esc($mId) ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="<?= esc($actionUrl) ?>" method="post" class="internal-sign-form" data-modal-id="<?= esc($mId) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="signature_data" class="sign-data-input">
                <div class="modal-header bg-light py-3">
                    <h6 class="modal-title fw-bold"><i class="bi bi-pen text-primary me-2"></i>Tanda Tangan Owner / Perusahaan</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-2 mb-3">
                        <div class="col-7">
                            <label class="form-label small fw-semibold">Nama Penandatangan <span class="text-danger">*</span></label>
                            <input type="text" name="signer_name" value="<?= esc($defaultName ?? '') ?>" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-5">
                            <label class="form-label small fw-semibold">Jabatan</label>
                            <input type="text" name="signer_title" value="<?= esc($defaultTitle ?? 'Owner / Pimpinan') ?>" class="form-control form-control-sm">
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label small fw-semibold mb-0">Goreskan Tanda Tangan di Bawah <span class="text-danger">*</span></label>
                        <button type="button" class="btn btn-link btn-sm text-danger p-0 btn-clear-canvas" style="font-size:0.78rem;">
                            <i class="bi bi-eraser me-1"></i>Bersihkan
                        </button>
                    </div>
                    <div class="border rounded-3 bg-white overflow-hidden" style="touch-action:none;">
                        <canvas class="w-100 d-block sign-canvas" height="190" style="cursor:crosshair;"></canvas>
                    </div>
                    <div class="small text-muted mt-1" style="font-size:0.73rem;">Mendukung mouse desktop maupun sentuhan layar HP/tablet.</div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-primary px-3"><i class="bi bi-check2-circle me-1"></i>Simpan Tanda Tangan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const modalEl = document.getElementById(<?= json_encode($mId) ?>);
    if (! modalEl) return;
    const canvas    = modalEl.querySelector('.sign-canvas');
    const clearBtn  = modalEl.querySelector('.btn-clear-canvas');
    const dataInput = modalEl.querySelector('.sign-data-input');
    const form      = modalEl.querySelector('.internal-sign-form');
    const ctx       = canvas.getContext('2d');
    let drawing = false;
    let hasStroke = false;

    function resizeCanvas() {
        const rect = canvas.getBoundingClientRect();
        if (rect.width <= 0) return;
        const ratio = Math.max(window.devicePixelRatio || 1, 1);
        canvas.width  = rect.width * ratio;
        canvas.height = 190 * ratio;
        ctx.scale(ratio, ratio);
        ctx.lineWidth   = 2.2;
        ctx.lineCap     = 'round';
        ctx.lineJoin    = 'round';
        ctx.strokeStyle = '#0f172a';
        hasStroke = false;
    }

    function getPos(e) {
        const rect = canvas.getBoundingClientRect();
        const pt   = e.touches ? e.touches[0] : e;
        return { x: pt.clientX - rect.left, y: pt.clientY - rect.top };
    }

    function startDraw(e) {
        drawing = true;
        hasStroke = true;
        const p = getPos(e);
        ctx.beginPath();
        ctx.moveTo(p.x, p.y);
        e.preventDefault();
    }

    function moveDraw(e) {
        if (! drawing) return;
        const p = getPos(e);
        ctx.lineTo(p.x, p.y);
        ctx.stroke();
        e.preventDefault();
    }

    function endDraw() { drawing = false; }

    modalEl.addEventListener('shown.bs.modal', resizeCanvas);
    canvas.addEventListener('mousedown', startDraw);
    canvas.addEventListener('mousemove', moveDraw);
    window.addEventListener('mouseup', endDraw);
    canvas.addEventListener('touchstart', startDraw, { passive: false });
    canvas.addEventListener('touchmove', moveDraw, { passive: false });
    window.addEventListener('touchend', endDraw);

    clearBtn.addEventListener('click', function () {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        hasStroke = false;
        dataInput.value = '';
    });

    form.addEventListener('submit', function (e) {
        if (! hasStroke) {
            e.preventDefault();
            if (typeof Swal !== 'undefined') {
                Swal.fire({ icon: 'warning', title: 'Tanda Tangan Kosong', text: 'Silakan goreskan tanda tangan terlebih dahulu.' });
            } else {
                alert('Silakan goreskan tanda tangan terlebih dahulu.');
            }
            return;
        }
        dataInput.value = canvas.toDataURL('image/png');
    });
});
</script>
