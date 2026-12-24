<?php
/**
 * PetNest - User Dashboard Sub-Navigation Pills
 */

declare(strict_types=1);
$activePage = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
$userLinks = [
    ['file' => 'dashboard.php',    'icon' => 'bi-grid-1x2-fill',      'label' => 'Overview'],
    ['file' => 'my-adoptions.php', 'icon' => 'bi-heart-fill',         'label' => 'My Adoptions'],
    ['file' => 'appointments.php', 'icon' => 'bi-calendar2-heart-fill','label' => 'Appointments'],
    ['file' => 'healthcare.php',   'icon' => 'bi-clipboard2-pulse-fill','label' => 'Health & Vaccines'],
    ['file' => 'reviews.php',      'icon' => 'bi-star-fill',          'label' => 'Reviews'],
    ['file' => 'profile.php',      'icon' => 'bi-person-heart',       'label' => 'Profile'],
];
?>
<div class="pn-user-nav-wrap mb-4">
    <div class="d-flex flex-wrap gap-2">
        <?php foreach ($userLinks as $item): ?>
            <a href="<?= e(app_url('user/' . $item['file'])) ?>"
               class="pn-user-pill <?= $activePage === $item['file'] ? 'active' : '' ?>">
                <i class="bi <?= e($item['icon']) ?>"></i>
                <span><?= e($item['label']) ?></span>
            </a>
        <?php endforeach; ?>
        <a href="<?= e(app_url('adopt.php')) ?>" class="pn-user-pill pn-user-pill-mint ms-md-auto">
            <i class="bi bi-search-heart"></i>
            <span>Browse Pets</span>
        </a>
    </div>
</div>
