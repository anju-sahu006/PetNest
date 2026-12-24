<?php
/**
 * PetNest - User & Admin Login
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect_to(is_admin() ? 'admin/dashboard.php' : 'user/dashboard.php');
}

$errors = [];
$nextRaw = trim((string) ($_GET['next'] ?? $_POST['next'] ?? ''));

// Only allow safe internal relative redirects
function safe_next_path(string $next): string
{
    if ($next === '' || str_contains($next, '://') || str_starts_with($next, '//') || str_contains($next, "\n")) {
        return '';
    }
    $clean = ltrim($next, '/');
    // Handle subfolder prefix if captured from REQUEST_URI
    if (preg_match('#(?:^|/)((?:pet-details|adopt|index)\.php(?:\?[^\#]*)?|(?:user|admin)/[a-z0-9_-]+\.php(?:\?[^\#]*)?)$#i', $clean, $m)) {
        return $m[1];
    }
    return '';
}

$nextPath = safe_next_path($nextRaw);

if (is_post()) {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Your form session expired. Please refresh and try again.';
    }

    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $errors[] = 'Please enter a valid email address and password.';
    }

    if (empty($errors)) {
        try {
            $pdo = get_db();
            $stmt = $pdo->prepare(
                'SELECT id, full_name, email, password_hash, role, status
                 FROM users
                 WHERE email = :email
                 LIMIT 1'
            );
            $stmt->execute([':email' => $email]);
            $userRow = $stmt->fetch();

            if (!$userRow || !password_verify($password, (string) $userRow['password_hash'])) {
                $errors[] = 'Incorrect email address or password. Please try again.';
            } elseif (($userRow['status'] ?? 'inactive') !== 'active') {
                $errors[] = 'Your account is currently inactive. Please contact PetNest support.';
            } else {
                login_user($userRow);
                set_flash('success', 'Welcome back, ' . $userRow['full_name'] . '!');

                if ($nextPath !== '') {
                    redirect_to($nextPath);
                }
                redirect_to(($userRow['role'] ?? 'user') === 'admin' ? 'admin/dashboard.php' : 'user/dashboard.php');
            }
        } catch (Throwable $e) {
            $errors[] = $e->getMessage();
        }
    }
}

$pageTitle = 'Log In';
require_once __DIR__ . '/includes/header.php';
?>

<section class="pn-auth-shell">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-10 col-xl-8">
                <div class="pn-auth-card">
                    <div class="row g-0">
                        <div class="col-md-5 pn-auth-side pn-paw-pattern">
                            <div>
                                <span class="pn-badge pn-badge-cream mb-3"><i class="bi bi-heart-fill text-pink"></i> Welcome Back</span>
                                <h1 class="h2 fw-bold pn-heading-font mb-3">Ready for More Wagging Tails?</h1>
                                <p class="text-muted small mb-0">
                                    Sign in to check your adoption application status, manage veterinary appointments, or care for pets inside PetNest.
                                </p>
                            </div>
                            <div class="mt-4">
                                <img src="<?= e(pet_photo_url('images/pets/luna.jpg')) ?>"
                                     alt="Sweet cat Luna at PetNest"
                                     class="img-fluid rounded-4 shadow border border-4 border-white"
                                     style="aspect-ratio:1/1;object-fit:cover;max-height:220px;width:100%;"
                                     <?= pet_photo_fallback_attrs() ?>>
                            </div>
                        </div>

                        <div class="col-md-7 p-4 p-lg-5 d-flex flex-column justify-content-center">
                            <h2 class="h3 fw-bold pn-heading-font mb-1">Log In to PetNest</h2>
                            <p class="text-muted small mb-4">New to PetNest? <a href="<?= e(app_url('register.php')) ?>" class="fw-bold">Create a free account</a>.</p>

                            <?php if (!empty($errors)): ?>
                                <div class="alert alert-danger pn-alert">
                                    <ul class="mb-0 ps-3">
                                        <?php foreach ($errors as $err): ?>
                                            <li><?= e($err) ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>

                            <form method="post" action="<?= e(app_url('login.php')) ?>" novalidate>
                                <?= csrf_field() ?>
                                <?php if ($nextPath !== ''): ?>
                                    <input type="hidden" name="next" value="<?= e($nextPath) ?>">
                                <?php endif; ?>
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email Address</label>
                                    <input type="email" id="email" name="email" class="form-control"
                                           value="<?= e((string) ($_POST['email'] ?? '')) ?>" placeholder="you@example.com" required autofocus>
                                </div>
                                <div class="mb-4">
                                    <label for="password" class="form-label">Password</label>
                                    <div class="input-group">
                                        <input type="password" id="password" name="password" class="form-control" placeholder="Enter your password" required>
                                        <button type="button" class="btn pn-btn-cream js-toggle-password" data-target="#password" aria-label="Toggle password">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="d-grid">
                                    <button type="submit" class="btn pn-btn-primary btn-lg">
                                        <i class="bi bi-box-arrow-in-right me-2"></i>Log In
                                    </button>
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
