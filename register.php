<?php
/**
 * PetNest - User Registration
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect_to(is_admin() ? 'admin/dashboard.php' : 'user/dashboard.php');
}

$errors = [];

if (is_post()) {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Your form session expired. Please refresh and try again.';
    }

    $fullName = trim((string) ($_POST['full_name'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $city = trim((string) ($_POST['city'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirmPassword = (string) ($_POST['password_confirm'] ?? '');

    if (strlen($fullName) < 2 || strlen($fullName) > 120) {
        $errors[] = 'Please enter your full name (2–120 characters).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    }
    if ($password !== $confirmPassword) {
        $errors[] = 'Password and confirm password do not match.';
    }

    if (empty($errors)) {
        try {
            $pdo = get_db();

            // Prevent duplicate email registrations
            $dupStmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
            $dupStmt->execute([':email' => $email]);
            if ($dupStmt->fetch()) {
                $errors[] = 'An account with that email address already exists. Please log in instead.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $insStmt = $pdo->prepare(
                    "INSERT INTO users (full_name, email, password_hash, phone, city, role, status)
                     VALUES (:full_name, :email, :password_hash, :phone, :city, 'user', 'active')"
                );
                $insStmt->execute([
                    ':full_name'     => $fullName,
                    ':email'         => $email,
                    ':password_hash' => $hash,
                    ':phone'         => $phone !== '' ? $phone : null,
                    ':city'          => $city !== '' ? $city : null,
                ]);

                $newUserId = (int) $pdo->lastInsertId();
                login_user([
                    'id'        => $newUserId,
                    'full_name' => $fullName,
                    'role'      => 'user',
                ]);

                set_flash('success', 'Welcome to PetNest, ' . $fullName . '! Your account is ready.');
                redirect_to('user/dashboard.php');
            }
        } catch (Throwable $e) {
            $errors[] = $e->getMessage();
        }
    }
}

$pageTitle = 'Create Account';
require_once __DIR__ . '/includes/header.php';
?>

<section class="pn-auth-shell">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-10 col-xl-9">
                <div class="pn-auth-card">
                    <div class="row g-0">
                        <div class="col-md-5 pn-auth-side pn-paw-pattern">
                            <div>
                                <span class="pn-badge pn-badge-cream mb-3"><i class="bi bi-stars text-pink"></i> Join Our Family</span>
                                <h1 class="h2 fw-bold pn-heading-font mb-3">A Cozy Place for Pet Lovers</h1>
                                <p class="text-muted small mb-0">
                                    Register to apply for pet adoptions, track application status live, schedule veterinary care, and keep every vaccine record safely organized.
                                </p>
                            </div>
                            <div class="mt-4">
                                <img src="<?= e(pet_photo_url('images/pets/mochi.jpg')) ?>"
                                     alt="Friendly puppy at PetNest"
                                     class="img-fluid rounded-4 shadow border border-4 border-white"
                                     style="aspect-ratio:1/1;object-fit:cover;max-height:220px;width:100%;"
                                     <?= pet_photo_fallback_attrs() ?>>
                            </div>
                        </div>

                        <div class="col-md-7 p-4 p-lg-5">
                            <h2 class="h3 fw-bold pn-heading-font mb-1">Create Your Account</h2>
                            <p class="text-muted small mb-4">Already have an account? <a href="<?= e(app_url('login.php')) ?>" class="fw-bold">Log in here</a>.</p>

                            <?php if (!empty($errors)): ?>
                                <div class="alert alert-danger pn-alert">
                                    <ul class="mb-0 ps-3">
                                        <?php foreach ($errors as $err): ?>
                                            <li><?= e($err) ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>

                            <div class="alert alert-danger pn-alert d-none" id="passwordMismatch"></div>

                            <form method="post" action="<?= e(app_url('register.php')) ?>" id="registerForm" novalidate>
                                <?= csrf_field() ?>
                                <div class="row g-3">
                                    <div class="col-12">
                                        <label for="full_name" class="form-label">Full Name *</label>
                                        <input type="text" id="full_name" name="full_name" class="form-control"
                                               value="<?= e((string) ($_POST['full_name'] ?? '')) ?>" placeholder="Your full name" required>
                                    </div>
                                    <div class="col-12">
                                        <label for="email" class="form-label">Email Address *</label>
                                        <input type="email" id="email" name="email" class="form-control"
                                               value="<?= e((string) ($_POST['email'] ?? '')) ?>" placeholder="you@example.com" required>
                                    </div>
                                    <div class="col-sm-6">
                                        <label for="phone" class="form-label">Phone (optional)</label>
                                        <input type="text" id="phone" name="phone" class="form-control"
                                               value="<?= e((string) ($_POST['phone'] ?? '')) ?>" placeholder="+91 ...">
                                    </div>
                                    <div class="col-sm-6">
                                        <label for="city" class="form-label">City (optional)</label>
                                        <input type="text" id="city" name="city" class="form-control"
                                               value="<?= e((string) ($_POST['city'] ?? '')) ?>" placeholder="e.g. Jaipur">
                                    </div>
                                    <div class="col-sm-6">
                                        <label for="password" class="form-label">Password *</label>
                                        <div class="input-group">
                                            <input type="password" id="password" name="password" class="form-control" minlength="8" placeholder="8+ characters" required>
                                            <button type="button" class="btn pn-btn-cream js-toggle-password" data-target="#password" aria-label="Toggle password">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="col-sm-6">
                                        <label for="password_confirm" class="form-label">Confirm Password *</label>
                                        <input type="password" id="password_confirm" name="password_confirm" class="form-control" minlength="8" placeholder="Repeat password" required>
                                    </div>
                                    <div class="col-12 d-grid mt-2">
                                        <button type="submit" class="btn pn-btn-primary btn-lg">
                                            <i class="bi bi-stars me-2"></i>Create My PetNest Account
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
