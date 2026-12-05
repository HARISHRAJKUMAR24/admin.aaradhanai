<?php
require_once __DIR__ . '/../config/autoload.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

// CHANGED: allow Super Admin and Staff (by page permission)
$user = getAuthenticatedUser();
if (!$user || empty($user['id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Session expired. Please sign in again.']);
    exit;
}

if (!canAccessPage('settings')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'You do not have permission to change settings.']);
    exit;
}

// Collect & sanitize fields
$siteName     = trim($_POST['site_name'] ?? '');
$mobileNumber = trim($_POST['mobile_number'] ?? '');
$emailAddress = trim($_POST['email_address'] ?? '');
$address      = trim($_POST['address'] ?? '');
$currency     = trim($_POST['currency'] ?? '₹') ?: '₹';
$currencyCode = strtoupper(trim($_POST['currency_code'] ?? 'INR') ?: 'INR');

$razorpayKeyId     = trim($_POST['razorpay_key_id'] ?? '');
$razorpayKeySecret = trim($_POST['razorpay_key_secret'] ?? '');
$upiId             = trim($_POST['upi_id'] ?? '');

$taxStatus = isset($_POST['tax_status']) && $_POST['tax_status'] === '1' ? 1 : 0;
$taxType   = trim($_POST['tax_type'] ?? 'exclusive');
$taxRate   = (float)($_POST['tax_rate'] ?? 0);
$gstNumber = strtoupper(trim($_POST['gst_number'] ?? ''));

$removeFavicon = isset($_POST['remove_favicon']) && $_POST['remove_favicon'] === '1';
$removeLogo    = isset($_POST['remove_logo']) && $_POST['remove_logo'] === '1';

// Validation
if ($siteName === '') {
    echo json_encode(['success' => false, 'message' => 'Site name is required.']);
    exit;
}

if ($emailAddress !== '' && !filter_var($emailAddress, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Invalid email address format.']);
    exit;
}

if ($razorpayKeyId === '' || stripos($razorpayKeyId, 'rzp_') !== 0) {
    echo json_encode(['success' => false, 'message' => 'Valid Razorpay Key ID starting with rzp_ is required.']);
    exit;
}

if ($razorpayKeySecret === '' || strlen($razorpayKeySecret) < 10) {
    echo json_encode(['success' => false, 'message' => 'Valid Razorpay Key Secret is required.']);
    exit;
}

// UPI ID is optional — validate only if provided
if ($upiId !== '' && !preg_match('/^[a-zA-Z0-9._-]{2,}@[a-zA-Z]{2,}$/', $upiId)) {
    echo json_encode(['success' => false, 'message' => 'Invalid UPI ID format (e.g., aaradhanai@okicici).']);
    exit;
}

if ($taxStatus === 1) {
    if (!in_array($taxType, ['exclusive', 'inclusive'], true)) {
        echo json_encode(['success' => false, 'message' => 'Please select a valid Tax Type.']);
        exit;
    }
    if ($taxRate < 0 || $taxRate > 100) {
        echo json_encode(['success' => false, 'message' => 'Tax rate must be between 0 and 100.']);
        exit;
    }
    if ($gstNumber === '') {
        echo json_encode(['success' => false, 'message' => 'GST Number is required when Tax is enabled.']);
        exit;
    }
} else {
    $taxType = 'exclusive';
    $taxRate = 0.00;
}

if ($gstNumber !== '' && !preg_match('/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$/', $gstNumber)) {
    echo json_encode(['success' => false, 'message' => 'Invalid 15-character GSTIN format.']);
    exit;
}

try {
    $adminRoot = realpath(__DIR__ . '/..');

    // Fetch existing image paths
    $stmt = $db->query("SELECT `favicon_image`, `logo_image` FROM `admin_settings` WHERE `id` = 1 LIMIT 1");
    $current = $stmt->fetch(PDO::FETCH_ASSOC) ?: ['favicon_image' => null, 'logo_image' => null];

    $faviconPath = $current['favicon_image'];
    $logoPath    = $current['logo_image'];

    // Delete old image file and clean up empty random/date directories
    $deleteOldImage = function (?string $relPath) use ($adminRoot) {
        if (empty($relPath) || !$adminRoot) return;
        $fullFile = $adminRoot . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, ltrim($relPath, '/\\'));
        if (is_file($fullFile)) {
            @unlink($fullFile);
        }
        $randomDir = dirname($fullFile);
        if (is_dir($randomDir) && count(scandir($randomDir)) === 2) {
            @rmdir($randomDir);
            $dateDir = dirname($randomDir);
            if (is_dir($dateDir) && count(scandir($dateDir)) === 2) {
                @rmdir($dateDir);
            }
        }
    };

    // Upload into uploads/settings/DD-MM-YYYY/6-digit-random/sanitized-filename.ext
    $handleUpload = function (string $fieldName, string $label, array $allowedExts) use ($adminRoot) {
        if (!isset($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        $file = $_FILES[$fieldName];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Error uploading ' . $label . ' file.');
        }
        if ($file['size'] > 3 * 1024 * 1024) {
            throw new RuntimeException($label . ' must be under 3 MB.');
        }
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowedExts, true)) {
            throw new RuntimeException('Invalid file format for ' . $label . '.');
        }

        $baseName = pathinfo($file['name'], PATHINFO_FILENAME);
        $safeBase = preg_replace('/[^a-zA-Z0-9_-]+/', '-', $baseName);
        $safeBase = trim($safeBase, '-') ?: strtolower(str_replace(' ', '-', $label));

        $dateFolder   = date('d-m-Y');
        $randomFolder = (string)random_int(100000, 999999);
        $relDir       = 'uploads/settings/' . $dateFolder . '/' . $randomFolder;
        $absDir       = $adminRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relDir);

        if (!is_dir($absDir)) {
            mkdir($absDir, 0755, true);
        }

        $finalFile = $safeBase . '.' . $ext;
        if (!move_uploaded_file($file['tmp_name'], $absDir . DIRECTORY_SEPARATOR . $finalFile)) {
            throw new RuntimeException('Failed to save uploaded ' . $label . ' file.');
        }

        return $relDir . '/' . $finalFile;
    };

    // Favicon removal / replacement
    if ($removeFavicon && !empty($faviconPath)) {
        $deleteOldImage($faviconPath);
        $faviconPath = null;
    }
    $newFavicon = $handleUpload('favicon_image', 'Favicon', ['ico', 'png', 'svg', 'jpg', 'jpeg', 'webp']);
    if ($newFavicon !== null) {
        if (!empty($faviconPath)) {
            $deleteOldImage($faviconPath);
        }
        $faviconPath = $newFavicon;
    }

    // Logo removal / replacement
    if ($removeLogo && !empty($logoPath)) {
        $deleteOldImage($logoPath);
        $logoPath = null;
    }
    $newLogo = $handleUpload('logo_image', 'Site Logo', ['png', 'svg', 'jpg', 'jpeg', 'webp']);
    if ($newLogo !== null) {
        if (!empty($logoPath)) {
            $deleteOldImage($logoPath);
        }
        $logoPath = $newLogo;
    }

    // Update row id = 1
    $sql = "
        UPDATE `admin_settings` SET
            `site_name` = :site_name,
            `mobile_number` = :mobile_number,
            `email_address` = :email_address,
            `address` = :address,
            `currency` = :currency,
            `currency_code` = :currency_code,
            `razorpay_key_id` = :razorpay_key_id,
            `razorpay_key_secret` = :razorpay_key_secret,
            `upi_id` = :upi_id,
            `tax_status` = :tax_status,
            `tax_type` = :tax_type,
            `tax_rate` = :tax_rate,
            `gst_number` = :gst_number,
            `favicon_image` = :favicon_image,
            `logo_image` = :logo_image
        WHERE `id` = 1
    ";

    $updateStmt = $db->prepare($sql);
    $updateStmt->execute([
        'site_name'           => $siteName,
        'mobile_number'       => $mobileNumber !== '' ? $mobileNumber : null,
        'email_address'       => $emailAddress !== '' ? $emailAddress : null,
        'address'             => $address !== '' ? $address : null,
        'currency'            => $currency,
        'currency_code'       => $currencyCode,
        'razorpay_key_id'     => $razorpayKeyId,
        'razorpay_key_secret' => $razorpayKeySecret,
        'upi_id'              => $upiId !== '' ? $upiId : null,
        'tax_status'          => $taxStatus,
        'tax_type'            => $taxType,
        'tax_rate'            => $taxRate,
        'gst_number'          => $gstNumber !== '' ? $gstNumber : null,
        'favicon_image'       => $faviconPath,
        'logo_image'          => $logoPath,
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'AARADHANAI website & GST settings saved successfully.'
    ]);
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}