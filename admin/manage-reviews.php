<?php
/**
 * PetNest Admin - Moderate Reviews & Testimonials
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
$admin = require_admin();
$errors = [];

try {
    $pdo = get_db();

    if (is_post()) {
        if (!verify_csrf($_POST['csrf_token'] ?? null)) {
            $errors[] = 'Session expired.';
        } else {
            $action = (string) ($_POST['action'] ?? 'status');
            $rid = filter_input(INPUT_POST, 'review_id', FILTER_VALIDATE_INT) ?: 0;

            if ($action === 'delete' && $rid > 0) {
                $pdo->prepare('DELETE FROM reviews WHERE id = :id')->execute([':id' => $rid]);
                set_flash('info', 'Review deleted.');
                redirect_to('admin/manage-reviews.php');
            } elseif ($rid > 0) {
                $status = trim((string) ($_POST['status'] ?? 'Pending'));
                if (in_array($status, ['Pending', 'Approved', 'Hidden'], true)) {
                    $u = $pdo->prepare('UPDATE reviews SET status = :status WHERE id = :id');
                    $u->execute([':status' => $status, ':id' => $rid]);
                    set_flash('success', 'Review status updated to ' . $status . '.');
                    redirect_to('admin/manage-reviews.php');
                }
            }
        }
    }

    $reviews = $pdo->query(
        "SELECT r.*, u.full_name, p.name AS pet_name
         FROM reviews r
         INNER JOIN users u ON u.id = r.user_id
         LEFT JOIN pets p ON p.id = r.pet_id
         ORDER BY CASE r.status WHEN 'Pending' THEN 1 WHEN 'Approved' THEN 2 ELSE 3 END, r.created_at DESC"
    )->fetchAll();
} catch (Throwable $e) {
    $errors[] = $e->getMessage();
    $reviews = [];
}

$pageTitle = 'Manage Reviews';
$adminHeading = 'Reviews & Testimonials';
$adminSubheading = 'Approve heartwarming stories to display on the public PetNest homepage';
require_once __DIR__ . '/../includes/admin_header.php';
?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger pn-alert"><?= e(implode(' ', $errors)) ?></div>
<?php endif; ?>

<div class="d-flex flex-column gap-3">
    <?php if (!empty($reviews)): ?>
        <?php foreach ($reviews as $rev): ?>
            <div class="pn-card p-4">
                <div class="row g-3 align-items-center">
                    <div class="col-lg">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                            <?= render_stars((int) $rev['rating']) ?>
                            <span class="pn-badge <?= e(status_badge_class((string) $rev['status'])) ?>"><?= e((string) $rev['status']) ?></span>
                            <span class="pn-badge pn-badge-cream"><?= e((string) $rev['review_type']) ?></span>
                        </div>
                        <h2 class="h5 fw-bold pn-heading-font mb-1"><?= e((string) $rev['title']) ?></h2>
                        <p class="small text-muted mb-1">“<?= e((string) $rev['comment']) ?>”</p>
                        <small class="text-muted">By <strong><?= e((string) $rev['full_name']) ?></strong><?= !empty($rev['pet_name']) ? ' regarding ' . e((string) $rev['pet_name']) : '' ?> &middot; <?= e(format_date((string) $rev['created_at'])) ?></small>
                    </div>
                    <div class="col-lg-auto d-flex flex-wrap gap-2">
                        <form method="post" action="<?= e(app_url('admin/manage-reviews.php')) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="review_id" value="<?= (int) $rev['id'] ?>">
                            <input type="hidden" name="status" value="Approved">
                            <button type="submit" class="btn btn-sm pn-btn-mint">Approve</button>
                        </form>
                        <form method="post" action="<?= e(app_url('admin/manage-reviews.php')) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="review_id" value="<?= (int) $rev['id'] ?>">
                            <input type="hidden" name="status" value="Hidden">
                            <button type="submit" class="btn btn-sm pn-btn-yellow">Hide</button>
                        </form>
                        <form method="post" action="<?= e(app_url('admin/manage-reviews.php')) ?>" class="js-confirm-form" data-confirm="Delete this review permanently?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="review_id" value="<?= (int) $rev['id'] ?>">
                            <button type="submit" class="btn btn-sm pn-btn-outline text-danger">Delete</button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="pn-empty-state">
            <p class="text-muted mb-0">No reviews submitted yet.</p>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
