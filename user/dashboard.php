<?php
/**
 * PetNest - User Dashboard Overview
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
$user = require_login();

$stats = [
    'applications' => 0,
    'approved'     => 0,
    'appointments' => 0,
    'reviews'      => 0,
];
$recentApps = [];
$upcomingAppts = [];
$dbError = null;

try {
    $pdo = get_db();
    $uid = (int) $user['id'];

    $s1 = $pdo->prepare('SELECT COUNT(*) FROM adoption_applications WHERE user_id = :uid');
    $s1->execute([':uid' => $uid]);
    $stats['applications'] = (int) $s1->fetchColumn();

    $s2 = $pdo->prepare("SELECT COUNT(*) FROM adoption_applications WHERE user_id = :uid AND status = 'Approved'");
    $s2->execute([':uid' => $uid]);
    $stats['approved'] = (int) $s2->fetchColumn();

    $s3 = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE user_id = :uid AND status IN ('Scheduled', 'Confirmed')");
    $s3->execute([':uid' => $uid]);
    $stats['appointments'] = (int) $s3->fetchColumn();

    $s4 = $pdo->prepare('SELECT COUNT(*) FROM reviews WHERE user_id = :uid');
    $s4->execute([':uid' => $uid]);
    $stats['reviews'] = (int) $s4->fetchColumn();

    $aStmt = $pdo->prepare(
        'SELECT a.id, a.status, a.created_at, p.id AS pet_id, p.name AS pet_name, p.breed, p.photo_path
         FROM adoption_applications a
         INNER JOIN pets p ON p.id = a.pet_id
         WHERE a.user_id = :uid
         ORDER BY a.created_at DESC
         LIMIT 4'
    );
    $aStmt->execute([':uid' => $uid]);
    $recentApps = $aStmt->fetchAll();

    $apStmt = $pdo->prepare(
        "SELECT id, pet_name, service_type, vet_name, appointment_date, appointment_time, status
         FROM appointments
         WHERE user_id = :uid AND status IN ('Scheduled', 'Confirmed')
         ORDER BY appointment_date ASC, appointment_time ASC
         LIMIT 4"
    );
    $apStmt->execute([':uid' => $uid]);
    $upcomingAppts = $apStmt->fetchAll();
} catch (Throwable $e) {
    $dbError = $e->getMessage();
}

$pageTitle = 'My Dashboard';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="pn-section pt-4">
    <div class="container">
        <div class="pn-hero-card pn-paw-pattern p-4 p-lg-5 mb-4">
            <div class="row align-items-center g-3 position-relative">
                <div class="col-md-8">
                    <span class="pn-badge pn-badge-cream mb-2"><i class="bi bi-stars text-pink"></i> Pet Parent Space</span>
                    <h1 class="h2 fw-bold pn-heading-font mb-1">Hello, <?= e((string) $user['full_name']) ?>!</h1>
                    <p class="text-muted mb-0">Track your adoption journey, care schedules, and happy pet milestones right here.</p>
                </div>
                <div class="col-md-4 text-md-end">
                    <a href="<?= e(app_url('user/appointments.php')) ?>" class="btn pn-btn-mint">
                        <i class="bi bi-calendar2-plus me-1"></i> Book Vet Visit
                    </a>
                </div>
            </div>
        </div>

        <?php require_once __DIR__ . '/../includes/user_nav.php'; ?>

        <?php if ($dbError !== null): ?>
            <div class="alert alert-danger pn-alert"><?= e($dbError) ?></div>
        <?php endif; ?>

        <!-- Stats -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="pn-stat-card d-flex align-items-center gap-3">
                    <span class="pn-icon-bubble bg-pink-soft text-pink"><i class="bi bi-heart-fill"></i></span>
                    <div>
                        <div class="h3 mb-0 fw-bold pn-heading-font"><?= e($stats['applications']) ?></div>
                        <small class="text-muted fw-bold">Applications</small>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="pn-stat-card d-flex align-items-center gap-3">
                    <span class="pn-icon-bubble bg-mint-soft text-mint"><i class="bi bi-house-heart-fill"></i></span>
                    <div>
                        <div class="h3 mb-0 fw-bold pn-heading-font"><?= e($stats['approved']) ?></div>
                        <small class="text-muted fw-bold">Approved</small>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="pn-stat-card d-flex align-items-center gap-3">
                    <span class="pn-icon-bubble bg-lavender-soft text-lavender"><i class="bi bi-calendar2-heart-fill"></i></span>
                    <div>
                        <div class="h3 mb-0 fw-bold pn-heading-font"><?= e($stats['appointments']) ?></div>
                        <small class="text-muted fw-bold">Upcoming Visits</small>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="pn-stat-card d-flex align-items-center gap-3">
                    <span class="pn-icon-bubble bg-yellow-soft text-yellow"><i class="bi bi-star-fill"></i></span>
                    <div>
                        <div class="h3 mb-0 fw-bold pn-heading-font"><?= e($stats['reviews']) ?></div>
                        <small class="text-muted fw-bold">My Reviews</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- Recent Adoptions -->
            <div class="col-lg-6">
                <div class="pn-card p-4 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h5 fw-bold pn-heading-font mb-0"><i class="bi bi-heart text-pink me-2"></i>Recent Applications</h2>
                        <a href="<?= e(app_url('user/my-adoptions.php')) ?>" class="small fw-bold text-decoration-none">View all</a>
                    </div>
                    <?php if (!empty($recentApps)): ?>
                        <div class="d-flex flex-column gap-3">
                            <?php foreach ($recentApps as $app): ?>
                                <div class="d-flex align-items-center gap-3 p-3 rounded-4 bg-cream">
                                    <img src="<?= e(pet_photo_url((string) $app['photo_path'])) ?>" alt="<?= e((string) $app['pet_name']) ?>"
                                         style="width:54px;height:54px;border-radius:14px;object-fit:cover;flex-shrink:0;"
                                         <?= pet_photo_fallback_attrs() ?>>
                                    <div class="flex-grow-1 min-w-0">
                                        <a href="<?= e(app_url('pet-details.php?id=' . (int) $app['pet_id'])) ?>" class="fw-bold text-decoration-none text-dark d-block">
                                            <?= e((string) $app['pet_name']) ?>
                                        </a>
                                        <small class="text-muted"><?= e((string) $app['breed']) ?> &middot; <?= e(format_date((string) $app['created_at'])) ?></small>
                                    </div>
                                    <span class="pn-badge <?= e(status_badge_class((string) $app['status'])) ?>"><?= e((string) $app['status']) ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <p class="text-muted small mb-3">You haven't submitted any adoption applications yet.</p>
                            <a href="<?= e(app_url('adopt.php')) ?>" class="btn pn-btn-primary btn-sm">Explore Pets</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Upcoming Vet Appointments -->
            <div class="col-lg-6">
                <div class="pn-card p-4 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h5 fw-bold pn-heading-font mb-0"><i class="bi bi-calendar2-check text-mint me-2"></i>Upcoming Vet Visits</h2>
                        <a href="<?= e(app_url('user/appointments.php')) ?>" class="small fw-bold text-decoration-none">Manage</a>
                    </div>
                    <?php if (!empty($upcomingAppts)): ?>
                        <div class="d-flex flex-column gap-3">
                            <?php foreach ($upcomingAppts as $ap): ?>
                                <div class="d-flex align-items-center justify-content-between gap-2 p-3 rounded-4 bg-cream">
                                    <div>
                                        <div class="fw-bold"><?= e((string) $ap['pet_name']) ?> &mdash; <?= e((string) $ap['service_type']) ?></div>
                                        <small class="text-muted">
                                            <i class="bi bi-calendar3 me-1"></i><?= e(format_date((string) $ap['appointment_date'])) ?> at <?= e(format_time((string) $ap['appointment_time'])) ?>
                                        </small>
                                    </div>
                                    <span class="pn-badge <?= e(status_badge_class((string) $ap['status'])) ?>"><?= e((string) $ap['status']) ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <p class="text-muted small mb-3">No upcoming veterinary appointments booked yet.</p>
                            <a href="<?= e(app_url('user/appointments.php')) ?>" class="btn pn-btn-mint btn-sm">Book an Appointment</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
