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
    SELECT image
    FROM website_assets
    WHERE id = ?
    LIMIT 1
");

$stmt->execute([$id]);

$image = $stmt->fetchColumn();

if ($image === false) {
    http_response_code(404);
    exit;
}

header('Content-Type: image/webp');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
header('Content-Length: ' . strlen($image));

echo $image;
exit;
