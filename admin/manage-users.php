<?php
/**
 * PetNest Admin - Manage Registered Users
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
            $targetId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT) ?: 0;
            $newRole = trim((string) ($_POST['role'] ?? 'user'));
            $newStatus = trim((string) ($_POST['status'] ?? 'active'));

            if ($targetId === (int) $admin['id']) {
                $errors[] = 'You cannot change your own role or deactivate your currently logged-in administrator account.';
            } elseif ($targetId > 0 && in_array($newRole, ['user', 'admin'], true) && in_array($newStatus, ['active', 'inactive'], true)) {
                $uStmt = $pdo->prepare('UPDATE users SET role = :role, status = :status WHERE id = :id');
                $uStmt->execute([
                    ':role'   => $newRole,
                    ':status' => $newStatus,
                    ':id'     => $targetId,
                ]);
                set_flash('success', 'User account updated.');
                redirect_to('admin/manage-users.php');
            }
        }
    }

    $users = $pdo->query(
        'SELECT u.id, u.full_name, u.email, u.phone, u.city, u.role, u.status, u.created_at,
                (SELECT COUNT(*) FROM adoption_applications a WHERE a.user_id = u.id) AS app_count,
                (SELECT COUNT(*) FROM appointments ap WHERE ap.user_id = u.id) AS appt_count
         FROM users u
         ORDER BY u.created_at DESC'
    )->fetchAll();
} catch (Throwable $e) {
    $errors[] = $e->getMessage();
    $users = [];
}

$pageTitle = 'Manage Users';
$adminHeading = 'Registered Users';
$adminSubheading = 'View community members, activity totals, roles, and account status';
require_once __DIR__ . '/../includes/admin_header.php';
?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger pn-alert"><?= e(implode(' ', $errors)) ?></div>
<?php endif; ?>

<div class="pn-table-wrap">
    <div class="p-4 pb-2">
        <h2 class="h5 fw-bold pn-heading-font mb-0">Community Directory (<?= count($users) ?>)</h2>
    </div>
    <div class="table-responsive">
        <table class="table pn-table">
            <thead>
                <tr>
                    <th>Member</th>
                    <th>Contact</th>
                    <th>Activity</th>
                    <th>Joined</th>
                    <th>Role & Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td>
                            <div class="fw-bold"><?= e((string) $u['full_name']) ?></div>
                            <small class="text-muted"><?= e((string) $u['email']) ?></small>
                        </td>
                        <td class="small">
                            <div><?= e((string) ($u['phone'] ?: '—')) ?></div>
                            <small class="text-muted"><?= e((string) ($u['city'] ?: '')) ?></small>
                        </td>
                        <td class="small">
                            <span class="pn-badge pn-badge-pink"><?= (int) $u['app_count'] ?> apps</span>
                            <span class="pn-badge pn-badge-mint"><?= (int) $u['appt_count'] ?> visits</span>
                        </td>
                        <td class="small"><?= e(format_date((string) $u['created_at'])) ?></td>
                        <td style="min-width:250px;">
                            <?php if ((int) $u['id'] === (int) $admin['id']): ?>
                                <span class="pn-badge pn-badge-lavender">Current Admin (You)</span>
                            <?php else: ?>
                                <form method="post" action="<?= e(app_url('admin/manage-users.php')) ?>" class="d-flex gap-2">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                                    <select name="role" class="form-select form-select-sm">
                                        <option value="user" <?= $u['role'] === 'user' ? 'selected' : '' ?>>User</option>
                                        <option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                                    </select>
                                    <select name="status" class="form-select form-select-sm">
                                        <option value="active" <?= $u['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                                        <option value="inactive" <?= $u['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                                    </select>
                                    <button type="submit" class="btn btn-sm pn-btn-lavender">Save</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
