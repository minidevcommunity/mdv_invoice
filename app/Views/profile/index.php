<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?>Ubah Profile<?= $this->endSection() ?>
<?= $this->section('page_heading') ?>Ubah Profile<?= $this->endSection() ?>

<?= $this->section('breadcrumb') ?>
    <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>" class="text-decoration-none">Dashboard</a></li>
    <li class="breadcrumb-item active">Ubah Profile</li>
<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<style>
    .profile-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
    }
    .profile-avatar-lg {
        width: 56px;
        height: 56px;
        border-radius: 14px;
        background: linear-gradient(135deg, #3674b5, #1e40af);
        color: #ffffff;
        font-size: 1.35rem;
        font-weight: 700;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$initial   = strtoupper(substr((string) ($user['name'] ?: $user['username']), 0, 1));
$tabActive = in_array($activeTab ?? 'profile', ['profile', 'password'], true) ? $activeTab : 'profile';
?>

<div class="profile-card shadow-sm overflow-hidden mb-4">
    <!-- Top Tabs: Update Profile & Update Password -->
    <div class="app-tabs-bar d-flex flex-wrap align-items-center justify-content-between gap-2">
        <ul class="nav nav-pills app-tabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button
                    class="nav-link <?= $tabActive === 'profile' ? 'active' : '' ?>"
                    id="tabBtnProfileInfo"
                    data-bs-toggle="tab"
                    data-bs-target="#tabPaneProfileInfo"
                    type="button"
                    role="tab"
                >
                    <i class="bi bi-person-badge"></i>
                    <span>Update Profile</span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button
                    class="nav-link <?= $tabActive === 'password' ? 'active' : '' ?>"
                    id="tabBtnProfilePassword"
                    data-bs-toggle="tab"
                    data-bs-target="#tabPaneProfilePassword"
                    type="button"
                    role="tab"
                >
                    <i class="bi bi-shield-lock"></i>
                    <span>Update Password</span>
                </button>
            </li>
        </ul>
    </div>

    <div class="tab-content">
        <!-- TAB 1: UPDATE PROFILE -->
        <div class="tab-pane fade <?= $tabActive === 'profile' ? 'show active' : '' ?>" id="tabPaneProfileInfo" role="tabpanel">
            <form action="<?= base_url('profile/update') ?>" method="post" class="p-4">
                <?= csrf_field() ?>

                <div class="row">
                    <div class="col-12 col-lg-7">
                        <div class="d-flex align-items-center gap-3 p-3 bg-light rounded-3 mb-4">
                            <div class="profile-avatar-lg"><?= esc($initial) ?></div>
                            <div>
                                <div class="fw-bold text-dark"><?= esc($user['name'] ?: $user['username']) ?></div>
                                <div class="text-muted small mb-1">@<?= esc($user['username']) ?></div>
                                <div class="d-flex flex-wrap gap-1">
                                    <?php foreach ($userRoles as $rSlug):
                                        $rLbl = trim((string) preg_replace('/\s*\(.*?\)/', '', (string) ($roleNames[$rSlug] ?? ucfirst($rSlug))));
                                    ?>
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle text-uppercase" style="font-size: 0.65rem;">
                                            <?= esc($rLbl ?: $rSlug) ?>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                                <input type="text" name="name" value="<?= esc(old('name', $user['name'])) ?>" class="form-control" required>
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label small fw-semibold">Email <span class="text-danger">*</span></label>
                                <input type="email" name="email" value="<?= esc(old('email', $user['email'])) ?>" class="form-control" required>
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label small fw-semibold">No. Telepon</label>
                                <input type="text" name="phone" value="<?= esc(old('phone', $user['phone'] ?? '')) ?>" class="form-control" placeholder="08xxxxxxxxxx">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="d-flex justify-content-end mt-4 pt-3 border-top">
                    <button type="submit" class="btn btn-primary btn-sm px-4">
                        <i class="bi bi-check2-circle me-1"></i>Simpan Profil
                    </button>
                </div>
            </form>
        </div>

        <!-- TAB 2: UPDATE PASSWORD -->
        <div class="tab-pane fade <?= $tabActive === 'password' ? 'show active' : '' ?>" id="tabPaneProfilePassword" role="tabpanel">
            <form action="<?= base_url('profile/update-password') ?>" method="post" class="p-4" id="formProfilePassword">
                <?= csrf_field() ?>

                <div class="row">
                    <div class="col-12 col-lg-7">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Password Saat Ini <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="password" name="current_password" id="pwdCurrent" class="form-control" required>
                                <button type="button" class="btn btn-outline-secondary btn-toggle-pwd" data-pwd-target="#pwdCurrent">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Password Baru <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input
                                    type="password"
                                    name="new_password"
                                    id="pwdNew"
                                    class="form-control"
                                    minlength="6"
                                    placeholder="Min. 6 karakter"
                                    data-pwd-strength="profilePwdStrength"
                                    data-pwd-optional="0"
                                    required
                                >
                                <button type="button" class="btn btn-outline-secondary btn-toggle-pwd" data-pwd-target="#pwdNew">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                            <div class="pwd-strength-box is-expanded" id="profilePwdStrength">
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

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Konfirmasi Password Baru <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input
                                    type="password"
                                    name="confirm_password"
                                    id="pwdConfirm"
                                    class="form-control"
                                    minlength="6"
                                    data-pwd-confirm="#pwdNew"
                                    data-pwd-confirm-msg="profilePwdMatch"
                                    required
                                >
                                <button type="button" class="btn btn-outline-secondary btn-toggle-pwd" data-pwd-target="#pwdConfirm">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                            <div class="pwd-match-msg" id="profilePwdMatch"></div>
                        </div>
                    </div>
                </div>
                <div class="d-flex justify-content-end mt-4 pt-3 border-top">
                    <button type="submit" class="btn btn-dark btn-sm px-4">
                        <i class="bi bi-key me-1"></i>Ubah Password
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<?= view('partials/_password_strength') ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const pwdForm = document.getElementById('formProfilePassword');
    if (pwdForm) {
        pwdForm.addEventListener('submit', function (e) {
            const pNew = document.getElementById('pwdNew');
            const pCfm = document.getElementById('pwdConfirm');
            if (pNew && pCfm && pNew.value !== pCfm.value) {
                e.preventDefault();
                if (typeof Swal !== 'undefined') {
                    Swal.fire({ icon: 'warning', title: 'Konfirmasi Tidak Cocok', text: 'Password baru dan konfirmasi password harus sama.' });
                }
                pCfm.focus();
            }
        });
    }
});
</script>
<?= $this->endSection() ?>
