<?php
ob_start();
require_once __DIR__ . '/config/autoload.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Clear all session variables
$_SESSION = [];

// 2. Expire the PHP session cookie
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}

// 3. Expire all other cookies set on this domain/path (e.g. remember-me or JWT cookies)
if (!empty($_COOKIE)) {
    foreach ($_COOKIE as $name => $value) {
        setcookie($name, '', time() - 42000, '/');
        setcookie($name, '', time() - 42000, '/admin.aaradhanai.in/');
        setcookie($name, '', time() - 42000, '/admin.aaradhanai.in');
    }
}

// 4. Destroy session on server
session_destroy();

// 5. Clear any accidental output from autoload.php before sending headers
ob_end_clean();

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: Sat, 01 Jan 2000 00:00:00 GMT');

$loginUrl = rtrim(ADMIN_URL, '/') . '/login';
header('Location: ' . $loginUrl, true, 302);
echo '<script>window.location.href = ' . json_encode($loginUrl) . ';</script>';
exit;
