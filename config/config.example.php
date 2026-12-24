<?php
/**
 * PetNest - Private Database Configuration Template
 *
 * INSTRUCTIONS:
 * 1. Copy this file to config/config.php (OR place it outside your public
 *    htdocs folder as ../petnest_config.php if your host permits).
 * 2. Replace all placeholders below with your actual MySQL credentials
 *    provided by InfinityFree (Control Panel -> MySQL Databases).
 * 3. NEVER commit config/config.php with real passwords to GitHub.
 */

declare(strict_types=1);

return [
    // InfinityFree uses a host like sqlXXX.infinityfree.com (NOT localhost)
    'db_host'    => 'YOUR_MYSQL_HOSTNAME',
    'db_port'    => '3306',
    'db_name'    => 'YOUR_DATABASE_NAME',
    'db_user'    => 'YOUR_DATABASE_USERNAME',
    'db_pass'    => 'YOUR_DATABASE_PASSWORD',
    'db_charset' => 'utf8mb4',

    // Application settings
    'app_name'   => 'PetNest',
    'app_env'    => 'production', // Use 'development' only while debugging safely
    'timezone'   => 'Asia/Kolkata',
    'max_upload_bytes' => 2 * 1024 * 1024, // 2 MB
];
