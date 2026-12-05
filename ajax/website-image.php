<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/autoload.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$admin = getAuthenticatedAdmin();

if (!$admin || empty($admin['id'])) {
    http_response_code(401);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    exit;
}

$id = $_GET['id'] ?? '';

if (
    !is_string($id) ||
    !preg_match('/^[a-f0-9]{32}$/D', $id)
) {
    http_response_code(404);
    exit;
}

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

$adminRoot = realpath(__DIR__ . '/..');
$relPath   = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, ltrim($asset['file_name'], '/\\'));
$fullPath  = $adminRoot ? realpath($adminRoot . DIRECTORY_SEPARATOR . $relPath) : false;

if (!$fullPath || !$adminRoot || strpos($fullPath, $adminRoot) !== 0 || !is_file($fullPath)) {
    http_response_code(404);
    exit;
}

$allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/svg+xml'];
$mime = in_array($asset['mime_type'], $allowedMimes, true) ? $asset['mime_type'] : 'image/png';

header('Content-Type: ' . $mime);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
header('Content-Length: ' . filesize($fullPath));

readfile($fullPath);
exit;