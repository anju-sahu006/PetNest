<?php
/**
 * PetNest - User Adoption Applications & Tracking
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
$user = require_login();

$errors = [];

if (is_post()) {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Session expired. Please refresh and try again.';
    } else {
        $action = (string) ($_POST['action'] ?? '');
        $appId = filter_input(INPUT_POST, 'application_id', FILTER_VALIDATE_INT) ?: 0;

        if ($action === 'withdraw' && $appId > 0) {
            try {
                $pdo = get_db();
                $stmt = $pdo->prepare(
                    "UPDATE adoption_applications
                     SET status = 'Withdrawn'
                     WHERE id = :id AND user_id = :uid AND status IN ('Pending', 'Under Review')"
                );
                $stmt->execute([':id' => $appId, ':uid' => (int) $user['id']]);
                if ($stmt->rowCount() > 0) {
                    set_flash('info', 'Your adoption application has been withdrawn.');
                } else {
                    set_flash('warning', 'This application could not be withdrawn.');
                }
                redirect_to('user/my-adoptions.php');
            } catch (Throwable $e) {
                $errors[] = $e->getMessage();
            }
        }
    }
}

$applications = [];
try {
    $pdo = get_db();
    $stmt = $pdo->prepare(
        'SELECT a.*, p.name AS pet_name, p.breed, p.category, p.photo_path, p.adoption_status AS pet_status
         FROM adoption_applications a
         INNER JOIN pets p ON p.id = a.pet_id
         WHERE a.user_id = :uid
         ORDER BY a.created_at DESC'
    );
    $stmt->execute([':uid' => (int) $user['id']]);
    $applications = $stmt->fetchAll();
} catch (Throwable $e) {
    $errors[] = $e->getMessage();
}

$pageTitle = 'My Adoption Applications';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="pn-section pt-4">
    <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-3 gap-2">
            <div>
                <h1 class="h2 fw-bold pn-heading-font mb-1">My Adoption Applications</h1>
                <p class="text-muted mb-0">Track the live status of every pet you have applied to adopt.</p>
            </div>
            <a href="<?= e(app_url('adopt.php')) ?>" class="btn pn-btn-primary btn-sm">
                <i class="bi bi-heart-fill me-1"></i> Adopt Another Friend
            </a>
        </div>

        <?php require_once __DIR__ . '/../includes/user_nav.php'; ?>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger pn-alert"><?= e(implode(' ', $errors)) ?></div>
        <?php endif; ?>

        <?php if (!empty($applications)): ?>
            <div class="d-flex flex-column gap-3">
                <?php foreach ($applications as $app): ?>
                    <div class="pn-card p-4">
                        <div class="row g-3 align-items-center">
                            <div class="col-auto">
                                <img src="<?= e(pet_photo_url((string) $app['photo_path'])) ?>" alt="<?= e((string) $app['pet_name']) ?>"
                                     style="width:86px;height:86px;border-radius:18px;object-fit:cover;"
                                     <?= pet_photo_fallback_attrs() ?>>
                            </div>
                            <div class="col">
                                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                    <h2 class="h5 fw-bold pn-heading-font mb-0">
                                        <a href="<?= e(app_url('pet-details.php?id=' . (int) $app['pet_id'])) ?>" class="text-decoration-none text-dark">
                                            <?= e((string) $app['pet_name']) ?>
                                        </a>
                                    </h2>
                                    <span class="pn-badge <?= e(status_badge_class((string) $app['status'])) ?>">
                                        <?= e((string) $app['status']) ?>
                                    </span>
                                    <span class="pn-badge pn-badge-cream"><?= e((string) $app['category']) ?></span>
                                </div>
                                <div class="small text-muted mb-2">
                                    <?= e((string) $app['breed']) ?> &middot; Applied on <?= e(format_date((string) $app['created_at'])) ?> &middot; <?= e((string) $app['housing_type']) ?>
                                </div>
                                <p class="small text-muted mb-2"><strong>Your note:</strong> <?= e(truncate_text((string) $app['reason_for_adoption'], 180)) ?></p>
                                <?php if (!empty($app['admin_notes'])): ?>
                                    <div class="p-2 px-3 rounded-3 bg-lavender-soft small">
                                        <strong><i class="bi bi-chat-heart me-1"></i>PetNest Team Note:</strong> <?= e((string) $app['admin_notes']) ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-auto d-flex flex-md-column gap-2">
                                <a href="<?= e(app_url('pet-details.php?id=' . (int) $app['pet_id'])) ?>" class="btn pn-btn-lavender btn-sm">View Pet</a>
                                <?php if (in_array((string) $app['status'], ['Pending', 'Under Review'], true)): ?>
                                    <form method="post" action="<?= e(app_url('user/my-adoptions.php')) ?>" class="js-confirm-form" data-confirm="Withdraw your application for <?= e((string) $app['pet_name']) ?>?">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="withdraw">
                                        <input type="hidden" name="application_id" value="<?= (int) $app['id'] ?>">
                                        <button type="submit" class="btn pn-btn-outline btn-sm text-danger w-100">Withdraw</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="pn-empty-state">
                <i class="bi bi-heart fs-1 text-pink mb-2 d-block"></i>
                <h3 class="h4 fw-bold">No adoption applications yet</h3>
                <p class="text-muted mb-3">Visit our adoption directory to meet adorable pets waiting for a forever home.</p>
                <a href="<?= e(app_url('adopt.php')) ?>" class="btn pn-btn-primary">Browse Available Pets</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
