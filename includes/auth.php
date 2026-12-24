<?php
/**
 * PetNest - Authentication & Role-Based Access Control
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/db.php';
require_once __DIR__ . '/functions.php';

petnest_start_session();

/**
 * Checks whether a user is logged in.
 */
function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']) && is_numeric($_SESSION['user_id']);
}

/**
 * Returns current logged-in user row or null.
 * Refreshes user data once per request from the database to enforce active status & roles.
 *
 * @return array<string, mixed>|null
 */
function current_user(): ?array
{
    static $cached = false;
    static $user = null;

    if ($cached) {
        return $user;
    }
    $cached = true;

    if (!is_logged_in()) {
        return null;
    }

    try {
        $pdo = get_db();
        $stmt = $pdo->prepare(
            'SELECT id, full_name, email, phone, address, city, role, bio, status, created_at
             FROM users
             WHERE id = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => (int) $_SESSION['user_id']]);
        $row = $stmt->fetch();

        if (!$row || ($row['status'] ?? 'inactive') !== 'active') {
            logout_user();
            return null;
        }

        $_SESSION['user_name'] = (string) $row['full_name'];
        $_SESSION['user_role'] = (string) $row['role'];
        $user = $row;
        return $user;
    } catch (Throwable $e) {
        return null;
    }
}

/**
 * Checks whether the current user has administrator role.
 */
function is_admin(): bool
{
    $user = current_user();
    return $user !== null && ($user['role'] ?? '') === 'admin';
}

/**
 * Logs in a verified user row and regenerates the session ID.
 *
 * @param array<string, mixed> $userRow
 */
function login_user(array $userRow): void
{
    petnest_start_session();
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $userRow['id'];
    $_SESSION['user_name'] = (string) $userRow['full_name'];
    $_SESSION['user_role'] = (string) $userRow['role'];
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/**
 * Clears session and cookie cleanly.
 */
function logout_user(): void
{
    petnest_start_session();
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            (bool) $params['secure'],
            (bool) $params['httponly']
        );
    }

    session_destroy();
}

/**
 * Requires a logged-in user; redirects guests to login.php.
 */
function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        set_flash('warning', 'Please log in to continue to your PetNest account.');
        $next = urlencode((string) ($_SERVER['REQUEST_URI'] ?? ''));
        redirect_to('login.php' . ($next !== '' ? '?next=' . $next : ''));
    }
    return $user;
}

/**
 * Requires an administrator account; blocks regular users and guests.
 */
function require_admin(): array
{
    $user = require_login();
    if (($user['role'] ?? '') !== 'admin') {
        set_flash('danger', 'Administrator privileges are required to view that page.');
        redirect_to('user/dashboard.php');
    }
    return $user;
}
