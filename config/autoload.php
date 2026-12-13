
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
// GLOBAL AUTHENTICATED USER CACHE
// ==========================================

$currentAdmin = null;
$currentStaff = null;

// ==========================================
// CLEAN STRING
// ==========================================

function clean($string)
{
    $string = trim((string)$string);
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
// ADMIN CLIENT FINGERPRINT
// EXISTING ADMIN FINGERPRINT PRESERVED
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
// HTTPS CHECK
// ==========================================

function isSecureConnection(): bool
{
    return (
        !empty($_SERVER['HTTPS']) &&
        strtolower((string)$_SERVER['HTTPS']) !== 'off' &&
        (string)$_SERVER['HTTPS'] !== '0'
    ) || (
        (int)($_SERVER['SERVER_PORT'] ?? 0) === 443
    );
}

// ==========================================
// LOCAL DEVELOPMENT CHECK
// ==========================================

function isLocalAuthEnvironment(): bool
{
    $host = strtolower(
        (string)parse_url(ADMIN_URL, PHP_URL_HOST)
    );

    return in_array(
        $host,
        ['localhost', '127.0.0.1', '::1', '[::1]'],
        true
    );
}

// ==========================================
// VALID AUTH TOKEN
// ==========================================

function isValidAuthToken($token): bool
{
    return is_string($token) &&
        preg_match('/^[a-f0-9]{64}$/D', $token) === 1;
}

// ==========================================
// AUTH COOKIES (ADMIN & STAFF)
// ==========================================

function setNamedAuthCookie(
    string $cookieName,
    string $value,
    int $expiresTimestamp
): void {

    $isHttps = isSecureConnection();

    setcookie($cookieName, $value, [
        'expires'  => $expiresTimestamp,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

// ==========================================
// ADMIN AUTH COOKIE
// ==========================================

function setAuthCookie($value, $expiresTimestamp)
{
    setNamedAuthCookie(
        AUTH_COOKIE_NAME,
        (string)$value,
        (int)$expiresTimestamp
    );
}

// ==========================================
// SECURE STAFF COOKIE
// ==========================================

function setSecureStaffCookie(
    string $cookieName,
    string $value,
    int $expiresTimestamp
): void {

    $isHttps = isSecureConnection();

    if (!$isHttps && !isLocalAuthEnvironment()) {
        throw new RuntimeException(
            'HTTPS is required for staff authentication.'
        );
    }

    $success = setcookie($cookieName, $value, [
        'expires'  => $expiresTimestamp,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Strict',
    ]);

    if (!$success) {
        throw new RuntimeException(
            'Unable to set staff security cookie.'
        );
    }
}

// ==========================================
// STAFF AUTH COOKIE
// ==========================================

function setStaffCookie($value, $expiresTimestamp)
{
    setSecureStaffCookie(
        STAFF_COOKIE_NAME,
        (string)$value,
        (int)$expiresTimestamp
    );
}

// ==========================================
// STAFF BROWSER SECURITY COOKIE NAME
// ==========================================

function getStaffBrowserCookieName(): string
{
    return STAFF_COOKIE_NAME . '_browser';
}

// ==========================================
// STAFF BROWSER SECURITY TOKEN
// ==========================================

function getStaffBrowserToken(
    bool $create = false
): ?string {

    $cookieName = getStaffBrowserCookieName();

    // Generate a new browser token after successful login.
    if ($create) {

        $token = bin2hex(random_bytes(32));

        setSecureStaffCookie(
            $cookieName,
            $token,
            time() + TOKEN_LIFETIME_SECONDS
        );

        $_COOKIE[$cookieName] = $token;

        return $token;
    }

    $token = $_COOKIE[$cookieName] ?? null;

    if (!isValidAuthToken($token)) {
        return null;
    }

    return $token;
}

// ==========================================
// STAFF CLIENT FINGERPRINT
// BROWSER TOKEN + USER AGENT
// ==========================================

function getStaffClientFingerprint(
    bool $create = false
): ?string {

    $browserToken = getStaffBrowserToken($create);

    if ($browserToken === null) {
        return null;
    }

    $userAgent = $_SERVER['HTTP_USER_AGENT']
        ?? 'unknown_ua';

    return hash_hmac(
        'sha256',
        'staff|' . $browserToken . '|' . $userAgent,
        APP_SECRET_KEY
    );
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
// CLEAR STAFF AUTHENTICATION
// ==========================================

function clearStaffAuth($staffId = null)
{
    global $db, $currentStaff;

    $rawToken = $_COOKIE[STAFF_COOKIE_NAME] ?? null;

    // Only revoke the matching staff session.
    // An old cookie cannot revoke a newer login.

    if (
        $staffId !== null &&
        isValidAuthToken($rawToken)
    ) {

        $stmt = $db->prepare("
            UPDATE `staff`
            SET
                `auth_token` = NULL,
                `token_fingerprint` = NULL,
                `token_expires_at` = NULL
            WHERE `id` = :id
            AND `auth_token` = :token
        ");

        $stmt->execute([
            'id'    => $staffId,
            'token' => hash('sha256', $rawToken),
        ]);
    }

    $browserCookieName = getStaffBrowserCookieName();

    if (
        isSecureConnection() ||
        isLocalAuthEnvironment()
    ) {

        setStaffCookie('', time() - 3600);

        setSecureStaffCookie(
            $browserCookieName,
            '',
            time() - 3600
        );
    }

    unset(
        $_COOKIE[STAFF_COOKIE_NAME],
        $_COOKIE[$browserCookieName]
    );

    $currentStaff = null;
}

// ==========================================
// ASSIGNABLE PAGES IN ADMIN FOLDER
// ==========================================

function getAssignableAdminPages(): array
{
    $adminRoot = dirname(__DIR__);
    $files = glob($adminRoot . '/*.php') ?: [];

    $excluded = [
        'login',
        'logout',
        'forgot-password',
        'reset-password',
        'staff',
        '403',
        '404'
    ];

    $labels = [
        'index'             => 'Dashboard',
        'astro-domains'     => 'Astro Domains (List)',
        'add-astro-domain'  => 'Add Astro Domain',
        'edit-astro-domain' => 'Edit Astro Domain',
        'daily-calendar'    => 'Daily Panchangam & Calendar',
        'website-settings'  => 'Website Builder',
        'settings'          => 'Website & Astro Settings',
        'customers'         => 'Customers',
        'bookings'          => 'Pooja & Homam Bookings',
        'payments'          => 'Revenue & Payments',
    ];

    $pages = [];

    foreach ($files as $filePath) {

        $slug = basename($filePath, '.php');

        if (
            in_array($slug, $excluded, true) ||
            str_starts_with($slug, '_')
        ) {
            continue;
        }

        if (
            !preg_match(
                '/^[a-zA-Z0-9][a-zA-Z0-9_-]*$/D',
                $slug
            )
        ) {
            continue;
        }

        $pages[$slug] = $labels[$slug]
            ?? ucwords(
                str_replace(['-', '_'], ' ', $slug)
            );
    }

    asort($pages);

    if (isset($pages['index'])) {

        $dash = ['index' => $pages['index']];

        unset($pages['index']);

        $pages = $dash + $pages;
    }

    return $pages;
}

// ==========================================
// VALIDATE STAFF ALLOWED PAGES
// ==========================================

function getValidStaffAllowedPages($allowedPages): array
{
    if (is_string($allowedPages)) {
        $allowedPages = json_decode(
            $allowedPages,
            true
        );
    }

    if (!is_array($allowedPages)) {
        return [];
    }

    $assignablePages = getAssignableAdminPages();

    $validPages = [];

    foreach ($allowedPages as $page) {

        if (!is_string($page)) {
            continue;
        }

        $page = trim($page);

        if (
            $page === '' ||
            $page === 'staff' ||
            !isset($assignablePages[$page])
        ) {
            continue;
        }

        $validPages[] = $page;
    }

    return array_values(
        array_unique($validPages)
    );
}

// ==========================================
// GET AUTHENTICATED ADMIN
// EXISTING ADMIN AUTHENTICATION PRESERVED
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

    $admin['account_type'] = 'admin';
    $currentAdmin = $admin;

    return $admin;
}

// ==========================================
// GET AUTHENTICATED STAFF
// SECURE STAFF SESSION VALIDATION
// ==========================================

function getAuthenticatedStaff()
{
    global $db, $currentStaff;

    if ($currentStaff !== null) {
        return $currentStaff;
    }

    // HTTPS required in production.

    if (
        !isSecureConnection() &&
        !isLocalAuthEnvironment()
    ) {
        return false;
    }

    $rawToken = $_COOKIE[STAFF_COOKIE_NAME] ?? null;

    if ($rawToken === null) {
        return false;
    }

    // Validate authentication cookie.

    if (!isValidAuthToken($rawToken)) {

        clearStaffAuth();

        return false;
    }

    // Validate independent browser security cookie.

    $currentFingerprint = getStaffClientFingerprint();

    if ($currentFingerprint === null) {

        clearStaffAuth();

        return false;
    }

    $hashedToken = hash('sha256', $rawToken);

    // Fetch matching staff account.

    $stmt = $db->prepare("
        SELECT *
        FROM `staff`
        WHERE `auth_token` = :token
        LIMIT 1
    ");

    $stmt->execute([
        'token' => $hashedToken
    ]);

    $staff = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$staff) {

        clearStaffAuth();

        return false;
    }

    // Staff account must be active.

    if ((int)$staff['status'] !== 1) {

        clearStaffAuth($staff['id']);

        return false;
    }

    // Validate session expiration.

    $expiresAt = strtotime(
        (string)($staff['token_expires_at'] ?? '')
    );

    if (
        $expiresAt === false ||
        $expiresAt <= time()
    ) {

        clearStaffAuth($staff['id']);

        return false;
    }

    // Validate browser fingerprint.
    // Do not revoke the legitimate database session
    // when an invalid browser attempts authentication.

    $storedFingerprint = $staff['token_fingerprint']
        ?? '';

    if (
        !is_string($storedFingerprint) ||
        !isValidAuthToken($storedFingerprint) ||
        !hash_equals(
            $storedFingerprint,
            $currentFingerprint
        )
    ) {

        clearStaffAuth();

        return false;
    }

    // Validate staff page permissions.

    $allowedPages = getValidStaffAllowedPages(
        $staff['allowed_pages'] ?? '[]'
    );

    // Staff without assigned pages cannot access portal.

    if (empty($allowedPages)) {

        clearStaffAuth($staff['id']);

        return false;
    }

    // Fixed session expiry.
    // Do not extend the token on every page request.

    $staff['allowed_pages_list'] = $allowedPages;
    $staff['account_type'] = 'staff';

    $currentStaff = $staff;

    return $staff;
}

// ==========================================
// UNIFIED USER & PERMISSION HELPERS
// ==========================================

function getAuthenticatedUser()
{
    $admin = getAuthenticatedAdmin();

    if ($admin !== false) {
        return $admin;
    }

    return getAuthenticatedStaff();
}

// ==========================================
// CHECK SUPER ADMIN
// ==========================================

function isSuperAdmin(): bool
{
    return getAuthenticatedAdmin() !== false;
}

// ==========================================
// CHECK STAFF
// ==========================================

function isStaffLoggedIn(): bool
{
    return !isSuperAdmin() &&
        getAuthenticatedStaff() !== false;
}

// ==========================================
// CHECK PAGE ACCESS
// ==========================================

function canAccessPage(string $pageSlug): bool
{
    // Super Admin can access all pages.

    if (isSuperAdmin()) {
        return true;
    }

    $staff = getAuthenticatedStaff();

    if ($staff === false) {
        return false;
    }

    $pageSlug = trim($pageSlug);

    // Support page.php and page formats.

    if (str_ends_with($pageSlug, '.php')) {

        $pageSlug = substr($pageSlug, 0, -4);
    }

    // Reject invalid page names.

    if (
        !preg_match(
            '/^[a-zA-Z0-9][a-zA-Z0-9_-]*$/D',
            $pageSlug
        )
    ) {
        return false;
    }

    // Staff management is Super Admin only.

    if ($pageSlug === 'staff') {
        return false;
    }

    $assignablePages = getAssignableAdminPages();

    if (!isset($assignablePages[$pageSlug])) {
        return false;
    }

    return in_array(
        $pageSlug,
        $staff['allowed_pages_list'],
        true
    );
}

// ==========================================
// GET FIRST ALLOWED PAGE
// ==========================================

function getFirstAllowedPage(): string
{
    if (isSuperAdmin()) {
        return 'index';
    }

    $staff = getAuthenticatedStaff();

    if ($staff === false) {
        return 'login';
    }

    $allowedPages = $staff['allowed_pages_list'];

    if (in_array('index', $allowedPages, true)) {
        return 'index';
    }

    return $allowedPages[0] ?? 'login';
}

// ==========================================
// REQUIRE SUPER ADMIN
// ==========================================

function requireSuperAdmin(): void
{
    if (!isSuperAdmin()) {

        http_response_code(403);

        exit('Access Denied: Super Admin privileges required.');
    }
}

// ==========================================
// ADMIN / STAFF LOGIN CHECK
// ==========================================

function isAdminLoggedIn()
{
    return getAuthenticatedUser() !== false;
}

// ==========================================
// CHECK AJAX REQUEST
// ==========================================

function isAdminAjaxRequest(): bool
{
    $scriptName = str_replace(
        '\\',
        '/',
        $_SERVER['SCRIPT_NAME'] ?? ''
    );

    return str_contains($scriptName, '/ajax/');
}

// ==========================================
// AJAX AUTH ERROR RESPONSE
// ==========================================

function sendAjaxAuthError(
    int $statusCode,
    string $message
): void {

    http_response_code($statusCode);

    header(
        'Content-Type: application/json; charset=UTF-8'
    );

    header('Cache-Control: no-store');

    echo json_encode([
        'status'  => 'error',
        'success' => false,
        'message' => $message
    ]);

    exit;
}

// ==========================================
// REQUIRE ADMIN / STAFF LOGIN
// ==========================================

function requireAdminLogin()
{
    $user = getAuthenticatedUser();

    if ($user === false) {

        if (isAdminAjaxRequest()) {

            sendAjaxAuthError(
                401,
                'Session expired. Please login again.'
            );
        }

        header(
            "Location: " .
                rtrim(ADMIN_URL, '/') .
                "/login"
        );

        exit;
    }

    // Prevent caching authenticated pages.

    header(
        'Cache-Control: no-store, no-cache, must-revalidate, max-age=0'
    );

    header('Pragma: no-cache');

    // Super Admin has full access.

    if ($user['account_type'] === 'admin') {
        return;
    }

    // Staff AJAX requests must use explicit permission.
    // Default deny prevents unprotected AJAX access.

    if (isAdminAjaxRequest()) {

        sendAjaxAuthError(
            403,
            'Staff permission required for this action.'
        );
    }

    $scriptName = str_replace(
        '\\',
        '/',
        $_SERVER['SCRIPT_NAME'] ?? ''
    );

    $currentSlug = basename(
        $scriptName,
        '.php'
    );

    // Allow authenticated staff to logout.

    if ($currentSlug === 'logout') {
        return;
    }

    // Verify assigned page permission.

    if (
        $currentSlug === '' ||
        !canAccessPage($currentSlug)
    ) {

        $fallbackPage = getFirstAllowedPage();

        $fallbackUrl = htmlspecialchars(
            rtrim(ADMIN_URL, '/') . '/' . $fallbackPage,
            ENT_QUOTES,
            'UTF-8'
        );

        http_response_code(403);

        echo '<!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport"
                  content="width=device-width, initial-scale=1.0">
            <title>403 Access Denied</title>
        </head>
        <body style="
            font-family:sans-serif;
            background:#f6f4f0;
            display:flex;
            align-items:center;
            justify-content:center;
            min-height:100vh;
            margin:0;
            padding:20px;
            box-sizing:border-box;
        ">
            <div style="
                background:#fff;
                border:1px solid #e7e2da;
                border-radius:16px;
                padding:32px;
                max-width:400px;
                text-align:center;
            ">
                <h2 style="
                    color:#92400e;
                    margin:0 0 8px;
                ">
                    Access Restricted
                </h2>

                <p style="
                    color:#57534e;
                    font-size:14px;
                    margin:0 0 20px;
                    line-height:1.6;
                ">
                    Your staff account does not have
                    permission to access this page.
                </p>

                <a href="' . $fallbackUrl . '" style="
                    display:inline-block;
                    background:#b45309;
                    color:#fff;
                    text-decoration:none;
                    padding:10px 18px;
                    border-radius:10px;
                    font-size:13px;
                    font-weight:700;
                ">
                    Go to Allowed Page
                </a>
            </div>
        </body>
        </html>';

        exit;
    }
}

// ==========================================
// REQUIRE AJAX PAGE PERMISSION
// ==========================================

function requireAjaxPermission(
    string $pageSlug,
    bool $requireCsrf = true
): void {

    $user = getAuthenticatedUser();

    if ($user === false) {

        sendAjaxAuthError(
            401,
            'Session expired. Please login again.'
        );
    }

    if (!canAccessPage($pageSlug)) {

        sendAjaxAuthError(
            403,
            'You do not have permission for this action.'
        );
    }

    $method = strtoupper(
        $_SERVER['REQUEST_METHOD'] ?? 'GET'
    );

    // Validate CSRF for requests that modify data.

    if (
        $requireCsrf &&
        !in_array(
            $method,
            ['GET', 'HEAD', 'OPTIONS'],
            true
        )
    ) {

        $csrfToken = $_POST['csrf_token']
            ?? $_SERVER['HTTP_X_CSRF_TOKEN']
            ?? '';

        if (!verifyCsrfToken($csrfToken)) {

            sendAjaxAuthError(
                403,
                'Invalid security token. Refresh the page.'
            );
        }
    }

    header('Cache-Control: no-store');
}

// ==========================================
// CSRF TOKEN
// EXISTING FUNCTIONS PRESERVED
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


// ==========================================
// COMMON USER FUNCTIONS
// ==========================================

function authUserName(): string
{
    $user = getAuthenticatedUser();

    return trim((string)($user['name'] ?? '')) ?: 'User';
}

function authUserEmail(): string
{
    $user = getAuthenticatedUser();

    return (string)($user['email'] ?? '');
}

function authUserRole(): string
{
    $user = getAuthenticatedUser();

    if (!$user) {
        return '';
    }

    return isSuperAdmin()
        ? 'Super Admin'
        : (trim((string)($user['role_label'] ?? '')) ?: 'Staff');
}

function authUserInitial(): string
{
    $name = authUserName();

    return function_exists('mb_substr') && function_exists('mb_strtoupper')
        ? mb_strtoupper(mb_substr($name, 0, 1, 'UTF-8'), 'UTF-8')
        : strtoupper(substr($name, 0, 1));
}

// ==========================================
// HTML & URL FUNCTIONS
// ==========================================

function escapeHtml($value): string
{
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

function adminUrl(string $path = ''): string
{
    return rtrim(ADMIN_URL, '/')
        . ($path !== '' ? '/' . ltrim($path, '/') : '');
}

// ==========================================
// SIDEBAR ACTIVE STATE
// ==========================================

function isActivePage($pages): bool
{
    $currentPage = basename(
        $_SERVER['SCRIPT_NAME'] ?? 'index.php',
        '.php'
    );

    return in_array($currentPage, (array)$pages, true);
}

function activeMenu($pages): string
{
    return isActivePage($pages)
        ? 'bg-amber-50 border border-amber-500/80 text-amber-900 font-semibold'
        : 'text-stone-600 hover:text-stone-900 hover:bg-stone-100 font-medium';
}

function activeIcon($pages): string
{
    return isActivePage($pages)
        ? 'text-amber-600'
        : 'text-stone-400';
}

// ==========================================
// SIDEBAR SECTION PERMISSION
// ==========================================

function canAccessAnyPage(array $pages): bool
{
    foreach ($pages as $page) {
        if (canAccessPage($page)) {
            return true;
        }
    }

    return false;
}
/** Delete tracking rows inactive for 14 days. Run on a trusted server only. */
function aaCleanupUserActivity(PDO $db): int
{
    if ($db->inTransaction()) return 0;
    $locked = false;
    try {
        $locked = (int)$db->query("SELECT GET_LOCK('aa_activity_retention_v1', 0)")->fetchColumn() === 1;
        if (!$locked) return 0;
        return (int)$db->exec("DELETE FROM customer_utm_tracking WHERE updated_at < (UTC_TIMESTAMP() - INTERVAL 14 DAY) ORDER BY updated_at, id LIMIT 500");
    } catch (Throwable $e) {
        error_log('Activity retention: ' . get_class($e));
        return 0;
    } finally {
        if ($locked) {
            try { $db->query("SELECT RELEASE_LOCK('aa_activity_retention_v1')")->closeCursor(); }
            catch (Throwable $e) { error_log('Activity retention lock release failed'); }
        }
    }
}
