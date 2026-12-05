
<?php

require_once __DIR__ . '/../config/autoload.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('X-Content-Type-Options: nosniff');

// ==========================================
// JSON RESPONSE
// ==========================================

function loginResponse(
    bool $success,
    string $message,
    array $extra = []
): void {

    echo json_encode(
        array_merge([
            'success' => $success,
            'message' => $message
        ], $extra),
        JSON_UNESCAPED_UNICODE
    );

    exit;
}

// ==========================================
// REQUEST VALIDATION
// ==========================================

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    loginResponse(false, 'Invalid request method.');
}

// ==========================================
// CSRF VALIDATION
// ==========================================

$csrfToken = $_POST['csrf_token'] ?? '';

if (
    !is_string($csrfToken) ||
    !verifyCsrfToken($csrfToken)
) {
    loginResponse(
        false,
        'Security token expired. Please refresh the page.'
    );
}

// ==========================================
// INPUT VALIDATION
// ==========================================

$email = $_POST['email'] ?? '';
$password = $_POST['password'] ?? '';

if (
    !is_string($email) ||
    !is_string($password)
) {
    loginResponse(false, 'Invalid login details.');
}

$email = strtolower(trim($email));

if (
    !filter_var($email, FILTER_VALIDATE_EMAIL) ||
    strlen($email) > 190 ||
    $password === '' ||
    strlen($password) > 1024
) {
    loginResponse(
        false,
        'Please enter a valid email and password.'
    );
}

try {

    // ==========================================
    // FIND SUPER ADMIN
    // ==========================================

    $stmt = $db->prepare("
        SELECT *
        FROM `admins`
        WHERE `email` = :email
        LIMIT 1
    ");

    $stmt->execute([
        'email' => $email
    ]);

    $account = $stmt->fetch(PDO::FETCH_ASSOC);

    $accountType = 'admin';

    // ==========================================
    // FIND STAFF
    // ==========================================

    if (!$account) {

        $stmt = $db->prepare("
            SELECT *
            FROM `staff`
            WHERE `email` = :email
            LIMIT 1
        ");

        $stmt->execute([
            'email' => $email
        ]);

        $account = $stmt->fetch(PDO::FETCH_ASSOC);

        $accountType = 'staff';
    }

    // ==========================================
    // PASSWORD VERIFICATION
    // ==========================================

    $dummyHash =
        '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';

    $passwordHash = $dummyHash;

    if ($account) {

        $passwordHash = $accountType === 'admin'
            ? (string)$account['password']
            : (string)$account['password_hash'];
    }

    $validPassword = password_verify(
        $password,
        $passwordHash
    );

    if (
        !$account ||
        !$validPassword ||
        (int)$account['status'] !== 1
    ) {
        loginResponse(
            false,
            'Invalid email or password, or account unavailable.'
        );
    }

    // ==========================================
    // STAFF HTTPS SECURITY
    // ==========================================

    if (
        $accountType === 'staff' &&
        !isSecureConnection() &&
        !isLocalAuthEnvironment()
    ) {
        loginResponse(
            false,
            'A secure HTTPS connection is required.'
        );
    }

    // ==========================================
    // STAFF PAGE PERMISSION
    // ==========================================

    $redirectPage = 'index';

    if ($accountType === 'staff') {

        $allowedPages = getValidStaffAllowedPages(
            $account['allowed_pages'] ?? '[]'
        );

        if (empty($allowedPages)) {

            loginResponse(
                false,
                'No pages assigned. Contact your administrator.'
            );
        }

        // Redirect to dashboard if assigned.
        // Otherwise redirect to first allowed page.

        $redirectPage = in_array(
            'index',
            $allowedPages,
            true
        ) ? 'index' : $allowedPages[0];
    }

    // ==========================================
    // CLEAR PREVIOUS BROWSER AUTHENTICATION
    // ==========================================

    $previousAdmin = getAuthenticatedAdmin();
    $previousStaff = getAuthenticatedStaff();

    if ($previousAdmin) {

        clearAdminAuth($previousAdmin['id']);

    } else {

        clearAdminAuth();
    }

    if ($previousStaff) {

        clearStaffAuth($previousStaff['id']);

    } else {

        clearStaffAuth();
    }

    // ==========================================
    // GENERATE SECURE AUTHENTICATION TOKEN
    // ==========================================

    $rawToken = bin2hex(random_bytes(32));

    $hashedToken = hash(
        'sha256',
        $rawToken
    );

    // ==========================================
    // GENERATE ACCOUNT SECURITY FINGERPRINT
    // ==========================================

    if ($accountType === 'admin') {

        // Existing admin fingerprint unchanged.

        $fingerprint = getClientFingerprint();

    } else {

        // Generate new independent staff browser cookie.
        // Must run after clearing previous cookies.

        $fingerprint = getStaffClientFingerprint(true);
    }

    if (
        !is_string($fingerprint) ||
        !isValidAuthToken($fingerprint)
    ) {

        if ($accountType === 'staff') {
            clearStaffAuth();
        }

        loginResponse(
            false,
            'Unable to establish a secure login session.'
        );
    }

    // ==========================================
    // TOKEN EXPIRATION
    // ==========================================

    $expiresTimestamp =
        time() + TOKEN_LIFETIME_SECONDS;

    $expiresAt = date(
        'Y-m-d H:i:s',
        $expiresTimestamp
    );

    // ==========================================
    // SAVE ADMIN AUTHENTICATION
    // ==========================================

    if ($accountType === 'admin') {

        $stmt = $db->prepare("
            UPDATE `admins`
            SET
                `auth_token` = :auth_token,
                `token_fingerprint` = :fingerprint,
                `token_expires_at` = :expires_at,
                `last_login` = :last_login
            WHERE `id` = :id
              AND `status` = 1
              AND `password` = :password_hash
        ");

    } else {

        // ======================================
        // SAVE STAFF AUTHENTICATION
        // ======================================

        $stmt = $db->prepare("
            UPDATE `staff`
            SET
                `auth_token` = :auth_token,
                `token_fingerprint` = :fingerprint,
                `token_expires_at` = :expires_at,
                `last_login_at` = :last_login
            WHERE `id` = :id
              AND `status` = 1
              AND `password_hash` = :password_hash
        ");
    }

    $stmt->execute([
        'auth_token'    => $hashedToken,
        'fingerprint'   => $fingerprint,
        'expires_at'    => $expiresAt,
        'last_login'    => date('Y-m-d H:i:s'),
        'id'            => $account['id'],
        'password_hash' => $passwordHash
    ]);

    // ==========================================
    // VERIFY DATABASE UPDATE
    // ==========================================

    if ($stmt->rowCount() !== 1) {

        if ($accountType === 'staff') {
            clearStaffAuth();
        }

        loginResponse(
            false,
            'Account changed. Please try again.'
        );
    }

    // ==========================================
    // SET HTTPONLY AUTHENTICATION COOKIE
    // ==========================================

    try {

        if ($accountType === 'admin') {

            setAuthCookie(
                $rawToken,
                $expiresTimestamp
            );

        } else {

            setStaffCookie(
                $rawToken,
                $expiresTimestamp
            );
        }

    } catch (Throwable $cookieError) {

        // Revoke only the newly generated session
        // if authentication cookie creation fails.

        $authTable = $accountType === 'admin'
            ? 'admins'
            : 'staff';

        $revokeStmt = $db->prepare("
            UPDATE `$authTable`
            SET
                `auth_token` = NULL,
                `token_fingerprint` = NULL,
                `token_expires_at` = NULL
            WHERE `id` = :id
              AND `auth_token` = :token
        ");

        $revokeStmt->execute([
            'id'    => $account['id'],
            'token' => $hashedToken
        ]);

        throw $cookieError;
    }

    // ==========================================
    // SUCCESS RESPONSE
    // ==========================================

    loginResponse(
        true,
        'Login successful! Redirecting...',
        [
            'account_type' => $accountType,
            'redirect' => rtrim(ADMIN_URL, '/')
                . '/' . $redirectPage
        ]
    );

} catch (Throwable $e) {

    // ==========================================
    // CLEAR INCOMPLETE STAFF AUTHENTICATION
    // ==========================================

    if (($accountType ?? '') === 'staff') {

        try {

            clearStaffAuth();

        } catch (Throwable $cleanupError) {

            error_log(
                'Staff authentication cleanup failed.'
            );
        }
    }

    // ==========================================
    // LOG INTERNAL ERROR
    // ==========================================

    error_log(
        'Authentication failed: ' . $e->getMessage()
    );

    loginResponse(
        false,
        'Unable to sign in. Please try again.'
    );
}
