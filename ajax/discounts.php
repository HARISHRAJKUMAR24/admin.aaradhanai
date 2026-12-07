<?php

require_once __DIR__ . '/../config/autoload.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function respond(int $code, string $message, array $extra = []): void
{
    http_response_code($code);

    echo json_encode(array_merge([
        'success' => $code >= 200 && $code < 300,
        'message' => $message,
    ], $extra), JSON_UNESCAPED_UNICODE);

    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, 'Method not allowed.');
}

$user = getAuthenticatedUser();

if (!$user || empty($user['id'])) {
    respond(401, 'Please sign in again.');
}

if (!isSuperAdmin() && !canAccessPage('discounts')) {
    respond(403, 'You do not have permission to manage discounts.');
}

$adminId = isSuperAdmin() ? (int)$user['id'] : null;

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$csrfToken = $_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';

if (
    !is_string($csrfToken) ||
    empty($_SESSION['discount_csrf']) ||
    !hash_equals($_SESSION['discount_csrf'], $csrfToken)
) {
    respond(403, 'Invalid security token.');
}

function readStr(string $key, string $default = ''): string
{
    $val = $_POST[$key] ?? $default;
    if (!is_string($val)) {
        throw new InvalidArgumentException('Invalid field: ' . $key);
    }
    return trim($val);
}

function parseDateTimeInput(string $raw): DateTimeImmutable
{
    if ($raw === '') {
        throw new InvalidArgumentException('Offer start and end dates are required.');
    }

    $normalized = str_replace('T', ' ', $raw);
    $tz = new DateTimeZone(date_default_timezone_get());

    foreach (['Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d'] as $fmt) {
        $dt = DateTimeImmutable::createFromFormat($fmt, $normalized, $tz);
        if ($dt instanceof DateTimeImmutable) {
            return $fmt === 'Y-m-d' ? $dt->setTime(0, 0, 0) : $dt;
        }
    }

    throw new InvalidArgumentException('Invalid offer date/time format.');
}

try {
    $action = readStr('action', 'list');

    if ($action === 'list') {
        $stmt = $db->query("
            SELECT
                d.*,
                ad.name AS domain_name
            FROM `discounts` d
            LEFT JOIN `astro_domains` ad ON ad.id = d.astro_domain_id
            ORDER BY d.id DESC
        ");

        respond(200, 'Discounts loaded.', [
            'discounts' => $stmt->fetchAll(PDO::FETCH_ASSOC),
        ]);
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Invalid discount ID.');
        }

        $stmt = $db->prepare("DELETE FROM `discounts` WHERE `id` = :id LIMIT 1");
        $stmt->execute(['id' => $id]);

        if ($stmt->rowCount() === 0) {
            respond(404, 'Discount not found.');
        }

        respond(200, 'Discount deleted successfully.');
    }

    if ($action === 'toggle_status') {
        $id = (int)($_POST['id'] ?? 0);
        $status = readStr('status', '1');

        if ($id <= 0 || !in_array($status, ['0', '1'], true)) {
            throw new InvalidArgumentException('Invalid status request.');
        }

        $stmt = $db->prepare("
            UPDATE `discounts`
            SET `status` = :status, `updated_by` = :updated_by
            WHERE `id` = :id
            LIMIT 1
        ");
        $stmt->execute([
            'status'     => (int)$status,
            'updated_by' => $adminId,
            'id'         => $id,
        ]);

        if ($stmt->rowCount() === 0) {
            respond(404, 'Discount not found.');
        }

        respond(200, 'Discount status updated.');
    }

    if (!in_array($action, ['create', 'update'], true)) {
        throw new InvalidArgumentException('Unsupported action.');
    }

    $id = (int)($_POST['id'] ?? 0);
    if ($action === 'update' && $id <= 0) {
        throw new InvalidArgumentException('Invalid discount ID.');
    }

    $couponName = readStr('coupon_name');
    $couponCode = strtoupper(preg_replace('/\s+/', '', readStr('coupon_code')));
    $discountType = readStr('discount_type', 'percentage');
    $discountValueRaw = readStr('discount_value');
    $minOrderRaw = readStr('min_order_amount');
    $customerType = readStr('customer_type', 'all');
    $loyaltyMinRaw = readStr('loyalty_min_orders');
    $loyaltyMaxRaw = readStr('loyalty_max_orders');
    $domainOffersRaw = readStr('domain_offers_json');
    $scopeType = readStr('scope_type', 'all');
    $domainIdRaw = readStr('astro_domain_id');
    $usageLimitRaw = readStr('usage_limit');
    $validFromRaw = readStr('valid_from');
    $validToRaw = readStr('valid_to');
    $status = readStr('status', '1');

    if ($couponName === '' || mb_strlen($couponName) > 150) {
        throw new InvalidArgumentException('Enter a valid coupon name (up to 150 characters).');
    }

    if (!preg_match('/^[A-Z0-9_-]{3,50}$/D', $couponCode)) {
        throw new InvalidArgumentException('Coupon code must be 3–50 characters using A–Z, 0–9, - or _.');
    }

    if (!in_array($discountType, ['percentage', 'fixed'], true)) {
        throw new InvalidArgumentException('Invalid discount type.');
    }

    $numPattern = '/^\d{1,8}(\.\d{1,2})?$/D';
    if (!preg_match($numPattern, $discountValueRaw)) {
        throw new InvalidArgumentException('Enter a valid discount value.');
    }

    $discountValue = (float)$discountValueRaw;
    if ($discountValue <= 0) {
        throw new InvalidArgumentException('Discount value must be greater than 0.');
    }

    if ($discountType === 'percentage' && $discountValue > 100) {
        throw new InvalidArgumentException('Percentage discount cannot exceed 100%.');
    }

    // Optional minimum order amount
    $minOrderAmount = null;
    if ($minOrderRaw !== '') {
        if (!preg_match($numPattern, $minOrderRaw)) {
            throw new InvalidArgumentException('Enter a valid minimum order amount.');
        }
        $minOrderAmount = number_format((float)$minOrderRaw, 2, '.', '');
    }

    if (!in_array($customerType, ['all', 'loyalty', 'domain_bundle'], true)) {
        throw new InvalidArgumentException('Invalid customer / offer rule.');
    }

    $loyaltyMinOrders = null;
    $loyaltyMaxOrders = null;
    $domainOffersJson = null;

    if ($customerType === 'loyalty') {
        if ($loyaltyMinRaw !== '') {
            if (!ctype_digit($loyaltyMinRaw)) {
                throw new InvalidArgumentException('Loyalty min orders must be a whole number.');
            }
            $loyaltyMinOrders = (int)$loyaltyMinRaw;
        }
        if ($loyaltyMaxRaw !== '') {
            if (!ctype_digit($loyaltyMaxRaw) || (int)$loyaltyMaxRaw <= 0) {
                throw new InvalidArgumentException('Loyalty max orders must be greater than 0.');
            }
            $loyaltyMaxOrders = (int)$loyaltyMaxRaw;
        }
        if ($loyaltyMinOrders !== null && $loyaltyMaxOrders !== null && $loyaltyMaxOrders < $loyaltyMinOrders) {
            throw new InvalidArgumentException('Loyalty max orders cannot be less than min orders.');
        }
    } elseif ($customerType === 'domain_bundle') {
        if ($domainOffersRaw === '') {
            throw new InvalidArgumentException('Check source and offer Astro Domains for the bundle rule.');
        }
        $decoded = json_decode($domainOffersRaw, true, 8, JSON_THROW_ON_ERROR);
        $fromIds = $decoded['from_domain_ids'] ?? null;
        $toIds = $decoded['to_domain_ids'] ?? null;

        if (
            !is_array($fromIds) || !is_array($toIds) ||
            empty($fromIds) || empty($toIds)
        ) {
            throw new InvalidArgumentException('Both "Astro What Taken" and "This Taken Offer" require at least one domain.');
        }

        $cleanFrom = array_values(array_unique(array_filter(array_map(
            static fn($v) => (is_int($v) || (is_string($v) && ctype_digit($v))) && (int)$v > 0 ? (int)$v : null,
            $fromIds
        ))));
        $cleanTo = array_values(array_unique(array_filter(array_map(
            static fn($v) => (is_int($v) || (is_string($v) && ctype_digit($v))) && (int)$v > 0 ? (int)$v : null,
            $toIds
        ))));

        if (empty($cleanFrom) || empty($cleanTo)) {
            throw new InvalidArgumentException('Invalid Astro Domain IDs in domain offer rule.');
        }

        $domainOffersJson = json_encode([
            'from_domain_ids' => $cleanFrom,
            'to_domain_ids'   => $cleanTo,
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        $scopeType = 'all';
        $domainIdRaw = '';
    }

    if (!in_array($scopeType, ['all', 'domain'], true)) {
        throw new InvalidArgumentException('Invalid Astro Domain scope.');
    }

    $astroDomainId = null;
    if ($scopeType === 'domain') {
        if (!ctype_digit($domainIdRaw) || (int)$domainIdRaw <= 0) {
            throw new InvalidArgumentException('Select an Astro Domain.');
        }
        $astroDomainId = (int)$domainIdRaw;

        $checkDomain = $db->prepare("SELECT `id` FROM `astro_domains` WHERE `id` = :id LIMIT 1");
        $checkDomain->execute(['id' => $astroDomainId]);
        if (!$checkDomain->fetch()) {
            throw new InvalidArgumentException('Selected Astro Domain does not exist.');
        }
    }

    // Required total usage limit (0 = unlimited)
    if ($usageLimitRaw === '' || !ctype_digit($usageLimitRaw)) {
        throw new InvalidArgumentException('Total usage limit is required (enter 0 for unlimited or a positive whole number).');
    }
    $usageLimit = (int)$usageLimitRaw;

    $validFromDt = parseDateTimeInput($validFromRaw);
    $validToDt = parseDateTimeInput($validToRaw);

    if ($validToDt <= $validFromDt) {
        throw new InvalidArgumentException('Offer end date/time must be after start date/time.');
    }

    if (!in_array($status, ['0', '1'], true)) {
        throw new InvalidArgumentException('Invalid status.');
    }

    $formattedValue = number_format($discountValue, 2, '.', '');
    $validFromSql = $validFromDt->format('Y-m-d H:i:s');
    $validToSql = $validToDt->format('Y-m-d H:i:s');

    if ($action === 'create') {
        $stmt = $db->prepare("
            INSERT INTO `discounts` (
                `coupon_name`,
                `coupon_code`,
                `discount_type`,
                `discount_value`,
                `min_order_amount`,
                `customer_type`,
                `loyalty_min_orders`,
                `loyalty_max_orders`,
                `scope_type`,
                `astro_domain_id`,
                `domain_offers_json`,
                `usage_limit`,
                `valid_from`,
                `valid_to`,
                `status`,
                `created_by`,
                `updated_by`
            ) VALUES (
                :coupon_name,
                :coupon_code,
                :discount_type,
                :discount_value,
                :min_order_amount,
                :customer_type,
                :loyalty_min_orders,
                :loyalty_max_orders,
                :scope_type,
                :astro_domain_id,
                :domain_offers_json,
                :usage_limit,
                :valid_from,
                :valid_to,
                :status,
                :created_by,
                :updated_by
            )
        ");

        $stmt->execute([
            'coupon_name'        => $couponName,
            'coupon_code'        => $couponCode,
            'discount_type'      => $discountType,
            'discount_value'     => $formattedValue,
            'min_order_amount'   => $minOrderAmount,
            'customer_type'      => $customerType,
            'loyalty_min_orders' => $loyaltyMinOrders,
            'loyalty_max_orders' => $loyaltyMaxOrders,
            'scope_type'         => $scopeType,
            'astro_domain_id'    => $astroDomainId,
            'domain_offers_json' => $domainOffersJson,
            'usage_limit'        => $usageLimit,
            'valid_from'         => $validFromSql,
            'valid_to'           => $validToSql,
            'status'             => (int)$status,
            'created_by'         => $adminId,
            'updated_by'         => $adminId,
        ]);

        respond(201, 'Discount coupon created successfully.', [
            'id' => (int)$db->lastInsertId(),
        ]);
    } else {
        $stmt = $db->prepare("
            UPDATE `discounts`
            SET
                `coupon_name` = :coupon_name,
                `coupon_code` = :coupon_code,
                `discount_type` = :discount_type,
                `discount_value` = :discount_value,
                `min_order_amount` = :min_order_amount,
                `customer_type` = :customer_type,
                `loyalty_min_orders` = :loyalty_min_orders,
                `loyalty_max_orders` = :loyalty_max_orders,
                `scope_type` = :scope_type,
                `astro_domain_id` = :astro_domain_id,
                `domain_offers_json` = :domain_offers_json,
                `usage_limit` = :usage_limit,
                `valid_from` = :valid_from,
                `valid_to` = :valid_to,
                `status` = :status,
                `updated_by` = :updated_by
            WHERE `id` = :id
            LIMIT 1
        ");

        $stmt->execute([
            'coupon_name'        => $couponName,
            'coupon_code'        => $couponCode,
            'discount_type'      => $discountType,
            'discount_value'     => $formattedValue,
            'min_order_amount'   => $minOrderAmount,
            'customer_type'      => $customerType,
            'loyalty_min_orders' => $loyaltyMinOrders,
            'loyalty_max_orders' => $loyaltyMaxOrders,
            'scope_type'         => $scopeType,
            'astro_domain_id'    => $astroDomainId,
            'domain_offers_json' => $domainOffersJson,
            'usage_limit'        => $usageLimit,
            'valid_from'         => $validFromSql,
            'valid_to'           => $validToSql,
            'status'             => (int)$status,
            'updated_by'         => $adminId,
            'id'                 => $id,
        ]);

        if ($stmt->rowCount() === 0) {
            $check = $db->prepare("SELECT `id` FROM `discounts` WHERE `id` = :id LIMIT 1");
            $check->execute(['id' => $id]);
            if (!$check->fetch()) {
                respond(404, 'Discount not found.');
            }
        }

        respond(200, 'Discount coupon updated successfully.', [
            'id' => $id,
        ]);
    }
} catch (Throwable $e) {
    if ($e instanceof PDOException && (int)($e->errorInfo[1] ?? 0) === 1062) {
        respond(409, 'This coupon code already exists.');
    }

    if ($e instanceof InvalidArgumentException || $e instanceof JsonException) {
        respond(422, $e->getMessage());
    }

    error_log('Discount AJAX error: ' . $e->getMessage());
    respond(500, 'Unable to save discount.');
}