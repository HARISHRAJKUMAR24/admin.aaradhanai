<?php

// ==========================================
// TIMEZONE
// ==========================================

date_default_timezone_set('Asia/Kolkata');

// ==========================================
// APPLICATION CONFIGURATION
// ==========================================

define('ADMIN_URL', 'http://localhost/admin.aaradhanai.in');
define('SITE_NAME', 'AARADHANAI');

// ==========================================
// DATABASE CONFIGURATION
// ==========================================

define('DB_HOST', 'localhost');
define('DB_NAME', 'aaradhanai');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// ==========================================
// AUTHENTICATION CONFIGURATION
// ==========================================

define('AUTH_COOKIE_NAME', 'aaradhanai_admin_token');
define('STAFF_COOKIE_NAME', 'aaradhanai_staff_token');
define('CSRF_COOKIE_NAME', 'aaradhanai_csrf_token');

define('TOKEN_LIFETIME_SECONDS', 60 * 60 * 2);

define(
    'APP_SECRET_KEY',
    'Aaradhanai_Murugan_Vel_Secure_Key_2026_!@#'
);

// ==========================================
// ASTRO API ENCRYPTION CONFIGURATION
// ==========================================

// Derive a stable 32-byte encryption key.
// Do not change the APP_SECRET_KEY after saving API keys.

define(
    'ASTRO_ENCRYPTION_KEY',
    base64_encode(
        hash_hmac(
            'sha256',
            'aaradhanai-astro-api-encryption-v1',
            APP_SECRET_KEY,
            true
        )
    )
);

// ==========================================
// DATABASE CONNECTION
// ==========================================

try {

    $dsn = "mysql:host=" . DB_HOST
        . ";dbname=" . DB_NAME
        . ";charset=" . DB_CHARSET;

    $options = [
        PDO::ATTR_ERRMODE =>
        PDO::ERRMODE_EXCEPTION,

        PDO::ATTR_DEFAULT_FETCH_MODE =>
        PDO::FETCH_ASSOC,

        PDO::ATTR_EMULATE_PREPARES =>
        false
    ];

    $db = new PDO($dsn,
        DB_USER,
        DB_PASS,
        $options
    );
} catch (PDOException $e) {

    error_log(
        'Database connection failed: ' . $e->getMessage()
    );

    http_response_code(500);

    exit('Database connection failed.');
}