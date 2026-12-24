<?php
/**
 * PetNest - Public & User Shared Header
 * Expected optional variables:
 *   $pageTitle (string)
 *   $metaDescription (string)
 *   $bodyClass (string)
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

$pageTitle = isset($pageTitle) && $pageTitle !== '' ? $pageTitle . ' | PetNest' : 'PetNest — A Little Place for a Lot of Love';
$metaDescription = $metaDescription ?? 'Adopt loving pets, schedule veterinary care, and track vaccinations with PetNest — a little place for a lot of love.';
$bodyClass = $bodyClass ?? '';
$activeUser = current_user();
$flashes = get_flashes();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($metaDescription) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&family=Nunito:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(asset_url('css/style.css')) ?>" rel="stylesheet">
</head>
<body class="<?= e($bodyClass) ?>">

<nav class="navbar navbar-expand-lg pn-navbar sticky-top">
    <div class="container">
        <a class="navbar-brand pn-brand d-flex align-items-center gap-2" href="<?= e(app_url('index.php')) ?>">
            <span class="pn-brand-icon" aria-hidden="true">
                <i class="bi bi-heart-fill"></i>
            </span>
            <span class="d-flex flex-column lh-1">
                <span class="pn-brand-name">PetNest</span>
                <span class="pn-brand-tag">A Little Place for a Lot of Love</span>
            </span>
        </a>

        <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#petnestNav" aria-controls="petnestNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="petnestNav">
            <ul class="navbar-nav mx-auto align-items-lg-center gap-lg-1 my-3 my-lg-0">
                <li class="nav-item">
                    <a class="nav-link pn-nav-link <?= e(nav_active('index.php')) ?>" href="<?= e(app_url('index.php')) ?>">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link pn-nav-link <?= e(nav_active('adopt.php') ?: nav_active('pet-details.php')) ?>" href="<?= e(app_url('adopt.php')) ?>">Adopt</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link pn-nav-link <?= e(nav_active('pet-care.php')) ?>" href="<?= e(app_url('pet-care.php')) ?>">Pet Care</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link pn-nav-link <?= e(nav_active('about.php')) ?>" href="<?= e(app_url('about.php')) ?>">About</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link pn-nav-link <?= e(nav_active('contact.php')) ?>" href="<?= e(app_url('contact.php')) ?>">Contact</a>
                </li>
            </ul>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <?php if ($activeUser !== null): ?>
                    <?php if (($activeUser['role'] ?? '') === 'admin'): ?>
                        <a href="<?= e(app_url('admin/dashboard.php')) ?>" class="btn pn-btn-lavender btn-sm">
                            <i class="bi bi-shield-heart me-1"></i>Admin
                        </a>
                    <?php endif; ?>
                    <div class="dropdown">
                        <button class="btn pn-btn-cream dropdown-toggle d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <span class="pn-avatar-sm"><?= e(strtoupper(substr((string) $activeUser['full_name'], 0, 1))) ?></span>
                            <span><?= e(explode(' ', (string) $activeUser['full_name'])[0]) ?></span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end pn-dropdown shadow border-0">
                            <li><a class="dropdown-item" href="<?= e(app_url('user/dashboard.php')) ?>"><i class="bi bi-grid-1x2 me-2"></i>Dashboard</a></li>
                            <li><a class="dropdown-item" href="<?= e(app_url('user/my-adoptions.php')) ?>"><i class="bi bi-heart me-2"></i>My Adoptions</a></li>
                            <li><a class="dropdown-item" href="<?= e(app_url('user/appointments.php')) ?>"><i class="bi bi-calendar2-heart me-2"></i>Appointments</a></li>
                            <li><a class="dropdown-item" href="<?= e(app_url('user/healthcare.php')) ?>"><i class="bi bi-clipboard2-pulse me-2"></i>Healthcare Records</a></li>
                            <li><a class="dropdown-item" href="<?= e(app_url('user/reviews.php')) ?>"><i class="bi bi-star me-2"></i>My Reviews</a></li>
                            <li><a class="dropdown-item" href="<?= e(app_url('user/profile.php')) ?>"><i class="bi bi-person me-2"></i>Profile Settings</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form action="<?= e(app_url('logout.php')) ?>" method="post" class="m-0">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Log Out</button>
                                </form>
                            </li>
                        </ul>
                    </div>
                <?php else: ?>
                    <a href="<?= e(app_url('login.php')) ?>" class="btn pn-btn-outline">Log In</a>
                    <a href="<?= e(app_url('register.php')) ?>" class="btn pn-btn-primary">
                        <i class="bi bi-stars me-1"></i>Join PetNest
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<?php if (!empty($flashes)): ?>
    <div class="container mt-3">
        <?php foreach ($flashes as $flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?> pn-alert alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
                <i class="bi <?= $flash['type'] === 'success' ? 'bi-check-circle-fill' : ($flash['type'] === 'danger' ? 'bi-exclamation-triangle-fill' : ($flash['type'] === 'warning' ? 'bi-exclamation-circle-fill' : 'bi-info-circle-fill')) ?>"></i>
                <div><?= e($flash['message']) ?></div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
