<?php
// Ensure PHP & MySQL timestamps match (prevents premature token expiry)
date_default_timezone_set('Asia/Kolkata');

// Base Admin URL
define('ADMIN_URL', 'http://localhost/admin.aaradhanai.in');
define('SITE_NAME', 'AARADHANAI');

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'aaradhanai');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Token & Anti-Hijacking Security Settings
define('AUTH_COOKIE_NAME', 'aaradhanai_admin_token');
define('CSRF_COOKIE_NAME', 'aaradhanai_csrf_token');
define('TOKEN_LIFETIME_SECONDS', 60 * 60 * 2); // 2 Hours (minimum 1 hr = 3600)
define('APP_SECRET_KEY', 'Aaradhanai_Murugan_Vel_Secure_Key_2026_!@#');

try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $db = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    die("Database Connection Failed: " . $e->getMessage());
}