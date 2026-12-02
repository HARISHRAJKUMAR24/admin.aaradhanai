<?php
require_once __DIR__ . '/config.php';

/**
 * Global authenticated admin record (populated once validated)
 */
$currentAdmin = null;

/**
 * Clean string input
 */
function clean($string)
{
    $string = trim($string);
    $string = stripslashes($string);
    $string = htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
    return $string;
}

/**
 * Fetch single row using associative conditions
 */
function getData($columns, $table, $conditions = [])
{
    global $db;

    $whereClauses = [];
    $params = [];

    foreach ($conditions as $key => $value) {
        $whereClauses[] = "`$key` = :$key";
        $params[$key] = $value;
    }

    $whereSql = !empty($whereClauses) ? "WHERE " . implode(" AND ", $whereClauses) : "";
    $sql = "SELECT $columns FROM `$table` $whereSql LIMIT 1";

    $stmt = $db->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetch();
}

/**
 * Build stable browser fingerprint hash (uses User-Agent only so AJAX/fetch headers don't break it)
 */
function getClientFingerprint()
{
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown_ua';
    return hash_hmac('sha256', $userAgent, APP_SECRET_KEY);
}

/**
 * Set or clear secure HttpOnly cookie
 */
function setAuthCookie($value, $expiresTimestamp)
{
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    setcookie(AUTH_COOKIE_NAME, $value, [
        'expires'  => $expiresTimestamp,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

/**
 * Clear token in DB and expire cookie
 */
function clearAdminAuth($adminId = null)
{
    global $db, $currentAdmin;

    if ($adminId !== null) {
        $stmt = $db->prepare("UPDATE `admins` SET `auth_token` = NULL, `token_fingerprint` = NULL, `token_expires_at` = NULL WHERE `id` = :id");
        $stmt->execute(['id' => $adminId]);
    }

    setAuthCookie('', time() - 3600);
    unset($_COOKIE[AUTH_COOKIE_NAME]);
    $currentAdmin = null;
}

/**
 * Validate auth token from cookie against database + fingerprint + expiry
 */
function getAuthenticatedAdmin()
{
    global $db, $currentAdmin;

    if ($currentAdmin !== null) {
        return $currentAdmin;
    }

    if (empty($_COOKIE[AUTH_COOKIE_NAME])) {
        return false;
    }

    $rawToken = $_COOKIE[AUTH_COOKIE_NAME];
    if (!preg_match('/^[a-f0-9]{64}$/', $rawToken)) {
        clearAdminAuth();
        return false;
    }

    $hashedToken = hash('sha256', $rawToken);

    $stmt = $db->prepare("SELECT * FROM `admins` WHERE `auth_token` = :token LIMIT 1");
    $stmt->execute(['token' => $hashedToken]);
    $admin = $stmt->fetch();

    if (!$admin) {
        clearAdminAuth();
        return false;
    }

    // Check active account status
    if ((int)$admin['status'] !== 1) {
        clearAdminAuth($admin['id']);
        return false;
    }

    // Check token expiration
    if (empty($admin['token_expires_at']) || strtotime($admin['token_expires_at']) <= time()) {
        clearAdminAuth($admin['id']);
        return false;
    }

    // Verify browser User-Agent fingerprint
    $currentFingerprint = getClientFingerprint();
    if (empty($admin['token_fingerprint']) || !hash_equals($admin['token_fingerprint'], $currentFingerprint)) {
        clearAdminAuth($admin['id']);
        return false;
    }

    // Sliding expiration: extend token lifetime on active usage
    $newExpiry = date('Y-m-d H:i:s', time() + TOKEN_LIFETIME_SECONDS);
    $refreshStmt = $db->prepare("UPDATE `admins` SET `token_expires_at` = :expiry WHERE `id` = :id");
    $refreshStmt->execute([
        'expiry' => $newExpiry,
        'id'     => $admin['id'],
    ]);
    setAuthCookie($rawToken, time() + TOKEN_LIFETIME_SECONDS);

    $currentAdmin = $admin;
    return $admin;
}

/**
 * Boolean helper for login state
 */
function isAdminLoggedIn()
{
    return getAuthenticatedAdmin() !== false;
}

/**
 * Protect admin pages — redirects to login if no valid token
 */
function requireAdminLogin()
{
    if (!isAdminLoggedIn()) {
        header("Location: " . ADMIN_URL . "/login");
        exit;
    }
}

/**
 * Generate stateless HMAC-signed CSRF token for login form
 */
function generateCsrfToken()
{
    $nonce = bin2hex(random_bytes(16));
    $timestamp = time();
    $payload = $nonce . '.' . $timestamp;
    $signature = hash_hmac('sha256', $payload, APP_SECRET_KEY);
    return $payload . '.' . $signature;
}

/**
 * Verify stateless HMAC-signed CSRF token
 */
function verifyCsrfToken($token, $maxAgeSeconds = 3600)
{
    if (empty($token) || substr_count($token, '.') !== 2) {
        return false;
    }

    list($nonce, $timestamp, $signature) = explode('.', $token, 3);
    if (!ctype_digit($timestamp) || (time() - (int)$timestamp) > $maxAgeSeconds) {
        return false;
    }

    $expectedSignature = hash_hmac('sha256', $nonce . '.' . $timestamp, APP_SECRET_KEY);
    return hash_equals($expectedSignature, $signature);
}


// Fetch any setting from admin_settings (cached per request)
function getSiteSetting(string $key, $default = '')
{
    global $db;
    static $settingsCache = null;

    if ($settingsCache === null) {
        $stmt = $db->query("SELECT * FROM `admin_settings` WHERE `id` = 1 LIMIT 1");
        $settingsCache = $stmt ? ($stmt->fetch(PDO::FETCH_ASSOC) ?: []) : [];
    }

    return ($settingsCache[$key] !== null && $settingsCache[$key] !== '')
        ? $settingsCache[$key]
        : $default;
}

// Get full URL for logo or favicon with automatic fallback
function getSiteImageUrl(string $column, string $fallbackUrl = ''): string
{
    $path = getSiteSetting($column, '');
    if ($path !== '') {
        return rtrim(ADMIN_URL, '/') . '/' . ltrim($path, '/');
    }
    return $fallbackUrl;
}


function getPageTitle(string $pageName = ''): string
{
    $siteName = htmlspecialchars(getSiteSetting('site_name', 'AARADHANAI'));
    if ($pageName === '') {
        return $siteName;
    }
    return $siteName . ' | ' . htmlspecialchars($pageName);
}


