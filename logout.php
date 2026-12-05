
<?php

ob_start();

require_once __DIR__ . '/config/autoload.php';

// ==========================================
// CLEAR ADMIN & STAFF AUTHENTICATION
// ==========================================

try {

    // Get authenticated accounts.

    $admin = getAuthenticatedAdmin();
    $staff = getAuthenticatedStaff();

    // Revoke Admin database token and cookie.

    if ($admin !== false) {

        clearAdminAuth($admin['id']);
    } else {

        clearAdminAuth();
    }

    // Revoke Staff database token,
    // authentication cookie and browser security cookie.

    if ($staff !== false) {

        clearStaffAuth($staff['id']);
    } else {

        clearStaffAuth();
    }
} catch (Throwable $e) {

    error_log(
        'Logout authentication error: ' . $e->getMessage()
    );

    // Clear browser authentication even if
    // database authentication cleanup fails.

    try {

        clearAdminAuth();
    } catch (Throwable $cleanupError) {

        error_log('Admin cookie cleanup failed.');
    }

    try {

        clearStaffAuth();
    } catch (Throwable $cleanupError) {

        error_log('Staff cookie cleanup failed.');
    }
}

// ==========================================
// CLEAR PHP SESSION
// ==========================================

if (
    session_status() === PHP_SESSION_NONE &&
    isset($_COOKIE[session_name()])
) {
    session_start();
}

if (session_status() === PHP_SESSION_ACTIVE) {

    $_SESSION = [];

    // Expire PHP session cookie.

    if (ini_get('session.use_cookies')) {

        $params = session_get_cookie_params();

        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $params['path'],
            'domain'   => $params['domain'],
            'secure'   => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'] ?: 'Lax',
        ]);
    }

    // Destroy server-side PHP session.

    session_destroy();
}

// ==========================================
// CLEAR APPLICATION SECURITY COOKIES
// ==========================================

$cookieNames = [
    AUTH_COOKIE_NAME,
    STAFF_COOKIE_NAME,
    getStaffBrowserCookieName(),
];

if (defined('CSRF_COOKIE_NAME')) {
    $cookieNames[] = CSRF_COOKIE_NAME;
}

// Support current and previous cookie paths.

$cookiePaths = [
    '/',
    '/admin.aaradhanai.in/',
    '/admin.aaradhanai.in',
];

$adminPath = parse_url(
    ADMIN_URL,
    PHP_URL_PATH
);

if (is_string($adminPath) && $adminPath !== '') {

    $cookiePaths[] = rtrim($adminPath, '/');
    $cookiePaths[] = rtrim($adminPath, '/') . '/';
}

$cookiePaths = array_unique($cookiePaths);

foreach (array_unique($cookieNames) as $cookieName) {

    foreach ($cookiePaths as $cookiePath) {

        if ($cookiePath === '') {
            continue;
        }

        setcookie($cookieName, '', [
            'expires'  => time() - 42000,
            'path'     => $cookiePath,
            'domain'   => '',
            'secure'   => isSecureConnection(),
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
    }

    unset($_COOKIE[$cookieName]);
}

// ==========================================
// CLEAR AUTHENTICATION CACHE
// ==========================================

$currentAdmin = null;
$currentStaff = null;

// ==========================================
// CLEAR OUTPUT BUFFER
// ==========================================

if (ob_get_level() > 0) {
    ob_end_clean();
}

// ==========================================
// PREVENT BROWSER CACHE
// ==========================================

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: Sat, 01 Jan 2000 00:00:00 GMT');
header('X-Content-Type-Options: nosniff');

// ==========================================
// REDIRECT TO LOGIN PAGE
// ==========================================

$loginUrl = rtrim(ADMIN_URL, '/') . '/login';

header('Location: ' . $loginUrl, true, 303);

exit;
