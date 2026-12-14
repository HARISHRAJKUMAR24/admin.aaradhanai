<?php

require_once __DIR__ . '/../config/autoload.php';
require_once __DIR__ . '/../config/astro-interconnect.php';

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

// CHANGED: allow Super Admin and Staff (by page permission)
$user = getAuthenticatedUser();

if (!$user || empty($user['id'])) {
    respond(401, 'Please sign in again.');
}

if (!canAccessPage('add-astro-domain')) {
    respond(403, 'You do not have permission to add Astro Domains.');
}

// Audit columns reference admin IDs. Staff actions use NULL.
$adminId = isSuperAdmin() ? (int)$user['id'] : null;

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

// Reject explicit executable markup in design JSON only, not AI prompts.
function inspectDesignSecurity($value): void
{
    if (is_array($value)) {
        foreach ($value as $key => $item) {
            inspectDesignSecurity($key);
            inspectDesignSecurity($item);
        }
        return;
    }
    if (!is_string($value)) return;
    $decoded = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    if (!preg_match('~<\s*/?\s*(?:script|iframe|object|embed)\b|<[^>]*\bon[a-z]+\s*=|^\s*javascript\s*:~i', $decoded)) return;
    error_log('Astro form design: executable payload rejected; admin session terminated.');
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time()-42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    respond(403, 'Unsafe design content rejected. Please sign in again.', ['security_logout'=>true]);
}

function validateAstroFormDesign(array $design): array
{
    inspectDesignSecurity($design);
    $limits = ['radius'=>[0,40],'height'=>[24,100],'gap'=>[0,50],'padding'=>[0,50],'fontSize'=>[10,30],'desktop'=>[1,4],'tablet'=>[1,4],'mobile'=>[1,2],'choiceColumns'=>[1,6],'choiceTabletColumns'=>[1,6],'choiceMobileColumns'=>[1,4],'choiceGap'=>[0,30],'choiceRadius'=>[0,40],'choiceIconSize'=>[20,64],'choiceMinHeight'=>[44,160]];
    $advancedColors = ['inputBackground','inputTextColor','labelColor','buttonBackground','buttonTextColor','focusColor','headingColor','placeholderColor'];
    $advancedLimits = ['inputPadding'=>[0,30],'labelSize'=>[10,30],'labelWeight'=>[100,900],'buttonRadius'=>[0,50],'buttonHeight'=>[32,100],'buttonFontSize'=>[10,30],'headingSize'=>[14,48],'borderWidth'=>[0,4],'textareaHeight'=>[40,300],'focusWidth'=>[0,6],'controlSize'=>[12,32]];
    foreach ($design as $key => $value) {
        if (in_array($key, $advancedColors, true) || isset($advancedLimits[$key]) || in_array($key, ['buttonAlign','formShadow','formAnimation'], true)) {
            $allowed = ['buttonAlign'=>['left','center','right','stretch'],'formShadow'=>['none','soft','strong'],'formAnimation'=>['none','fade','rise']];
            $ok = $value === null || (in_array($key,$advancedColors,true) ? (is_string($value) && preg_match('/^#[0-9a-f]{6}$/iD',$value)) : (isset($advancedLimits[$key]) ? (is_int($value) && $value >= $advancedLimits[$key][0] && $value <= $advancedLimits[$key][1]) : in_array($value,$allowed[$key],true)));
            if (!$ok) throw new InvalidArgumentException('Invalid design property: '.$key);
            continue;
        }
        $valid = false;
        if (in_array($key, ['color','background','textColor','borderColor'], true)) {
            $valid = is_string($value) && preg_match('/^#[0-9a-fA-F]{6}$/D', $value);
        } elseif (isset($limits[$key])) {
            $valid = is_int($value) && $value >= $limits[$key][0] && $value <= $limits[$key][1];
        } elseif (in_array($key, ['title','buttonText'], true)) {
            $valid = is_string($value) && mb_strlen($value) <= 200 && !preg_match('/[<>\x00-\x1f\x7f]/u', $value);
        } elseif ($key === 'fontFamily') {
            $valid = in_array($value, ['Arial','Verdana','Georgia','Tahoma','sans-serif'], true);
        } elseif ($key === 'choiceStyle') {
            $valid = in_array($value, ['inherit','card','radio'], true);
        } elseif ($key === 'iconCards') {
            $valid = $value === null || is_bool($value);
        } elseif ($key === 'wizard') {
            $valid = is_bool($value);
        } elseif ($key === 'previewLanguage') {
            $valid = in_array($value, ['en','ta','hi','te','ml','kn'], true);
        }
        if (!$valid) throw new InvalidArgumentException('Invalid or unsupported form design property.');
    }
    return $design;
}

// Read-only validation for Preview and Apply; no database writes.
if (($_POST['action'] ?? '') === 'validate_form_design') {
    try {
        $raw = postText('design_config');
        if (strlen($raw) > 80000) respond(422, 'JSON is too large.');
        $data = postJson('design_config');
        inspectDesignSecurity($data);
        if (array_key_exists('design_config', $data)) {
            if (count($data) !== 1 || !is_array($data['design_config'])) respond(422, 'Only design_config is accepted.');
            $data = $data['design_config'];
        }
        validateAstroFormDesign($data);
        respond(200, 'Design validated.');
    } catch (InvalidArgumentException $e) {
        respond(422, $e->getMessage());
    }
}

function encodeJson($value)
{
    return json_encode(
        $value,
        JSON_UNESCAPED_UNICODE |
            JSON_THROW_ON_ERROR
    );
}

function cleanReportTimes($raw): array
{
    if (!is_array($raw) || !array_is_list($raw) || count($raw) > 21) {
        throw new InvalidArgumentException('Invalid report time configuration.');
    }

    $out = [['type' => 'instant', 'text' => '', 'is_default' => false]];
    $seen = [];

    foreach ($raw as $item) {
        if (!is_array($item)) {
            throw new InvalidArgumentException('Invalid report time option.');
        }

        $type = $item['type'] ?? '';

        $text = $item['text'] ?? '';
        if (!is_string($text) || mb_strlen($text) > 250) {
            throw new InvalidArgumentException('Report time text must be at most 250 characters.');
        }
        $text = trim($text);
        $default = $item['is_default'] ?? false;
        if (!is_bool($default)) throw new InvalidArgumentException('Invalid default selection.');
        if ($type === 'instant') {
            $out[0]['text'] = $text;
            $out[0]['is_default'] = $default;
            continue;
        }

        $unit = $item['unit'] ?? '';
        $value = $item['value'] ?? null;

        if (
            $type !== 'delay' ||
            !in_array($unit, ['min', 'hrs'], true) ||
            !is_int($value) ||
            $value < 1 ||
            $value > ($unit === 'hrs' ? 72 : 59)
        ) {
            throw new InvalidArgumentException('Invalid report time option.');
        }

        $total = $unit === 'hrs' ? $value * 60 : $value;

        if (isset($seen[$total])) {
            continue;
        }

        $seen[$total] = true;
        $out[] = ['type' => 'delay', 'value' => $value, 'unit' => $unit, 'text' => $text, 'is_default' => $default];
    }

    $count = count(array_filter($out, static fn($item) => $item['is_default']));
    if ($count > 1) throw new InvalidArgumentException('Choose only one default report time.');
    if ($count === 0) $out[0]['is_default'] = true;
    return $out;
}

$savedFiles = [];
$absoluteFolder = null;

function imageExtension(array $file)
{
    if (
        ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK ||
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

    return $extension;
}

// Convert a datetime-local value (Y-m-d\TH:i) to a MySQL DATETIME.
function parseLocalDate(string $value): ?string
{
    if ($value === '') {
        return null;
    }

    $dt = DateTime::createFromFormat('Y-m-d\TH:i', $value);
    $errors = DateTime::getLastErrors();

    if (!$dt || ($errors && ($errors['warning_count'] || $errors['error_count']))) {
        throw new InvalidArgumentException('Invalid publish date.');
    }

    return $dt->format('Y-m-d H:i:s');
}

try {

    // ======================================
    // GENERAL CONFIGURATION
    // ======================================

    $name = postText('name');
    $slug = postText('slug');
    $shortDescription = postText('short_description');
    $description = postText('description');
    $seo = [];
    foreach (['meta_title'=>255, 'meta_description'=>500, 'meta_keywords'=>1000] as $key => $limit) {
        $value = postText($key);
        if (!mb_check_encoding($value, 'UTF-8') || mb_strlen($value, 'UTF-8') > $limit || preg_match('/[<>\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8'))) {
            throw new InvalidArgumentException('Invalid SEO field: ' . $key);
        }
        $seo[$key] = $value === '' ? null : $value;
    }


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
            ['draft', 'published', 'scheduled'],
            true
        )
    ) {
        throw new InvalidArgumentException(
            'Invalid domain status.'
        );
    }

    // ======================================
    // DURATION, TERMS, SCHEDULE
    // ======================================

    $durationMonthsRaw = postText('duration_months', '0') ?: '0';
    $durationDaysRaw = postText('duration_days', '0') ?: '0';

    if (
        !preg_match('/^\d{1,3}$/D', $durationMonthsRaw) ||
        !preg_match('/^\d{1,4}$/D', $durationDaysRaw)
    ) {
        throw new InvalidArgumentException(
            'Enter valid duration months and days.'
        );
    }

    $durationMonths = (int)$durationMonthsRaw;
    $durationDays = (int)$durationDaysRaw;
    $durationUnit = postText('customer_duration_unit');
    $durationCountRaw = postText('customer_duration');
    if ($durationUnit === '') {
        $durationUnit = $durationMonths && $durationDays ? 'mixed' : ($durationMonths ? 'months' : ($durationDays ? 'days' : 'unlimited'));
        $durationCountRaw = (string)($durationUnit === 'mixed' ? 0 : ($durationMonths ?: $durationDays));
    }
    $limits = ['days'=>9999,'months'=>999,'years'=>83,'unlimited'=>0,'mixed'=>0];
    if (!isset($limits[$durationUnit]) || !preg_match('/^\d{1,4}$/D', $durationCountRaw)) {
        throw new InvalidArgumentException('Invalid customer duration.');
    }
    $durationCount = (int)$durationCountRaw;
    if ($durationCount > $limits[$durationUnit] || ($limits[$durationUnit] > 0 && $durationCount < 1) || ($durationUnit === 'mixed' && (!$durationMonths || !$durationDays))) {
        throw new InvalidArgumentException('Invalid customer duration count.');
    }
    if ($durationUnit !== 'mixed') {
        $durationMonths = $durationUnit === 'years' ? $durationCount * 12 : ($durationUnit === 'months' ? $durationCount : 0);
        $durationDays = $durationUnit === 'days' ? $durationCount : 0;
    }


    $termsConditions = postText('terms_conditions');

    if (mb_strlen($termsConditions) > 20000) {
        throw new InvalidArgumentException(
            'Terms and conditions are too long.'
        );
    }

    $publishFrom = null;
    $publishTo = null;

    if ($publishStatus === 'scheduled') {

        $publishFrom = parseLocalDate(postText('publish_from'));
        $publishTo = parseLocalDate(postText('publish_to'));

        if ($publishFrom === null || $publishTo === null) {
            throw new InvalidArgumentException(
                'Select publish from and publish to date and time.'
            );
        }

        if (strtotime($publishTo) <= strtotime($publishFrom)) {
            throw new InvalidArgumentException(
                'Publish To must be after Publish From.'
            );
        }
    }

    // ======================================
    // PRICING
    // ======================================

    $isFree = postText('is_free', '0') === '1';
    $mrpRaw = postText('mrp');
    $actualRaw = postText('actual_price');
    $pricePattern = '/^\d{1,8}(\.\d{1,2})?$/D';

    $mrp = null;
    $actualPrice = '0.00';

    if (!$isFree) {

        if ($actualRaw === '') {
            throw new InvalidArgumentException(
                'Actual price is required. Enter 0 or mark the domain as free.'
            );
        }

        if (!preg_match($pricePattern, $actualRaw)) {
            throw new InvalidArgumentException(
                'Enter a valid actual price.'
            );
        }

        $actualPrice = number_format((float)$actualRaw, 2, '.', '');

        if ((float)$actualPrice === 0.0) {
            $isFree = true;
        }
    }

    if ($isFree) {
        $actualPrice = '0.00';
        $mrp = null;
    } elseif ($mrpRaw !== '') {

        if (!preg_match($pricePattern, $mrpRaw)) {
            throw new InvalidArgumentException(
                'Enter a valid MRP.'
            );
        }

        if ((float)$mrpRaw < (float)$actualPrice) {
            throw new InvalidArgumentException(
                'MRP cannot be less than the actual price.'
            );
        }

        $mrp = number_format((float)$mrpRaw, 2, '.', '');
    }

    // ======================================
    // DOMAIN CONFIGURATION
    // ======================================

    $languages = postJson('languages');
    $formConfig = postJson('form_config');
    $designConfig = validateAstroFormDesign(postJson('design_config'));
    $designConfig['wizard'] = ($designConfig['wizard'] ?? false) === true;
    $designConfig['previewLanguage'] = in_array($designConfig['previewLanguage'] ?? '', ['en','ta','hi','te','ml','kn'], true) ? $designConfig['previewLanguage'] : 'en';
    foreach ($formConfig as &$premiumField) {
        if (!is_array($premiumField)) throw new InvalidArgumentException('Invalid field.');
        $premiumField['progress'] = max(0,min(100,(int)($premiumField['progress'] ?? 0)));
        $premiumField['iconCards'] = ($premiumField['iconCards'] ?? false) === true;
        $premiumField['approximate'] = ($premiumField['approximate'] ?? false) === true;
        $translations = [];
        foreach (is_array($premiumField['translations'] ?? null) ? $premiumField['translations'] : [] as $lang => $entry) {
            if (!is_string($lang) || !preg_match('/^[a-z]{2,3}$/D',$lang) || !is_array($entry)) continue;
            foreach (['label','placeholder','help'] as $k) if (is_string($entry[$k] ?? null)) $translations[$lang][$k] = mb_substr($entry[$k],0,500);
            if (is_array($entry['options'] ?? null)) $translations[$lang]['options'] = array_values(array_map(static fn($v)=>mb_substr($v,0,200),array_filter(array_slice($entry['options'],0,100),'is_string')));
        }
        $premiumField['translations'] = $translations;
    }
    unset($premiumField);
    $aiConfig = postJson('ai_config');
    $topicsConfig = postJson('topics_config');
    $reportTimeConfig = cleanReportTimes(postJson('report_time_config'));
    $interconnect = isset($_POST['interconnect_config']) ? adInterconnectValidate($db, postText('interconnect_config'), 0) : null;
    if (is_array($interconnect) && isset($interconnect['domain_ids'])) {
        $requested = postJson('interconnect_config')['domain_ids'] ?? [];
        $allowed = array_map('intval', $interconnect['domain_ids']);
        $interconnect['domain_ids'] = array_values(array_unique(array_filter($requested, static fn($id) => is_int($id) && in_array($id, $allowed, true))));
    }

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

    if (
        in_array($publishStatus, ['published', 'scheduled'], true) &&
        (
            $provider === '' ||
            $baseUrl === '' ||
            $model === '' ||
            $apiKey === ''
        )
    ) {
        throw new InvalidArgumentException(
            'Published domains require provider, API URL, model and API key.'
        );
    }

    $aiName = $aiConfig['name'] ?? null;
    if (!is_string($aiName) || trim($aiName) === '' || mb_strlen(trim($aiName)) > 150 || preg_match('/[<>\x00-\x1f\x7f]/u', $aiName)) {
        throw new InvalidArgumentException('Enter a valid AI configuration name (maximum 150 characters).');
    }
    $aiConfig = [
        'name' => trim($aiName),
        'provider' => $provider,
        'base_url' => $baseUrl,
        'model' => $model
    ];

    // ======================================
    // COMMON API KEY ENCRYPTION
    // ======================================

    $encryptedApiKey = $apiKey !== ''
        ? encryptApiKey($apiKey)
        : null;

    // ======================================
    // MAIN IMAGE + ADDITIONAL IMAGES
    // ======================================

    $mainImage = null;
    $additionalImages = [];

    $mainFile = $_FILES['main_image'] ?? null;

    if (
        $mainFile &&
        $mainFile['error'] !== UPLOAD_ERR_NO_FILE
    ) {
        $mainExtension = imageExtension($mainFile);
    } else {
        $mainFile = null;
    }

    // Normalize the additional_images[] upload array.

    $extraFiles = [];
    $extraInput = $_FILES['additional_images'] ?? null;

    if ($extraInput && is_array($extraInput['name'] ?? null)) {

        foreach ($extraInput['name'] as $i => $unused) {

            if (($extraInput['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            $extraFiles[] = [
                'tmp_name' => $extraInput['tmp_name'][$i] ?? '',
                'size' => (int)($extraInput['size'][$i] ?? 0),
                'error' => (int)($extraInput['error'][$i] ?? UPLOAD_ERR_NO_FILE)
            ];
        }
    }

    if (count($extraFiles) > 5) {
        throw new InvalidArgumentException(
            'You can upload a maximum of 5 additional images.'
        );
    }

    // Validate everything before moving any file.

    $extraExtensions = [];

    foreach ($extraFiles as $i => $extraFile) {
        $extraExtensions[$i] = imageExtension($extraFile);
    }

    if ($mainFile || $extraFiles) {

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

        if ($mainFile) {

            $mainImage = $folder . '/main.' . $mainExtension;
            $target = dirname(__DIR__) . '/' . $mainImage;

            if (!move_uploaded_file($mainFile['tmp_name'], $target)) {
                throw new RuntimeException('Image upload failed.');
            }

            $savedFiles[] = $target;
        }

        foreach ($extraFiles as $i => $extraFile) {

            $relative = $folder . '/extra-' . ($i + 1) . '.' . $extraExtensions[$i];
            $target = dirname(__DIR__) . '/' . $relative;

            if (!move_uploaded_file($extraFile['tmp_name'], $target)) {
                throw new RuntimeException('Image upload failed.');
            }

            $savedFiles[] = $target;
            $additionalImages[] = $relative;
        }
    }

    // ======================================
    // INSERT ASTRO DOMAIN
    // ======================================

    $db->beginTransaction();
    $stmt = $db->prepare("
        INSERT INTO `astro_domains` (
            `name`,
            `slug`,
            `short_description`,
            `meta_title`,
            `meta_description`,
            `meta_keywords`,
            `description`,
            `mrp`,
            `actual_price`,
            `is_free`,
            `duration_months`,
            `duration_days`,
            `customer_duration`,
            `customer_duration_unit`,
            `terms_conditions`,
            `main_image`,
            `additional_images`,
            `languages`,
            `form_config`,
            `design_config`,
            `ai_config`,
            `ai_api_key_encrypted`,
            `topics_config`,
            `system_prompt`,
            `report_time_config`,
            `status`,
            `publish_status`,
            `publish_from`,
            `publish_to`,
            `created_by`
        ) VALUES (
            :name,
            :slug,
            :short_description,
            :meta_title,
            :meta_description,
            :meta_keywords,
            :description,
            :mrp,
            :actual_price,
            :is_free,
            :duration_months,
            :duration_days,
            :customer_duration,
            :customer_duration_unit,
            :terms_conditions,
            :main_image,
            :additional_images,
            :languages,
            :form_config,
            :design_config,
            :ai_config,
            :ai_api_key_encrypted,
            :topics_config,
            :system_prompt,
            :report_time_config,
            :status,
            :publish_status,
            :publish_from,
            :publish_to,
            :created_by
        )
    ");

    $stmt->execute([
        'name' => $name,
        'slug' => $slug,
        'short_description' => $shortDescription,
        'meta_title' => $seo['meta_title'],
        'meta_description' => $seo['meta_description'],
        'meta_keywords' => $seo['meta_keywords'],
        'description' => $description,
        'mrp' => $mrp,
        'actual_price' => $actualPrice,
        'is_free' => $isFree ? 1 : 0,
        'duration_months' => $durationMonths,
        'duration_days' => $durationDays,
        'customer_duration' => $durationCount,
        'customer_duration_unit' => $durationUnit,
        'terms_conditions' => $termsConditions,
        'main_image' => $mainImage,
        'additional_images' => encodeJson($additionalImages),
        'languages' => encodeJson($languages),
        'form_config' => encodeJson($formConfig),
        'design_config' => encodeJson($designConfig),
        'ai_config' => encodeJson($aiConfig),
        'ai_api_key_encrypted' => $encryptedApiKey,
        'topics_config' => encodeJson($topicsConfig),
        'system_prompt' => $systemPrompt,
        'report_time_config' => encodeJson($reportTimeConfig),
        'status' => (int)$status,
        'publish_status' => $publishStatus,
        'publish_from' => $publishFrom,
        'publish_to' => $publishTo,
        'created_by' => $adminId // CHANGED: NULL for staff
    ]);

    $id = $db->lastInsertId();
    if ($interconnect !== null) adInterconnectSave($db, (int)$id, $interconnect);
    $db->commit();

    $savedFiles = [];

    respond(201, 'Astro Domain created successfully.', [
        'id' => $id
    ]);
} catch (Throwable $e) {
    if ($db->inTransaction()) $db->rollBack();

    foreach ($savedFiles as $savedFile) {
        @unlink($savedFile);
    }

    if ($absoluteFolder) {
        @rmdir($absoluteFolder);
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

    error_log('Astro Domain save failed: ' . get_class($e));

    respond(
        500,
        'Unable to save domain. Check server and encryption configuration.'
    );
}
