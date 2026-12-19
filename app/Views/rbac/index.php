<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?>Role &amp; Hak Akses<?= $this->endSection() ?>
<?= $this->section('page_heading') ?>Role &amp; Hak Akses<?= $this->endSection() ?>

<?= $this->section('breadcrumb') ?>
    <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>" class="text-decoration-none">Dashboard</a></li>
    <li class="breadcrumb-item text-muted">User</li>
    <li class="breadcrumb-item active">Hak Akses</li>
<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<style>
    .rbac-shell-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
    }
    .role-pill-btn {
        border: 1px solid #e2e8f0;
        background: #ffffff;
        color: #334155;
        border-radius: 10px;
        padding: 0.42rem 0.85rem;
        font-size: 0.84rem;
        font-weight: 600;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        transition: all 0.15s ease;
    }
    .role-pill-btn:hover {
        border-color: #93c5fd;
        background: #f8fafc;
        color: #1e293b;
    }
    .role-pill-btn.is-selected {
        border-color: #2563eb;
        background: #eff6ff;
        color: #1d4ed8;
        box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.12);
    }
    .action-chip-label {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        padding: 0.38rem 0.7rem;
        border-radius: 9px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        font-size: 0.8rem;
        font-weight: 500;
        color: #334155;
        cursor: pointer;
        user-select: none;
        transition: all 0.15s ease;
    }
    .action-chip-label:hover {
        border-color: #93c5fd;
        background: #f8fafc;
    }
    .action-chip-input:checked + .action-chip-label {
        border-color: #2563eb;
        background: #eff6ff;
        color: #1d4ed8;
        font-weight: 600;
    }
    .module-perm-card {
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        background: #ffffff;
        height: 100%;
        transition: border-color 0.15s ease;
    }
    .module-perm-card.is-enabled {
        border-color: #bfdbfe;
    }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$canManageRoles  = can_do('rbac', 'manage_roles');
$canSaveRbac     = can_do('rbac', 'save');
$canResetRbac    = can_do('rbac', 'reset');
$isSuperSelected = ($selectedSlug === 'superadmin');
$tabActive       = in_array($activeTab ?? 'roles', ['roles', 'access'], true) ? $activeTab : 'roles';
$selectedShort   = trim((string) preg_replace('/\s*\(.*?\)/', '', (string) $selectedRole['name'])) ?: $selectedRole['name'];
?>

<div class="rbac-shell-card shadow-sm overflow-hidden mb-4">
    <!-- Top Tabs: Role & Akses -->
    <div class="app-tabs-bar d-flex flex-wrap align-items-center justify-content-between gap-2">
        <ul class="nav nav-pills app-tabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button
                    class="nav-link <?= $tabActive === 'roles' ? 'active' : '' ?>"
                    id="tabBtnRbacRoles"
                    data-bs-toggle="tab"
                    data-bs-target="#tabPaneRbacRoles"
                    type="button"
                    role="tab"
                >
                    <i class="bi bi-people"></i>
                    <span>Role</span>
                    <span class="badge bg-light text-secondary border ms-1"><?= count($rolesList) ?></span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button
                    class="nav-link <?= $tabActive === 'access' ? 'active' : '' ?>"
                    id="tabBtnRbacAccess"
                    data-bs-toggle="tab"
                    data-bs-target="#tabPaneRbacAccess"
                    type="button"
                    role="tab"
                >
                    <i class="bi bi-shield-check"></i>
                    <span>Akses</span>
                    <span class="badge bg-primary-subtle text-primary ms-1"><?= esc($selectedShort) ?></span>
                </button>
            </li>
        </ul>

        <div class="d-flex align-items-center gap-2">
            <?php if ($canManageRoles): ?>
                <button type="button" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1 px-3" data-bs-toggle="modal" data-bs-target="#modalCreateRole">
                    <i class="bi bi-plus-lg"></i>
                    <span>Tambah Role</span>
                </button>
            <?php endif; ?>
        </div>
    </div>

    <div class="tab-content">
        <!-- TAB 1: ROLE -->
        <div class="tab-pane fade <?= $tabActive === 'roles' ? 'show active' : '' ?>" id="tabPaneRbacRoles" role="tabpanel">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="small text-uppercase text-muted">
                            <th class="ps-4" style="width: 55px;">No</th>
                            <th>Nama Role</th>
                            <th>Kode</th>
                            <th>Deskripsi</th>
                            <th class="text-center" style="width: 120px;">Pengguna</th>
                            <th class="text-center pe-4" style="width: 220px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rolesList as $idx => $r):
                            $rSlug      = (string) $r['slug'];
                            $uCount     = (int) ($userCounts[$rSlug] ?? 0);
                            $shortRName = trim((string) preg_replace('/\s*\(.*?\)/', '', (string) $r['name'])) ?: $r['name'];
                        ?>
                            <tr>
                                <td class="ps-4 text-muted small"><?= $idx + 1 ?></td>
                                <td>
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <span class="fw-bold text-dark"><?= esc($shortRName) ?></span>
                                        <?php if (! empty($r['is_system'])): ?>
                                            <span class="badge bg-light text-secondary border" style="font-size: 0.68rem;">Sistem</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="font-monospace small text-muted"><?= esc($rSlug) ?></td>
                                <td class="small text-muted"><?= esc($r['description'] ?: '-') ?></td>
                                <td class="text-center">
                                    <span class="badge bg-primary-subtle text-primary rounded-pill px-2"><?= $uCount ?> user</span>
                                </td>
                                <td class="text-center pe-4">
                                    <div class="d-inline-flex align-items-center gap-1">
                                        <a href="<?= base_url('rbac?tab=access&role=' . urlencode($rSlug)) ?>" class="btn btn-sm btn-outline-primary px-2 py-1">
                                            <i class="bi bi-sliders me-1"></i>Atur Akses
                                        </a>
                                        <?php if ($canManageRoles && ! empty($r['id']) && $rSlug !== 'superadmin'): ?>
                                            <button
                                                type="button"
                                                class="btn btn-sm btn-light border px-2 py-1"
                                                title="Edit Role"
                                                data-bs-toggle="modal"
                                                data-bs-target="#modalEditRole<?= $r['id'] ?>"
                                            >
                                                <i class="bi bi-pencil text-primary"></i>
                                            </button>
                                            <?php if (empty($r['is_system'])): ?>
                                                <form action="<?= base_url('rbac/role-delete/' . $r['id']) ?>" method="post" class="d-inline" onsubmit="return confirm('Hapus role <?= esc($shortRName) ?>?')">
                                                    <?= csrf_field() ?>
                                                    <button type="submit" class="btn btn-sm btn-light border px-2 py-1" title="Hapus Role">
                                                        <i class="bi bi-trash text-danger"></i>
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- TAB 2: AKSES MENU & TOMBOL -->
        <div class="tab-pane fade <?= $tabActive === 'access' ? 'show active' : '' ?>" id="tabPaneRbacAccess" role="tabpanel">
            <!-- Pemilih Role -->
            <div class="p-3 bg-light border-bottom">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <span class="small fw-semibold text-muted me-1">Pilih Role:</span>
                        <?php foreach ($rolesList as $r):
                            $rSlug      = (string) $r['slug'];
                            $isSelected = ($rSlug === $selectedSlug);
                            $shortRName = trim((string) preg_replace('/\s*\(.*?\)/', '', (string) $r['name'])) ?: $r['name'];
                        ?>
                            <a href="<?= base_url('rbac?tab=access&role=' . urlencode($rSlug)) ?>" class="role-pill-btn <?= $isSelected ? 'is-selected' : '' ?>">
                                <span><?= esc($shortRName) ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>

                    <?php if ($canResetRbac && ! $isSuperSelected): ?>
                        <form action="<?= base_url('rbac/reset') ?>" method="post" onsubmit="return confirm('Reset izin role <?= esc($selectedShort) ?> ke default?')">
                            <?= csrf_field() ?>
                            <input type="hidden" name="role_slug" value="<?= esc($selectedSlug) ?>">
                            <button type="submit" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1 bg-white">
                                <i class="bi bi-arrow-counterclockwise"></i>
                                <span>Reset Default</span>
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>

            <form action="<?= base_url('rbac/save') ?>" method="post" id="formSaveRbacRole">
                <?= csrf_field() ?>
                <input type="hidden" name="role_slug" value="<?= esc($selectedSlug) ?>">

                <?php if ($isSuperSelected): ?>
                    <div class="p-4">
                        <div class="alert alert-success d-flex align-items-center gap-2 mb-0">
                            <i class="bi bi-shield-fill-check fs-5"></i>
                            <div>Superadmin memiliki akses penuh ke seluruh menu dan tombol sistem.</div>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Toolbar Kontrol Akses -->
                    <div class="p-3 bg-white border-bottom">
                        <div class="row g-2 align-items-center">
                            <div class="col-12 col-md-5">
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                                    <input type="text" id="rbacModuleSearch" class="form-control border-start-0" placeholder="Cari menu atau tombol...">
                                </div>
                            </div>

                            <div class="col-12 col-md-7 d-flex gap-1 justify-content-md-end flex-wrap">
                                <?php if ($canSaveRbac): ?>
                                    <button type="button" class="btn btn-outline-success btn-sm" id="btnRbacPresetFull">Semua</button>
                                    <button type="button" class="btn btn-outline-primary btn-sm" id="btnRbacPresetViewOnly">Lihat Saja</button>
                                    <button type="button" class="btn btn-outline-danger btn-sm" id="btnRbacPresetClear">Kosong</button>
                                    <button type="submit" class="btn btn-primary btn-sm px-3 ms-1">
                                        <i class="bi bi-check2-circle me-1"></i>Simpan
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Accordion Menu & Tombol (Grid 2 Kolom di Desktop) -->
                    <div class="p-3 bg-light bg-opacity-25">
                        <div class="accordion" id="accordionRbacModules">
                            <?php foreach ($menus as $mIdx => $m):
                                $mKey      = (string) ($m['key'] ?? '');
                                $hasSubs   = ! empty($m['submenus']) && is_array($m['submenus']);
                                $groupSubs = $hasSubs ? $m['submenus'] : [$m];

                                $totalActGroup  = 0;
                                $activeActGroup = 0;
                                foreach ($groupSubs as $gs) {
                                    $gk             = (string) ($gs['key'] ?? '');
                                    $avail          = $moduleActions[$gk] ?? ['view' => 'Lihat'];
                                    $granted        = $effectivePerms[$gk] ?? [];
                                    $totalActGroup += count($avail);
                                    $activeActGroup += count(array_intersect(array_keys($avail), $granted));
                                }
                                $collapseId = 'rbacGroup_' . preg_replace('/[^a-zA-Z0-9_]/', '_', $mKey);
                            ?>
                                <div class="accordion-item mb-2 border rounded-3 overflow-hidden rbac-group-item">
                                    <h2 class="accordion-header">
                                        <button
                                            class="accordion-button <?= $mIdx === 0 ? '' : 'collapsed' ?> bg-white py-2 px-3 fw-bold text-dark"
                                            type="button"
                                            data-bs-toggle="collapse"
                                            data-bs-target="#<?= $collapseId ?>"
                                        >
                                            <div class="d-flex align-items-center justify-content-between w-100 pe-2 gap-2">
                                                <div class="d-flex align-items-center gap-2">
                                                    <span class="badge bg-primary-subtle text-primary p-2 rounded">
                                                        <i class="<?= esc($m['icon'] ?? 'bi bi-app') ?>"></i>
                                                    </span>
                                                    <span><?= esc($m['title']) ?></span>
                                                </div>
                                                <span class="badge <?= $activeActGroup > 0 ? 'bg-primary text-white' : 'bg-light text-muted border' ?> rounded-pill rbac-group-counter" style="font-size: 0.72rem;">
                                                    <?= $activeActGroup ?>/<?= $totalActGroup ?>
                                                </span>
                                            </div>
                                        </button>
                                    </h2>
                                    <div id="<?= $collapseId ?>" class="accordion-collapse collapse <?= $mIdx === 0 ? 'show' : '' ?>">
                                        <div class="accordion-body bg-light bg-opacity-50 p-3">
                                            <div class="row g-3">
                                                <?php foreach ($groupSubs as $mod):
                                                    $modKey     = (string) ($mod['key'] ?? '');
                                                    $availActs  = $moduleActions[$modKey] ?? ['view' => 'Lihat'];
                                                    $granted    = $effectivePerms[$modKey] ?? [];
                                                    $modEnabled = in_array('view', $granted, true) || ! empty($granted);
                                                ?>
                                                    <div class="col-12 <?= count($groupSubs) > 1 ? 'col-xl-6' : '' ?>">
                                                        <div class="module-perm-card p-3 <?= $modEnabled ? 'is-enabled' : '' ?>" data-module-key="<?= esc($modKey) ?>" data-search-text="<?= esc(strtolower($m['title'] . ' ' . $mod['title'] . ' ' . implode(' ', $availActs))) ?>">
                                                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-2 mb-2 border-bottom">
                                                                <div class="d-flex align-items-center gap-2">
                                                                    <i class="<?= esc($mod['icon'] ?? 'bi bi-dot') ?> text-primary"></i>
                                                                    <div class="fw-bold text-dark small"><?= esc($mod['title']) ?></div>
                                                                </div>
                                                                <div class="form-check form-switch mb-0 d-flex align-items-center gap-2">
                                                                    <input
                                                                        class="form-check-input rbac-module-toggle"
                                                                        type="checkbox"
                                                                        id="modToggle_<?= esc($modKey) ?>"
                                                                        data-module-key="<?= esc($modKey) ?>"
                                                                        <?= $modEnabled ? 'checked' : '' ?>
                                                                        <?= $canSaveRbac ? '' : 'disabled' ?>
                                                                        style="width: 2.3rem; height: 1.2rem; cursor: pointer;"
                                                                    >
                                                                    <label class="form-check-label small fw-medium text-muted" for="modToggle_<?= esc($modKey) ?>">
                                                                        Aktif
                                                                    </label>
                                                                </div>
                                                            </div>

                                                            <div class="d-flex flex-wrap gap-2">
                                                                <?php foreach ($availActs as $actKey => $actLabel):
                                                                    $isActChecked = in_array($actKey, $granted, true);
                                                                    $inputId      = "act_{$modKey}_{$actKey}";
                                                                ?>
                                                                    <div>
                                                                        <input
                                                                            type="checkbox"
                                                                            class="d-none action-chip-input rbac-action-checkbox"
                                                                            id="<?= esc($inputId) ?>"
                                                                            name="actions[<?= esc($modKey) ?>][]"
                                                                            value="<?= esc($actKey) ?>"
                                                                            data-module-key="<?= esc($modKey) ?>"
                                                                            data-action-key="<?= esc($actKey) ?>"
                                                                            <?= $isActChecked ? 'checked' : '' ?>
                                                                            <?= $canSaveRbac ? '' : 'disabled' ?>
                                                                        >
                                                                        <label class="action-chip-label" for="<?= esc($inputId) ?>">
                                                                            <i class="bi <?= $actKey === 'view' ? 'bi-eye' : ($actKey === 'delete' || $actKey === 'cancel' ? 'bi-x-circle' : 'bi-check2-square') ?>"></i>
                                                                            <span><?= esc($actLabel) ?></span>
                                                                        </label>
                                                                    </div>
                                                                <?php endforeach; ?>
                                                            </div>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <?php if ($canSaveRbac): ?>
                        <div class="p-3 bg-white border-top d-flex justify-content-end">
                            <button type="submit" class="btn btn-primary btn-sm px-4">
                                <i class="bi bi-check2-circle me-1"></i>Simpan Perubahan Akses
                            </button>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </form>
        </div>
    </div>
</div>

<!-- Modal Tambah Role -->
<?php if ($canManageRoles): ?>
    <div class="modal fade" id="modalCreateRole" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <form action="<?= base_url('rbac/role-store') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="modal-header bg-light py-3">
                        <h6 class="modal-title fw-bold"><i class="bi bi-shield-plus text-primary me-2"></i>Tambah Role</h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Nama Role <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" placeholder="Contoh: Supervisor" required>
                        </div>
                        <div class="mb-3 position-relative">
                            <label class="form-label small fw-semibold">Salin Izin Dari</label>
                            <select name="copy_from_slug" class="form-select select2" data-allow-clear="true" data-placeholder="Kosong (hanya Dashboard)">
                                <option value="">Kosong (hanya Dashboard)</option>
                                <?php foreach ($rolesList as $rl):
                                    $rlShort = trim((string) preg_replace('/\s*\(.*?\)/', '', (string) $rl['name']));
                                ?>
                                    <option value="<?= esc($rl['slug']) ?>"><?= esc($rlShort ?: $rl['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-0">
                            <label class="form-label small fw-semibold">Deskripsi</label>
                            <textarea name="description" rows="2" class="form-control" placeholder="Deskripsi singkat peran ini..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer bg-light py-2">
                        <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-sm btn-primary px-3">Buat Role</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Edit Role -->
    <?php foreach ($rolesList as $r):
        if (empty($r['id']) || $r['slug'] === 'superadmin') continue;
    ?>
        <div class="modal fade" id="modalEditRole<?= $r['id'] ?>" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow">
                    <form action="<?= base_url('rbac/role-update/' . $r['id']) ?>" method="post">
                        <?= csrf_field() ?>
                        <div class="modal-header bg-light py-3">
                            <h6 class="modal-title fw-bold"><i class="bi bi-pencil-square text-primary me-2"></i>Edit Role</h6>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body p-4">
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Nama Role <span class="text-danger">*</span></label>
                                <input type="text" name="name" value="<?= esc(trim((string) preg_replace('/\s*\(.*?\)/', '', (string) $r['name'])) ?: $r['name']) ?>" class="form-control" required>
                            </div>
                            <div class="mb-0">
                                <label class="form-label small fw-semibold">Deskripsi</label>
                                <textarea name="description" rows="2" class="form-control" placeholder="Deskripsi singkat peran ini..."><?= esc($r['description'] ?? '') ?></textarea>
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
<script>
document.addEventListener('DOMContentLoaded', function () {
    function refreshRbacCounters() {
        document.querySelectorAll('.module-perm-card').forEach(function (card) {
            const checkedActs = card.querySelectorAll('.rbac-action-checkbox:checked').length;
            const modToggle   = card.querySelector('.rbac-module-toggle');
            if (modToggle) {
                modToggle.checked = checkedActs > 0;
            }
            card.classList.toggle('is-enabled', checkedActs > 0);
        });

        document.querySelectorAll('.rbac-group-item').forEach(function (grp) {
            const total   = grp.querySelectorAll('.rbac-action-checkbox').length;
            const checked = grp.querySelectorAll('.rbac-action-checkbox:checked').length;
            const badge   = grp.querySelector('.rbac-group-counter');
            if (badge) {
                badge.textContent = `${checked}/${total}`;
                badge.classList.toggle('bg-primary', checked > 0);
                badge.classList.toggle('text-white', checked > 0);
                badge.classList.toggle('bg-light', checked === 0);
                badge.classList.toggle('text-muted', checked === 0);
                badge.classList.toggle('border', checked === 0);
            }
        });
    }

    $(document).on('change', '.rbac-module-toggle', function () {
        const modKey = $(this).data('module-key');
        const isOn   = $(this).is(':checked');
        const $card  = $(`.module-perm-card[data-module-key="${modKey}"]`);
        $card.find('.rbac-action-checkbox').prop('checked', isOn);
        refreshRbacCounters();
    });

    $(document).on('change', '.rbac-action-checkbox', function () {
        const modKey = $(this).data('module-key');
        const actKey = $(this).data('action-key');
        const $card  = $(`.module-perm-card[data-module-key="${modKey}"]`);
        const $view  = $card.find('.rbac-action-checkbox[data-action-key="view"]');

        if (actKey === 'view' && ! this.checked) {
            $card.find('.rbac-action-checkbox').prop('checked', false);
        } else if (actKey !== 'view' && this.checked && $view.length) {
            $view.prop('checked', true);
        }
        refreshRbacCounters();
    });

    $('#btnRbacPresetFull').on('click', function () {
        $('.rbac-action-checkbox').prop('checked', true);
        refreshRbacCounters();
    });

    $('#btnRbacPresetViewOnly').on('click', function () {
        $('.rbac-action-checkbox').each(function () {
            $(this).prop('checked', $(this).data('action-key') === 'view');
        });
        refreshRbacCounters();
    });

    $('#btnRbacPresetClear').on('click', function () {
        $('.rbac-action-checkbox').prop('checked', false);
        refreshRbacCounters();
    });

    $('#rbacModuleSearch').on('input', function () {
        const kw = ($(this).val() || '').toLowerCase().trim();
        document.querySelectorAll('.rbac-group-item').forEach(function (grp) {
            let groupMatches = 0;
            grp.querySelectorAll('.module-perm-card').forEach(function (card) {
                const hay   = (card.getAttribute('data-search-text') || '').toLowerCase();
                const match = (kw === '' || hay.includes(kw));
                const colEl = card.closest('[class*="col-"]');
                if (colEl) colEl.style.display = match ? '' : 'none';
                if (match) groupMatches++;
            });
            grp.style.display = groupMatches > 0 ? '' : 'none';
            if (kw !== '' && groupMatches > 0) {
                const col = grp.querySelector('.accordion-collapse');
                if (col && ! col.classList.contains('show')) {
                    bootstrap.Collapse.getOrCreateInstance(col, { toggle: false }).show();
                }
            }
        });
    });
});
</script>
<?= $this->endSection() ?>
