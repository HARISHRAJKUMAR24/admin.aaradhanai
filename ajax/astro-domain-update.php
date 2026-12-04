<?php

require_once __DIR__ . '/../config/autoload.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function respond($code, $message, $extra = [])
{
    http_response_code($code);

    echo json_encode(array_merge([
        'success' => $code >= 200 && $code < 300,
        'message' => $message
    ], $extra), JSON_UNESCAPED_UNICODE);

    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, 'Method not allowed.');
}

$admin = getAuthenticatedAdmin();

if (!$admin) {
    respond(401, 'Please sign in again.');
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (
    !is_string($_POST['csrf'] ?? null) ||
    empty($_SESSION['astro_csrf']) ||
    !hash_equals(
        $_SESSION['astro_csrf'],
        $_POST['csrf']
    )
) {
    respond(403, 'Invalid security token.');
}

// ==========================================
// INPUT HELPERS
// ==========================================

function postText($key, $default = '')
{
    $value = $_POST[$key] ?? $default;

    if (!is_string($value)) {
        throw new InvalidArgumentException(
            'Invalid field: ' . $key
        );
    }

    return trim($value);
}

function postJson($key)
{
    $value = json_decode(
        postText($key),
        true,
        32,
        JSON_THROW_ON_ERROR
    );

    if (!is_array($value)) {
        throw new InvalidArgumentException(
            'Invalid configuration: ' . $key
        );
    }

    return $value;
}

function encodeJson($value)
{
    return json_encode(
        $value,
        JSON_UNESCAPED_UNICODE |
            JSON_THROW_ON_ERROR
    );
}

// Delete only a managed Astro Domain image and its empty upload folder.
function deleteAstroDomainImage(?string $path): void
{
    if (!$path || !preg_match('~^uploads/astro-domains/[0-9]{2}-[0-9]{2}-[0-9]{4}/[a-f0-9]{32}/main\.(jpg|png|webp)$~D', $path)) {
        return;
    }

    $root = realpath(dirname(__DIR__) . '/uploads/astro-domains');
    $absolute = dirname(__DIR__) . '/' . $path;
    $folder = realpath(dirname($absolute));
    if ($root === false || $folder === false ||
        !str_starts_with($folder, $root . DIRECTORY_SEPARATOR) ||
        is_link(dirname($absolute)) || is_link(dirname(dirname($absolute))) ||
        is_link($absolute)) {
        return;
    }

    if (is_file($absolute) && !@unlink($absolute)) {
        error_log('Astro Domain image cleanup failed.');
        return;
    }

    // Never recursively delete unrelated files or shared date folders.
    @rmdir($folder);
}

$uploadedFile = null;
$newImagePath = null;

try {

    // ======================================
    // DOMAIN ID
    // ======================================

    $id = filter_var(
        postText('id'),
        FILTER_VALIDATE_INT
    );

    if (!$id || $id < 1) {
        throw new InvalidArgumentException(
            'Invalid Astro Domain ID.'
        );
    }

    // ======================================
    // GENERAL CONFIGURATION
    // ======================================

    $name = postText('name');
    $slug = postText('slug');
    $shortDescription = postText('short_description');
    $description = postText('description');

    $status = postText('status', '1');
    $publishStatus = postText('publish_status', 'draft');

    if (
        $name === '' ||
        mb_strlen($name) > 150 ||
        strlen($slug) > 150 ||
        !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slug)
    ) {
        throw new InvalidArgumentException(
            'Enter a valid domain name and slug.'
        );
    }

    if (mb_strlen($shortDescription) > 255) {
        throw new InvalidArgumentException(
            'Short description is too long.'
        );
    }

    if (
        !in_array($status, ['0', '1'], true) ||
        !in_array(
            $publishStatus,
            ['draft', 'published'],
            true
        )
    ) {
        throw new InvalidArgumentException(
            'Invalid domain status.'
        );
    }

    // ======================================
    // DOMAIN CONFIGURATION
    // ======================================

    $languages = postJson('languages');
    $formConfig = postJson('form_config');
    $designConfig = postJson('design_config');
    $aiConfig = postJson('ai_config');
    $topicsConfig = postJson('topics_config');

    $systemPrompt = postText('system_prompt');

    if (
        !$languages ||
        !$formConfig ||
        !$topicsConfig ||
        $systemPrompt === ''
    ) {
        throw new InvalidArgumentException(
            'Languages, form fields, topics and system prompt are required.'
        );
    }

    if (
        !array_is_list($languages) ||
        !array_is_list($formConfig) ||
        !array_is_list($topicsConfig) ||
        count($formConfig) > 200 ||
        count($topicsConfig) > 100
    ) {
        throw new InvalidArgumentException(
            'Invalid domain configuration.'
        );
    }

    // ======================================
    // VALIDATE LANGUAGES
    // ======================================

    foreach ($languages as $language) {

        if (
            !is_string($language) ||
            !preg_match('/^[a-z]{2,3}$/D', $language)
        ) {
            throw new InvalidArgumentException(
                'Invalid language.'
            );
        }
    }

    $languages = array_values(
        array_unique($languages)
    );

    // ======================================
    // VALIDATE FORM FIELDS
    // ======================================

    $fieldKeys = [];

    foreach ($formConfig as $field) {

        $key = $field['key'] ?? '';

        if (
            !is_array($field) ||
            !is_string($key) ||
            !preg_match(
                '/^[a-zA-Z][a-zA-Z0-9_]{0,79}$/D',
                $key
            ) ||
            isset($fieldKeys[$key])
        ) {
            throw new InvalidArgumentException(
                'Invalid or duplicate form field.'
            );
        }

        $fieldKeys[$key] = true;
    }

    // ======================================
    // VALIDATE TOPICS
    // ======================================

    foreach ($topicsConfig as &$topic) {

        if (
            !is_string($topic) ||
            trim($topic) === ''
        ) {
            throw new InvalidArgumentException(
                'Invalid prediction topic.'
            );
        }

        $topic = trim($topic);
    }

    unset($topic);

    $topicsConfig = array_values(
        array_unique($topicsConfig)
    );

    // ======================================
    // CUSTOM AI CONFIGURATION
    // ======================================

    foreach (['provider', 'base_url', 'model'] as $key) {

        if (!is_string($aiConfig[$key] ?? null)) {
            throw new InvalidArgumentException(
                'Invalid AI configuration.'
            );
        }
    }

    $provider = trim($aiConfig['provider']);
    $baseUrl = rtrim(trim($aiConfig['base_url']), '/');
    $model = trim($aiConfig['model']);

    $apiKey = postText('ai_api_key');

    if ($baseUrl !== '') {

        $urlParts = parse_url($baseUrl);

        if (
            !filter_var($baseUrl, FILTER_VALIDATE_URL) ||
            ($urlParts['scheme'] ?? '') !== 'https' ||
            empty($urlParts['host']) ||
            isset($urlParts['user']) ||
            isset($urlParts['pass']) ||
            isset($urlParts['query']) ||
            isset($urlParts['fragment'])
        ) {
            throw new InvalidArgumentException(
                'Enter a valid HTTPS API Base URL.'
            );
        }
    }

    $aiConfig = [
        'provider' => $provider,
        'base_url' => $baseUrl,
        'model' => $model
    ];

    // ======================================
    // LOAD EXISTING DOMAIN
    // ======================================

    $db->beginTransaction();

    $stmt = $db->prepare("
        SELECT
            `id`,
            `main_image`,
            `ai_api_key_encrypted`
        FROM `astro_domains`
        WHERE `id` = :id
        LIMIT 1
        FOR UPDATE
    ");

    $stmt->execute([
        'id' => $id
    ]);

    $existingDomain = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$existingDomain) {

        $db->rollBack();

        respond(404, 'Astro Domain not found.');
    }

    // ======================================
    // RETAIN OR REPLACE API KEY
    // ======================================

    $encryptedApiKey =
        $existingDomain['ai_api_key_encrypted'];

    if ($apiKey !== '') {

        $encryptedApiKey = encryptApiKey($apiKey);
    }

    if (
        $publishStatus === 'published' &&
        (
            $provider === '' ||
            $baseUrl === '' ||
            $model === '' ||
            empty($encryptedApiKey)
        )
    ) {
        throw new InvalidArgumentException(
            'Published domains require provider, API URL, model and API key.'
        );
    }

    // ======================================
    // RETAIN OR REMOVE EXISTING IMAGE
    // ======================================

    $mainImage = $existingDomain['main_image'];

    if (postText('remove_image') === '1') {
        $mainImage = null;
    }

    // ======================================
    // NEW IMAGE UPLOAD
    // ======================================

    $file = $_FILES['main_image'] ?? null;

    if (
        $file &&
        $file['error'] !== UPLOAD_ERR_NO_FILE
    ) {

        if (
            $file['error'] !== UPLOAD_ERR_OK ||
            $file['size'] > 3 * 1024 * 1024 ||
            !is_uploaded_file($file['tmp_name'])
        ) {
            throw new InvalidArgumentException(
                'Invalid image. Maximum size is 3 MB.'
            );
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))
            ->file($file['tmp_name']);

        $allowed = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp'
        ];

        $extension = $allowed[$mime] ?? null;

        $size = @getimagesize($file['tmp_name']);

        if (
            !$extension ||
            !$size ||
            $size[0] * $size[1] > 20000000
        ) {
            throw new InvalidArgumentException(
                'Choose a valid JPG, PNG or WEBP image.'
            );
        }

        $folder = 'uploads/astro-domains/'
            . date('d-m-Y')
            . '/'
            . bin2hex(random_bytes(16));

        $absoluteFolder = dirname(__DIR__)
            . '/'
            . $folder;

        if (
            !is_dir($absoluteFolder) &&
            !mkdir($absoluteFolder, 0755, true)
        ) {
            throw new RuntimeException(
                'Unable to create image directory.'
            );
        }

        $mainImage = $folder . '/main.' . $extension;
        $newImagePath = $mainImage;

        $uploadedFile = dirname(__DIR__)
            . '/'
            . $mainImage;

        if (
            !move_uploaded_file(
                $file['tmp_name'],
                $uploadedFile
            )
        ) {
            throw new RuntimeException(
                'Image upload failed.'
            );
        }
    }

    // ======================================
    // UPDATE ASTRO DOMAIN
    // ======================================

    $stmt = $db->prepare("
        UPDATE `astro_domains`
        SET
            `name` = :name,
            `slug` = :slug,
            `short_description` = :short_description,
            `description` = :description,
            `main_image` = :main_image,
            `languages` = :languages,
            `form_config` = :form_config,
            `design_config` = :design_config,
            `ai_config` = :ai_config,
            `ai_api_key_encrypted` = :ai_api_key_encrypted,
            `topics_config` = :topics_config,
            `system_prompt` = :system_prompt,
            `status` = :status,
            `publish_status` = :publish_status,
            `updated_by` = :updated_by
        WHERE `id` = :id
    ");

    $stmt->execute([
        'name' => $name,
        'slug' => $slug,
        'short_description' => $shortDescription,
        'description' => $description,
        'main_image' => $mainImage,
        'languages' => encodeJson($languages),
        'form_config' => encodeJson($formConfig),
        'design_config' => encodeJson($designConfig),
        'ai_config' => encodeJson($aiConfig),
        'ai_api_key_encrypted' => $encryptedApiKey,
        'topics_config' => encodeJson($topicsConfig),
        'system_prompt' => $systemPrompt,
        'status' => (int)$status,
        'publish_status' => $publishStatus,
        'updated_by' => (int)$admin['id'],
        'id' => $id
    ]);

    $db->commit();

    $uploadedFile = null;
    $newImagePath = null;

    // Remove the previous image only after the new database state is saved.
    if ($existingDomain['main_image'] !== $mainImage) {
        deleteAstroDomainImage($existingDomain['main_image']);
    }

    respond(200, 'Astro Domain updated successfully.', [
        'id' => $id
    ]);
} catch (Throwable $e) {

    if ($db->inTransaction()) {
        $db->rollBack();
    }

    if ($newImagePath !== null) {
        deleteAstroDomainImage($newImagePath);
    }

    if (
        $e instanceof PDOException &&
        (int)($e->errorInfo[1] ?? 0) === 1062
    ) {
        respond(409, 'This domain slug already exists.');
    }

    if ($e instanceof InvalidArgumentException) {
        respond(422, $e->getMessage());
    }

    if ($e instanceof JsonException) {
        respond(422, 'Invalid configuration JSON.');
    }

    error_log('Astro Domain update failed: ' . get_class($e));

    respond(
        500,
        'Unable to update domain. Check server and encryption configuration.'
    );
}
