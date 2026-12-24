<?php
/**
 * PetNest - Database Connection Loader (PDO)
 *
 * Looks for private credentials in the following order:
 *   1. Outside web root: ../../petnest_config.php (most secure on shared hosting)
 *   2. Local private config: config/config.php
 *   3. Environment variables: PETNEST_DB_HOST, PETNEST_DB_NAME, etc.
 *
 * Do NOT hardcode real InfinityFree passwords in this file.
 */

declare(strict_types=1);

if (!defined('PETNEST_APP')) {
    define('PETNEST_APP', true);
}

/**
 * Loads configuration array cleanly without exposing secrets.
 *
 * @return array<string, mixed>
 */
function petnest_load_config(): array
{
    $candidates = [
        dirname(__DIR__, 2) . '/petnest_config.php',
        __DIR__ . '/config.php',
    ];

    foreach ($candidates as $path) {
        if (is_file($path) && is_readable($path)) {
            $loaded = require $path;
            if (is_array($loaded)) {
                return $loaded;
            }
        }
    }

    return [
        'db_host'          => getenv('PETNEST_DB_HOST') ?: 'YOUR_MYSQL_HOSTNAME',
        'db_port'          => getenv('PETNEST_DB_PORT') ?: '3306',
        'db_name'          => getenv('PETNEST_DB_NAME') ?: 'YOUR_DATABASE_NAME',
        'db_user'          => getenv('PETNEST_DB_USER') ?: 'YOUR_DATABASE_USERNAME',
        'db_pass'          => getenv('PETNEST_DB_PASS') ?: 'YOUR_DATABASE_PASSWORD',
        'db_charset'       => 'utf8mb4',
        'app_name'         => 'PetNest',
        'app_env'          => getenv('PETNEST_APP_ENV') ?: 'production',
        'timezone'         => 'Asia/Kolkata',
        'max_upload_bytes' => 2 * 1024 * 1024,
    ];
}

$petnestConfig = petnest_load_config();
date_default_timezone_set((string) ($petnestConfig['timezone'] ?? 'UTC'));

/**
 * Returns a shared PDO instance for database queries.
 */
function get_db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $cfg = petnest_load_config();
    $host = trim((string) ($cfg['db_host'] ?? ''));
    $port = trim((string) ($cfg['db_port'] ?? '3306'));
    $name = trim((string) ($cfg['db_name'] ?? ''));
    $user = trim((string) ($cfg['db_user'] ?? ''));
    $pass = (string) ($cfg['db_pass'] ?? '');
    $charset = preg_replace('/[^a-zA-Z0-9_]/', '', (string) ($cfg['db_charset'] ?? 'utf8mb4')) ?: 'utf8mb4';

    if (
        $host === '' ||
        $name === '' ||
        $user === '' ||
        str_starts_with($host, 'YOUR_') ||
        str_starts_with($name, 'YOUR_') ||
        str_starts_with($user, 'YOUR_')
    ) {
        throw new RuntimeException(
            'Database credentials are not configured yet. Please copy config/config.example.php to config/config.php and enter your MySQL hosting details.'
        );
    }

    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', $host, $port, $name, $charset);

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, $user, $pass, $options);
    } catch (PDOException $e) {
        error_log('[PetNest DB Error] ' . $e->getMessage());
        $isDev = (($cfg['app_env'] ?? 'production') === 'development');
        $message = $isDev
            ? 'Database connection failed: ' . $e->getMessage()
            : 'We could not connect to the PetNest database right now. Please check your hosting database configuration and try again shortly.';
        throw new RuntimeException($message, 0, $e);
    }

    return $pdo;
}
