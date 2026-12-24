<?php
/**
 * PetNest - Logout Handler
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (is_post()) {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        set_flash('warning', 'Session check failed. Please try logging out again.');
        redirect_to('index.php');
    }
    logout_user();
    petnest_start_session();
    set_flash('info', 'You have been logged out safely. Come visit our furry friends anytime!');
    redirect_to('index.php');
}

// Non-POST fallback redirects gently without CSRF logout risk
redirect_to('index.php');
