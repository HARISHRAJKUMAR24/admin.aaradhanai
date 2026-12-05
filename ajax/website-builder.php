<?php

declare(strict_types=1);

ob_start();

require_once __DIR__ . '/../config/autoload.php';
require_once __DIR__ . '/../includes/website-builder-core.php';

function respond(array $data, int $status = 200): never
{
    if (ob_get_level() > 0) {
        ob_clean();
    }

    http_response_code($status);

    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');

    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE |
            JSON_INVALID_UTF8_SUBSTITUTE
    );

    exit;
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(['error' => 'POST required.'], 405);
}

$admin = getAuthenticatedAdmin();

if (!$admin || empty($admin['id'])) {
    respond(['error' => 'Please login again.'], 401);
}

$adminId = (int) $admin['id'];

$csrf = $_POST['csrf'] ?? '';

if (
    !is_string($csrf) ||
    empty($_SESSION['website_csrf']) ||
    !hash_equals($_SESSION['website_csrf'], $csrf)
) {
    respond(['error' => 'Invalid security token.'], 403);
}

if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 4 * 1024 * 1024) {
    respond(['error' => 'Request is too large.'], 413);
}

$action = $_POST['action'] ?? '';

try {

    switch ($action) {

        // ======================================
        // LOAD SECTIONS
        // ======================================

        case 'load':

            $stmt = $db->query("
                SELECT *
                FROM website_sections
                ORDER BY sort_order ASC, created_at ASC, id ASC
            ");

            $sections = array_map(
                'wbRowToSection',
                $stmt->fetchAll(PDO::FETCH_ASSOC)
            );

            respond([
                'success' => true,
                'sections' => $sections
            ]);

            // ======================================
            // SAVE INDIVIDUAL SECTION
            // ======================================

        case 'save':

            $raw = $_POST['section'] ?? '';

            if (!is_string($raw) || strlen($raw) > 150000) {
                respond(['error' => 'Invalid section data.'], 400);
            }

            $input = json_decode($raw, true, 32, JSON_THROW_ON_ERROR);

            if (!is_array($input)) {
                respond(['error' => 'Invalid section data.'], 400);
            }

            $section = wbCleanSection($input);

            $revision = (int) ($_POST['revision'] ?? 0);

            $db->beginTransaction();

            $stmt = $db->prepare("
                SELECT id, asset_id, revision
                FROM website_sections
                WHERE id = ?
                FOR UPDATE
            ");

            $stmt->execute([$section['id']]);

            $existing = $stmt->fetch(PDO::FETCH_ASSOC);

            if (
                ($existing && (int) $existing['revision'] !== $revision) ||
                (!$existing && $revision !== 0)
            ) {
                $db->rollBack();

                respond([
                    'error' => 'Section changed. Reload and try again.'
                ], 409);
            }

            if ($section['asset'] !== null) {

                $stmt = $db->prepare("
                    SELECT id
                    FROM website_assets
                    WHERE id = ?
                    FOR UPDATE
                ");

                $stmt->execute([$section['asset']]);

                if (!$stmt->fetchColumn()) {
                    throw new InvalidArgumentException('Image not found.');
                }
            }

            $values = [
                $section['title'],
                $section['type'],
                $section['layout'],
                wbJson($section['content']),
                wbJson($section['design']),
                wbJson($section['responsive']),
                $section['custom']['html'],
                $section['custom']['css'],
                $section['asset'],
                (int) $section['visible']
            ];

            if ($existing) {

                $stmt = $db->prepare("
                    UPDATE website_sections
                    SET section_title = ?,
                        section_type = ?,
                        layout_type = ?,
                        content_config = ?,
                        design_config = ?,
                        responsive_config = ?,
                        custom_html = ?,
                        custom_css = ?,
                        asset_id = ?,
                        status = ?,
                        updated_by = ?,
                        revision = revision + 1
                    WHERE id = ?
                ");

                $stmt->execute([
                    ...$values,
                    $adminId,
                    $section['id']
                ]);

                $newRevision = $revision + 1;
            } else {

                $count = (int) $db->query("
                    SELECT COUNT(*) FROM website_sections
                ")->fetchColumn();

                if ($count >= 100) {
                    throw new InvalidArgumentException(
                        'Maximum 100 sections allowed.'
                    );
                }

                $order = (int) $db->query("
                    SELECT COALESCE(MAX(sort_order), 0) + 1
                    FROM website_sections
                ")->fetchColumn();

                $stmt = $db->prepare("
                    INSERT INTO website_sections (
                        section_title,
                        section_type,
                        layout_type,
                        content_config,
                        design_config,
                        responsive_config,
                        custom_html,
                        custom_css,
                        asset_id,
                        status,
                        sort_order,
                        created_by,
                        updated_by,
                        id
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");

                $stmt->execute([
                    ...$values,
                    $order,
                    $adminId,
                    $adminId,
                    $section['id']
                ]);

                $newRevision = 1;
            }

            // Remove replaced image only when unused.

            $oldAsset = $existing['asset_id'] ?? null;

            if ($oldAsset && $oldAsset !== $section['asset']) {

                $stmt = $db->prepare("
                    DELETE FROM website_assets
                    WHERE id = ?
                    AND NOT EXISTS (
                        SELECT 1
                        FROM website_sections
                        WHERE asset_id = ?
                    )
                ");

                $stmt->execute([$oldAsset, $oldAsset]);
            }

            $db->commit();

            respond([
                'success' => true,
                'revision' => $newRevision
            ]);

            // ======================================
            // DELETE SECTION
            // ======================================

        case 'delete':

            $id = wbId($_POST['id'] ?? '');

            $revision = (int) ($_POST['revision'] ?? 0);

            $db->beginTransaction();

            $stmt = $db->prepare("
                SELECT asset_id, revision
                FROM website_sections
                WHERE id = ?
                FOR UPDATE
            ");

            $stmt->execute([$id]);

            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row || (int) $row['revision'] !== $revision) {

                $db->rollBack();

                respond([
                    'error' => 'Section changed. Reload the builder.'
                ], 409);
            }

            $stmt = $db->prepare("
                DELETE FROM website_sections WHERE id = ?
            ");

            $stmt->execute([$id]);

            if (!empty($row['asset_id'])) {

                $stmt = $db->prepare("
                    DELETE FROM website_assets
                    WHERE id = ?
                    AND NOT EXISTS (
                        SELECT 1
                        FROM website_sections
                        WHERE asset_id = ?
                    )
                ");

                $stmt->execute([
                    $row['asset_id'],
                    $row['asset_id']
                ]);
            }

            $db->commit();

            respond(['success' => true]);

            // ======================================
            // REORDER SECTIONS
            // ======================================

        case 'order':

            $ids = json_decode(
                (string) ($_POST['ids'] ?? '[]'),
                true,
                8,
                JSON_THROW_ON_ERROR
            );

            if (!is_array($ids) || count($ids) > 100) {
                throw new InvalidArgumentException('Invalid section order.');
            }

            $ids = array_map('wbId', $ids);

            if (count($ids) !== count(array_unique($ids))) {
                throw new InvalidArgumentException('Duplicate section ID.');
            }

            $db->beginTransaction();

            $current = $db->query("
                SELECT id FROM website_sections FOR UPDATE
            ")->fetchAll(PDO::FETCH_COLUMN);

            $expected = $ids;

            sort($current);
            sort($expected);

            if ($current !== $expected) {

                $db->rollBack();

                respond([
                    'error' => 'Section list changed. Reload the builder.'
                ], 409);
            }

            $stmt = $db->prepare("
                UPDATE website_sections
                SET sort_order = ?
                WHERE id = ?
            ");

            foreach ($ids as $index => $id) {
                $stmt->execute([$index + 1, $id]);
            }

            $db->commit();

            respond(['success' => true]);

            // ======================================
            // SECURE IMAGE UPLOAD
            // ======================================

        case 'upload':

            $file = $_FILES['image'] ?? null;

            if (
                !$file ||
                $file['error'] !== UPLOAD_ERR_OK ||
                !is_uploaded_file($file['tmp_name']) ||
                $file['size'] > 3 * 1024 * 1024
            ) {
                respond(['error' => 'Invalid image upload. Max 3 MB.'], 400);
            }

            $binary = file_get_contents($file['tmp_name']);

            $info = @getimagesizefromstring($binary);

            if (!$info) {
                respond(['error' => 'Invalid image.'], 400);
            }

            if (!in_array(
                $info['mime'],
                ['image/jpeg', 'image/png', 'image/webp'],
                true
            )) {
                respond(['error' => 'Only JPG, PNG and WebP allowed.'], 400);
            }

            if (
                $info[0] > 4000 ||
                $info[1] > 4000 ||
                $info[0] * $info[1] > 8000000
            ) {
                respond(['error' => 'Image dimensions are too large.'], 400);
            }

            $image = @imagecreatefromstring($binary);

            if (!$image) {
                respond(['error' => 'Unable to decode image.'], 400);
            }

            imagepalettetotruecolor($image);
            imagealphablending($image, false);
            imagesavealpha($image, true);

            ob_start();

            $encoded = imagewebp($image, null, 85);

            $webp = ob_get_clean();

            imagedestroy($image);

            if (!$encoded || !$webp || strlen($webp) > 3 * 1024 * 1024) {
                respond(['error' => 'Unable to process image.'], 400);
            }

            $usage = (int) $db->query("
                SELECT COALESCE(SUM(file_size), 0)
                FROM website_assets
            ")->fetchColumn();

            if ($usage + strlen($webp) > 100 * 1024 * 1024) {
                respond(['error' => 'Website image storage limit reached.'], 413);
            }

            $id = bin2hex(random_bytes(16));

            $stmt = $db->prepare("
                INSERT INTO website_assets (
                    id,
                    file_name,
                    mime_type,
                    file_size,
                    width,
                    height,
                    image,
                    created_by
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $id,
                $id . '.webp',
                'image/webp',
                strlen($webp),
                $info[0],
                $info[1],
                $webp,
                $adminId
            ]);

            respond([
                'success' => true,
                'id' => $id
            ]);

        default:

            respond(['error' => 'Invalid action.'], 400);
    }
} catch (InvalidArgumentException | JsonException $e) {

    if ($db->inTransaction()) {
        $db->rollBack();
    }

    respond(['error' => 'Invalid section configuration or request.'], 400);
} catch (Throwable $e) {

    if ($db->inTransaction()) {
        $db->rollBack();
    }

    error_log('Website Builder: ' . $e->getMessage());

    respond([
        'error' => 'Server operation failed. Check server logs.'
    ], 500);
}
