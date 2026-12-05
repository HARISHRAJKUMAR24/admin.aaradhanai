
<?php

require_once __DIR__ . '/../config/autoload.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

/* ---------- JSON RESPONSE ---------- */

function staffResponse(
    bool $success,
    string $message,
    int $code = 200,
    array $extra = []
): void {
    http_response_code($code);

    echo json_encode(array_merge([
        'success' => $success,
        'message' => $message
    ], $extra), JSON_UNESCAPED_UNICODE);

    exit;
}

/* ---------- POST ONLY ---------- */

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {

    header('Allow: POST');

    staffResponse(false, 'Method not allowed.', 405);
}

/* ---------- POST VALUE ---------- */

function staffPost(string $key, string $default = ''): string
{
    $value = $_POST[$key] ?? $default;

    if (!is_string($value)) {
        throw new InvalidArgumentException('Invalid request data.');
    }

    return $value;
}

/* ---------- PASSWORD VALIDATION ---------- */

function assertStrongPassword(string $password): void
{
    if (
        strlen($password) < 8 ||
        strlen($password) > 72 ||
        strpos($password, "\0") !== false ||
        !preg_match('/[A-Z]/', $password) ||
        !preg_match('/[a-z]/', $password) ||
        !preg_match('/[0-9]/', $password) ||
        !preg_match('/[^A-Za-z0-9]/', $password)
    ) {
        throw new InvalidArgumentException(
            'Password must contain 8–72 bytes, uppercase, lowercase, number and special symbol.'
        );
    }
}

try {

    /* ---------- SUPER ADMIN AUTH ---------- */

    $admin = getAuthenticatedAdmin();

    if (!$admin) {
        staffResponse(
            false,
            'Super Admin privileges required.',
            403
        );
    }

    /* ---------- CSRF VALIDATION ---------- */

    $csrfToken = staffPost('csrf_token');

    if (!verifyCsrfToken($csrfToken)) {
        staffResponse(
            false,
            'Security token expired. Please refresh the page.',
            403
        );
    }

    /* ---------- REQUEST ACTION ---------- */

    $action = trim(staffPost('action', 'save'));

    $staffId = filter_var(
        staffPost('staff_id', '0'),
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 0]]
    );

    if ($staffId === false) {
        throw new InvalidArgumentException('Invalid staff ID.');
    }

    if (!in_array($action, ['save', 'delete', 'logout'], true)) {
        throw new InvalidArgumentException('Invalid staff action.');
    }

    /* ---------- EXISTING STAFF ---------- */

    $existingStaff = null;

    if ($staffId > 0) {

        $stmt = $db->prepare("
            SELECT `id`, `email`, `status`, `allowed_pages`
            FROM `staff`
            WHERE `id` = :id
            LIMIT 1
        ");

        $stmt->execute([
            'id' => $staffId
        ]);

        $existingStaff = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$existingStaff) {
            staffResponse(false, 'Staff account not found.', 404);
        }
    }

    /* ---------- FORCE LOGOUT ---------- */

    if ($action === 'logout') {

        if ($staffId <= 0) {
            throw new InvalidArgumentException('Invalid staff ID.');
        }

        $stmt = $db->prepare("
            UPDATE `staff`
            SET
                `auth_token` = NULL,
                `token_fingerprint` = NULL,
                `token_expires_at` = NULL
            WHERE `id` = :id
        ");

        $stmt->execute([
            'id' => $staffId
        ]);

        staffResponse(
            true,
            'Staff session revoked successfully.'
        );
    }

    /* ---------- DELETE STAFF ---------- */

    if ($action === 'delete') {

        if ($staffId <= 0) {
            throw new InvalidArgumentException('Invalid staff ID.');
        }

        $stmt = $db->prepare("
            DELETE FROM `staff`
            WHERE `id` = :id
            LIMIT 1
        ");

        $stmt->execute([
            'id' => $staffId
        ]);

        staffResponse(
            true,
            'Staff account deleted successfully.'
        );
    }

    /* ---------- STAFF FORM DATA ---------- */

    $name = trim(staffPost('name'));

    $roleLabel = trim(staffPost('role_label'));

    $email = strtolower(trim(staffPost('email')));

    $mobile = trim(staffPost('mobile'));

    $password = staffPost('password');

    $statusValue = staffPost('status', '0');

    if (!in_array($statusValue, ['0', '1'], true)) {
        throw new InvalidArgumentException('Invalid account status.');
    }

    $status = (int)$statusValue;

    /* ---------- VALIDATION ---------- */

    if ($name === '' || mb_strlen($name) > 120) {
        throw new InvalidArgumentException(
            'Please enter a valid staff name.'
        );
    }

    if ($roleLabel === '' || mb_strlen($roleLabel) > 80) {
        throw new InvalidArgumentException(
            'Please enter a valid role / designation.'
        );
    }

    if (
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        mb_strlen($email) > 190
    ) {
        throw new InvalidArgumentException(
            'Please enter a valid email address.'
        );
    }

    if (
        $mobile !== '' &&
        !preg_match('/^[0-9+\-\s()]{6,25}$/', $mobile)
    ) {
        throw new InvalidArgumentException(
            'Please enter a valid mobile number.'
        );
    }

    /* ---------- CHECK ADMIN EMAIL ---------- */

    $stmt = $db->prepare("
        SELECT `id`
        FROM `admins`
        WHERE `email` = :email
        LIMIT 1
    ");

    $stmt->execute([
        'email' => $email
    ]);

    if ($stmt->fetch()) {
        throw new InvalidArgumentException(
            'This email belongs to a Super Admin account.'
        );
    }

    /* ---------- CHECK STAFF EMAIL ---------- */

    $stmt = $db->prepare("
        SELECT `id`
        FROM `staff`
        WHERE `email` = :email
        AND `id` != :id
        LIMIT 1
    ");

    $stmt->execute([
        'email' => $email,
        'id' => $staffId
    ]);

    if ($stmt->fetch()) {
        throw new InvalidArgumentException(
            'Another staff member is already using this email.'
        );
    }

    /* ---------- PAGE PERMISSIONS ---------- */

    $submittedPages = $_POST['allowed_pages'] ?? [];

    if (!is_array($submittedPages)) {
        throw new InvalidArgumentException(
            'Invalid page permissions.'
        );
    }

    foreach ($submittedPages as $page) {

        if (!is_string($page)) {
            throw new InvalidArgumentException(
                'Invalid page permission value.'
            );
        }
    }

    $submittedPages = array_values(
        array_unique(
            array_map('trim', $submittedPages)
        )
    );

    $validPages = getValidStaffAllowedPages($submittedPages);

    if (empty($validPages)) {
        throw new InvalidArgumentException(
            'Select at least one valid page permission.'
        );
    }

    if (!empty(array_diff($submittedPages, $validPages))) {
        throw new InvalidArgumentException(
            'Some selected pages are unavailable. Please refresh the page.'
        );
    }

    $allowedPagesJson = json_encode(
        array_values($validPages),
        JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
    );

    /* ---------- COMMON SAVE DATA ---------- */

    $params = [
        'name'          => $name,
        'email'         => $email,
        'mobile'        => $mobile !== '' ? $mobile : null,
        'role_label'    => $roleLabel,
        'allowed_pages' => $allowedPagesJson,
        'status'        => $status
    ];

    /* ---------- CREATE STAFF ---------- */

    if ($staffId === 0) {

        assertStrongPassword($password);

        $params['password_hash'] = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        $params['created_by'] = (int)$admin['id'];

        $stmt = $db->prepare("
            INSERT INTO `staff` (
                `name`,
                `email`,
                `mobile`,
                `role_label`,
                `password_hash`,
                `allowed_pages`,
                `status`,
                `created_by`
            ) VALUES (
                :name,
                :email,
                :mobile,
                :role_label,
                :password_hash,
                :allowed_pages,
                :status,
                :created_by
            )
        ");

        $stmt->execute($params);

        staffResponse(
            true,
            'Staff account created successfully.',
            200,
            [
                'staff_id' => (int)$db->lastInsertId(),
                'allowed_pages' => $validPages
            ]
        );
    }

    /* ---------- UPDATE STAFF ---------- */

    $params['id'] = $staffId;

    $setParts = [
        '`name` = :name',
        '`email` = :email',
        '`mobile` = :mobile',
        '`role_label` = :role_label',
        '`allowed_pages` = :allowed_pages',
        '`status` = :status'
    ];

    /* ---------- PASSWORD UPDATE ---------- */

    if ($password !== '') {

        assertStrongPassword($password);

        $params['password_hash'] = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        $setParts[] = '`password_hash` = :password_hash';
    }

    /* ---------- REVOKE SESSION ---------- */

    $emailChanged = strtolower(
        (string)$existingStaff['email']
    ) !== $email;

    if (
        $password !== '' ||
        $status === 0 ||
        $emailChanged
    ) {
        $setParts[] = '`auth_token` = NULL';
        $setParts[] = '`token_fingerprint` = NULL';
        $setParts[] = '`token_expires_at` = NULL';
    }

    /* ---------- SAVE UPDATE ---------- */

    $stmt = $db->prepare("
        UPDATE `staff`
        SET " . implode(', ', $setParts) . "
        WHERE `id` = :id
    ");

    $stmt->execute($params);

    staffResponse(
        true,
        'Staff account and page permissions updated successfully.',
        200,
        [
            'staff_id' => $staffId,
            'allowed_pages' => $validPages
        ]
    );

} catch (InvalidArgumentException $e) {

    staffResponse(
        false,
        $e->getMessage(),
        400
    );

} catch (Throwable $e) {

    error_log('Staff save error: ' . $e->getMessage());

    staffResponse(
        false,
        'Unable to complete the staff request. Please try again.',
        500
    );
}
