<?php
/**
 * PetNest - Administrator Dashboard Header & Sidebar
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
$adminUser = require_admin();
$pageTitle = isset($pageTitle) && $pageTitle !== '' ? $pageTitle . ' | PetNest Admin' : 'Admin Dashboard | PetNest';
$flashes = get_flashes();
$current = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));

$navItems = [
    ['file' => 'dashboard.php',          'icon' => 'bi-speedometer2',        'label' => 'Dashboard'],
    ['file' => 'manage-pets.php',        'icon' => 'bi-hearts',              'label' => 'Manage Pets'],
    ['file' => 'manage-adoptions.php',   'icon' => 'bi-file-earmark-heart',  'label' => 'Adoptions'],
    ['file' => 'manage-appointments.php','icon' => 'bi-calendar2-check',     'label' => 'Appointments'],
    ['file' => 'manage-health.php',      'icon' => 'bi-clipboard2-pulse',    'label' => 'Health & Vaccines'],
    ['file' => 'manage-users.php',       'icon' => 'bi-people',              'label' => 'Users'],
    ['file' => 'manage-reviews.php',     'icon' => 'bi-chat-heart',          'label' => 'Reviews'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&family=Nunito:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(asset_url('css/style.css')) ?>" rel="stylesheet">
    <link href="<?= e(asset_url('css/admin.css')) ?>" rel="stylesheet">
</head>
<body class="pn-admin-body">

<div class="pn-admin-shell">
    <!-- Sidebar -->
    <aside class="pn-admin-sidebar" id="adminSidebar">
        <div class="pn-admin-brand">
            <a href="<?= e(app_url('index.php')) ?>" class="d-flex align-items-center gap-2 text-decoration-none">
                <span class="pn-brand-icon"><i class="bi bi-heart-fill"></i></span>
                <div class="lh-1">
                    <div class="pn-brand-name">PetNest</div>
                    <small class="text-muted fw-semibold">Admin Studio</small>
                </div>
            </a>
            <button type="button" class="btn btn-sm d-lg-none pn-sidebar-close" id="closeSidebarBtn" aria-label="Close sidebar">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <nav class="pn-admin-nav">
            <?php foreach ($navItems as $item): ?>
                <?php $iconClass = $item['custom_icon'] ?? $item['icon']; ?>
                <a href="<?= e(app_url('admin/' . $item['file'])) ?>"
                   class="pn-admin-link <?= $current === $item['file'] ? 'active' : '' ?>">
                    <i class="bi <?= e($iconClass) ?>"></i>
                    <span><?= e($item['label']) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="pn-admin-sidebar-footer">
            <a href="<?= e(app_url('index.php')) ?>" class="pn-admin-link mb-1">
                <i class="bi bi-globe2"></i>
                <span>View Public Site</span>
            </a>
            <a href="<?= e(app_url('user/dashboard.php')) ?>" class="pn-admin-link mb-2">
                <i class="bi bi-person-badge"></i>
                <span>My User View</span>
            </a>
            <form action="<?= e(app_url('logout.php')) ?>" method="post">
                <?= csrf_field() ?>
                <button type="submit" class="btn pn-btn-outline w-100 btn-sm text-danger border-danger-subtle">
                    <i class="bi bi-box-arrow-right me-1"></i>Log Out
                </button>
            </form>
        </div>
    </aside>

    <div class="pn-sidebar-backdrop d-lg-none" id="sidebarBackdrop"></div>

    <!-- Main Content -->
    <div class="pn-admin-main">
        <header class="pn-admin-topbar">
            <div class="d-flex align-items-center gap-3">
                <button type="button" class="btn pn-btn-cream d-lg-none" id="openSidebarBtn" aria-label="Open menu">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div>
                    <h1 class="h4 mb-0 pn-heading-font fw-bold"><?= e($adminHeading ?? 'Dashboard') ?></h1>
                    <small class="text-muted"><?= e($adminSubheading ?? 'Manage PetNest pets, adoptions, care & community') ?></small>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2">
                <span class="pn-badge pn-badge-lavender d-none d-sm-inline-flex align-items-center gap-1">
                    <i class="bi bi-shield-check"></i> Administrator
                </span>
                <div class="pn-avatar-sm" title="<?= e((string) $adminUser['full_name']) ?>">
                    <?= e(strtoupper(substr((string) $adminUser['full_name'], 0, 1))) ?>
                </div>
            </div>
        </header>

        <main class="pn-admin-content">
            <?php if (!empty($flashes)): ?>
                <?php foreach ($flashes as $flash): ?>
                    <div class="alert alert-<?= e($flash['type']) ?> pn-alert alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
                        <i class="bi <?= $flash['type'] === 'success' ? 'bi-check-circle-fill' : ($flash['type'] === 'danger' ? 'bi-exclamation-triangle-fill' : 'bi-info-circle-fill') ?>"></i>
                        <div><?= e($flash['message']) ?></div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
