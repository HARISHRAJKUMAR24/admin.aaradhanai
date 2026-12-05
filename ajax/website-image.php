<?php

require_once __DIR__ . '/../config/autoload.php';

// ======================================
// ADMIN & STAFF AUTHENTICATION
// ======================================

$user = getAuthenticatedUser();

if (!$user || empty($user['id'])) {
    http_response_code(401);
    exit;
}

// FIXED: slug now matches website-builder.php
if (!isSuperAdmin() && !canAccessPage('website-builder')) {
    http_response_code(403);
    exit;
}

// ======================================
// REQUEST METHOD
// ======================================

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    exit;
}

// ======================================
// VALIDATE IMAGE ID
// ======================================

$id = $_GET['id'] ?? '';

if (
    !is_string($id) ||
    !preg_match('/^[a-f0-9]{32}$/D', $id)
) {
    http_response_code(404);
    exit;
}

try {

    // Get image from database

    $stmt = $db->prepare("
        SELECT file_name, mime_type
        FROM website_assets
        WHERE id = ?
        LIMIT 1
    ");

    $stmt->execute([$id]);

    $asset = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$asset || empty($asset['file_name'])) {
        http_response_code(404);
        exit;
    }

    // ======================================
    // SECURE IMAGE PATH
    // ======================================

    $adminRoot = realpath(__DIR__ . '/..');

    $uploadRoot = realpath(
        __DIR__ . '/../uploads/website'
    );

    if (!$adminRoot || !$uploadRoot) {
        http_response_code(404);
        exit;
    }

    $relPath = str_replace(
        ['/', '\\'],
        DIRECTORY_SEPARATOR,
        ltrim($asset['file_name'], '/\\')
    );

    $fullPath = realpath(
        $adminRoot .
        DIRECTORY_SEPARATOR .
        $relPath
    );

    if (
        !$fullPath ||
        !is_file($fullPath) ||
        !is_readable($fullPath) ||
        strpos(
            $fullPath,
            $uploadRoot . DIRECTORY_SEPARATOR
        ) !== 0
    ) {
        http_response_code(404);
        exit;
    }

    // ======================================
    // VALIDATE IMAGE MIME TYPE
    // ======================================

    $allowedMimes = [
        'image/jpeg',
        'image/png',
        'image/webp'
    ];

    $finfo = new finfo(FILEINFO_MIME_TYPE);

    $mime = $finfo->file($fullPath);

    if (!in_array($mime, $allowedMimes, true)) {
        http_response_code(415);
        exit;
    }

    // ======================================
    // SEND IMAGE
    // ======================================

    header('Content-Type: ' . $mime);
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store');
    header('Content-Length: ' . filesize($fullPath));

    readfile($fullPath);

    exit;

} catch (Throwable $e) {

    error_log(
        'Website Image Error: ' . $e->getMessage()
    );

    http_response_code(500);
    exit;
}