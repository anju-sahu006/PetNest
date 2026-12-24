<?php
/**
 * PetNest Admin - Manage Adoption Applications
 * Approving an application updates pet adoption_status to 'Adopted'
 * inside a database transaction and notifies competing applications.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
$admin = require_admin();

$errors = [];
$allowedStatuses = ['Pending', 'Under Review', 'Approved', 'Rejected'];

try {
    $pdo = get_db();

    if (is_post()) {
        if (!verify_csrf($_POST['csrf_token'] ?? null)) {
            $errors[] = 'Session expired. Please refresh and try again.';
        } else {
            $appId = filter_input(INPUT_POST, 'application_id', FILTER_VALIDATE_INT) ?: 0;
            $newStatus = trim((string) ($_POST['status'] ?? ''));
            $adminNotes = trim((string) ($_POST['admin_notes'] ?? ''));

            if ($appId <= 0 || !in_array($newStatus, $allowedStatuses, true)) {
                $errors[] = 'Invalid application status update.';
            } else {
                $pdo->beginTransaction();

                $stmt = $pdo->prepare('SELECT * FROM adoption_applications WHERE id = :id LIMIT 1 FOR UPDATE');
                $stmt->execute([':id' => $appId]);
                $app = $stmt->fetch();

                if (!$app) {
                    $pdo->rollBack();
                    $errors[] = 'Application not found.';
                } else {
                    $uApp = $pdo->prepare(
                        'UPDATE adoption_applications
                         SET status = :status, admin_notes = :notes, reviewed_by = :reviewer, reviewed_at = NOW()
                         WHERE id = :id'
                    );
                    $uApp->execute([
                        ':status'   => $newStatus,
                        ':notes'    => $adminNotes !== '' ? $adminNotes : null,
                        ':reviewer' => (int) $admin['id'],
                        ':id'       => $appId,
                    ]);

                    $petId = (int) $app['pet_id'];

                    if ($newStatus === 'Approved') {
                        // Mark pet Adopted automatically
                        $uPet = $pdo->prepare("UPDATE pets SET adoption_status = 'Adopted' WHERE id = :pid");
                        $uPet->execute([':pid' => $petId]);

                        // Link pet's health/vaccine records to the new adoptive parent
                        $uVacc = $pdo->prepare('UPDATE vaccinations SET user_id = :uid WHERE pet_id = :pid AND user_id IS NULL');
                        $uVacc->execute([':uid' => (int) $app['user_id'], ':pid' => $petId]);

                        $uMed = $pdo->prepare('UPDATE medical_records SET user_id = :uid WHERE pet_id = :pid AND user_id IS NULL');
                        $uMed->execute([':uid' => (int) $app['user_id'], ':pid' => $petId]);

                        // Gracefully close competing active applications for this same pet
                        $uOthers = $pdo->prepare(
                            "UPDATE adoption_applications
                             SET status = 'Rejected',
                                 admin_notes = COALESCE(admin_notes, 'This pet has been matched with another loving family.'),
                                 reviewed_by = :reviewer,
                                 reviewed_at = NOW()
                             WHERE pet_id = :pid AND id <> :id AND status IN ('Pending', 'Under Review')"
                        );
                        $uOthers->execute([
                            ':reviewer' => (int) $admin['id'],
                            ':pid'      => $petId,
                            ':id'       => $appId,
                        ]);
                    } elseif ($newStatus === 'Under Review') {
                        $uPet = $pdo->prepare("UPDATE pets SET adoption_status = 'Pending' WHERE id = :pid AND adoption_status = 'Available'");
                        $uPet->execute([':pid' => $petId]);
                    } elseif ($newStatus === 'Rejected') {
                        // If no other approved/under-review applications exist, make pet Available again
                        $otherActive = $pdo->prepare(
                            "SELECT COUNT(*) FROM adoption_applications
                             WHERE pet_id = :pid AND status IN ('Approved', 'Under Review')"
                        );
                        $otherActive->execute([':pid' => $petId]);
                        if ((int) $otherActive->fetchColumn() === 0) {
                            $uPet = $pdo->prepare("UPDATE pets SET adoption_status = 'Available' WHERE id = :pid AND adoption_status = 'Pending'");
                            $uPet->execute([':pid' => $petId]);
                        }
                    }

                    $pdo->commit();
                    set_flash('success', 'Application #' . $appId . ' updated to ' . $newStatus . '.');
                    redirect_to('admin/manage-adoptions.php');
                }
            }
        }
    }

    $filterStatus = trim((string) ($_GET['status'] ?? ''));
    $sql = 'SELECT a.*, u.full_name, u.email, p.name AS pet_name, p.breed, p.photo_path, p.adoption_status AS pet_status
            FROM adoption_applications a
            INNER JOIN users u ON u.id = a.user_id
            INNER JOIN pets p ON p.id = a.pet_id';
    $params = [];
    if ($filterStatus !== '' && in_array($filterStatus, array_merge($allowedStatuses, ['Withdrawn']), true)) {
        $sql .= ' WHERE a.status = :status';
        $params[':status'] = $filterStatus;
    }
    $sql .= " ORDER BY CASE a.status WHEN 'Pending' THEN 1 WHEN 'Under Review' THEN 2 WHEN 'Approved' THEN 3 ELSE 4 END, a.created_at DESC";

    $listStmt = $pdo->prepare($sql);
    $listStmt->execute($params);
    $applications = $listStmt->fetchAll();
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $errors[] = $e->getMessage();
    $applications = [];
    $filterStatus = '';
}

$pageTitle = 'Manage Adoptions';
$adminHeading = 'Adoption Applications';
$adminSubheading = 'Review, approve, or decline applications and update pet availability automatically';
require_once __DIR__ . '/../includes/admin_header.php';
?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger pn-alert"><?= e(implode(' ', $errors)) ?></div>
<?php endif; ?>

<div class="d-flex flex-wrap gap-2 mb-4">
    <?php foreach (['' => 'All', 'Pending' => 'Pending', 'Under Review' => 'Under Review', 'Approved' => 'Approved', 'Rejected' => 'Rejected', 'Withdrawn' => 'Withdrawn'] as $val => $label): ?>
        <a href="<?= e(app_url('admin/manage-adoptions.php' . ($val !== '' ? '?status=' . urlencode($val) : ''))) ?>"
           class="btn btn-sm <?= $filterStatus === $val ? 'pn-btn-primary' : 'pn-btn-cream' ?>">
            <?= e($label) ?>
        </a>
    <?php endforeach; ?>
</div>

<?php if (!empty($applications)): ?>
    <div class="d-flex flex-column gap-3">
        <?php foreach ($applications as $app): ?>
            <div class="pn-card p-4">
                <div class="row g-3">
                    <div class="col-auto">
                        <img src="<?= e(pet_photo_url((string) $app['photo_path'])) ?>" alt="<?= e((string) $app['pet_name']) ?>" class="pn-admin-thumb" style="width:76px;height:76px;" <?= pet_photo_fallback_attrs() ?>>
                    </div>
                    <div class="col-lg">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                            <h2 class="h5 fw-bold pn-heading-font mb-0"><?= e((string) $app['pet_name']) ?></h2>
                            <span class="pn-badge <?= e(status_badge_class((string) $app['status'])) ?>"><?= e((string) $app['status']) ?></span>
                            <span class="pn-badge pn-badge-cream">Pet: <?= e((string) $app['pet_status']) ?></span>
                        </div>
                        <div class="small text-muted mb-2">
                            <strong><?= e((string) $app['full_name']) ?></strong> (<?= e((string) $app['email']) ?>) &middot; <?= e((string) $app['applicant_phone']) ?> &middot; <?= e(format_date((string) $app['created_at'])) ?>
                        </div>
                        <div class="small mb-2">
                            <strong>Home:</strong> <?= e((string) $app['housing_type']) ?>, <?= (int) $app['household_members'] ?> members, <?= e((string) $app['experience_level']) ?>
                            <?= !empty($app['has_other_pets']) ? ' &middot; Other pets: ' . e((string) ($app['other_pets_details'] ?: 'Yes')) : '' ?>
                        </div>
                        <div class="small text-muted mb-2"><strong>Address:</strong> <?= e((string) $app['applicant_address']) ?></div>
                        <div class="p-2 px-3 rounded-3 bg-cream small">
                            <strong>Reason:</strong> <?= e((string) $app['reason_for_adoption']) ?>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <form method="post" action="<?= e(app_url('admin/manage-adoptions.php')) ?>" class="d-flex flex-column gap-2">
                            <?= csrf_field() ?>
                            <input type="hidden" name="application_id" value="<?= (int) $app['id'] ?>">
                            <select name="status" class="form-select form-select-sm">
                                <?php foreach ($allowedStatuses as $st): ?>
                                    <option value="<?= e($st) ?>" <?= $app['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <textarea name="admin_notes" rows="2" class="form-control form-control-sm" placeholder="Optional note for applicant..."><?= e((string) ($app['admin_notes'] ?? '')) ?></textarea>
                            <button type="submit" class="btn pn-btn-primary btn-sm">Update Application</button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="pn-empty-state">
        <p class="text-muted mb-0">No adoption applications found for this filter.</p>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
