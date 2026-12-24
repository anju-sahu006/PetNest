<?php
/**
 * PetNest - User Profile & Password Settings
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
$user = require_login();

$errors = [];

if (is_post()) {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Session expired. Please refresh and try again.';
    } else {
        $action = (string) ($_POST['action'] ?? 'profile');
        try {
            $pdo = get_db();

            if ($action === 'profile') {
                $fullName = trim((string) ($_POST['full_name'] ?? ''));
                $phone = trim((string) ($_POST['phone'] ?? ''));
                $address = trim((string) ($_POST['address'] ?? ''));
                $city = trim((string) ($_POST['city'] ?? ''));
                $bio = trim((string) ($_POST['bio'] ?? ''));

                if (strlen($fullName) < 2 || strlen($fullName) > 120) {
                    $errors[] = 'Please enter a valid full name.';
                }

                if (empty($errors)) {
                    $stmt = $pdo->prepare(
                        'UPDATE users
                         SET full_name = :full_name, phone = :phone, address = :address, city = :city, bio = :bio
                         WHERE id = :id'
                    );
                    $stmt->execute([
                        ':full_name' => $fullName,
                        ':phone'     => $phone !== '' ? $phone : null,
                        ':address'   => $address !== '' ? $address : null,
                        ':city'      => $city !== '' ? $city : null,
                        ':bio'       => $bio !== '' ? $bio : null,
                        ':id'        => (int) $user['id'],
                    ]);
                    set_flash('success', 'Your profile details have been updated.');
                    redirect_to('user/profile.php');
                }
            } elseif ($action === 'password') {
                $currentPwd = (string) ($_POST['current_password'] ?? '');
                $newPwd = (string) ($_POST['new_password'] ?? '');
                $confirmPwd = (string) ($_POST['confirm_password'] ?? '');

                $pStmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = :id LIMIT 1');
                $pStmt->execute([':id' => (int) $user['id']]);
                $hashRow = $pStmt->fetch();

                if (!$hashRow || !password_verify($currentPwd, (string) $hashRow['password_hash'])) {
                    $errors[] = 'Your current password is incorrect.';
                }
                if (strlen($newPwd) < 8) {
                    $errors[] = 'Your new password must be at least 8 characters long.';
                }
                if ($newPwd !== $confirmPwd) {
                    $errors[] = 'New password and confirmation do not match.';
                }

                if (empty($errors)) {
                    $newHash = password_hash($newPwd, PASSWORD_DEFAULT);
                    $uStmt = $pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
                    $uStmt->execute([
                        ':hash' => $newHash,
                        ':id'   => (int) $user['id'],
                    ]);
                    set_flash('success', 'Your password has been updated securely.');
                    redirect_to('user/profile.php');
                }
            }
        } catch (Throwable $e) {
            $errors[] = $e->getMessage();
        }
    }
}

$pageTitle = 'My Profile';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="pn-section pt-4">
    <div class="container">
        <div class="mb-3">
            <h1 class="h2 fw-bold pn-heading-font mb-1">Profile Settings</h1>
            <p class="text-muted mb-0">Keep your contact details and account security up to date.</p>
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
            <div class="col-lg-7">
                <div class="pn-card p-4 p-lg-5">
                    <h2 class="h5 fw-bold pn-heading-font mb-4"><i class="bi bi-person-heart text-pink me-2"></i>Personal Information</h2>
                    <form method="post" action="<?= e(app_url('user/profile.php')) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="profile">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="full_name" class="form-label">Full Name *</label>
                                <input type="text" id="full_name" name="full_name" class="form-control" value="<?= e((string) $user['full_name']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email Address</label>
                                <input type="email" class="form-control bg-light" value="<?= e((string) $user['email']) ?>" disabled>
                            </div>
                            <div class="col-md-6">
                                <label for="phone" class="form-label">Phone Number</label>
                                <input type="text" id="phone" name="phone" class="form-control" value="<?= e((string) ($user['phone'] ?? '')) ?>">
                            </div>
                            <div class="col-md-6">
                                <label for="city" class="form-label">City</label>
                                <input type="text" id="city" name="city" class="form-control" value="<?= e((string) ($user['city'] ?? '')) ?>">
                            </div>
                            <div class="col-12">
                                <label for="address" class="form-label">Address</label>
                                <input type="text" id="address" name="address" class="form-control" value="<?= e((string) ($user['address'] ?? '')) ?>">
                            </div>
                            <div class="col-12">
                                <label for="bio" class="form-label">Short Bio / About Your Home</label>
                                <textarea id="bio" name="bio" rows="3" class="form-control"><?= e((string) ($user['bio'] ?? '')) ?></textarea>
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn pn-btn-primary">Save Profile Changes</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="pn-card p-4 p-lg-5">
                    <h2 class="h5 fw-bold pn-heading-font mb-4"><i class="bi bi-shield-lock text-lavender me-2"></i>Change Password</h2>
                    <form method="post" action="<?= e(app_url('user/profile.php')) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="password">
                        <div class="mb-3">
                            <label for="current_password" class="form-label">Current Password *</label>
                            <input type="password" id="current_password" name="current_password" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label for="new_password" class="form-label">New Password *</label>
                            <input type="password" id="new_password" name="new_password" class="form-control" minlength="8" placeholder="At least 8 characters" required>
                        </div>
                        <div class="mb-4">
                            <label for="confirm_password" class="form-label">Confirm New Password *</label>
                            <input type="password" id="confirm_password" name="confirm_password" class="form-control" minlength="8" required>
                        </div>
                        <button type="submit" class="btn pn-btn-lavender w-100">Update Password</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
