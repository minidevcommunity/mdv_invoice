<?php
    helper(['store', 'access']);
    $storeCfg     = get_store_settings();
    $storeName    = (string) ($storeCfg['store_name'] ?? 'MDV Invoice');
    $storeTagline = (string) ($storeCfg['store_tagline'] ?: 'Sistem Manajemen Invoice');
    $storeLogoUrl = (string) ($storeCfg['store_logo_url'] ?? '');
    $subAlert     = get_subscription_status($storeCfg);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <title><?= $this->renderSection('title') ?? 'Dashboard' ?> - <?= esc($storeName) ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?= render_store_favicon_links($storeCfg) ?>

    <script>
        // Mencegah flickering sidebar collapse saat halaman di-refresh pada layar desktop
        (function() {
            try {
                if (window.innerWidth >= 992 && localStorage.getItem('mdv_invoice_sidebar_collapse') === 'true') {
                    document.documentElement.classList.add('sidebar-collapse-init');
                }
            } catch (e) {}
        })();
    </script>
    
    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Bootstrap Icons & FontAwesome -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- OverlayScrollbars -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.3.0/styles/overlayscrollbars.min.css">
    
    <!-- AdminLTE v4 (Latest) CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@4.0.0-beta3/dist/css/adminlte.min.css">

    <!-- Select2 CSS & Select2 Bootstrap 5 Theme -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" />

    <!-- SweetAlert2 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11.10.5/dist/sweetalert2.min.css">

    <!-- Flatpickr CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">

    <style>
        /* Mencegah horizontal scroll global tanpa merusak context position: sticky pada sidebar */
        html, body {
            max-width: 100%;
            height: 100%;
        }

        /* Pastikan layout utama selalu mengisi tinggi layar dan footer berada di bawah */
        .app-wrapper {
            min-height: 100vh;
        }

        .app-main {
            min-height: calc(100vh - 3.75rem - 3.5rem);
            background-color: var(--bs-body-tertiary-bg, #f8f9fa);
        }

        .app-footer {
            background-color: var(--bs-body-bg) !important;
        }

        @media print {
            html, body {
                height: auto !important;
                min-height: 0 !important;
                overflow: visible !important;
                background: #ffffff !important;
            }
            .app-wrapper {
                display: block !important;
                min-height: auto !important;
                height: auto !important;
                overflow: visible !important;
            }
            .app-header, .app-sidebar, .app-footer, .breadcrumb {
                display: none !important;
            }
            .app-main, .app-content, .container-fluid {
                display: block !important;
                width: 100% !important;
                max-width: 100% !important;
                min-height: 0 !important;
                height: auto !important;
                overflow: visible !important;
                margin: 0 !important;
                padding: 0 !important;
                background: #ffffff !important;
            }
            .overflow-hidden, .table-responsive {
                overflow: visible !important;
            }
        }

        /* Pastikan sidebar AdminLTE v4 selalu menempel (sticky) di desktop dan tampil mulus sebagai drawer di mobile */
        .app-sidebar,
        [data-bs-theme="dark"].app-sidebar,
        .app-sidebar.bg-body-secondary {
            background-color: #212529 !important;
            transition: margin-left 0.3s ease-in-out, width 0.3s ease-in-out;
        }

        @media (min-width: 992px) {
            .app-sidebar,
            [data-bs-theme="dark"].app-sidebar,
            .app-sidebar.bg-body-secondary {
                position: sticky !important;
                top: 0 !important;
                height: 100vh !important;
                max-height: 100vh !important;
                z-index: 1038 !important;
            }
            html.sidebar-collapse-init body:not(.sidebar-open) .app-sidebar,
            body.sidebar-collapse .app-sidebar {
                margin-left: calc(var(--lte-sidebar-width, 250px) * -1) !important;
            }
            body.sidebar-collapse .app-wrapper {
                background: transparent !important;
            }
        }

        @media (max-width: 991.98px) {
            .app-sidebar,
            [data-bs-theme="dark"].app-sidebar,
            .app-sidebar.bg-body-secondary {
                position: fixed !important;
                top: 0 !important;
                bottom: 0 !important;
                left: 0 !important;
                height: 100vh !important;
                max-height: 100vh !important;
                z-index: 1045 !important;
                margin-left: calc(var(--lte-sidebar-width, 250px) * -1) !important;
            }
            body.sidebar-open .app-sidebar {
                margin-left: 0 !important;
            }
        }

        .app-sidebar .sidebar-brand {
            background-color: #1a1e21 !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1) !important;
        }

        .app-sidebar .sidebar-wrapper {
            height: calc(100vh - 3.75rem) !important;
            overflow-y: auto !important;
            overflow-x: hidden !important;
            background-color: #212529 !important;
        }

        /* Scrollbar halus untuk sidebar agar nyaman di-scroll */
        .sidebar-wrapper::-webkit-scrollbar {
            width: 5px;
        }
        .sidebar-wrapper::-webkit-scrollbar-thumb {
            background-color: rgba(255, 255, 255, 0.2);
            border-radius: 3px;
        }
        .sidebar-wrapper::-webkit-scrollbar-thumb:hover {
            background-color: rgba(255, 255, 255, 0.4);
        }

        /* Judul brand sidebar berjalan (marquee) otomatis jika teks terlalu panjang */
        .brand-marquee-wrap {
            max-width: 165px;
            overflow: hidden;
            white-space: nowrap;
        }
        .brand-marquee-wrap .brand-marquee-inner {
            display: inline-block;
            will-change: transform;
        }
        .brand-marquee-wrap.is-overflowing .brand-marquee-inner {
            animation: barber-brand-scroll 10s linear infinite;
            padding-right: 2rem;
        }
        .brand-marquee-wrap.is-overflowing:hover .brand-marquee-inner {
            animation-play-state: paused;
        }
        @keyframes barber-brand-scroll {
            0%, 15%   { transform: translateX(0); }
            50%, 65%  { transform: translateX(calc(-100% + 165px)); }
            100%      { transform: translateX(0); }
        }

        /* Pastikan inline widget Select2 selalu responsive 100% mengikuti kolom pembungkusnya */
        select.select2 + .select2-container,
        .select2-container {
            width: 100% !important;
        }
        .input-group > select.select2 + .select2-container {
            flex: 1 1 auto !important;
            width: 1% !important;
        }
        .select2-container .select2-selection--single,
        .select2-container .select2-selection--multiple {
            min-height: 38px;
            height: 38px;
            display: flex;
            align-items: center;
            width: 100% !important;
        }
        .select2-container .select2-selection--single .select2-selection__rendered {
            line-height: 36px;
            padding-left: 0.75rem;
            padding-right: 0.75rem;
        }
        .select2-container .select2-selection--single .select2-selection__arrow {
            height: 36px;
            right: 0.5rem;
        }
        /* Memastikan dropdown Select2 selalu menempel pas di bawah input dan tidak melayang */
        .select2-dropdown {
            z-index: 1065 !important;
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15) !important;
            border: 1px solid #dee2e6 !important;
            border-radius: 0.375rem !important;
        }
        .modal .select2-container--open {
            z-index: 1065 !important;
        }
        .select2-dropdown {
            max-width: 100vw;
            box-sizing: border-box;
        }
        .select2-results__option {
            word-break: break-word;
            white-space: normal;
        }
        .select2-results__options {
            max-height: 280px !important;
            overflow-y: auto !important;
            -webkit-overflow-scrolling: touch;
        }

        /* Tampilan Select2 Multiple bergaya badge AdminLTE */
        .select2-container--bootstrap-5 .select2-selection--multiple .select2-selection__rendered .select2-selection__choice {
            background-color: var(--bs-primary, #0d6efd) !important;
            border: 1px solid var(--bs-primary, #0d6efd) !important;
            color: #ffffff !important;
            font-size: 0.85rem !important;
            font-weight: 500;
            padding: 0.25rem 0.6rem !important;
            border-radius: 0.25rem !important;
            margin-right: 0.35rem !important;
            margin-top: 0.2rem !important;
            margin-bottom: 0.2rem !important;
            box-shadow: 0 1px 2px rgba(0,0,0,0.08);
        }
        .select2-container--bootstrap-5 .select2-selection--multiple .select2-selection__rendered .select2-selection__choice .select2-selection__choice__remove {
            filter: invert(1) brightness(200%) !important;
            opacity: 0.85 !important;
            margin-right: 0.35rem !important;
        }
        .select2-container--bootstrap-5 .select2-selection--multiple .select2-selection__rendered .select2-selection__choice .select2-selection__choice__remove:hover {
            opacity: 1 !important;
        }

        /* Realtime Notification Bell & Dropdown Styles */
        @keyframes bell-ring {
            0% { transform: rotate(0); }
            10% { transform: rotate(16deg); }
            20% { transform: rotate(-16deg); }
            30% { transform: rotate(12deg); }
            40% { transform: rotate(-12deg); }
            50% { transform: rotate(8deg); }
            60% { transform: rotate(-8deg); }
            70% { transform: rotate(4deg); }
            80% { transform: rotate(-4deg); }
            100% { transform: rotate(0); }
        }
        .bell-ringing {
            display: inline-block;
            animation: bell-ring 1s cubic-bezier(0.36, 0.07, 0.19, 0.97) both;
            color: #0d6efd !important;
        }
        @keyframes badge-pop {
            0% { transform: translate(-50%, -50%) scale(0.6); }
            50% { transform: translate(-50%, -50%) scale(1.3); }
            100% { transform: translate(-50%, -50%) scale(1); }
        }
        .badge-pop {
            animation: badge-pop 0.35s ease-out;
        }
        .notif-item {
            transition: all 0.18s ease-in-out;
            border-left: 3px solid transparent;
        }
        .notif-item:hover {
            background-color: #f8fafc;
        }
        .notif-item.notif-unread {
            background-color: #f0f7ff;
            border-left-color: #0d6efd;
        }
        /* Style Avatar Premium */
        .avatar-circle {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            color: #ffffff;
            font-size: 0.95rem;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15);
            flex-shrink: 0;
        }
        .avatar-circle-lg {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            font-size: 1.15rem;
        }
        .avatar-gradient-primary {
            background: linear-gradient(135deg, #3674b5 0%, #1e40af 100%);
        }
        .avatar-gradient-dark {
            background: linear-gradient(135deg, #334155 0%, #0f172a 100%);
        }

        /* Brand & Sidebar Upper Section */
        .app-sidebar .sidebar-brand {
            background-color: #161a1d !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08) !important;
            height: 3.75rem !important;
            min-height: 3.75rem !important;
            display: flex !important;
            align-items: center !important;
            justify-content: flex-start !important;
            padding: 0 1rem !important;
        }
        .sidebar-brand .brand-link {
            display: flex !important;
            flex-direction: row !important;
            align-items: center !important;
            justify-content: flex-start !important;
            gap: 0.75rem !important;
            width: 100% !important;
            padding: 0 !important;
            margin: 0 !important;
            line-height: normal !important;
            text-align: left !important;
        }
        .sidebar-brand .brand-text {
            font-size: 0.98rem !important;
            font-weight: 700 !important;
            letter-spacing: 0.03em !important;
            color: #ffffff !important;
            line-height: 1.15 !important;
            margin: 0 !important;
            padding: 0 !important;
        }
        .sidebar-brand .brand-subtitle {
            font-size: 0.68rem !important;
            letter-spacing: 0.08em !important;
            text-transform: uppercase !important;
            color: rgba(255, 255, 255, 0.55) !important;
            line-height: 1.1 !important;
            margin-top: 2px !important;
        }
        .sidebar-brand .avatar-circle {
            flex-shrink: 0 !important;
            margin: 0 !important;
        }
        .sidebar-user-card {
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 12px;
            padding: 0.85rem;
            margin: 0.85rem 0.85rem 0.5rem;
            transition: all 0.2s ease;
        }
        .sidebar-user-card:hover {
            background: rgba(255, 255, 255, 0.07);
        }

        /* Active Outlet Badge in Header */
        .header-outlet-pill {
            background: #f1f5f9;
            border: 1px solid #e2e8f0;
            color: #1e293b;
            font-size: 0.82rem;
            font-weight: 600;
            padding: 0.35rem 0.75rem;
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            text-decoration: none;
            transition: all 0.15s ease;
        }
        .header-outlet-pill:hover {
            background: #e2e8f0;
            color: #0f172a;
        }

        /* Standard App Tabs (Pages & Modals) */
        .app-tabs-bar {
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            padding: 0.75rem 1.25rem;
        }
        .app-tabs {
            display: inline-flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.3rem;
            background: #e9eef5;
            padding: 0.28rem;
            border-radius: 12px;
            border: 1px solid #dde5ef;
            margin: 0;
        }
        .app-tabs.app-tabs-fill {
            display: flex;
            width: 100%;
        }
        .app-tabs.app-tabs-fill .nav-item {
            flex: 1 1 0;
        }
        .app-tabs.app-tabs-fill .nav-link {
            width: 100%;
            justify-content: center;
        }
        .app-tabs .nav-link {
            border: 0 !important;
            border-radius: 9px !important;
            padding: 0.5rem 1rem;
            font-size: 0.86rem;
            font-weight: 600;
            color: #64748b;
            background: transparent;
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            line-height: 1.25;
            transition: background-color 0.18s ease, color 0.18s ease, box-shadow 0.18s ease;
            cursor: pointer;
        }
        .app-tabs .nav-link:hover:not(.active) {
            color: #1e293b;
            background: rgba(255, 255, 255, 0.65);
        }
        .app-tabs .nav-link.active {
            background: #ffffff !important;
            color: #1d4ed8 !important;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.08), 0 1px 2px rgba(15, 23, 42, 0.04);
        }
        .app-tabs .nav-link i {
            font-size: 0.94rem;
            opacity: 0.85;
            transition: color 0.18s ease, opacity 0.18s ease;
        }
        .app-tabs .nav-link.active i {
            color: #2563eb;
            opacity: 1;
        }
        /* Filter Accordion Global Style (Seragam dengan Transaksi) */
        .app-filter-accordion {
            border-radius: 14px;
            overflow: hidden;
            border: 1px solid #e2e8f0;
        }
        .app-filter-accordion .accordion-button {
            gap: 0.5rem;
        }
        .app-filter-accordion .accordion-button::after {
            margin-left: 0.35rem;
        }
        .app-filter-accordion .accordion-button:not(.collapsed) {
            background-color: transparent;
            color: #0f172a;
            box-shadow: none;
        }
        .app-filter-accordion .accordion-button:focus {
            box-shadow: none;
        }
        .flatpickr-calendar {
            z-index: 1080 !important;
        }
        @media (max-width: 575.98px) {
            .app-tabs-bar {
                padding: 0.6rem 0.85rem !important;
            }
            .app-tabs {
                display: flex;
                width: 100%;
                flex-wrap: nowrap;
                overflow-x: auto;
                overflow-y: hidden;
                -webkit-overflow-scrolling: touch;
                scrollbar-width: none;
                gap: 0.25rem;
                padding: 0.25rem;
            }
            .app-tabs::-webkit-scrollbar {
                display: none;
            }
            .app-tabs .nav-item {
                flex: 1 0 auto;
            }
            .app-tabs .nav-link {
                width: 100%;
                justify-content: center;
                white-space: nowrap;
                padding: 0.46rem 0.75rem;
                font-size: 0.8rem;
                gap: 0.35rem;
            }
            .app-tabs.app-tabs-fill .nav-item {
                flex: 1 1 0;
                min-width: 0;
            }
            .app-tabs.app-tabs-fill .nav-link {
                padding: 0.45rem 0.45rem;
                font-size: 0.78rem;
            }
        }

        /* Select2 Bootstrap 5 Modal & Multiple Dropdown Fix */
        .select2-container {
            width: 100% !important;
            max-width: 100%;
        }
        .select2-dropdown {
            z-index: 1065 !important;
        }
        .select2-container--bootstrap-5 .select2-selection--multiple {
            height: auto !important;
            min-height: 38px !important;
            overflow: visible !important;
            background-image: none !important;
            padding: 0.25rem 0.5rem !important;
        }
        .select2-container--bootstrap-5 .select2-selection--multiple .select2-selection__rendered {
            display: flex !important;
            flex-wrap: wrap !important;
            gap: 4px !important;
            position: static !important;
            margin: 0 !important;
            padding: 0 !important;
        }
        .select2-container--bootstrap-5 .select2-selection--multiple .select2-selection__rendered .select2-selection__choice {
            font-size: 0.78rem;
            padding: 0.15rem 0.5rem;
            margin: 0 !important;
            border-radius: 6px;
            background-color: #eff6ff;
            border-color: #bfdbfe;
            color: #1d4ed8;
        }
        .select2-container--bootstrap-5 .select2-selection--multiple .select2-search--inline {
            display: inline-flex !important;
            margin: 0 !important;
        }
        .select2-container--bootstrap-5 .select2-selection--multiple .select2-search .select2-search__field {
            height: 1.5rem !important;
            min-height: 1.5rem !important;
            line-height: 1.5rem !important;
            margin: 0 !important;
            max-width: 100% !important;
        }
    </style>

    <?= $this->renderSection('styles') ?>
</head>
<body class="layout-fixed sidebar-expand-lg bg-body-tertiary">
    <div class="app-wrapper">
        <!-- Header / Navbar Murni AdminLTE & Bootstrap -->
        <nav class="app-header navbar navbar-expand bg-body shadow-sm">
            <div class="container-fluid">
                <ul class="navbar-nav align-items-center">
                    <li class="nav-item">
                        <a class="nav-link" data-lte-toggle="sidebar" href="#" role="button" id="sidebarToggleButton">
                            <i class="bi bi-list fs-5"></i>
                        </a>
                    </li>
                </ul>

                <ul class="navbar-nav ms-auto align-items-center gap-2">
                    <?php
                        $currentPath = '/' . ltrim((string) uri_string(), '/');
                        if ($currentPath === '/') {
                            $currentPath = '/dashboard';
                        }
                        $currentQuery    = $_SERVER['QUERY_STRING'] ?? '';
                        $currentRedirect = $currentPath . ($currentQuery !== '' ? ('?' . $currentQuery) : '');
                    ?>

                    <!-- Switcher Mode / Sudut Pandang Role (Jika Multi-Role, pilih salah satu) -->
                    <?php
                        $allAssignedRoles = user_all_roles();
                        $canSwitchRoles   = count($allAssignedRoles) > 1;
                        $activeRoleMode   = active_role_mode();
                        $navUserRoles     = current_user_roles();
                        $roleNameMap      = [];
                        if ($canSwitchRoles || ! empty($allAssignedRoles)) {
                            $rmOpts = (new \App\Models\RoleModel())->getRoleOptions(false);
                            foreach ($rmOpts as $rKey => $rVal) {
                                $clean = trim((string) preg_replace('/\s*\(.*?\)/', '', (string) $rVal));
                                $roleNameMap[$rKey] = $clean ?: ucfirst((string) $rKey);
                            }
                        }
                        $activeRoleLabel = $roleNameMap[$activeRoleMode] ?? ucfirst($activeRoleMode);
                    ?>
                    <?php if ($canSwitchRoles): ?>
                        <li class="nav-item dropdown">
                            <a class="header-outlet-pill dropdown-toggle" href="#" data-bs-toggle="dropdown" aria-expanded="false" title="Ganti Role">
                                <i class="bi bi-person-badge text-primary"></i>
                                <span class="d-none d-sm-inline"><?= esc($activeRoleLabel) ?></span>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end shadow border-0 py-2" style="min-width: 210px;">
                                <li class="px-3 py-1 d-flex align-items-center justify-content-between text-muted small fw-bold text-uppercase" style="font-size: 0.7rem; letter-spacing: 0.05em;">
                                    <span>Pilih Role</span>
                                    <span class="badge bg-light text-secondary border"><?= count($allAssignedRoles) ?></span>
                                </li>
                                <?php foreach ($allAssignedRoles as $arSlug):
                                    $isThisRoleMode = ($activeRoleMode === $arSlug);
                                    $arTitle        = $roleNameMap[$arSlug] ?? ucfirst($arSlug);
                                ?>
                                    <li>
                                        <form action="<?= base_url('switch-role') ?>" method="post">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="role_slug" value="<?= esc($arSlug) ?>">
                                            <input type="hidden" name="redirect_to" value="<?= esc($currentRedirect) ?>">
                                            <button type="submit" class="dropdown-item d-flex align-items-center justify-content-between py-2 <?= $isThisRoleMode ? 'active' : '' ?>">
                                                <span class="d-flex align-items-center gap-2">
                                                    <i class="bi bi-person-badge"></i>
                                                    <span class="fw-medium"><?= esc($arTitle) ?></span>
                                                </span>
                                                <?php if ($isThisRoleMode): ?>
                                                    <i class="bi bi-check2 text-white fs-5"></i>
                                                <?php endif; ?>
                                            </button>
                                        </form>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </li>
                    <?php endif; ?>

                    <!-- Tombol Notifikasi (Placeholder) -->
                    <li class="nav-item dropdown">
                        <a class="nav-link position-relative px-2 text-secondary" href="#" data-bs-toggle="dropdown" aria-expanded="false" title="Notifikasi">
                            <i class="bi bi-bell fs-5"></i>
                        </a>
                        <div class="dropdown-menu dropdown-menu-end shadow border-0 py-2" style="min-width: 260px;">
                            <div class="px-3 py-2 border-bottom d-flex align-items-center justify-content-between">
                                <span class="small fw-bold text-dark">Notifikasi</span>
                            </div>
                            <div class="px-3 py-4 text-center text-muted small">
                                <i class="bi bi-bell-slash d-block fs-4 mb-1 opacity-50"></i>
                                Belum ada notifikasi
                            </div>
                        </div>
                    </li>

                    <!-- User Account Dropdown -->
                    <li class="nav-item dropdown">
                        <a class="nav-link d-flex align-items-center gap-2 p-1" data-bs-toggle="dropdown" href="#" role="button">
                            <div class="avatar-circle avatar-gradient-primary">
                                <?= strtoupper(substr(session()->get('name') ?? session()->get('username') ?? 'U', 0, 1)) ?>
                            </div>
                            <div class="d-none d-md-block text-start lh-1">
                                <div class="fw-semibold text-dark small mb-1"><?= esc(session()->get('name') ?? session()->get('username')) ?></div>
                                <div class="d-flex flex-wrap gap-1">
                                    <?php foreach (array_slice($navUserRoles, 0, 2) as $nr): ?>
                                        <span class="badge bg-primary text-uppercase" style="font-size: 0.62rem; padding: 0.16rem 0.38rem;"><?= esc($nr) ?></span>
                                    <?php endforeach; ?>
                                    <?php if (count($navUserRoles) > 2): ?>
                                        <span class="badge bg-secondary" style="font-size: 0.62rem; padding: 0.16rem 0.35rem;">+<?= count($navUserRoles) - 2 ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <i class="bi bi-chevron-down text-muted small ms-1"></i>
                        </a>
                        <div class="dropdown-menu dropdown-menu-end shadow border-0 py-2" style="min-width: 230px;">
                            <div class="px-3 py-2 border-bottom d-flex align-items-center gap-3">
                                <div class="avatar-circle avatar-gradient-primary">
                                    <?= strtoupper(substr(session()->get('name') ?? session()->get('username') ?? 'U', 0, 1)) ?>
                                </div>
                                <div class="min-w-0">
                                    <p class="mb-0 fw-bold text-dark text-truncate"><?= esc(session()->get('name') ?? session()->get('username')) ?></p>
                                    <small class="text-muted d-block text-truncate"><?= esc(session()->get('email')) ?></small>
                                    <div class="d-flex flex-wrap gap-1 mt-1">
                                        <?php foreach ($navUserRoles as $nr): ?>
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle text-uppercase" style="font-size: 0.62rem;"><?= esc($nr) ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                            <div class="py-1">
                                <a href="<?= base_url('profile') ?>" class="dropdown-item d-flex align-items-center gap-2 py-2 small">
                                    <i class="bi bi-person-gear text-primary"></i>
                                    <span>Profile Pribadi</span>
                                </a>
                                <?php if (can_do('store_setting', 'view')): ?>
                                    <a href="<?= base_url('store-setting') ?>" class="dropdown-item d-flex align-items-center gap-2 py-2 small">
                                        <i class="bi bi-shop-window text-primary"></i>
                                        <span>Setting Toko</span>
                                    </a>
                                <?php endif; ?>
                            </div>
                            <?php if ($canSwitchRoles): ?>
                                <div class="px-3 py-2 border-top bg-light bg-opacity-50">
                                    <div class="text-muted fw-semibold mb-1" style="font-size: 0.7rem;">Ganti Role</div>
                                    <div class="d-flex flex-wrap gap-1">
                                        <?php foreach ($allAssignedRoles as $arSlug): ?>
                                            <form action="<?= base_url('switch-role') ?>" method="post" class="d-inline">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="role_slug" value="<?= esc($arSlug) ?>">
                                                <input type="hidden" name="redirect_to" value="<?= esc($currentRedirect) ?>">
                                                <button type="submit" class="btn btn-xs py-0 px-2 <?= $activeRoleMode === $arSlug ? 'btn-primary' : 'btn-outline-secondary' ?>" style="font-size: 0.72rem;">
                                                    <?= esc($roleNameMap[$arSlug] ?? ucfirst($arSlug)) ?>
                                                </button>
                                            </form>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            <form action="<?= base_url('logout') ?>" method="post" id="navbarLogoutForm" class="px-2 pt-2 border-top">
                                <?= csrf_field() ?>
                                <button type="button" onclick="confirmLogoutForm('navbarLogoutForm')" class="btn btn-sm btn-outline-danger w-100 d-flex align-items-center justify-content-center gap-2">
                                    <i class="bi bi-box-arrow-right"></i>
                                    <span>Keluar</span>
                                </button>
                            </form>
                        </div>
                    </li>
                </ul>
            </div>
        </nav>

        <!-- Sidebar Murni AdminLTE v4 -->
        <aside class="app-sidebar bg-body-secondary shadow" data-bs-theme="dark">
            <!-- Brand Logo & Nama Toko -->
            <div class="sidebar-brand">
                <a href="<?= base_url('dashboard') ?>" class="brand-link text-decoration-none">
                    <?php if ($storeLogoUrl !== ''): ?>
                        <img src="<?= esc($storeLogoUrl) ?>" alt="Logo Toko" class="rounded-3 flex-shrink-0" style="width: 38px; height: 38px; object-fit: cover;">
                    <?php else: ?>
                        <div class="avatar-circle avatar-gradient-primary flex-shrink-0">
                            <i class="bi bi-receipt fs-5"></i>
                        </div>
                    <?php endif; ?>
                    <div class="min-w-0">
                        <div class="brand-text brand-marquee-wrap" title="<?= esc($storeName) ?>"><span class="brand-marquee-inner"><?= esc($storeName) ?></span></div>
                        <div class="brand-subtitle brand-marquee-wrap" title="<?= esc($storeTagline) ?>"><span class="brand-marquee-inner"><?= esc($storeTagline) ?></span></div>
                    </div>
                </a>
            </div>

            <div class="sidebar-wrapper">
                <!-- User Profile Card Atas Sidebar (Klik ke Ubah Profile) -->
                <a href="<?= base_url('profile') ?>" class="sidebar-user-card d-block text-decoration-none" title="Ubah Profile">
                    <div class="d-flex align-items-center gap-2">
                        <div class="avatar-circle avatar-gradient-dark border border-secondary flex-shrink-0">
                            <?= strtoupper(substr(session()->get('name') ?? session()->get('username') ?? 'U', 0, 1)) ?>
                        </div>
                        <div class="info ps-1 text-truncate flex-grow-1" style="line-height: 1.25;">
                            <span class="d-block text-white fw-semibold small text-truncate"><?= esc(session()->get('name') ?? session()->get('username')) ?></span>
                            <div class="d-flex flex-wrap gap-1 mt-1">
                                <?php foreach (array_slice($navUserRoles, 0, 2) as $nr): ?>
                                    <span class="badge bg-primary text-uppercase" style="font-size: 0.62rem; padding: 0.18rem 0.4rem;"><?= esc($roleNameMap[$nr] ?? $nr) ?></span>
                                <?php endforeach; ?>
                                <?php if (count($navUserRoles) > 2): ?>
                                    <span class="badge bg-secondary" style="font-size: 0.62rem; padding: 0.18rem 0.35rem;">+<?= count($navUserRoles) - 2 ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <i class="bi bi-chevron-right text-white-50 flex-shrink-0" style="font-size: 0.78rem;"></i>
                    </div>
                </a>

                <!-- Menu Navigasi Murni AdminLTE Treeview (Dinamis Berdasarkan Role) -->
                <nav class="mt-2">
                    <ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview" role="menu" data-accordion="false">
                        <?php
                            $allowedMenus = get_allowed_sidebar_menus();
                        ?>

                        <?php if (! empty($allowedMenus)): ?>
                            <?php foreach ($allowedMenus as $menu): ?>
                                <?php if (($menu['key'] ?? '') === 'store_setting') continue; ?>
                                <?php if (! empty($menu['submenus'])): ?>
                                    <?php
                                        $isMenuOpen = is_pattern_active($menu['pattern'] ?? '');
                                    ?>
                                    <li class="nav-item <?= $isMenuOpen ? 'menu-open' : '' ?>">
                                        <a href="#" class="nav-link <?= $isMenuOpen ? 'active' : '' ?>">
                                            <i class="nav-icon <?= esc($menu['icon'] ?? 'bi bi-circle') ?>"></i>
                                            <p>
                                                <?= esc($menu['title']) ?>
                                                <i class="nav-arrow bi bi-chevron-right"></i>
                                            </p>
                                        </a>
                                        <ul class="nav nav-treeview">
                                            <?php foreach ($menu['submenus'] as $sub): ?>
                                                <?php $isSubActive = is_pattern_active($sub['pattern'] ?? ''); ?>
                                                <li class="nav-item">
                                                    <a href="<?= base_url($sub['url']) ?>" class="nav-link <?= $isSubActive ? 'active' : '' ?>">
                                                        <i class="nav-icon <?= esc($sub['icon'] ?? 'bi bi-circle') ?>"></i>
                                                        <p><?= esc($sub['title']) ?></p>
                                                    </a>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </li>
                                <?php else: ?>
                                    <?php $isActive = is_pattern_active($menu['pattern'] ?? ''); ?>
                                    <li class="nav-item">
                                        <a href="<?= base_url($menu['url']) ?>" class="nav-link <?= $isActive ? 'active' : '' ?>">
                                            <i class="nav-icon <?= esc($menu['icon'] ?? 'bi bi-circle') ?>"></i>
                                            <p><?= esc($menu['title']) ?></p>
                                        </a>
                                    </li>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        <?php endif; ?>

                        <li class="nav-header">Sistem</li>
                        <?php if (can_do('store_setting', 'view')): ?>
                            <li class="nav-item">
                                <a href="<?= base_url('store-setting') ?>" class="nav-link <?= is_pattern_active('store-setting*') ? 'active' : '' ?>">
                                    <i class="nav-icon bi bi-shop-window"></i>
                                    <p>Setting Toko</p>
                                </a>
                            </li>
                        <?php endif; ?>
                        <li class="nav-item">
                            <a href="<?= base_url('profile') ?>" class="nav-link <?= is_pattern_active('profile*') ? 'active' : '' ?>">
                                <i class="nav-icon bi bi-person-gear"></i>
                                <p>Ubah Profile</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <form action="<?= base_url('logout') ?>" method="post" id="sidebarLogoutForm" class="d-none">
                                <?= csrf_field() ?>
                            </form>
                            <a href="javascript:void(0)" onclick="confirmLogoutForm('sidebarLogoutForm')" class="nav-link text-danger">
                                <i class="nav-icon bi bi-power"></i>
                                <p>Logout</p>
                            </a>
                        </li>
                    </ul>
                </nav>
            </div>
        </aside>

        <!-- Main Content App -->
        <main class="app-main">
            <!-- App Content Header -->
            <div class="app-content-header py-3">
                <div class="container-fluid">
                    <div class="row align-items-center">
                        <div class="col-sm-6">
                            <h3 class="mb-0 fw-bold"><?= $this->renderSection('page_heading') ?? 'Dashboard' ?></h3>
                        </div>
                        <div class="col-sm-6">
                            <ol class="breadcrumb float-sm-end mb-0">
                                <?= $this->renderSection('breadcrumb') ?>
                            </ol>
                        </div>
                    </div>
                </div>
            </div>

            <!-- App Content Body -->
            <div class="app-content">
                <div class="container-fluid">
                    <!-- Flash Messages -->
                    <?php if (session()->getFlashdata('message')): ?>
                        <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
                            <i class="bi bi-check-circle-fill fs-5"></i>
                            <div><?= esc(session()->getFlashdata('message')) ?></div>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>

                    <?php if (session()->getFlashdata('error')): ?>
                        <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
                            <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                            <div><?= esc(session()->getFlashdata('error')) ?></div>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>

                    <?php if (session()->getFlashdata('errors')): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <ul class="mb-0 ps-3">
                                <?php foreach (session()->getFlashdata('errors') as $err): ?>
                                    <li><?= esc($err) ?></li>
                                <?php endforeach; ?>
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>

                    <?php if (in_array($subAlert['status'], ['expiring_soon', 'expired'], true) && (is_superadmin() || has_role('owner')) && trim(uri_string(), '/') !== 'store-setting'): ?>
                        <div class="alert <?= esc($subAlert['alert_class']) ?> d-flex flex-wrap align-items-center justify-content-between gap-2 py-2 px-3 mb-3 small">
                            <div>
                                <i class="bi bi-exclamation-triangle-fill me-1"></i>
                                <strong>Pengingat Subscribe:</strong> <?= esc($subAlert['message']) ?>
                                <?php if ((float) ($storeCfg['subscribe_price'] ?? 0) > 0): ?>
                                    <span class="ms-1">(Biaya perpanjangan: Rp <?= number_format((float) $storeCfg['subscribe_price'], 0, ',', '.') ?> / tahun)</span>
                                <?php endif; ?>
                            </div>
                            <a href="<?= base_url('store-setting') ?>" class="btn btn-sm btn-outline-dark py-0 px-2">Lihat Detail</a>
                        </div>
                    <?php endif; ?>

                    <!-- Content Injected Here -->
                    <?= $this->renderSection('content') ?>
                </div>
            </div>
        </main>

        <!-- Footer -->
        <footer class="app-footer text-muted border-top py-3 px-4">
            <div class="float-end d-none d-sm-inline">
                <strong><?= esc($storeName) ?></strong>
            </div>
            <strong>Copyright &copy; <?= date('Y') ?> <?= esc($storeName) ?>.</strong>
        </footer>
    </div>

    <!-- Scripts: jQuery, Popper, Bootstrap 5, OverlayScrollbars, AdminLTE v4, Select2, SweetAlert2 -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.3.0/browser/overlayscrollbars.browser.es6.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/admin-lte@4.0.0-beta3/dist/js/adminlte.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.10.5/dist/sweetalert2.all.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/id.js"></script>

    <script>
        // ==========================================
        // Helper Global Digit Grouping (Pemisah Ribuan)
        // ==========================================
        window.formatRibuan = function(angka) {
            if (angka === null || angka === undefined || angka === '') return '';
            let str = angka.toString().trim();
            // Jika format desimal database (contoh: "245000.00" atau angka bertitik desimal di akhir dengan 1-2 digit sen)
            if (/^\d+\.\d{1,2}$/.test(str)) {
                str = Math.round(parseFloat(str)).toString();
            }
            str = str.replace(/[^0-9]/g, '');
            return str.replace(/\B(?=(\d{3})+(?!\d))/g, ".");
        };

        window.formatRupiah = function(angka, prefix = 'Rp ') {
            let ribuan = window.formatRibuan(angka);
            return ribuan ? prefix + ribuan : '';
        };

        window.confirmLogoutForm = function(formId) {
            const form = document.getElementById(formId);
            if (! form) return;
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Keluar dari Aplikasi?',
                    text: 'Apakah Anda yakin ingin keluar dan mengakhiri sesi ini?',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#dc2626',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: 'Ya, Keluar',
                    cancelButtonText: 'Batal',
                    reverseButtons: true
                }).then(function(result) {
                    if (result.isConfirmed) {
                        form.submit();
                    }
                });
            } else if (confirm('Apakah Anda yakin ingin keluar?')) {
                form.submit();
            }
        };

        window.unformatRibuan = function(str) {
            if (!str) return 0;
            let s = str.toString().trim();
            if (/^\d+\.\d{1,2}$/.test(s)) {
                return Math.round(parseFloat(s)) || 0;
            }
            return parseInt(s.replace(/[^0-9]/g, ''), 10) || 0;
        };

        $(document).ready(function() {
            // Otomatisasi format pemisah ribuan saat mengetik pada input berkelas .input-rupiah atau .input-ribuan
            $(document).on('input', '.input-rupiah, .input-ribuan', function() {
                let val = $(this).val();
                $(this).val(window.formatRibuan(val));
            });

            // Inisialisasi otomatis semua elemen dropdown (<select>) dengan Select2 agar bisa diketik/dicari
            // Hanya inisialisasi select yang memiliki class .select2 atau select yang bukan native form-select sederhana
            function initSelect2(context) {
                const $target = context ? $(context).find('select.select2') : $('select.select2');
                $target.each(function() {
                    const $select = $(this);
                    if ($select.hasClass('no-select2')) return;
                    if ($select.hasClass('select2-hidden-accessible')) return;
                    if ($select.closest('.d-none').length) return;
                    // Jangan inisialisasi Select2 di dalam modal, accordion, atau tab yang belum dibuka
                    if (! context && $select.closest('.modal:not(.show), .accordion-collapse:not(.show)').length) return;
                    if ($select.closest('.tab-pane:not(.active)').length) return;

                    const $modal = $select.closest('.modal');
                    const $modalContent = $modal.length ? $modal.find('.modal-content') : $();
                    const $relParent = $select.parent().hasClass('position-relative') ? $select.parent() : $();
                    const isMultiple = $select.prop('multiple');
                    const placeholder = $select.data('placeholder') || $select.attr('placeholder') || 'Pilih salah satu...';

                    const select2Options = {
                        theme: 'bootstrap-5',
                        width: '100%',
                        minimumResultsForSearch: 0,
                        closeOnSelect: !isMultiple,
                        dropdownParent: $relParent.length ? $relParent : ($modalContent.length ? $modalContent : ($modal.length ? $modal : $select.parent()))
                    };

                    const hasEmptyOption = $select.find('option[value=""]').length > 0;
                    const explicitAllowClear = $select.data('allow-clear');
                    if (placeholder) {
                        select2Options.placeholder = placeholder;
                        select2Options.allowClear = explicitAllowClear !== undefined
                            ? (explicitAllowClear === true || explicitAllowClear === 'true')
                            : (! $select.prop('required') && hasEmptyOption);
                    }

                    $select.select2(select2Options);
                });
            }
            window.initGlobalSelect2 = initSelect2;

            // Inisialisasi saat halaman pertama kali siap
            initSelect2();

            // Fokus otomatis ke kolom ketik pencarian saat Select2 dibuka (termasuk di dalam modal)
            $(document).on('select2:open', function () {
                setTimeout(function () {
                    const searchField = document.querySelector('.select2-container--open .select2-search__field');
                    if (searchField) {
                        searchField.focus();
                    }
                }, 10);
            });

            // Tutup dropdown Select2 hanya ketika halaman utama di-scroll (jangan tutup saat scrolling di dalam dropdown Select2 atau modal)
            window.addEventListener('scroll', function(e) {
                if (e && e.target instanceof Element && e.target.closest('.select2-container, .select2-dropdown, .select2-results, .modal')) {
                    return;
                }
                $('select.select2-hidden-accessible').select2('close');
            }, true);

            // Re-inisialisasi otomatis saat modal, accordion, atau tab dibuka agar dropdown Select2 langsung akurat ukurannya
            $(document).on('shown.bs.modal', function(e) {
                initSelect2(e.target);
            });
            $(document).on('shown.bs.collapse', function(e) {
                initSelect2(e.target);
            });
            $(document).on('shown.bs.tab', function(e) {
                const targetSel = $(e.target).attr('data-bs-target') || $(e.target).attr('href');
                if (targetSel) {
                    initSelect2(targetSel);
                }
            });

            // Global Flatpickr Date Range untuk Filter Accordion (.app-filter-daterange)
            if (typeof flatpickr !== 'undefined') {
                const appLocale = (flatpickr.l10ns && flatpickr.l10ns.id)
                    ? Object.assign({}, flatpickr.l10ns.id, { rangeSeparator: ' s/d ' })
                    : { rangeSeparator: ' s/d ' };

                document.querySelectorAll('.app-filter-daterange').forEach(function (rangeEl) {
                    if (rangeEl._flatpickr) return;
                    const wrap     = rangeEl.closest('.app-filter-daterange-wrap');
                    const fromEl   = wrap ? wrap.querySelector('.app-filter-date-from') : null;
                    const toEl     = wrap ? wrap.querySelector('.app-filter-date-to') : null;
                    const clearBtn = wrap ? wrap.querySelector('.app-filter-date-clear') : null;
                    const defDates = [];
                    if (fromEl && fromEl.value) defDates.push(fromEl.value);
                    if (toEl && toEl.value) defDates.push(toEl.value);

                    const fp = flatpickr(rangeEl, {
                        mode: 'range',
                        dateFormat: 'Y-m-d',
                        altInput: true,
                        altFormat: 'd M Y',
                        locale: appLocale,
                        allowInput: false,
                        defaultDate: defDates.length ? defDates : null,
                        onChange: function (selectedDates) {
                            if (selectedDates.length === 2) {
                                if (fromEl) fromEl.value = fp.formatDate(selectedDates[0], 'Y-m-d');
                                if (toEl) toEl.value = fp.formatDate(selectedDates[1], 'Y-m-d');
                                if (clearBtn) clearBtn.classList.remove('d-none');
                            } else if (selectedDates.length === 1) {
                                const d1 = fp.formatDate(selectedDates[0], 'Y-m-d');
                                if (fromEl) fromEl.value = d1;
                                if (toEl) toEl.value = d1;
                                if (clearBtn) clearBtn.classList.remove('d-none');
                            } else {
                                if (fromEl) fromEl.value = '';
                                if (toEl) toEl.value = '';
                                if (clearBtn) clearBtn.classList.add('d-none');
                            }
                        }
                    });

                    if (clearBtn) {
                        clearBtn.addEventListener('click', function () {
                            fp.clear();
                            if (fromEl) fromEl.value = '';
                            if (toEl) toEl.value = '';
                            clearBtn.classList.add('d-none');
                        });
                    }
                });
            }

            // Persistensi Filter Accordion via localStorage (otomatis terapkan saat refresh/kembali & hapus saat Reset)
            document.querySelectorAll('.app-filter-form').forEach(function (form) {
                const filterId   = form.getAttribute('data-filter-id') || '';
                const actionUrl  = form.getAttribute('data-action-url') || form.getAttribute('action') || window.location.pathname;
                const resetUrl   = form.getAttribute('data-reset-url') || actionUrl;
                const storageKey = 'mdv_invoice_filter_' + filterId;
                const openKey    = 'mdv_invoice_filter_open_' + filterId;
                const collapseEl = document.getElementById('collapseFilter' + filterId);

                if (filterId && collapseEl) {
                    collapseEl.addEventListener('shown.bs.collapse', function () {
                        localStorage.setItem(openKey, '1');
                    });
                    collapseEl.addEventListener('hidden.bs.collapse', function () {
                        localStorage.setItem(openKey, '0');
                    });

                    const savedOpen = localStorage.getItem(openKey);
                    if (savedOpen === '1' && ! collapseEl.classList.contains('show')) {
                        const toggleBtn = document.querySelector('[data-bs-target="#collapseFilter' + filterId + '"]');
                        collapseEl.classList.add('show');
                        if (toggleBtn) {
                            toggleBtn.classList.remove('collapsed');
                            toggleBtn.setAttribute('aria-expanded', 'true');
                        }
                        initSelect2(collapseEl);
                    }
                }

                // Kumpulkan nama field valid di dalam form
                const formFieldNames = [];
                form.querySelectorAll('input[name], select[name]').forEach(function (el) {
                    const nm = el.getAttribute('name');
                    if (nm && ! formFieldNames.includes(nm)) {
                        formFieldNames.push(nm);
                    }
                });

                const currentSearch = window.location.search || '';
                if (currentSearch !== '') {
                    const urlParams = new URLSearchParams(currentSearch);
                    const urlState  = {};
                    formFieldNames.forEach(function (nm) {
                        const v = (urlParams.get(nm) || '').trim();
                        if (v !== '') {
                            urlState[nm] = v;
                        }
                    });
                    if (Object.keys(urlState).length > 0) {
                        localStorage.setItem(storageKey, JSON.stringify(urlState));
                    } else {
                        localStorage.removeItem(storageKey);
                    }
                } else {
                    try {
                        const rawSaved = localStorage.getItem(storageKey);
                        if (rawSaved) {
                            const savedObj = JSON.parse(rawSaved);
                            if (savedObj && typeof savedObj === 'object') {
                                const params = new URLSearchParams();
                                Object.keys(savedObj).forEach(function (k) {
                                    if (formFieldNames.includes(k) && String(savedObj[k]).trim() !== '') {
                                        params.set(k, String(savedObj[k]).trim());
                                    }
                                });
                                if (params.toString() !== '') {
                                    const sep = actionUrl.includes('?') ? '&' : '?';
                                    window.location.replace(actionUrl + sep + params.toString());
                                    return;
                                }
                            }
                        }
                    } catch (e) {}
                }

                form.addEventListener('submit', function () {
                    const nextState = {};
                    form.querySelectorAll('input[name], select[name]').forEach(function (el) {
                        const nm = el.getAttribute('name');
                        if (! nm) return;
                        const val = (el.value || '').trim();
                        if (val !== '') {
                            nextState[nm] = val;
                        }
                    });
                    if (Object.keys(nextState).length > 0) {
                        localStorage.setItem(storageKey, JSON.stringify(nextState));
                    } else {
                        localStorage.removeItem(storageKey);
                    }
                });
            });

            $(document).on('click', '.app-filter-reset-btn', function (e) {
                const filterId = $(this).attr('data-filter-id') || '';
                const resetUrl = $(this).attr('data-reset-url') || $(this).attr('href');
                if (filterId) {
                    localStorage.removeItem('mdv_invoice_filter_' + filterId);
                    localStorage.removeItem('mdv_invoice_filter_open_' + filterId);
                }
                if (resetUrl) {
                    e.preventDefault();
                    window.location.href = resetUrl;
                }
            });

            // Penanganan Sidebar Collapse / Open yang stabil di Desktop & Mobile + sinkron localStorage
            document.documentElement.classList.remove('sidebar-collapse', 'sidebar-collapse-init');
            const appSidebarEl = document.querySelector('.app-sidebar');
            let lastLtePushMenuEventAt = 0;
            if (appSidebarEl) {
                appSidebarEl.addEventListener('open.lte.push-menu', function () {
                    lastLtePushMenuEventAt = Date.now();
                    document.body.classList.remove('sidebar-collapse');
                    document.body.classList.add('sidebar-open');
                    if (window.innerWidth >= 992) {
                        localStorage.setItem('mdv_invoice_sidebar_collapse', 'false');
                    }
                });
                appSidebarEl.addEventListener('collapse.lte.push-menu', function () {
                    lastLtePushMenuEventAt = Date.now();
                    document.body.classList.remove('sidebar-open');
                    document.body.classList.add('sidebar-collapse');
                    if (window.innerWidth >= 992) {
                        localStorage.setItem('mdv_invoice_sidebar_collapse', 'true');
                    }
                });
            }

            // Terapkan preferensi collapse desktop saat inisialisasi
            if (window.innerWidth >= 992) {
                if (localStorage.getItem('mdv_invoice_sidebar_collapse') === 'true') {
                    document.body.classList.remove('sidebar-open');
                    document.body.classList.add('sidebar-collapse');
                } else {
                    document.body.classList.remove('sidebar-collapse');
                    document.body.classList.add('sidebar-open');
                }
            } else {
                document.body.classList.remove('sidebar-open');
                document.body.classList.add('sidebar-collapse');
            }

            // Fallback toggle jika handler AdminLTE tidak merespons atau terjadi double-state
            $(document).on('click', '[data-lte-toggle="sidebar"]', function (e) {
                e.preventDefault();
                const clickedAt = Date.now();
                setTimeout(function () {
                    if (lastLtePushMenuEventAt >= clickedAt) {
                        return;
                    }
                    const currentlyOpen = document.body.classList.contains('sidebar-open') && !document.body.classList.contains('sidebar-collapse');
                    if (currentlyOpen) {
                        document.body.classList.remove('sidebar-open');
                        document.body.classList.add('sidebar-collapse');
                        if (window.innerWidth >= 992) {
                            localStorage.setItem('mdv_invoice_sidebar_collapse', 'true');
                        }
                    } else {
                        document.body.classList.remove('sidebar-collapse');
                        document.body.classList.add('sidebar-open');
                        if (window.innerWidth >= 992) {
                            localStorage.setItem('mdv_invoice_sidebar_collapse', 'false');
                        }
                    }
                }, 25);
            });

            // Pastikan klik overlay di mobile menutup sidebar
            $(document).on('click', '.sidebar-overlay', function () {
                document.body.classList.remove('sidebar-open');
                document.body.classList.add('sidebar-collapse');
            });

            // Aktifkan animasi geser judul brand di sidebar jika teks melebihi lebar kolom
            document.querySelectorAll('.brand-marquee-wrap').forEach(function (wrap) {
                const inner = wrap.querySelector('.brand-marquee-inner');
                if (inner && inner.scrollWidth > wrap.clientWidth + 2) {
                    wrap.classList.add('is-overflowing');
                }
            });

            // Inisialisasi OverlayScrollbars pada sidebar jika library tersedia
            const sidebarWrapper = document.querySelector('.sidebar-wrapper');
            if (sidebarWrapper && typeof OverlayScrollbarsGlobal?.OverlayScrollbars !== 'undefined') {
                OverlayScrollbarsGlobal.OverlayScrollbars(sidebarWrapper, {
                    scrollbars: {
                        theme: 'os-theme-light',
                        autoHide: 'leave',
                        clickScroll: true,
                    },
                });
            }

            // Tampilkan notifikasi SweetAlert2 secara otomatis dari Flash Data PHP jika ada
            <?php if (session()->getFlashdata('message')): ?>
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: <?= json_encode(session()->getFlashdata('message')) ?>,
                    timer: 2500,
                    showConfirmButton: false
                });
            <?php endif; ?>

            <?php if (session()->getFlashdata('error')): ?>
                Swal.fire({
                    icon: 'error',
                    title: 'Perhatian / Terjadi Kesalahan',
                    text: <?= json_encode(session()->getFlashdata('error')) ?>,
                    confirmButtonColor: '#3674b5'
                });
            <?php endif; ?>

            <?php if (session()->getFlashdata('errors')): ?>
                Swal.fire({
                    icon: 'error',
                    title: 'Validasi Gagal',
                    html: <?= json_encode(implode('<br>', array_map('esc', (array) session()->getFlashdata('errors')))) ?>,
                    confirmButtonColor: '#3674b5'
                });
            <?php endif; ?>
        });
    </script>

    <?= $this->renderSection('scripts') ?>
    <?= render_scrolling_title_script() ?>
</body>
</html>
