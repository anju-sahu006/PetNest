<?php
/**
 * PetNest - Shared Helper Functions
 * PHP 8.4 compatible, XSS-safe, CSRF-protected, InfinityFree-ready.
 */

declare(strict_types=1);

if (!defined('PETNEST_APP')) {
    define('PETNEST_APP', true);
}

/**
 * Starts a hardened PHP session if not already active.
 */
function petnest_start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = (
        (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') ||
        (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') ||
        ((int) ($_SERVER['SERVER_PORT'] ?? 80) === 443)
    );

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_name('PETNESTSESSID');
    session_start();
}

/**
 * Returns the relative prefix from the current script back to the project root.
 * Works both at domain root (/) and inside subfolders (/petnest/).
 */
function base_prefix(): string
{
    $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $dir = trim(dirname($scriptName), '/');

    if ($dir === '' || $dir === '.') {
        return '';
    }

    $parts = explode('/', $dir);
    $lastSegment = strtolower(end($parts) ?: '');

    if ($lastSegment === 'user' || $lastSegment === 'admin') {
        return '../';
    }

    return '';
}

/**
 * Builds a relative URL for an internal page path (e.g., 'adopt.php').
 */
function app_url(string $path = ''): string
{
    $clean = ltrim($path, '/');
    return base_prefix() . $clean;
}

/**
 * Builds a relative URL for an asset file (e.g., 'css/style.css').
 */
function asset_url(string $path): string
{
    return app_url($path);
}

/**
 * Escapes output safely for HTML context (prevents XSS).
 */
function e(string|int|float|null $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Redirects safely to an internal page and stops execution.
 */
function redirect_to(string $path): never
{
    header('Location: ' . app_url($path));
    exit;
}

/**
 * Stores a one-time flash notification in the session.
 */
function set_flash(string $type, string $message): void
{
    petnest_start_session();
    $_SESSION['flash_messages'][] = [
        'type'    => in_array($type, ['success', 'danger', 'warning', 'info'], true) ? $type : 'info',
        'message' => $message,
    ];
}

/**
 * Retrieves and clears all flash notifications.
 *
 * @return array<int, array{type: string, message: string}>
 */
function get_flashes(): array
{
    petnest_start_session();
    $messages = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);
    return is_array($messages) ? $messages : [];
}

/**
 * Generates (or returns existing) CSRF token stored in the session.
 */
function csrf_token(): string
{
    petnest_start_session();
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Renders a hidden CSRF input field.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Verifies a submitted CSRF token using constant-time comparison.
 */
function verify_csrf(?string $token): bool
{
    petnest_start_session();
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    if (!is_string($sessionToken) || $sessionToken === '' || !is_string($token) || $token === '') {
        return false;
    }
    return hash_equals($sessionToken, $token);
}

/**
 * Checks whether the current HTTP request uses POST.
 */
function is_post(): bool
{
    return strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST';
}

/**
 * Formats age in months into a friendly human label.
 */
function format_pet_age(int $months): string
{
    if ($months < 1) {
        return 'Under 1 month';
    }
    if ($months < 12) {
        return $months . ($months === 1 ? ' month' : ' months');
    }
    $years = intdiv($months, 12);
    $rem = $months % 12;
    $label = $years . ($years === 1 ? ' year' : ' years');
    if ($rem > 0) {
        $label .= ' ' . $rem . ' mo';
    }
    return $label;
}

/**
 * Derives age_group enum value from age in months.
 */
function derive_age_group(int $months): string
{
    if ($months <= 6) {
        return 'Baby';
    }
    if ($months <= 24) {
        return 'Young';
    }
    if ($months <= 72) {
        return 'Adult';
    }
    return 'Senior';
}

/**
 * Formats a date string cleanly.
 */
function format_date(?string $date, string $format = 'M j, Y'): string
{
    if ($date === null || trim($date) === '') {
        return '—';
    }
    $dt = DateTimeImmutable::createFromFormat('Y-m-d', substr($date, 0, 10));
    if ($dt === false) {
        $ts = strtotime($date);
        return $ts !== false ? date($format, $ts) : e($date);
    }
    return $dt->format($format);
}

/**
 * Formats a MySQL TIME value (HH:MM:SS) to 12-hour display.
 */
function format_time(?string $time): string
{
    if ($time === null || trim($time) === '') {
        return '—';
    }
    $ts = strtotime('1970-01-01 ' . $time);
    return $ts !== false ? date('g:i A', $ts) : e($time);
}

/**
 * Returns a Bootstrap pastel badge class for common statuses.
 */
function status_badge_class(string $status): string
{
    return match (strtolower(trim($status))) {
        'available', 'approved', 'completed', 'confirmed', 'fully vaccinated', 'active' => 'pn-badge-mint',
        'pending', 'under review', 'scheduled', 'partially vaccinated', 'due soon' => 'pn-badge-yellow',
        'adopted', 'hidden' => 'pn-badge-lavender',
        'rejected', 'cancelled', 'withdrawn', 'overdue', 'inactive' => 'pn-badge-pink',
        default => 'pn-badge-cream',
    };
}

/**
 * Resolves a safe pet photo URL with case-insensitive Linux lookup
 * and graceful fallback placeholder.
 */
function pet_photo_url(?string $photoPath): string
{
    $fallback = asset_url('images/pets/default-pet.svg');
    $clean = trim((string) ($photoPath ?? ''));
    if ($clean === '') {
        return $fallback;
    }

    $clean = str_replace('\\', '/', rawurldecode($clean));
    $clean = ltrim($clean, '/');
    while (str_starts_with($clean, './')) {
        $clean = substr($clean, 2);
    }

    if ($clean === '' || str_contains($clean, '..')) {
        return $fallback;
    }

    // Support bare filenames stored in DB (e.g. "mochi.jpg")
    if (!str_contains($clean, '/')) {
        $clean = 'images/pets/' . $clean;
    }

    $rootDir = dirname(__DIR__);
    $fullDiskPath = $rootDir . '/' . $clean;
    if (is_file($fullDiskPath)) {
        return asset_url($clean);
    }

    // Case-insensitive match inside images/pets/ or images/ for Linux hosting (InfinityFree)
    $dirPart = dirname($clean);
    $filePart = basename($clean);
    if ($dirPart === 'images/pets' || $dirPart === 'images') {
        $scanDir = $rootDir . '/' . $dirPart;
        if (is_dir($scanDir)) {
            $entries = @scandir($scanDir);
            if (is_array($entries)) {
                $targetLower = strtolower($filePart);
                foreach ($entries as $entry) {
                    if ($entry === '.' || $entry === '..') {
                        continue;
                    }
                    if (strtolower($entry) === $targetLower && is_file($scanDir . '/' . $entry)) {
                        return asset_url($dirPart . '/' . $entry);
                    }
                }
            }
        }
    }

    return $fallback;
}

/**
 * Returns HTML attributes providing a loop-safe client-side fallback image.
 */
function pet_photo_fallback_attrs(): string
{
    $fallback = e(asset_url('images/pets/default-pet.svg'));
    return 'data-fallback="' . $fallback . '" onerror="if(!this.dataset.fbTried){this.dataset.fbTried=\'1\';this.src=this.dataset.fallback;}"';
}

/**
 * Validates and stores an uploaded pet photo securely inside images/pets/.
 * Returns ['ok' => bool, 'path' => ?string, 'error' => ?string].
 *
 * @param array<string, mixed> $file
 * @return array{ok: bool, path: ?string, error: ?string}
 */
function handle_pet_photo_upload(array $file, int $maxBytes = 2097152): array
{
    $errorCode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);

    if ($errorCode === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'path' => null, 'error' => null];
    }

    if ($errorCode !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'path' => null, 'error' => 'Photo upload failed. Please try another image file.'];
    }

    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0 || $size > $maxBytes) {
        return ['ok' => false, 'path' => null, 'error' => 'Image must be smaller than 2 MB.'];
    }

    $tmpPath = (string) ($file['tmp_name'] ?? '');
    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        return ['ok' => false, 'path' => null, 'error' => 'Invalid uploaded file.'];
    }

    $origName = (string) ($file['name'] ?? '');
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    if (!in_array($ext, $allowedExtensions, true)) {
        return ['ok' => false, 'path' => null, 'error' => 'Only JPG, PNG, WEBP, and GIF images are allowed.'];
    }

    $allowedMimeMap = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];

    $detectedMime = '';
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo !== false) {
            $mime = finfo_file($finfo, $tmpPath);
            if (is_string($mime)) {
                $detectedMime = $mime;
            }
        }
    } elseif (function_exists('mime_content_type')) {
        $mime = mime_content_type($tmpPath);
        if (is_string($mime)) {
            $detectedMime = $mime;
        }
    }

    if ($detectedMime === '' || !array_key_exists($detectedMime, $allowedMimeMap)) {
        return ['ok' => false, 'path' => null, 'error' => 'Uploaded file is not a valid image format.'];
    }

    $imageInfo = @getimagesize($tmpPath);
    if ($imageInfo === false) {
        return ['ok' => false, 'path' => null, 'error' => 'File could not be verified as an image.'];
    }

    $uploadDir = dirname(__DIR__) . '/images/pets';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
        return ['ok' => false, 'path' => null, 'error' => 'Upload folder is not writable on the server.'];
    }

    $safeExt = $allowedMimeMap[$detectedMime];
    $newName = 'pet_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $safeExt;
    $destination = $uploadDir . '/' . $newName;

    if (!move_uploaded_file($tmpPath, $destination)) {
        return ['ok' => false, 'path' => null, 'error' => 'Could not save the uploaded photo.'];
    }

    return ['ok' => true, 'path' => 'images/pets/' . $newName, 'error' => null];
}

/**
 * Renders 5-star HTML markup for a rating (1–5).
 */
function render_stars(int $rating): string
{
    $clamped = max(1, min(5, $rating));
    $html = '<span class="pn-stars" aria-label="' . e($clamped) . ' out of 5 stars">';
    for ($i = 1; $i <= 5; $i++) {
        $class = $i <= $clamped ? 'bi-star-fill text-warning' : 'bi-star text-muted opacity-50';
        $html .= '<i class="bi ' . $class . '"></i> ';
    }
    $html .= '</span>';
    return $html;
}

/**
 * Returns the active nav CSS class if current script matches.
 */
function nav_active(string $target): string
{
    $current = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    return $current === $target ? 'active' : '';
}

/**
 * Validates allowed enum value with fallback.
 *
 * @param array<int, string> $allowed
 */
function is_allowed_enum(string $value, array $allowed): bool
{
    return in_array($value, $allowed, true);
}

/**
 * Safe truncation for cards and summaries.
 */
function truncate_text(string $text, int $limit = 110): string
{
    $clean = trim($text);
    if (function_exists('mb_strlen') && function_exists('mb_substr')) {
        return mb_strlen($clean) > $limit ? rtrim(mb_substr($clean, 0, $limit - 1)) . '…' : $clean;
    }
    return strlen($clean) > $limit ? rtrim(substr($clean, 0, $limit - 1)) . '…' : $clean;
}
