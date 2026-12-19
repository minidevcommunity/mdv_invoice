<?php

if (! function_exists('get_audit_user')) {
    /**
     * Ambil informasi user (nama, username, role) berdasarkan user_id dengan in-memory cache
     */
    function get_audit_user(?int $userId): ?array
    {
        static $userCache = null;

        if ($userId === null || $userId <= 0) {
            return null;
        }

        if ($userCache === null) {
            $userCache = [];
            try {
                $db = \Config\Database::connect();
                $rows = $db->table('users')->select('id, name, username, email, role')->get()->getResultArray();
                foreach ($rows as $r) {
                    $userCache[(int)$r['id']] = [
                        'id'       => (int) $r['id'],
                        'name'     => ! empty($r['name']) ? $r['name'] : $r['username'],
                        'username' => $r['username'],
                        'email'    => $r['email'],
                        'role'     => $r['role'] ?? 'user',
                    ];
                }
            } catch (\Throwable $e) {
                // Abaikan jika database belum siap
            }
        }

        return $userCache[$userId] ?? null;
    }
}

if (! function_exists('get_audit_user_name')) {
    /**
     * Ambil nama user untuk display audit string
     */
    function get_audit_user_name(?int $userId, string $default = '-'): string
    {
        $u = get_audit_user($userId);
        return ! empty($u['name']) ? $u['name'] : $default;
    }
}

if (! function_exists('format_audit_datetime')) {
    /**
     * Format tanggal dan jam audit ke format Indonesia (e.g. 09 Nov 2026, 20:45 WIB)
     */
    function format_audit_datetime(?string $datetime): string
    {
        if (empty($datetime) || $datetime === '0000-00-00 00:00:00') {
            return '-';
        }
        $ts = strtotime($datetime);
        if (! $ts) {
            return '-';
        }
        return date('d M Y, H:i', $ts) . ' WIB';
    }
}

if (! function_exists('render_audit_trail_box')) {
    /**
     * Render komponen kartu/box audit trail modern untuk halaman detail
     */
    function render_audit_trail_box(?int $createdBy, ?string $createdAt, ?int $updatedBy, ?string $updatedAt, string $title = 'Informasi Audit Sistem'): string
    {
        $creator = get_audit_user($createdBy);
        $updater = get_audit_user($updatedBy);

        $creatorName = $creator ? esc($creator['name']) : 'Admin / Sistem';
        $creatorRole = $creator ? strtoupper(esc($creator['role'])) : 'SISTEM';
        $createdTime = format_audit_datetime($createdAt);

        $updaterName = $updater ? esc($updater['name']) : ($creator ? esc($creator['name']) : 'Admin / Sistem');
        $updaterRole = $updater ? strtoupper(esc($updater['role'])) : ($creator ? strtoupper(esc($creator['role'])) : 'SISTEM');
        $updatedTime = ! empty($updatedAt) ? format_audit_datetime($updatedAt) : $createdTime;

        $html = '
        <div class="card border-0 shadow-sm rounded-3 mt-4" style="background: #f8fafc; border: 1px solid #e2e8f0 !important;">
            <div class="card-header bg-transparent py-3 border-bottom d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-clock-history text-primary fs-5"></i>
                    <h6 class="fw-bold mb-0 text-dark">' . esc($title) . '</h6>
                </div>
                <span class="badge bg-light text-muted border font-monospace" style="font-size: 0.72rem;">
                    <i class="bi bi-shield-check text-success me-1"></i>Audit Trail Aktif
                </span>
            </div>
            <div class="card-body p-3 p-md-4">
                <div class="row g-3">
                    <!-- Created Info -->
                    <div class="col-12 col-md-6">
                        <div class="p-3 bg-white rounded-3 border h-100 shadow-none d-flex align-items-start gap-3">
                            <div class="rounded-circle bg-primary-subtle text-primary p-2 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 42px; height: 42px;">
                                <i class="bi bi-person-plus-fill fs-5"></i>
                            </div>
                            <div class="flex-grow-1">
                                <span class="text-uppercase small fw-bold text-muted d-block" style="font-size: 0.72rem; letter-spacing: 0.05em;">Dibuat Oleh (Created By)</span>
                                <div class="d-flex align-items-center gap-2 my-1 flex-wrap">
                                    <strong class="text-dark">' . $creatorName . '</strong>
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill font-monospace" style="font-size: 0.68rem;">' . $creatorRole . '</span>
                                </div>
                                <div class="small text-muted font-monospace" style="font-size: 0.78rem;">
                                    <i class="bi bi-calendar-event me-1 text-primary"></i>' . $createdTime . '
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Updated Info -->
                    <div class="col-12 col-md-6">
                        <div class="p-3 bg-white rounded-3 border h-100 shadow-none d-flex align-items-start gap-3">
                            <div class="rounded-circle bg-warning-subtle text-warning-emphasis p-2 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 42px; height: 42px;">
                                <i class="bi bi-pencil-square fs-5"></i>
                            </div>
                            <div class="flex-grow-1">
                                <span class="text-uppercase small fw-bold text-muted d-block" style="font-size: 0.72rem; letter-spacing: 0.05em;">Terakhir Diedit (Updated By)</span>
                                <div class="d-flex align-items-center gap-2 my-1 flex-wrap">
                                    <strong class="text-dark">' . $updaterName . '</strong>
                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill font-monospace" style="font-size: 0.68rem;">' . $updaterRole . '</span>
                                </div>
                                <div class="small text-muted font-monospace" style="font-size: 0.78rem;">
                                    <i class="bi bi-clock me-1 text-warning"></i>' . $updatedTime . '
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>';

        return $html;
    }
}

if (! function_exists('render_audit_modal_footer')) {
    /**
     * Render strip audit ringkas untuk modal edit / detail master data
     */
    function render_audit_modal_footer(?int $createdBy, ?string $createdAt, ?int $updatedBy, ?string $updatedAt): string
    {
        $creator = get_audit_user($createdBy);
        $updater = get_audit_user($updatedBy);

        $creatorName = $creator ? esc($creator['name']) : 'Admin / Sistem';
        $createdTime = format_audit_datetime($createdAt);

        $updaterName = $updater ? esc($updater['name']) : ($creator ? esc($creator['name']) : 'Admin / Sistem');
        $updatedTime = ! empty($updatedAt) ? format_audit_datetime($updatedAt) : $createdTime;

        return '
        <div class="p-2 px-3 rounded-3 bg-light border text-muted small mt-3" style="font-size: 0.76rem;">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span><i class="bi bi-person-plus text-primary me-1"></i><strong>Dibuat:</strong> ' . $creatorName . '</span>
                <span class="font-monospace text-secondary">' . $createdTime . '</span>
            </div>
            <div class="d-flex justify-content-between align-items-center">
                <span><i class="bi bi-pencil text-warning me-1"></i><strong>Terakhir Diubah:</strong> ' . $updaterName . '</span>
                <span class="font-monospace text-secondary">' . $updatedTime . '</span>
            </div>
        </div>';
    }
}

