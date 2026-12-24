<?php
/**
 * PetNest - User Reviews & Feedback
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
$user = require_login();

$allowedTypes = ['Adoption Experience', 'Healthcare Service', 'General Feedback'];
$errors = [];

try {
    $pdo = get_db();

    if (is_post()) {
        if (!verify_csrf($_POST['csrf_token'] ?? null)) {
            $errors[] = 'Session expired. Please try again.';
        } else {
            $action = (string) ($_POST['action'] ?? 'create');

            if ($action === 'delete') {
                $rid = filter_input(INPUT_POST, 'review_id', FILTER_VALIDATE_INT) ?: 0;
                if ($rid > 0) {
                    $del = $pdo->prepare('DELETE FROM reviews WHERE id = :id AND user_id = :uid');
                    $del->execute([':id' => $rid, ':uid' => (int) $user['id']]);
                    set_flash('info', 'Your review has been removed.');
                    redirect_to('user/reviews.php');
                }
            } else {
                $petId = filter_input(INPUT_POST, 'pet_id', FILTER_VALIDATE_INT) ?: null;
                $rating = (int) ($_POST['rating'] ?? 5);
                $title = trim((string) ($_POST['title'] ?? ''));
                $comment = trim((string) ($_POST['comment'] ?? ''));
                $reviewType = trim((string) ($_POST['review_type'] ?? 'Adoption Experience'));

                if ($rating < 1 || $rating > 5) {
                    $errors[] = 'Rating must be between 1 and 5 stars.';
                }
                if (strlen($title) < 3 || strlen($title) > 150) {
                    $errors[] = 'Please add a short review title (3–150 characters).';
                }
                if (strlen($comment) < 12) {
                    $errors[] = 'Please write at least 12 characters about your experience.';
                }
                if (!in_array($reviewType, $allowedTypes, true)) {
                    $reviewType = 'General Feedback';
                }

                if ($petId !== null && $petId > 0) {
                    $chk = $pdo->prepare('SELECT id FROM pets WHERE id = :id LIMIT 1');
                    $chk->execute([':id' => $petId]);
                    if (!$chk->fetch()) {
                        $petId = null;
                    }
                } else {
                    $petId = null;
                }

                if (empty($errors)) {
                    $ins = $pdo->prepare(
                        "INSERT INTO reviews (user_id, pet_id, rating, title, comment, review_type, status)
                         VALUES (:uid, :pid, :rating, :title, :comment, :rtype, 'Pending')"
                    );
                    $ins->execute([
                        ':uid'     => (int) $user['id'],
                        ':pid'     => $petId,
                        ':rating'  => $rating,
                        ':title'   => $title,
                        ':comment' => $comment,
                        ':rtype'   => $reviewType,
                    ]);
                    set_flash('success', 'Thank you for sharing your story! It will appear on the homepage once reviewed by our team.');
                    redirect_to('user/reviews.php');
                }
            }
        }
    }

    $pets = $pdo->query('SELECT id, name, category FROM pets ORDER BY name ASC')->fetchAll();

    $rStmt = $pdo->prepare(
        'SELECT r.*, p.name AS pet_name
         FROM reviews r
         LEFT JOIN pets p ON p.id = r.pet_id
         WHERE r.user_id = :uid
         ORDER BY r.created_at DESC'
    );
    $rStmt->execute([':uid' => (int) $user['id']]);
    $myReviews = $rStmt->fetchAll();
} catch (Throwable $e) {
    $errors[] = $e->getMessage();
    $pets = [];
    $myReviews = [];
}

$pageTitle = 'Reviews & Feedback';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="pn-section pt-4">
    <div class="container">
        <div class="mb-3">
            <h1 class="h2 fw-bold pn-heading-font mb-1">Reviews & Feedback</h1>
            <p class="text-muted mb-0">Share your PetNest adoption or veterinary experience to inspire other families.</p>
        </div>

        <?php require_once __DIR__ . '/../includes/user_nav.php'; ?>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger pn-alert">
                <ul class="mb-0 ps-3">
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-5">
                <div class="pn-card p-4">
                    <h2 class="h5 fw-bold pn-heading-font mb-3"><i class="bi bi-star-fill text-warning me-2"></i>Write a Review</h2>
                    <form method="post" action="<?= e(app_url('user/reviews.php')) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="create">

                        <div class="mb-3">
                            <label class="form-label d-block">Your Rating *</label>
                            <div class="pn-star-picker d-flex gap-2">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <input type="radio" id="star_<?= $i ?>" name="rating" value="<?= $i ?>" <?= $i === 5 ? 'checked' : '' ?>>
                                    <label for="star_<?= $i ?>" data-value="<?= $i ?>" title="<?= $i ?> star<?= $i > 1 ? 's' : '' ?>">
                                        <i class="bi bi-star-fill"></i>
                                    </label>
                                <?php endfor; ?>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="review_type" class="form-label">Category</label>
                            <select id="review_type" name="review_type" class="form-select">
                                <?php foreach ($allowedTypes as $type): ?>
                                    <option value="<?= e($type) ?>"><?= e($type) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="pet_id" class="form-label">Related Pet (optional)</label>
                            <select id="pet_id" name="pet_id" class="form-select">
                                <option value="">None / General</option>
                                <?php foreach ($pets as $pet): ?>
                                    <option value="<?= (int) $pet['id'] ?>"><?= e((string) $pet['name']) ?> (<?= e((string) $pet['category']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="title" class="form-label">Headline *</label>
                            <input type="text" id="title" name="title" class="form-control" placeholder="e.g. Such a warm and smooth adoption!" required>
                        </div>

                        <div class="mb-4">
                            <label for="comment" class="form-label">Your Experience *</label>
                            <textarea id="comment" name="comment" rows="4" class="form-control" placeholder="Tell us how we did..." required></textarea>
                        </div>

                        <button type="submit" class="btn pn-btn-primary w-100">Submit Review</button>
                    </form>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="d-flex flex-column gap-3">
                    <?php if (!empty($myReviews)): ?>
                        <?php foreach ($myReviews as $rev): ?>
                            <div class="pn-card p-4">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                    <div>
                                        <div class="mb-1"><?= render_stars((int) $rev['rating']) ?></div>
                                        <h3 class="h5 fw-bold pn-heading-font mb-0"><?= e((string) $rev['title']) ?></h3>
                                    </div>
                                    <span class="pn-badge <?= e(status_badge_class((string) $rev['status'])) ?>"><?= e((string) $rev['status']) ?></span>
                                </div>
                                <p class="text-muted small mb-3"><?= e((string) $rev['comment']) ?></p>
                                <div class="d-flex justify-content-between align-items-center small">
                                    <span class="text-muted">
                                        <?= e((string) $rev['review_type']) ?>
                                        <?= !empty($rev['pet_name']) ? ' &middot; ' . e((string) $rev['pet_name']) : '' ?>
                                        &middot; <?= e(format_date((string) $rev['created_at'])) ?>
                                    </span>
                                    <form method="post" action="<?= e(app_url('user/reviews.php')) ?>" class="js-confirm-form" data-confirm="Delete this review?">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="review_id" value="<?= (int) $rev['id'] ?>">
                                        <button type="submit" class="btn btn-sm pn-btn-outline text-danger">Delete</button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="pn-empty-state">
                            <i class="bi bi-chat-heart fs-1 text-pink mb-2 d-block"></i>
                            <h3 class="h5 fw-bold">No reviews submitted yet</h3>
                            <p class="text-muted small mb-0">We would love to hear about your PetNest experience!</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
