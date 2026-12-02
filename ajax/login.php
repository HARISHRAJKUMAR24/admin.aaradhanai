<?php
// Including autoload
require_once __DIR__ . '/../config/autoload.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        "message" => "Invalid request method.",
        "success" => false
    ]);
    exit;
}

// Verify CSRF token
$csrfToken = $_POST['csrf_token'] ?? '';
if (!verifyCsrfToken($csrfToken)) {
    echo json_encode([
        "message" => "Security token expired. Please refresh the page and try again.",
        "success" => false
    ]);
    exit;
}

// Read values
$email = isset($_POST['email']) ? trim($_POST['email']) : '';
$password = isset($_POST['password']) ? $_POST['password'] : '';

if (empty($email) || empty($password)) {
    echo json_encode([
        "message" => "Please enter both admin email and password.",
        "success" => false
    ]);
    exit;
}

// Fetch admin from database
$admin = getData("*", "admins", [
    'email' => $email,
]);

if (!$admin) {
    echo json_encode([
        "message" => "Invalid admin email or password.",
        "success" => false
    ]);
    exit;
}

if ((int)$admin['status'] !== 1) {
    echo json_encode([
        "message" => "This admin account is currently disabled.",
        "success" => false
    ]);
    exit;
}

// Verify password
if (password_verify($password, $admin['password'])) {
    // Generate cryptographically secure 64-char token
    $rawToken    = bin2hex(random_bytes(32));
    $hashedToken = hash('sha256', $rawToken);
    $fingerprint = getClientFingerprint();
    $expiresAt   = date('Y-m-d H:i:s', time() + TOKEN_LIFETIME_SECONDS);

    // Save hashed token, fingerprint, expiry, and last_login in DB
    $updateStmt = $db->prepare("
        UPDATE `admins`
        SET `auth_token` = :auth_token,
            `token_fingerprint` = :token_fingerprint,
            `token_expires_at` = :token_expires_at,
            `last_login` = NOW()
        WHERE `id` = :id
    ");
    $updateStmt->execute([
        'auth_token'        => $hashedToken,
        'token_fingerprint' => $fingerprint,
        'token_expires_at'  => $expiresAt,
        'id'                => $admin['id'],
    ]);

    // Set HttpOnly Strict cookie
    setAuthCookie($rawToken, time() + TOKEN_LIFETIME_SECONDS);

    echo json_encode([
        "message"  => "Login successful! Redirecting...",
        "success"  => true,
        "redirect" => ADMIN_URL . "/index.php"
    ]);
} else {
    echo json_encode([
        "message" => "Invalid admin email or password.",
        "success" => false
    ]);
}