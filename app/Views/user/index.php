<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?>Manajemen Pengguna<?= $this->endSection() ?>
<?= $this->section('page_heading') ?>Manajemen Pengguna<?= $this->endSection() ?>

<?= $this->section('breadcrumb') ?>
    <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>" class="text-decoration-none">Dashboard</a></li>
    <li class="breadcrumb-item">User</li>
    <li class="breadcrumb-item active">Data Pengguna</li>
<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<style>
    .user-stat-card {
        border-radius: 12px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }
    .user-stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.05);
    }
    .stat-icon-box {
        width: 44px;
        height: 44px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
    }
    .table-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        overflow: hidden;
    }
    .table-user th {
        font-size: 0.78rem;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        font-weight: 700;
        color: #64748b;
        background-color: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        padding-top: 0.85rem;
        padding-bottom: 0.85rem;
    }
    .table-user td {
        padding-top: 0.95rem;
        padding-bottom: 0.95rem;
        vertical-align: middle;
        border-bottom: 1px solid #f1f5f9;
    }
    .table-user tr:hover td {
        background-color: #f8fafc;
    }
    .user-avatar-badge {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        background-color: #eff6ff;
        color: #3674b5;
        font-weight: 700;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.95rem;
    }
    .badge-role-superadmin {
        background-color: #fef2f2;
        color: #991b1b;
        border: 1px solid #fecaca;
    }
    .badge-role-owner {
        background-color: #fffbeb;
        color: #b45309;
        border: 1px solid #fde68a;
    }
    .badge-role-admin {
        background-color: #eff6ff;
        color: #1d4ed8;
        border: 1px solid #bfdbfe;
    }
    .badge-role-staff {
        background-color: #f0fdf4;
        color: #15803d;
        border: 1px solid #bbf7d0;
    }
    .badge-status-active {
        background-color: #ecfdf5;
        color: #047857;
        border: 1px solid #a7f3d0;
    }
    .badge-status-inactive {
        background-color: #f1f5f9;
        color: #64748b;
        border: 1px solid #e2e8f0;
    }
    .btn-action-icon {
        width: 32px;
        height: 32px;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 7px;
    }
    .modal-user-dialog {
        max-width: 560px;
    }
    .user-role-chip-box {
        display: flex;
        flex-wrap: wrap;
        gap: 0.45rem;
        padding: 0.65rem;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
    }
    .user-role-chip-label {
        display: inline-flex;
        align-items: center;
        gap: 0.38rem;
        padding: 0.35rem 0.72rem;
        border-radius: 8px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #334155;
        font-size: 0.8rem;
        font-weight: 500;
        cursor: pointer;
        user-select: none;
        transition: all 0.15s ease;
    }
    .user-role-chip-label:hover {
        border-color: #93c5fd;
        background: #f8fafc;
    }
    .user-role-checkbox:checked + .user-role-chip-label {
        border-color: #2563eb;
        background: #eff6ff;
        color: #1d4ed8;
        font-weight: 600;
    }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$canCreateUser = can_do('user', 'create');
$canEditUser   = can_do('user', 'edit');
$canToggleUser = can_do('user', 'toggle');
$canDeleteUser = can_do('user', 'delete');
?>

<!-- Summary Metric Cards -->
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-4">
        <div class="p-3 user-stat-card d-flex align-items-center gap-3">
            <div class="stat-icon-box bg-primary-subtle text-primary">
                <i class="bi bi-people-fill"></i>
            </div>
            <div>
                <div class="text-muted small fw-medium">Total</div>
                <div class="fs-4 fw-bold text-dark"><?= number_format($totalUsers ?? 0) ?></div>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-4">
        <div class="p-3 user-stat-card d-flex align-items-center gap-3">
            <div class="stat-icon-box bg-success-subtle text-success">
                <i class="bi bi-person-check-fill"></i>
            </div>
            <div>
                <div class="text-muted small fw-medium">Aktif</div>
                <div class="fs-4 fw-bold text-dark"><?= number_format($activeUsers ?? 0) ?></div>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-4">
        <div class="p-3 user-stat-card d-flex align-items-center gap-3">
            <div class="stat-icon-box bg-secondary-subtle text-secondary">
                <i class="bi bi-person-slash"></i>
            </div>
            <div>
                <div class="text-muted small fw-medium">Nonaktif</div>
                <div class="fs-4 fw-bold text-dark"><?= number_format($inactiveUsers ?? 0) ?></div>
            </div>
        </div>
    </div>
</div>

<!-- Filter & Search Toolbar -->
<?php
    $usrActiveCnt = 0;
    if (! empty($search)) $usrActiveCnt++;
    if (! empty($selectedRole)) $usrActiveCnt++;
    if (! empty($selectedStatus)) $usrActiveCnt++;

    $usrRoleOpts = ['' => 'Semua Role'];
    foreach ($roles as $k => $label) {
        $shortLbl        = trim((string) preg_replace('/\s*\(.*?\)/', '', (string) $label));
        $usrRoleOpts[$k] = $shortLbl ?: $label;
    }

    $usrFields = [
        [
            'type'        => 'text',
            'col'         => 'col-12 col-md-6 col-xl-5',
            'label'       => 'Kata Kunci',
            'name'        => 'q',
            'value'       => $search ?? '',
            'placeholder' => 'Cari nama, username, email...',
        ],
        [
            'type'        => 'select',
            'col'         => 'col-6 col-md-3 col-xl-3',
            'label'       => 'Role',
            'name'        => 'role',
            'value'       => (string) ($selectedRole ?? ''),
            'placeholder' => 'Semua Role',
            'options'     => $usrRoleOpts,
        ],
        [
            'type'        => 'select',
            'col'         => 'col-6 col-md-3 col-xl-2',
            'label'       => 'Status',
            'name'        => 'status',
            'value'       => (string) ($selectedStatus ?? ''),
            'placeholder' => 'Semua Status',
            'options'     => [
                ''         => 'Semua Status',
                'active'   => 'Aktif',
                'inactive' => 'Nonaktif',
            ],
        ],
    ];
?>
<?= view('partials/_filter_accordion', [
    'id'          => 'User',
    'title'       => 'Filter Pengguna',
    'action'      => base_url('user'),
    'activeCount' => $usrActiveCnt,
    'fields'      => $usrFields,
]) ?>

<!-- Main Table Card -->
<div class="table-card shadow-sm mb-4">
    <div class="p-3 bg-white d-flex flex-wrap align-items-center justify-content-between gap-2 border-bottom">
        <h6 class="mb-0 fw-bold text-dark">Daftar Pengguna</h6>
        <?php if ($canCreateUser): ?>
            <button type="button" class="btn btn-primary btn-sm px-3 d-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#modalCreateUser">
                <i class="bi bi-plus-lg"></i>
                <span>Tambah Pengguna</span>
            </button>
        <?php endif; ?>
    </div>

    <div class="table-responsive">
        <table class="table table-user mb-0">
            <thead>
                <tr>
                    <th class="text-center" style="width: 50px;">No</th>
                    <th>Pengguna</th>
                    <th>No. Telepon</th>
                    <th class="text-center" style="width: 180px;">Role</th>
                    <th class="text-center" style="width: 120px;">Status</th>
                    <th class="text-center" style="width: 150px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($users)): ?>
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            <i class="bi bi-person-x fs-1 d-block mb-2 text-secondary opacity-50"></i>
                            <div class="fw-medium">Tidak ada data pengguna yang sesuai.</div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($users as $idx => $u): ?>
                        <?php
                            $isSelf         = ((int) session()->get('user_id') === (int) $u['id']);
                            $initial        = strtoupper(substr($u['name'] ?: $u['username'], 0, 1));
                            $userRolesList  = ! empty($u['assigned_roles']) ? $u['assigned_roles'] : [strtolower((string) ($u['role'] ?? 'staff'))];
                            $roleBadgeClsFn = static function (string $rk): string {
                                return in_array($rk, ['superadmin', 'owner', 'admin', 'staff'], true)
                                    ? 'badge-role-' . $rk
                                    : 'badge-role-admin';
                            };
                        ?>
                        <tr>
                            <td class="text-center text-muted small fw-medium"><?= $idx + 1 ?></td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="user-avatar-badge flex-shrink-0">
                                        <?= esc($initial) ?>
                                    </div>
                                    <div>
                                        <div class="fw-bold text-dark">
                                            <?= esc($u['name'] ?: '-') ?>
                                            <?php if ($isSelf): ?>
                                                <span class="badge bg-secondary-subtle text-secondary border small ms-1">Anda</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="text-muted small">@<?= esc($u['username']) ?> &bull; <?= esc($u['email']) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td class="small text-muted"><?= esc($u['phone'] ?: '-') ?></td>
                            <td class="text-center">
                                <div class="d-flex flex-wrap justify-content-center gap-1">
                                    <?php foreach ($userRolesList as $rItem):
                                        $rawRName   = (string) ($roles[$rItem] ?? ($rolesMeta[$rItem]['name'] ?? ucfirst($rItem)));
                                        $shortRName = trim((string) preg_replace('/\s*\(.*?\)/', '', $rawRName));
                                    ?>
                                        <span class="badge <?= $roleBadgeClsFn($rItem) ?> px-2 py-1 text-uppercase" style="font-size: 0.68rem;">
                                            <?= esc($shortRName ?: $rawRName) ?>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            </td>
                            <td class="text-center">
                                <?php if ($u['status'] === 'active'): ?>
                                    <span class="badge badge-status-active px-2 py-1 small">
                                        <i class="bi bi-dot"></i> Aktif
                                    </span>
                                <?php else: ?>
                                    <span class="badge badge-status-inactive px-2 py-1 small">
                                        <i class="bi bi-dot"></i> Nonaktif
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <div class="btn-group">
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-secondary btn-action-icon"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalDetailUser<?= $u['id'] ?>"
                                        title="Detail Pengguna"
                                    >
                                        <i class="bi bi-eye"></i>
                                    </button>

                                    <?php if ($canEditUser): ?>
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline-primary btn-action-icon"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalEditUser<?= $u['id'] ?>"
                                            title="Edit Pengguna"
                                        >
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                    <?php endif; ?>

                                    <?php if ($canToggleUser): ?>
                                        <button
                                            type="button"
                                            class="btn btn-sm <?= ($u['status'] === 'active') ? 'btn-outline-warning' : 'btn-outline-success' ?> btn-action-icon"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalToggleUser<?= $u['id'] ?>"
                                            title="<?= ($u['status'] === 'active') ? 'Nonaktifkan Akun' : 'Aktifkan Akun' ?>"
                                            <?= ($isSelf && $u['status'] === 'active') ? 'disabled' : '' ?>
                                        >
                                            <i class="bi <?= ($u['status'] === 'active') ? 'bi-slash-circle' : 'bi-check-circle' ?>"></i>
                                        </button>
                                    <?php endif; ?>

                                    <?php if ($canDeleteUser): ?>
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline-danger btn-action-icon"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalDeleteUser<?= $u['id'] ?>"
                                            title="Hapus Akun"
                                            <?= $isSelf ? 'disabled' : '' ?>
                                        >
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>

                                <!-- Modal Detail -->
                                <div class="modal fade text-start" id="modalDetailUser<?= $u['id'] ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content border-0 shadow">
                                            <div class="modal-header bg-light py-3">
                                                <div class="d-flex align-items-center gap-2">
                                                    <i class="bi bi-person-badge text-primary fs-5"></i>
                                                    <h6 class="modal-title fw-bold">Detail Pengguna</h6>
                                                </div>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <div class="modal-body p-4">
                                                <div class="d-flex align-items-center gap-3 mb-4 p-3 bg-light rounded-3">
                                                    <div class="user-avatar-badge fs-5" style="width: 48px; height: 48px;">
                                                        <?= esc($initial) ?>
                                                    </div>
                                                    <div>
                                                        <h6 class="fw-bold mb-0 text-dark"><?= esc($u['name'] ?: '-') ?></h6>
                                                        <div class="text-muted small">@<?= esc($u['username']) ?> &bull; <?= esc($u['email']) ?></div>
                                                    </div>
                                                </div>

                                                <div class="row g-3 small mb-3">
                                                    <div class="col-6">
                                                        <span class="text-muted d-block mb-1">Nomor Telepon:</span>
                                                        <span class="fw-semibold text-dark"><?= esc($u['phone'] ?: '-') ?></span>
                                                    </div>
                                                    <div class="col-6">
                                                        <span class="text-muted d-block mb-1">Status:</span>
                                                        <?php if ($u['status'] === 'active'): ?>
                                                            <span class="badge badge-status-active px-2 py-1">Aktif</span>
                                                        <?php else: ?>
                                                            <span class="badge badge-status-inactive px-2 py-1">Nonaktif</span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="col-12">
                                                        <span class="text-muted d-block mb-1">Role:</span>
                                                        <div class="d-flex flex-wrap gap-1">
                                                            <?php foreach ($userRolesList as $rItem):
                                                                $rawRName   = (string) ($roles[$rItem] ?? ($rolesMeta[$rItem]['name'] ?? ucfirst($rItem)));
                                                                $shortRName = trim((string) preg_replace('/\s*\(.*?\)/', '', $rawRName));
                                                            ?>
                                                                <span class="badge <?= $roleBadgeClsFn($rItem) ?> px-2 py-1 text-uppercase">
                                                                    <?= esc($shortRName ?: $rawRName) ?>
                                                                </span>
                                                            <?php endforeach; ?>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="border-top pt-3 small bg-light p-3 rounded">
                                                    <div class="d-flex justify-content-between mb-1">
                                                        <span class="text-muted"><i class="bi bi-calendar-plus me-1"></i>Ditambahkan:</span>
                                                        <span class="text-dark fw-semibold"><?= ! empty($u['created_at']) ? date('d F Y, H:i', strtotime($u['created_at'])) . ' WIB' : '-' ?></span>
                                                    </div>
                                                    <div class="d-flex justify-content-between mb-2">
                                                        <span class="text-muted"><i class="bi bi-arrow-repeat me-1"></i>Terakhir Diupdate:</span>
                                                        <span class="text-dark fw-semibold"><?= ! empty($u['updated_at']) ? date('d F Y, H:i', strtotime($u['updated_at'])) . ' WIB' : '-' ?></span>
                                                    </div>
                                                    <div class="d-flex justify-content-between border-top pt-2">
                                                        <span class="text-muted"><i class="bi bi-person-check me-1"></i>Diupdate Oleh User:</span>
                                                        <span class="text-primary fw-bold"><?= esc($u['updated_by_name'] ?? ($u['created_by_name'] ?? 'Sistem / Admin')) ?></span>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="modal-footer bg-light py-2">
                                                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Tutup</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Modal Edit User (Tabbed: Profil, Password) -->
                                <?php $euId = (int) $u['id']; ?>
                                <div class="modal fade text-start" id="modalEditUser<?= $euId ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered modal-user-dialog">
                                        <div class="modal-content border-0 shadow overflow-hidden">
                                            <form action="<?= base_url('user/update/' . $euId) ?>" method="post" class="user-form" data-is-create="0" novalidate>
                                                <?= csrf_field() ?>
                                                <div class="modal-header bg-white border-bottom py-3 px-4">
                                                    <div class="d-flex align-items-center gap-2">
                                                        <i class="bi bi-pencil-square text-primary fs-5"></i>
                                                        <h6 class="modal-title fw-bold mb-0">Edit Pengguna</h6>
                                                    </div>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>

                                                <div class="app-tabs-bar px-4 py-2">
                                                    <ul class="nav nav-pills app-tabs app-tabs-fill" role="tablist">
                                                        <li class="nav-item" role="presentation">
                                                            <button class="nav-link active" id="tabBtnEditProfile<?= $euId ?>" data-bs-toggle="tab" data-bs-target="#tabPaneEditProfile<?= $euId ?>" type="button" role="tab">
                                                                <i class="bi bi-person"></i>
                                                                <span>Profil</span>
                                                            </button>
                                                        </li>
                                                        <li class="nav-item" role="presentation">
                                                            <button class="nav-link" id="tabBtnEditPassword<?= $euId ?>" data-bs-toggle="tab" data-bs-target="#tabPaneEditPassword<?= $euId ?>" type="button" role="tab">
                                                                <i class="bi bi-shield-lock"></i>
                                                                <span>Password</span>
                                                            </button>
                                                        </li>
                                                    </ul>
                                                </div>

                                                <div class="modal-body p-4">
                                                    <div class="tab-content">
                                                        <div class="tab-pane fade show active" id="tabPaneEditProfile<?= $euId ?>" role="tabpanel">
                                                            <div class="mb-3">
                                                                <label class="form-label small fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                                                                <input type="text" name="name" value="<?= esc($u['name']) ?>" class="form-control" required>
                                                            </div>
                                                            <div class="row g-2 mb-3">
                                                                <div class="col-6">
                                                                    <label class="form-label small fw-semibold">Username <span class="text-danger">*</span></label>
                                                                    <input type="text" name="username" value="<?= esc($u['username']) ?>" class="form-control" required>
                                                                </div>
                                                                <div class="col-6">
                                                                    <label class="form-label small fw-semibold">No. Telepon</label>
                                                                    <input type="text" name="phone" value="<?= esc($u['phone'] ?? '') ?>" class="form-control" placeholder="08xxxxxxxxxx">
                                                                </div>
                                                            </div>
                                                            <div class="row g-2 mb-3">
                                                                <div class="col-7">
                                                                    <label class="form-label small fw-semibold">Email <span class="text-danger">*</span></label>
                                                                    <input type="email" name="email" value="<?= esc($u['email']) ?>" class="form-control" required>
                                                                </div>
                                                                <div class="col-5">
                                                                    <label class="form-label small fw-semibold">Status <span class="text-danger">*</span></label>
                                                                    <select name="status" class="form-select" required>
                                                                        <option value="active" <?= ($u['status'] === 'active') ? 'selected' : '' ?>>Aktif</option>
                                                                        <option value="inactive" <?= ($u['status'] === 'inactive') ? 'selected' : '' ?>>Nonaktif</option>
                                                                    </select>
                                                                </div>
                                                            </div>
                                                            <div class="mb-0">
                                                                <label class="form-label small fw-semibold">Role <span class="text-danger">*</span></label>
                                                                <div class="user-role-chip-box">
                                                                    <?php foreach ($roles as $k => $label):
                                                                        $shortLbl  = trim((string) preg_replace('/\s*\(.*?\)/', '', (string) $label)) ?: $label;
                                                                        $isRoleChk = in_array($k, $userRolesList, true);
                                                                        $rcId      = 'edit_role_' . $euId . '_' . preg_replace('/[^a-zA-Z0-9_]/', '_', (string) $k);
                                                                    ?>
                                                                        <div>
                                                                            <input
                                                                                type="checkbox"
                                                                                class="d-none user-role-checkbox"
                                                                                name="roles[]"
                                                                                value="<?= esc($k) ?>"
                                                                                id="<?= esc($rcId) ?>"
                                                                                <?= $isRoleChk ? 'checked' : '' ?>
                                                                            >
                                                                            <label class="user-role-chip-label" for="<?= esc($rcId) ?>">
                                                                                <i class="bi <?= $isRoleChk ? 'bi-check-circle-fill' : 'bi-circle' ?>"></i>
                                                                                <span><?= esc($shortLbl) ?></span>
                                                                            </label>
                                                                        </div>
                                                                    <?php endforeach; ?>
                                                                </div>
                                                            </div>
                                                        </div>

                                                        <div class="tab-pane fade" id="tabPaneEditPassword<?= $euId ?>" role="tabpanel">
                                                            <div class="mb-3">
                                                                <label class="form-label small fw-semibold">Password Baru</label>
                                                                <div class="input-group">
                                                                    <input
                                                                        type="password"
                                                                        name="password"
                                                                        id="editPwd_<?= $euId ?>"
                                                                        class="form-control user-password-input"
                                                                        placeholder="Kosongkan jika tidak diubah (min. 6 karakter)"
                                                                        data-pwd-strength="editPwdStrength_<?= $euId ?>"
                                                                        data-pwd-optional="1"
                                                                    >
                                                                    <button type="button" class="btn btn-outline-secondary btn-toggle-pwd" data-pwd-target="#editPwd_<?= $euId ?>">
                                                                        <i class="bi bi-eye"></i>
                                                                    </button>
                                                                </div>
                                                                <div class="pwd-strength-box is-collapsed" id="editPwdStrength_<?= $euId ?>">
                                                                    <div class="d-flex align-items-center justify-content-between mb-1">
                                                                        <span class="small text-muted" style="font-size: 0.72rem;">Kekuatan Password</span>
                                                                        <span class="badge pwd-strength-badge bg-secondary-subtle text-secondary" style="font-size: 0.68rem;">-</span>
                                                                    </div>
                                                                    <div class="pwd-meter-track mb-2">
                                                                        <div class="pwd-meter-fill"></div>
                                                                    </div>
                                                                    <div class="d-flex flex-wrap gap-1">
                                                                        <span class="pwd-crit-pill" data-pwd-crit="len"><i class="bi bi-circle"></i>6+ Karakter</span>
                                                                        <span class="pwd-crit-pill" data-pwd-crit="upper"><i class="bi bi-circle"></i>Huruf Besar</span>
                                                                        <span class="pwd-crit-pill" data-pwd-crit="num"><i class="bi bi-circle"></i>Angka</span>
                                                                        <span class="pwd-crit-pill" data-pwd-crit="sym"><i class="bi bi-circle"></i>Simbol</span>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="mb-0">
                                                                <label class="form-label small fw-semibold">Konfirmasi Password Baru</label>
                                                                <div class="input-group">
                                                                    <input
                                                                        type="password"
                                                                        name="password_confirm"
                                                                        id="editPwdConfirm_<?= $euId ?>"
                                                                        class="form-control user-password-confirm"
                                                                        placeholder="Ulangi password baru"
                                                                        data-pwd-confirm="#editPwd_<?= $euId ?>"
                                                                        data-pwd-confirm-msg="editPwdMatch_<?= $euId ?>"
                                                                    >
                                                                    <button type="button" class="btn btn-outline-secondary btn-toggle-pwd" data-pwd-target="#editPwdConfirm_<?= $euId ?>">
                                                                        <i class="bi bi-eye"></i>
                                                                    </button>
                                                                </div>
                                                                <div class="pwd-match-msg" id="editPwdMatch_<?= $euId ?>"></div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="modal-footer bg-light py-2">
                                                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                    <button type="submit" class="btn btn-sm btn-primary">Simpan Perubahan</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>

                                <!-- Modal Toggle Status -->
                                <div class="modal fade text-start" id="modalToggleUser<?= $u['id'] ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered modal-sm">
                                        <div class="modal-content border-0 shadow">
                                            <form action="<?= base_url('user/toggle-status/' . $u['id']) ?>" method="post">
                                                <?= csrf_field() ?>
                                                <div class="modal-body p-4 text-center">
                                                    <?php if ($u['status'] === 'active'): ?>
                                                        <div class="text-warning mb-3"><i class="bi bi-slash-circle fs-1"></i></div>
                                                        <h6 class="fw-bold mb-2">Nonaktifkan Akun?</h6>
                                                        <p class="text-muted small mb-0">Nonaktifkan akun <strong>@<?= esc($u['username']) ?></strong>?</p>
                                                    <?php else: ?>
                                                        <div class="text-success mb-3"><i class="bi bi-check-circle fs-1"></i></div>
                                                        <h6 class="fw-bold mb-2">Aktifkan Akun?</h6>
                                                        <p class="text-muted small mb-0">Aktifkan kembali akun <strong>@<?= esc($u['username']) ?></strong>?</p>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="modal-footer bg-light py-2 justify-content-center">
                                                    <button type="button" class="btn btn-sm btn-secondary px-3" data-bs-dismiss="modal">Batal</button>
                                                    <?php if ($u['status'] === 'active'): ?>
                                                        <button type="submit" class="btn btn-sm btn-warning px-3">Nonaktifkan</button>
                                                    <?php else: ?>
                                                        <button type="submit" class="btn btn-sm btn-success px-3">Aktifkan</button>
                                                    <?php endif; ?>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>

                                <!-- Modal Hapus Akun -->
                                <div class="modal fade text-start" id="modalDeleteUser<?= $u['id'] ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered modal-sm">
                                        <div class="modal-content border-0 shadow">
                                            <form action="<?= base_url('user/delete/' . $u['id']) ?>" method="post">
                                                <?= csrf_field() ?>
                                                <div class="modal-body p-4 text-center">
                                                    <div class="text-danger mb-3"><i class="bi bi-exclamation-triangle-fill fs-1"></i></div>
                                                    <h6 class="fw-bold mb-2 text-danger">Hapus Akun Pengguna?</h6>
                                                    <p class="text-muted small mb-0">Hapus permanen akun <strong>@<?= esc($u['username']) ?></strong>?</p>
                                                </div>
                                                <div class="modal-footer bg-light py-2 justify-content-center">
                                                    <button type="button" class="btn btn-sm btn-secondary px-3" data-bs-dismiss="modal">Batal</button>
                                                    <button type="submit" class="btn btn-sm btn-danger px-3">Hapus Permanen</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Tambah User Baru (Tabbed: Profil, Password) -->
<div class="modal fade" id="modalCreateUser" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-user-dialog">
        <div class="modal-content border-0 shadow overflow-hidden">
            <form action="<?= base_url('user/store') ?>" method="post" class="user-form" data-is-create="1" novalidate>
                <?= csrf_field() ?>
                <div class="modal-header bg-white border-bottom py-3 px-4">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-person-plus text-primary fs-5"></i>
                        <h6 class="modal-title fw-bold mb-0">Tambah Pengguna Baru</h6>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="app-tabs-bar px-4 py-2">
                    <ul class="nav nav-pills app-tabs app-tabs-fill" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="tabBtnCreateProfile" data-bs-toggle="tab" data-bs-target="#tabPaneCreateProfile" type="button" role="tab">
                                <i class="bi bi-person"></i>
                                <span>Profil</span>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="tabBtnCreatePassword" data-bs-toggle="tab" data-bs-target="#tabPaneCreatePassword" type="button" role="tab">
                                <i class="bi bi-shield-lock"></i>
                                <span>Password</span>
                            </button>
                        </li>
                    </ul>
                </div>

                <div class="modal-body p-4">
                    <?php $oldCreateRoles = array_map('strtolower', (array) (old('roles') ?? (old('role') ? [old('role')] : []))); ?>
                    <div class="tab-content">
                        <div class="tab-pane fade show active" id="tabPaneCreateProfile" role="tabpanel">
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                                <input type="text" name="name" value="<?= old('name') ?>" class="form-control" placeholder="Contoh: Budi Santoso" required>
                            </div>
                            <div class="row g-2 mb-3">
                                <div class="col-6">
                                    <label class="form-label small fw-semibold">Username <span class="text-danger">*</span></label>
                                    <input type="text" name="username" value="<?= old('username') ?>" class="form-control" placeholder="budisantoso" required>
                                </div>
                                <div class="col-6">
                                    <label class="form-label small fw-semibold">No. Telepon</label>
                                    <input type="text" name="phone" value="<?= old('phone') ?>" class="form-control" placeholder="08xxxxxxxxxx">
                                </div>
                            </div>
                            <div class="row g-2 mb-3">
                                <div class="col-7">
                                    <label class="form-label small fw-semibold">Email <span class="text-danger">*</span></label>
                                    <input type="email" name="email" value="<?= old('email') ?>" class="form-control" placeholder="budi@example.com" required>
                                </div>
                                <div class="col-5">
                                    <label class="form-label small fw-semibold">Status <span class="text-danger">*</span></label>
                                    <select name="status" class="form-select" required>
                                        <option value="active" <?= (old('status') !== 'inactive') ? 'selected' : '' ?>>Aktif</option>
                                        <option value="inactive" <?= (old('status') === 'inactive') ? 'selected' : '' ?>>Nonaktif</option>
                                    </select>
                                </div>
                            </div>
                            <div class="mb-0">
                                <label class="form-label small fw-semibold">Role <span class="text-danger">*</span></label>
                                <div class="user-role-chip-box">
                                    <?php foreach ($roles as $k => $label):
                                        $shortLbl  = trim((string) preg_replace('/\s*\(.*?\)/', '', (string) $label)) ?: $label;
                                        $isRoleChk = in_array($k, $oldCreateRoles, true);
                                        $rcId      = 'create_role_' . preg_replace('/[^a-zA-Z0-9_]/', '_', (string) $k);
                                    ?>
                                        <div>
                                            <input
                                                type="checkbox"
                                                class="d-none user-role-checkbox"
                                                name="roles[]"
                                                value="<?= esc($k) ?>"
                                                id="<?= esc($rcId) ?>"
                                                <?= $isRoleChk ? 'checked' : '' ?>
                                            >
                                            <label class="user-role-chip-label" for="<?= esc($rcId) ?>">
                                                <i class="bi <?= $isRoleChk ? 'bi-check-circle-fill' : 'bi-circle' ?>"></i>
                                                <span><?= esc($shortLbl) ?></span>
                                            </label>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>

                        <div class="tab-pane fade" id="tabPaneCreatePassword" role="tabpanel">
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Password <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input
                                        type="password"
                                        name="password"
                                        id="createPwd"
                                        class="form-control user-password-input"
                                        placeholder="Minimal 6 karakter"
                                        data-pwd-strength="createPwdStrength"
                                        data-pwd-optional="0"
                                        required
                                    >
                                    <button type="button" class="btn btn-outline-secondary btn-toggle-pwd" data-pwd-target="#createPwd">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                                <div class="pwd-strength-box is-expanded" id="createPwdStrength">
                                    <div class="d-flex align-items-center justify-content-between mb-1">
                                        <span class="small text-muted" style="font-size: 0.72rem;">Kekuatan Password</span>
                                        <span class="badge pwd-strength-badge bg-secondary-subtle text-secondary" style="font-size: 0.68rem;">-</span>
                                    </div>
                                    <div class="pwd-meter-track mb-2">
                                        <div class="pwd-meter-fill"></div>
                                    </div>
                                    <div class="d-flex flex-wrap gap-1">
                                        <span class="pwd-crit-pill" data-pwd-crit="len"><i class="bi bi-circle"></i>6+ Karakter</span>
                                        <span class="pwd-crit-pill" data-pwd-crit="upper"><i class="bi bi-circle"></i>Huruf Besar</span>
                                        <span class="pwd-crit-pill" data-pwd-crit="num"><i class="bi bi-circle"></i>Angka</span>
                                        <span class="pwd-crit-pill" data-pwd-crit="sym"><i class="bi bi-circle"></i>Simbol</span>
                                    </div>
                                </div>
                            </div>
                            <div class="mb-0">
                                <label class="form-label small fw-semibold">Konfirmasi Password <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input
                                        type="password"
                                        name="password_confirm"
                                        id="createPwdConfirm"
                                        class="form-control user-password-confirm"
                                        placeholder="Ulangi password"
                                        data-pwd-confirm="#createPwd"
                                        data-pwd-confirm-msg="createPwdMatch"
                                        required
                                    >
                                    <button type="button" class="btn btn-outline-secondary btn-toggle-pwd" data-pwd-target="#createPwdConfirm">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                                <div class="pwd-match-msg" id="createPwdMatch"></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-primary">Simpan Pengguna</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    $(document).on('change', '.user-role-checkbox', function () {
        const $ic = $(this).next('.user-role-chip-label').find('i');
        if ($ic.length) {
            $ic.attr('class', 'bi ' + (this.checked ? 'bi-check-circle-fill' : 'bi-circle'));
        }
    });

    function activatePaneForElement($form, $el) {
        const $pane = $el.closest('.tab-pane');
        if ($pane.length && ! $pane.hasClass('active')) {
            const paneId = $pane.attr('id');
            const $tabBtn = $form.closest('.modal-content').find(`[data-bs-target="#${paneId}"]`);
            if ($tabBtn.length && typeof bootstrap !== 'undefined') {
                bootstrap.Tab.getOrCreateInstance($tabBtn[0]).show();
            }
        }
    }

    $(document).on('submit', '.user-form', function (e) {
        const $form    = $(this);
        const isCreate = $form.attr('data-is-create') === '1';

        let firstInvalid = null;
        $form.find('input[name="name"], input[name="username"], input[name="email"]').each(function () {
            if (! this.checkValidity()) {
                firstInvalid = $(this);
                return false;
            }
        });
        if (firstInvalid) {
            e.preventDefault();
            activatePaneForElement($form, firstInvalid);
            setTimeout(function () { firstInvalid[0].reportValidity(); }, 150);
            return;
        }

        if ($form.find('.user-role-checkbox:checked').length === 0) {
            e.preventDefault();
            activatePaneForElement($form, $form.find('.user-role-chip-box'));
            if (typeof Swal !== 'undefined') {
                Swal.fire({ icon: 'warning', title: 'Role Wajib Dipilih', text: 'Pilih minimal 1 role untuk pengguna ini.' });
            }
            return;
        }

        const $pwd     = $form.find('.user-password-input');
        const $confirm = $form.find('.user-password-confirm');
        const pwdVal   = $pwd.val() || '';
        const cfmVal   = $confirm.val() || '';

        if (isCreate && pwdVal.length < 6) {
            e.preventDefault();
            activatePaneForElement($form, $pwd);
            setTimeout(function () { $pwd.trigger('focus'); }, 150);
            if (typeof Swal !== 'undefined') {
                Swal.fire({ icon: 'warning', title: 'Password Belum Memenuhi Syarat', text: 'Password wajib diisi minimal 6 karakter.' });
            }
            return;
        }
        if (! isCreate && pwdVal !== '' && pwdVal.length < 6) {
            e.preventDefault();
            activatePaneForElement($form, $pwd);
            setTimeout(function () { $pwd.trigger('focus'); }, 150);
            if (typeof Swal !== 'undefined') {
                Swal.fire({ icon: 'warning', title: 'Password Terlalu Pendek', text: 'Password baru minimal 6 karakter.' });
            }
            return;
        }
        if ((pwdVal !== '' || cfmVal !== '') && pwdVal !== cfmVal) {
            e.preventDefault();
            activatePaneForElement($form, $confirm);
            setTimeout(function () { $confirm.trigger('focus'); }, 150);
            if (typeof Swal !== 'undefined') {
                Swal.fire({ icon: 'warning', title: 'Konfirmasi Tidak Cocok', text: 'Password dan konfirmasi password harus sama.' });
            }
        }
    });
});
</script>
<?= view('partials/_password_strength') ?>
<?= $this->endSection() ?>
