<?php

require_once __DIR__ . '/config.php';

// ==========================================
// ASTRO ENCRYPTION CONFIGURATION
// ==========================================

function getAstroEncryptionKey(): string
{
    $secret = defined('ASTRO_ENCRYPTION_KEY')
        ? ASTRO_ENCRYPTION_KEY
        : getenv('ASTRO_ENCRYPTION_KEY');

    $key = is_string($secret)
        ? base64_decode($secret, true)
        : false;

    if ($key === false || strlen($key) !== 32) {
        throw new RuntimeException(
            'Configure a valid ASTRO_ENCRYPTION_KEY.'
        );
    }

    if (!function_exists('sodium_crypto_secretbox')) {
        throw new RuntimeException(
            'PHP Sodium extension is required.'
        );
    }

    return $key;
}

function encryptApiKey(string $plainText): string
{
    $key = getAstroEncryptionKey();

    $nonce = random_bytes(
        SODIUM_CRYPTO_SECRETBOX_NONCEBYTES
    );

    return base64_encode(
        $nonce . sodium_crypto_secretbox(
            $plainText,
            $nonce,
            $key
        )
    );
}

function decryptAstroApiKey(string $encrypted): string
{
    $key = getAstroEncryptionKey();

    $decoded = base64_decode($encrypted, true);

    if (
        $decoded === false ||
        strlen($decoded) < 40
    ) {
        throw new RuntimeException(
            'Invalid or missing encrypted API key.'
        );
    }

    $nonce = substr(
        $decoded,
        0,
        SODIUM_CRYPTO_SECRETBOX_NONCEBYTES
    );

    $cipher = substr(
        $decoded,
        SODIUM_CRYPTO_SECRETBOX_NONCEBYTES
    );

    $plainText = sodium_crypto_secretbox_open(
        $cipher,
        $nonce,
        $key
    );

    if ($plainText === false || trim($plainText) === '') {
        throw new RuntimeException(
            'Cannot decrypt API key. Save your API key again.'
        );
    }

    return $plainText;
}

// ==========================================
// GLOBAL AUTHENTICATED ADMIN
// ==========================================

$currentAdmin = null;

// ==========================================
// CLEAN STRING
// ==========================================

function clean($string)
{
    $string = trim($string);
    $string = stripslashes($string);

    return htmlspecialchars(
        $string,
        ENT_QUOTES,
        'UTF-8'
    );
}

// ==========================================
// FETCH SINGLE DATABASE RECORD
// ==========================================

function getData($columns, $table, $conditions = [])
{
    global $db;

    $whereClauses = [];
    $params = [];

    foreach ($conditions as $key => $value) {
        $whereClauses[] = "`$key` = :$key";
        $params[$key] = $value;
    }

    $whereSql = !empty($whereClauses)
        ? "WHERE " . implode(" AND ", $whereClauses)
        : "";

    $sql = "SELECT $columns FROM `$table` $whereSql LIMIT 1";

    $stmt = $db->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetch();
}

// ==========================================
// CLIENT FINGERPRINT
// ==========================================

function getClientFingerprint()
{
    $userAgent = $_SERVER['HTTP_USER_AGENT']
        ?? 'unknown_ua';

    return hash_hmac(
        'sha256',
        $userAgent,
        APP_SECRET_KEY
    );
}

// ==========================================
// AUTH COOKIE
// ==========================================

function setAuthCookie($value, $expiresTimestamp)
{
    $isHttps = (
        !empty($_SERVER['HTTPS']) &&
        $_SERVER['HTTPS'] !== 'off'
    );

    setcookie(AUTH_COOKIE_NAME, $value, [
        'expires'  => $expiresTimestamp,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

// ==========================================
// CLEAR ADMIN AUTHENTICATION
// ==========================================

function clearAdminAuth($adminId = null)
{
    global $db, $currentAdmin;

    if ($adminId !== null) {

        $stmt = $db->prepare("
            UPDATE `admins`
            SET
                `auth_token` = NULL,
                `token_fingerprint` = NULL,
                `token_expires_at` = NULL
            WHERE `id` = :id
        ");

        $stmt->execute([
            'id' => $adminId
        ]);
    }

    setAuthCookie('', time() - 3600);

    unset($_COOKIE[AUTH_COOKIE_NAME]);

    $currentAdmin = null;
}

// ==========================================
// GET AUTHENTICATED ADMIN
// ==========================================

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

    if (
        !is_string($rawToken) ||
        !preg_match('/^[a-f0-9]{64}$/D', $rawToken)
    ) {
        clearAdminAuth();
        return false;
    }

    $hashedToken = hash('sha256', $rawToken);

    $stmt = $db->prepare("
        SELECT *
        FROM `admins`
        WHERE `auth_token` = :token
        LIMIT 1
    ");

    $stmt->execute([
        'token' => $hashedToken
    ]);

    $admin = $stmt->fetch();

    if (!$admin) {
        clearAdminAuth();
        return false;
    }

    if ((int)$admin['status'] !== 1) {
        clearAdminAuth($admin['id']);
        return false;
    }

    if (
        empty($admin['token_expires_at']) ||
        strtotime($admin['token_expires_at']) <= time()
    ) {
        clearAdminAuth($admin['id']);
        return false;
    }

    $currentFingerprint = getClientFingerprint();

    if (
        empty($admin['token_fingerprint']) ||
        !hash_equals(
            $admin['token_fingerprint'],
            $currentFingerprint
        )
    ) {
        clearAdminAuth($admin['id']);
        return false;
    }

    $newExpiry = date(
        'Y-m-d H:i:s',
        time() + TOKEN_LIFETIME_SECONDS
    );

    $refreshStmt = $db->prepare("
        UPDATE `admins`
        SET `token_expires_at` = :expiry
        WHERE `id` = :id
    ");

    $refreshStmt->execute([
        'expiry' => $newExpiry,
        'id'     => $admin['id'],
    ]);

    setAuthCookie(
        $rawToken,
        time() + TOKEN_LIFETIME_SECONDS
    );

    $currentAdmin = $admin;

    return $admin;
}

// ==========================================
// ADMIN LOGIN CHECK
// ==========================================

function isAdminLoggedIn()
{
    return getAuthenticatedAdmin() !== false;
}

function requireAdminLogin()
{
    if (!isAdminLoggedIn()) {
        header(
            "Location: " .
                rtrim(ADMIN_URL, '/') .
                "/login"
        );

        exit;
    }
}

// ==========================================
// CSRF TOKEN
// ==========================================

function generateCsrfToken()
{
    $nonce = bin2hex(random_bytes(16));
    $timestamp = time();

    $payload = $nonce . '.' . $timestamp;

    $signature = hash_hmac(
        'sha256',
        $payload,
        APP_SECRET_KEY
    );

    return $payload . '.' . $signature;
}

function verifyCsrfToken($token, $maxAgeSeconds = 3600)
{
    if (
        !is_string($token) ||
        empty($token) ||
        substr_count($token, '.') !== 2
    ) {
        return false;
    }

    list($nonce, $timestamp, $signature) =
        explode('.', $token, 3);

    if (
        !ctype_digit($timestamp) ||
        (int)$timestamp > time() ||
        (time() - (int)$timestamp) > $maxAgeSeconds
    ) {
        return false;
    }

    $expectedSignature = hash_hmac(
        'sha256',
        $nonce . '.' . $timestamp,
        APP_SECRET_KEY
    );

    return hash_equals(
        $expectedSignature,
        $signature
    );
}

// ==========================================
// SITE SETTINGS
// ==========================================

function getSiteSetting(string $key, $default = '')
{
    global $db;

    static $settingsCache = null;

    if ($settingsCache === null) {

        $stmt = $db->query("
            SELECT *
            FROM `admin_settings`
            WHERE `id` = 1
            LIMIT 1
        ");

        $settingsCache = $stmt
            ? ($stmt->fetch(PDO::FETCH_ASSOC) ?: [])
            : [];
    }

    $value = $settingsCache[$key] ?? null;

    return ($value !== null && $value !== '')
        ? $value
        : $default;
}

// ==========================================
// SITE IMAGE URL
// ==========================================

function getSiteImageUrl(
    string $column,
    string $fallbackUrl = ''
): string {

    $path = getSiteSetting($column, '');

    if ($path !== '') {
        return rtrim(ADMIN_URL, '/') .
            '/' .
            ltrim($path, '/');
    }

    return $fallbackUrl;
}

// ==========================================
// PAGE TITLE
// ==========================================

function getPageTitle(string $pageName = ''): string
{
    $siteName = htmlspecialchars(
        getSiteSetting('site_name', 'AARADHANAI'),
        ENT_QUOTES,
        'UTF-8'
    );

    if ($pageName === '') {
        return $siteName;
    }

    return $siteName . ' | ' . htmlspecialchars(
        $pageName,
        ENT_QUOTES,
        'UTF-8'
    );
}
