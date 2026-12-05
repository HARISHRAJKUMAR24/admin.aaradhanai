<?php

declare(strict_types=1);

ob_start();

ini_set('display_errors', '0');
ini_set('log_errors', '1');

error_reporting(E_ALL);

// ======================================
// JSON RESPONSE
// ======================================

function respond(array $data, int $status = 200): never
{
    $json = json_encode(
        $data,
        JSON_UNESCAPED_UNICODE |
            JSON_INVALID_UTF8_SUBSTITUTE
    );

    if ($json === false) {
        $status = 500;
        $json = '{"success":false,"error":"JSON encoding failed."}';
    }

    if (ob_get_level() > 0) {
        ob_clean();
    }

    http_response_code($status);

    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');

    echo $json;

    exit;
}

// ======================================
// UNEXPECTED ERROR HANDLER
// ======================================

set_exception_handler(static function (Throwable $e): void {

    error_log(
        'Website Builder Error: ' .
            $e->getMessage() .
            ' in ' . $e->getFile() .
            ':' . $e->getLine()
    );

    respond([
        'success' => false,
        'error' => 'Website Builder server error. Check PHP error log.'
    ], 500);
});

// ======================================
// REQUIRED FILES
// ======================================

require_once __DIR__ . '/../config/autoload.php';
require_once __DIR__ . '/../includes/website-builder-core.php';

// ======================================
// DELETE UNUSED IMAGE FILE
// ======================================

function wbDeleteAssetFile(?string $relPath): void
{
    if (empty($relPath)) {
        return;
    }

    $adminRoot = realpath(__DIR__ . '/..');
    $uploadRoot = realpath(__DIR__ . '/../uploads/website');

    if (!$adminRoot || !$uploadRoot) {
        return;
    }

    $fullFile = realpath(
        $adminRoot . DIRECTORY_SEPARATOR .
            str_replace(
                ['/', '\\'],
                DIRECTORY_SEPARATOR,
                ltrim($relPath, '/\\')
            )
    );

    if (
        !$fullFile ||
        !is_file($fullFile) ||
        strpos(
            $fullFile,
            $uploadRoot . DIRECTORY_SEPARATOR
        ) !== 0
    ) {
        return;
    }

    @unlink($fullFile);

    $randomDir = dirname($fullFile);

    if (
        $randomDir !== $uploadRoot &&
        is_dir($randomDir) &&
        count(@scandir($randomDir) ?: []) === 2
    ) {
        @rmdir($randomDir);

        $dateDir = dirname($randomDir);

        if (
            $dateDir !== $uploadRoot &&
            strpos(
                $dateDir,
                $uploadRoot . DIRECTORY_SEPARATOR
            ) === 0 &&
            is_dir($dateDir) &&
            count(@scandir($dateDir) ?: []) === 2
        ) {
            @rmdir($dateDir);
        }
    }
}

// ======================================
// CLEANUP UNUSED ASSET
// ======================================

function wbCleanupUnusedAsset(
    PDO $db,
    ?string $assetId
): ?string {

    if (
        empty($assetId) ||
        !preg_match('/^[a-f0-9]{32}$/D', $assetId)
    ) {
        return null;
    }

    $checkStmt = $db->prepare("
        SELECT COUNT(*)
        FROM website_sections
        WHERE asset_id = ?
    ");

    $checkStmt->execute([$assetId]);

    if ((int) $checkStmt->fetchColumn() > 0) {
        return null;
    }

    $pathStmt = $db->prepare("
        SELECT file_name
        FROM website_assets
        WHERE id = ?
        LIMIT 1
    ");

    $pathStmt->execute([$assetId]);

    $filePath = $pathStmt->fetchColumn() ?: null;

    $delStmt = $db->prepare("
        DELETE FROM website_assets
        WHERE id = ?
    ");

    $delStmt->execute([$assetId]);

    return $filePath;
}

// ======================================
// MAIN REQUEST
// ======================================

try {

    // ======================================
    // POST REQUEST ONLY
    // ======================================

    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {

        header('Allow: POST');

        respond([
            'success' => false,
            'error' => 'POST required.'
        ], 405);
    }

    // ======================================
    // ADMIN & STAFF AUTHENTICATION
    // ======================================

    $user = getAuthenticatedUser();

    if (!$user || empty($user['id'])) {

        respond([
            'success' => false,
            'error' => 'Please login again.'
        ], 401);
    }

    // ======================================
    // WEBSITE BUILDER PAGE PERMISSION
    // (FIXED: slug now matches website-builder.php)
    // ======================================

    if (!canAccessPage('website-builder')) {

        respond([
            'success' => false,
            'error' => 'You do not have permission to access Website Builder.'
        ], 403);
    }

    // Existing audit columns reference Admin IDs.
    // Staff actions use NULL.

    $adminId = isSuperAdmin()
        ? (int) $user['id']
        : null;

    // ======================================
    // SESSION
    // ======================================

    if (session_status() !== PHP_SESSION_ACTIVE) {

        if (!session_start()) {

            respond([
                'success' => false,
                'error' => 'Unable to start security session.'
            ], 500);
        }
    }

    // ======================================
    // CSRF SECURITY
    // ======================================

    $csrf = $_POST['csrf'] ?? '';

    $sessionCsrf = $_SESSION['website_csrf'] ?? '';

    if (
        !is_string($csrf) ||
        !is_string($sessionCsrf) ||
        $csrf === '' ||
        $sessionCsrf === '' ||
        !hash_equals($sessionCsrf, $csrf)
    ) {

        respond([
            'success' => false,
            'error' => 'Invalid security token. Please refresh the page.'
        ], 403);
    }

    // Release PHP session lock.
    // Builder requests do not modify session data.

    session_write_close();

    // ======================================
    // REQUEST SIZE VALIDATION
    // ======================================

    if (
        (int) ($_SERVER['CONTENT_LENGTH'] ?? 0)
        > 6 * 1024 * 1024
    ) {

        respond([
            'success' => false,
            'error' => 'Request is too large.'
        ], 413);
    }

    // ======================================
    // REQUEST ACTION
    // ======================================

    $action = $_POST['action'] ?? '';

    if (!is_string($action)) {

        respond([
            'success' => false,
            'error' => 'Invalid action.'
        ], 400);
    }

    switch ($action) {

        // ======================================
        // LOAD SECTIONS + LIVE PREVIEW DATA
        // ======================================

        case 'load':

            $stmt = $db->query("
                SELECT
                    s.*,
                    a.file_name AS asset_path
                FROM website_sections s
                LEFT JOIN website_assets a
                    ON a.id = s.asset_id
                ORDER BY
                    s.sort_order ASC,
                    s.created_at ASC,
                    s.id ASC
            ");

            $sections = array_map(

                static function (array $row): array {

                    $sec = wbRowToSection($row);

                    $sec['assetPath'] =
                        $row['asset_path'] ?? null;

                    return $sec;
                },

                $stmt->fetchAll(PDO::FETCH_ASSOC)
            );

            respond([
                'success' => true,
                'sections' => $sections,
                'liveData' => wbFetchLiveData($db)
            ]);

            // ======================================
            // SAVE INDIVIDUAL SECTION
            // ======================================

        case 'save':

            $raw = $_POST['section'] ?? '';

            if (
                !is_string($raw) ||
                strlen($raw) > 150000
            ) {

                respond([
                    'success' => false,
                    'error' => 'Invalid section data.'
                ], 400);
            }

            $input = json_decode(
                $raw,
                true,
                32,
                JSON_THROW_ON_ERROR
            );

            if (!is_array($input)) {

                respond([
                    'success' => false,
                    'error' => 'Invalid section data.'
                ], 400);
            }

            $section = wbCleanSection($input);

            $revision = (int) (
                $_POST['revision'] ?? 0
            );

            $db->beginTransaction();

            $stmt = $db->prepare("
                SELECT
                    id,
                    asset_id,
                    revision
                FROM website_sections
                WHERE id = ?
                FOR UPDATE
            ");

            $stmt->execute([
                $section['id']
            ]);

            $existing = $stmt->fetch(
                PDO::FETCH_ASSOC
            );

            // ======================================
            // REVISION VALIDATION
            // ======================================

            if (
                (
                    $existing &&
                    (int) $existing['revision'] !== $revision
                ) ||
                (
                    !$existing &&
                    $revision !== 0
                )
            ) {

                $db->rollBack();

                respond([
                    'success' => false,
                    'error' => 'Section changed. Reload and try again.'
                ], 409);
            }

            // ======================================
            // VALIDATE SECTION IMAGE
            // ======================================

            $assetPath = null;

            if ($section['asset'] !== null) {

                $stmt = $db->prepare("
                    SELECT file_name
                    FROM website_assets
                    WHERE id = ?
                    FOR UPDATE
                ");

                $stmt->execute([
                    $section['asset']
                ]);

                $assetPath = $stmt->fetchColumn();

                if (!$assetPath) {

                    throw new InvalidArgumentException(
                        'Image not found.'
                    );
                }
            }

            // ======================================
            // SECTION VALUES
            // ======================================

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

            // ======================================
            // UPDATE EXISTING SECTION
            // ======================================

            if ($existing) {

                $stmt = $db->prepare("
                    UPDATE website_sections
                    SET
                        section_title = ?,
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

                // ======================================
                // CREATE NEW SECTION
                // ======================================

                $count = (int) $db->query("
                    SELECT COUNT(*)
                    FROM website_sections
                ")->fetchColumn();

                if ($count >= 100) {

                    throw new InvalidArgumentException(
                        'Maximum 100 sections allowed.'
                    );
                }

                $order = (int) $db->query("
                    SELECT
                        COALESCE(MAX(sort_order), 0) + 1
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
                    ) VALUES (
                        ?, ?, ?, ?, ?, ?, ?,
                        ?, ?, ?, ?, ?, ?, ?
                    )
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

            // ======================================
            // CLEANUP OLD IMAGE
            // ======================================

            $oldAsset = $existing['asset_id'] ?? null;

            $fileToDelete = null;

            if (
                $oldAsset &&
                $oldAsset !== $section['asset']
            ) {

                $fileToDelete = wbCleanupUnusedAsset(
                    $db,
                    $oldAsset
                );
            }

            $db->commit();

            if ($fileToDelete) {
                wbDeleteAssetFile($fileToDelete);
            }

            respond([
                'success' => true,
                'revision' => $newRevision,
                'assetPath' => $assetPath
            ]);

            // ======================================
            // DELETE SECTION
            // ======================================

        case 'delete':

            $id = wbId($_POST['id'] ?? '');

            $revision = (int) (
                $_POST['revision'] ?? 0
            );

            $db->beginTransaction();

            $stmt = $db->prepare("
                SELECT
                    asset_id,
                    revision
                FROM website_sections
                WHERE id = ?
                FOR UPDATE
            ");

            $stmt->execute([$id]);

            $row = $stmt->fetch(
                PDO::FETCH_ASSOC
            );

            if (
                !$row ||
                (int) $row['revision'] !== $revision
            ) {

                $db->rollBack();

                respond([
                    'success' => false,
                    'error' => 'Section changed. Reload the builder.'
                ], 409);
            }

            $stmt = $db->prepare("
                DELETE FROM website_sections
                WHERE id = ?
            ");

            $stmt->execute([$id]);

            $fileToDelete = null;

            if (!empty($row['asset_id'])) {

                $fileToDelete = wbCleanupUnusedAsset(
                    $db,
                    $row['asset_id']
                );
            }

            $db->commit();

            if ($fileToDelete) {
                wbDeleteAssetFile($fileToDelete);
            }

            respond([
                'success' => true
            ]);

            // ======================================
            // REORDER SECTIONS
            // ======================================

        case 'order':

            $rawIds = $_POST['ids'] ?? '[]';

            if (!is_string($rawIds)) {

                throw new InvalidArgumentException(
                    'Invalid section order.'
                );
            }

            $ids = json_decode(
                $rawIds,
                true,
                8,
                JSON_THROW_ON_ERROR
            );

            if (
                !is_array($ids) ||
                count($ids) > 100
            ) {

                throw new InvalidArgumentException(
                    'Invalid section order.'
                );
            }

            $ids = array_map('wbId', $ids);

            if (
                count($ids) !==
                count(array_unique($ids))
            ) {

                throw new InvalidArgumentException(
                    'Duplicate section ID.'
                );
            }

            $db->beginTransaction();

            $current = $db->query("
                SELECT id
                FROM website_sections
                FOR UPDATE
            ")->fetchAll(PDO::FETCH_COLUMN);

            $expected = $ids;

            sort($current);
            sort($expected);

            if ($current !== $expected) {

                $db->rollBack();

                respond([
                    'success' => false,
                    'error' => 'Section list changed. Reload the builder.'
                ], 409);
            }

            $stmt = $db->prepare("
                UPDATE website_sections
                SET sort_order = ?
                WHERE id = ?
            ");

            foreach ($ids as $index => $id) {

                $stmt->execute([
                    $index + 1,
                    $id
                ]);
            }

            $db->commit();

            respond([
                'success' => true
            ]);

            // ======================================
            // IMAGE UPLOAD
            // ======================================

        case 'upload':

            $file = $_FILES['image'] ?? null;

            if (
                !$file ||
                ($file['error'] ?? null) !== UPLOAD_ERR_OK ||
                !is_string($file['tmp_name'] ?? null) ||
                !is_uploaded_file($file['tmp_name'])
            ) {

                respond([
                    'success' => false,
                    'error' => 'Invalid image upload.'
                ], 400);
            }

            // ======================================
            // IMAGE SIZE
            // ======================================

            if ($file['size'] > 3 * 1024 * 1024) {

                respond([
                    'success' => false,
                    'error' => 'Image must be under 3 MB.'
                ], 400);
            }

            // ======================================
            // IMAGE EXTENSION
            // ======================================

            $ext = strtolower(
                pathinfo(
                    $file['name'],
                    PATHINFO_EXTENSION
                )
            );

            $allowedExts = [
                'png',
                'jpg',
                'jpeg',
                'webp'
            ];

            if (!in_array($ext, $allowedExts, true)) {

                respond([
                    'success' => false,
                    'error' => 'Only JPG, PNG and WebP allowed.'
                ], 400);
            }

            // ======================================
            // IMAGE VALIDATION
            // ======================================

            $info = @getimagesize(
                $file['tmp_name']
            );

            if (!$info) {

                respond([
                    'success' => false,
                    'error' => 'Invalid image file.'
                ], 400);
            }

            $mimeMap = [
                'jpg' => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'png' => 'image/png',
                'webp' => 'image/webp'
            ];

            $mime = $mimeMap[$ext];

            $finfo = new finfo(
                FILEINFO_MIME_TYPE
            );

            $actualMime = $finfo->file(
                $file['tmp_name']
            );

            if (
                $actualMime !== $mime ||
                ($info['mime'] ?? '') !== $mime
            ) {

                respond([
                    'success' => false,
                    'error' => 'Image format does not match its extension.'
                ], 400);
            }

            // ======================================
            // UPLOAD DIRECTORY
            // ======================================

            $adminRoot = realpath(
                __DIR__ . '/..'
            );

            if (!$adminRoot) {

                respond([
                    'success' => false,
                    'error' => 'Server path error.'
                ], 500);
            }

            $baseName = pathinfo(
                $file['name'],
                PATHINFO_FILENAME
            );

            $safeBase = preg_replace(
                '/[^a-zA-Z0-9_-]+/',
                '-',
                $baseName
            );

            $safeBase = trim(
                (string) $safeBase,
                '-'
            ) ?: 'section-image';

            $safeBase = substr(
                $safeBase,
                0,
                120
            );

            $dateFolder = date('d-m-Y');

            $randomFolder = bin2hex(
                random_bytes(8)
            );

            $relDir = 'uploads/website/' .
                $dateFolder . '/' .
                $randomFolder;

            $absDir = $adminRoot .
                DIRECTORY_SEPARATOR .
                str_replace(
                    '/',
                    DIRECTORY_SEPARATOR,
                    $relDir
                );

            if (
                !is_dir($absDir) &&
                !mkdir($absDir, 0755, true) &&
                !is_dir($absDir)
            ) {

                respond([
                    'success' => false,
                    'error' => 'Unable to create upload directory.'
                ], 500);
            }

            // ======================================
            // SAVE IMAGE FILE
            // ======================================

            $finalFile = $safeBase . '.' . $ext;

            $relPath = $relDir . '/' . $finalFile;

            $absoluteFile = $absDir .
                DIRECTORY_SEPARATOR .
                $finalFile;

            if (
                !move_uploaded_file(
                    $file['tmp_name'],
                    $absoluteFile
                )
            ) {

                respond([
                    'success' => false,
                    'error' => 'Failed to save uploaded image.'
                ], 500);
            }

            // ======================================
            // SAVE IMAGE DATABASE RECORD
            // ======================================

            $id = bin2hex(
                random_bytes(16)
            );

            try {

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
                    ) VALUES (
                        ?, ?, ?, ?, ?, ?, '', ?
                    )
                ");

                $stmt->execute([
                    $id,
                    $relPath,
                    $mime,
                    (int) $file['size'],
                    (int) ($info[0] ?? 0),
                    (int) ($info[1] ?? 0),
                    $adminId
                ]);
            } catch (Throwable $e) {

                wbDeleteAssetFile($relPath);

                throw $e;
            }

            // ======================================
            // REMOVE PREVIOUS UNUSED IMAGE
            // ======================================

            $replaceAsset =
                $_POST['replace_asset'] ?? '';

            if (
                is_string($replaceAsset) &&
                $replaceAsset !== ''
            ) {

                $oldFile = wbCleanupUnusedAsset(
                    $db,
                    $replaceAsset
                );

                if ($oldFile) {
                    wbDeleteAssetFile($oldFile);
                }
            }

            respond([
                'success' => true,
                'id' => $id,
                'path' => $relPath
            ]);

            // ======================================
            // INVALID ACTION
            // ======================================

        default:

            respond([
                'success' => false,
                'error' => 'Invalid action.'
            ], 400);
    }

    // ======================================
    // VALIDATION ERROR
    // ======================================

} catch (InvalidArgumentException | JsonException $e) {

    if (
        isset($db) &&
        $db instanceof PDO &&
        $db->inTransaction()
    ) {
        $db->rollBack();
    }

    respond([
        'success' => false,
        'error' => $e->getMessage()
            ?: 'Invalid section configuration or request.'
    ], 400);

    // ======================================
    // SERVER ERROR
    // ======================================

} catch (Throwable $e) {

    if (
        isset($db) &&
        $db instanceof PDO &&
        $db->inTransaction()
    ) {
        $db->rollBack();
    }

    error_log(
        'Website Builder Error: ' .
            $e->getMessage() .
            ' in ' . $e->getFile() .
            ':' . $e->getLine()
    );

    respond([
        'success' => false,
        'error' => 'Website Builder server error. Check PHP error log.'
    ], 500);
}