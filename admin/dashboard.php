<?php
/**
 * PetNest - Admin Dashboard Overview
 */

declare(strict_types=1);

$pageTitle = 'Admin Dashboard';
$adminHeading = 'Dashboard Overview';
$adminSubheading = 'Warm snapshot of PetNest pets, adoptions, care & community';
require_once __DIR__ . '/../includes/admin_header.php';

$stats = [
    'total_pets'       => 0,
    'available_pets'   => 0,
    'adopted_pets'     => 0,
    'pending_apps'     => 0,
    'upcoming_appts'   => 0,
    'total_users'      => 0,
    'pending_reviews'  => 0,
    'health_records'   => 0,
];
$recentApps = [];
$upcomingAppts = [];
$dbError = null;

try {
    $pdo = get_db();

    $stats['total_pets']      = (int) $pdo->query('SELECT COUNT(*) FROM pets')->fetchColumn();
    $stats['available_pets']  = (int) $pdo->query("SELECT COUNT(*) FROM pets WHERE adoption_status = 'Available'")->fetchColumn();
    $stats['adopted_pets']    = (int) $pdo->query("SELECT COUNT(*) FROM pets WHERE adoption_status = 'Adopted'")->fetchColumn();
    $stats['pending_apps']    = (int) $pdo->query("SELECT COUNT(*) FROM adoption_applications WHERE status IN ('Pending', 'Under Review')")->fetchColumn();
    $stats['upcoming_appts']  = (int) $pdo->query("SELECT COUNT(*) FROM appointments WHERE status IN ('Scheduled', 'Confirmed')")->fetchColumn();
    $stats['total_users']     = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn();
    $stats['pending_reviews'] = (int) $pdo->query("SELECT COUNT(*) FROM reviews WHERE status = 'Pending'")->fetchColumn();
    $stats['health_records']  = (int) $pdo->query('SELECT COUNT(*) FROM vaccinations')->fetchColumn() + (int) $pdo->query('SELECT COUNT(*) FROM medical_records')->fetchColumn();

    $recentApps = $pdo->query(
        'SELECT a.id, a.status, a.created_at, u.full_name, p.name AS pet_name, p.photo_path
         FROM adoption_applications a
         INNER JOIN users u ON u.id = a.user_id
         INNER JOIN pets p ON p.id = a.pet_id
         ORDER BY a.created_at DESC
         LIMIT 5'
    )->fetchAll();

    $upcomingAppts = $pdo->query(
        "SELECT a.id, a.pet_name, a.service_type, a.appointment_date, a.appointment_time, a.status, u.full_name
         FROM appointments a
         INNER JOIN users u ON u.id = a.user_id
         WHERE a.status IN ('Scheduled', 'Confirmed')
         ORDER BY a.appointment_date ASC, a.appointment_time ASC
         LIMIT 5"
    )->fetchAll();
} catch (Throwable $e) {
    $dbError = $e->getMessage();
}
?>

<?php if ($dbError !== null): ?>
    <div class="alert alert-danger pn-alert"><?= e($dbError) ?></div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <?php
    $cards = [
        ['label' => 'Total Pets', 'val' => $stats['total_pets'], 'icon' => 'bi-hearts', 'bg' => 'bg-pink-soft text-pink'],
        ['label' => 'Available', 'val' => $stats['available_pets'], 'icon' => 'bi-house-heart', 'bg' => 'bg-mint-soft text-mint'],
        ['label' => 'Pending Apps', 'val' => $stats['pending_apps'], 'icon' => 'bi-file-earmark-heart', 'bg' => 'bg-yellow-soft text-yellow'],
        ['label' => 'Adopted', 'val' => $stats['adopted_pets'], 'icon' => 'bi-patch-check', 'bg' => 'bg-lavender-soft text-lavender'],
        ['label' => 'Vet Visits', 'val' => $stats['upcoming_appts'], 'icon' => 'bi-calendar2-check', 'bg' => 'bg-mint-soft text-mint'],
        ['label' => 'Health Logs', 'val' => $stats['health_records'], 'icon' => 'bi-clipboard2-pulse', 'bg' => 'bg-lavender-soft text-lavender'],
        ['label' => 'Users', 'val' => $stats['total_users'], 'icon' => 'bi-people', 'bg' => 'bg-pink-soft text-pink'],
        ['label' => 'Pending Reviews', 'val' => $stats['pending_reviews'], 'icon' => 'bi-chat-heart', 'bg' => 'bg-yellow-soft text-yellow'],
    ];
    foreach ($cards as $c): ?>
        <div class="col-6 col-md-4 col-xl-3">
            <div class="pn-stat-card d-flex align-items-center gap-3">
                <span class="pn-icon-bubble <?= e($c['bg']) ?>"><i class="bi <?= e($c['icon']) ?>"></i></span>
                <div>
                    <div class="h3 mb-0 fw-bold pn-heading-font"><?= e($c['val']) ?></div>
                    <small class="text-muted fw-bold"><?= e($c['label']) ?></small>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<!-- Quick Shortcuts -->
<div class="d-flex flex-wrap gap-2 mb-4">
    <a href="<?= e(app_url('admin/manage-pets.php')) ?>" class="btn pn-btn-primary btn-sm"><i class="bi bi-plus-circle me-1"></i>Add New Pet</a>
    <a href="<?= e(app_url('admin/manage-adoptions.php')) ?>" class="btn pn-btn-lavender btn-sm"><i class="bi bi-check2-square me-1"></i>Review Applications</a>
    <a href="<?= e(app_url('admin/manage-health.php')) ?>" class="btn pn-btn-mint btn-sm"><i class="bi bi-shield-plus me-1"></i>Add Vaccine / Record</a>
    <a href="<?= e(app_url('admin/manage-reviews.php')) ?>" class="btn pn-btn-yellow btn-sm"><i class="bi bi-star me-1"></i>Moderate Reviews</a>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="pn-table-wrap h-100">
            <div class="p-4 pb-2 d-flex justify-content-between align-items-center">
                <h2 class="h5 fw-bold pn-heading-font mb-0">Recent Adoption Applications</h2>
                <a href="<?= e(app_url('admin/manage-adoptions.php')) ?>" class="small fw-bold text-decoration-none">Manage all</a>
            </div>
            <?php if (!empty($recentApps)): ?>
                <div class="table-responsive">
                    <table class="table pn-table">
                        <thead>
                            <tr><th>Pet</th><th>Applicant</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentApps as $app): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <img src="<?= e(pet_photo_url((string) $app['photo_path'])) ?>" alt="<?= e((string) $app['pet_name']) ?>" class="pn-admin-thumb" style="width:38px;height:38px;" <?= pet_photo_fallback_attrs() ?>>
                                            <span class="fw-bold"><?= e((string) $app['pet_name']) ?></span>
                                        </div>
                                    </td>
                                    <td class="small">
                                        <div class="fw-semibold"><?= e((string) $app['full_name']) ?></div>
                                        <small class="text-muted"><?= e(format_date((string) $app['created_at'])) ?></small>
                                    </td>
                                    <td><span class="pn-badge <?= e(status_badge_class((string) $app['status'])) ?>"><?= e((string) $app['status']) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="p-4 text-center text-muted small">No adoption applications yet.</div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="pn-table-wrap h-100">
            <div class="p-4 pb-2 d-flex justify-content-between align-items-center">
                <h2 class="h5 fw-bold pn-heading-font mb-0">Upcoming Vet Appointments</h2>
                <a href="<?= e(app_url('admin/manage-appointments.php')) ?>" class="small fw-bold text-decoration-none">Manage all</a>
            </div>
            <?php if (!empty($upcomingAppts)): ?>
                <div class="table-responsive">
                    <table class="table pn-table">
                        <thead>
                            <tr><th>Pet & Parent</th><th>Service</th><th>Date</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($upcomingAppts as $ap): ?>
                                <tr>
                                    <td class="small">
                                        <div class="fw-bold"><?= e((string) $ap['pet_name']) ?></div>
                                        <small class="text-muted"><?= e((string) $ap['full_name']) ?></small>
                                    </td>
                                    <td class="small"><?= e((string) $ap['service_type']) ?></td>
                                    <td class="small"><?= e(format_date((string) $ap['appointment_date'])) ?></td>
                                    <td><span class="pn-badge <?= e(status_badge_class((string) $ap['status'])) ?>"><?= e((string) $ap['status']) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="p-4 text-center text-muted small">No upcoming appointments scheduled.</div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
