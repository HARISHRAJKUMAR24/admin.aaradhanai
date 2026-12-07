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

if (!isSuperAdmin() && !canAccessPage('pages')) {
    respond(403, 'You do not have permission to manage pages.');
}

$adminId = isSuperAdmin() ? (int)$user['id'] : null;

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$csrfToken = $_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';

if (
    !is_string($csrfToken) ||
    empty($_SESSION['pages_csrf']) ||
    !hash_equals($_SESSION['pages_csrf'], $csrfToken)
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

/**
 * Server-side HTML sanitizer allowing safe Word-style formatting tags only.
 */
function sanitizePageHtml(string $dirtyHtml): string
{
    $dirtyHtml = trim($dirtyHtml);
    if ($dirtyHtml === '') {
        return '';
    }

    $allowedTags = [
        'p', 'br', 'b', 'strong', 'i', 'em', 'u', 's', 'strike',
        'h1', 'h2', 'h3', 'h4', 'blockquote',
        'ul', 'ol', 'li', 'a', 'span', 'div', 'hr',
    ];

    $dom = new DOMDocument('1.0', 'UTF-8');
    $prevUseErrors = libxml_use_internal_errors(true);

    $wrapped = '<!DOCTYPE html><html><body><div id="__root__">' . $dirtyHtml . '</div></body></html>';
    $dom->loadHTML('<?xml encoding="UTF-8">' . $wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);

    libxml_clear_errors();
    libxml_use_internal_errors($prevUseErrors);

    $root = $dom->getElementById('__root__');
    if (!$root) {
        return '';
    }

    $cleanNode = static function (DOMNode $node) use (&$cleanNode, $allowedTags): void {
        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if ($child instanceof DOMElement) {
                $tag = strtolower($child->tagName);

                // Remove dangerous containers completely
                if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'textarea', 'button', 'svg', 'math'], true)) {
                    $node->removeChild($child);
                    continue;
                }

                // Unwrap unknown tags while keeping safe inner text/children
                if (!in_array($tag, $allowedTags, true)) {
                    $cleanNode($child);
                    while ($child->firstChild) {
                        $node->insertBefore($child->firstChild, $child);
                    }
                    $node->removeChild($child);
                    continue;
                }

                // Filter attributes strictly
                $attrs = [];
                foreach ($child->attributes as $attr) {
                    $attrs[] = $attr;
                }

                foreach ($attrs as $attr) {
                    $attrName = strtolower($attr->name);
                    $attrVal = trim($attr->value);

                    if ($tag === 'a' && $attrName === 'href') {
                        if (!preg_match('#^(https?://|/|mailto:|tel:)#i', $attrVal)) {
                            $child->removeAttribute($attr->name);
                        } else {
                            $child->setAttribute('rel', 'noopener noreferrer');
                        }
                    } elseif ($attrName === 'style') {
                        // Allow safe text color and text alignment only
                        $safeStyles = [];
                        if (preg_match('/(?:^|;)\s*color\s*:\s*(#[0-9a-fA-F]{3,6}|rgb\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}\s*\))\s*(?:;|$)/i', $attrVal, $m)) {
                            $safeStyles[] = 'color: ' . $m[1];
                        }
                        if (preg_match('/(?:^|;)\s*text-align\s*:\s*(left|center|right|justify)\s*(?:;|$)/i', $attrVal, $m)) {
                            $safeStyles[] = 'text-align: ' . strtolower($m[1]);
                        }
                        if (!empty($safeStyles)) {
                            $child->setAttribute('style', implode('; ', $safeStyles));
                        } else {
                            $child->removeAttribute($attr->name);
                        }
                    } elseif ($tag === 'font' && $attrName === 'color') {
                        // Ignore
                    } else {
                        $child->removeAttribute($attr->name);
                    }
                }

                $cleanNode($child);
            }
        }
    };

    $cleanNode($root);

    $out = '';
    foreach ($root->childNodes as $child) {
        $out .= $dom->saveHTML($child);
    }

    return trim($out);
}

try {
    $action = readStr('action', 'list');

    if ($action === 'list') {
        $stmt = $db->query("
            SELECT *
            FROM `site_pages`
            ORDER BY `sort_order` ASC, `id` DESC
        ");

        respond(200, 'Pages loaded.', [
            'pages' => $stmt->fetchAll(PDO::FETCH_ASSOC),
        ]);
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Invalid page ID.');
        }

        $stmt = $db->prepare("DELETE FROM `site_pages` WHERE `id` = :id LIMIT 1");
        $stmt->execute(['id' => $id]);

        if ($stmt->rowCount() === 0) {
            respond(404, 'Page not found.');
        }

        respond(200, 'Page deleted successfully.');
    }

    if ($action === 'toggle_status') {
        $id = (int)($_POST['id'] ?? 0);
        $status = readStr('status', 'published');

        if ($id <= 0 || !in_array($status, ['published', 'draft'], true)) {
            throw new InvalidArgumentException('Invalid status request.');
        }

        $stmt = $db->prepare("
            UPDATE `site_pages`
            SET `status` = :status, `updated_by` = :updated_by
            WHERE `id` = :id
            LIMIT 1
        ");
        $stmt->execute([
            'status'     => $status,
            'updated_by' => $adminId,
            'id'         => $id,
        ]);

        if ($stmt->rowCount() === 0) {
            respond(404, 'Page not found.');
        }

        respond(200, 'Page status updated.');
    }

    if (!in_array($action, ['create', 'update'], true)) {
        throw new InvalidArgumentException('Unsupported action.');
    }

    $id = (int)($_POST['id'] ?? 0);
    if ($action === 'update' && $id <= 0) {
        throw new InvalidArgumentException('Invalid page ID.');
    }

    $title = readStr('title');
    $rawSlug = strtolower(readStr('slug'));
    $slug = trim((string)preg_replace('/[^a-z0-9-]+/', '-', $rawSlug), '-');
    $rawHtml = readStr('content_html');
    $metaTitle = readStr('meta_title');
    $metaDescription = readStr('meta_description');
    $showInHeader = readStr('show_in_header', '0') === '1' ? 1 : 0;
    $showInFooter = readStr('show_in_footer', '0') === '1' ? 1 : 0;
    $sortOrderRaw = readStr('sort_order', '0');
    $status = readStr('status', 'published');

    if ($title === '' || mb_strlen($title) > 200) {
        throw new InvalidArgumentException('Enter a valid page title (up to 200 characters).');
    }

    if (!preg_match('/^[a-z0-9](?:[a-z0-9-]{0,198}[a-z0-9])?$/D', $slug)) {
        throw new InvalidArgumentException('Slug must use lowercase letters, numbers, and hyphens only.');
    }

    $reservedSlugs = ['admin', 'ajax', 'api', 'login', 'logout', 'index', 'config', 'includes'];
    if (in_array($slug, $reservedSlugs, true)) {
        throw new InvalidArgumentException('This slug is reserved by the system. Choose another slug.');
    }

    $cleanHtml = sanitizePageHtml($rawHtml);
    $plainText = trim(html_entity_decode(strip_tags($cleanHtml), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    if ($plainText === '') {
        throw new InvalidArgumentException('Page content cannot be empty.');
    }

    if (mb_strlen($metaTitle) > 255) {
        throw new InvalidArgumentException('SEO Meta Title cannot exceed 255 characters.');
    }

    if (mb_strlen($metaDescription) > 500) {
        throw new InvalidArgumentException('SEO Meta Description cannot exceed 500 characters.');
    }

    if (!preg_match('/^-?\d{1,6}$/D', $sortOrderRaw)) {
        throw new InvalidArgumentException('Sort order must be a valid whole number.');
    }
    $sortOrder = (int)$sortOrderRaw;

    if (!in_array($status, ['published', 'draft'], true)) {
        throw new InvalidArgumentException('Invalid page status.');
    }

    $metaTitleDb = $metaTitle !== '' ? $metaTitle : null;
    $metaDescDb = $metaDescription !== '' ? $metaDescription : null;

    if ($action === 'create') {
        $stmt = $db->prepare("
            INSERT INTO `site_pages` (
                `title`,
                `slug`,
                `content_html`,
                `meta_title`,
                `meta_description`,
                `show_in_header`,
                `show_in_footer`,
                `sort_order`,
                `status`,
                `created_by`,
                `updated_by`
            ) VALUES (
                :title,
                :slug,
                :content_html,
                :meta_title,
                :meta_description,
                :show_in_header,
                :show_in_footer,
                :sort_order,
                :status,
                :created_by,
                :updated_by
            )
        ");

        $stmt->execute([
            'title'            => $title,
            'slug'             => $slug,
            'content_html'     => $cleanHtml,
            'meta_title'       => $metaTitleDb,
            'meta_description' => $metaDescDb,
            'show_in_header'   => $showInHeader,
            'show_in_footer'   => $showInFooter,
            'sort_order'       => $sortOrder,
            'status'           => $status,
            'created_by'       => $adminId,
            'updated_by'       => $adminId,
        ]);

        respond(201, 'Page created successfully.', [
            'id' => (int)$db->lastInsertId(),
        ]);
    } else {
        $stmt = $db->prepare("
            UPDATE `site_pages`
            SET
                `title` = :title,
                `slug` = :slug,
                `content_html` = :content_html,
                `meta_title` = :meta_title,
                `meta_description` = :meta_description,
                `show_in_header` = :show_in_header,
                `show_in_footer` = :show_in_footer,
                `sort_order` = :sort_order,
                `status` = :status,
                `updated_by` = :updated_by
            WHERE `id` = :id
            LIMIT 1
        ");

        $stmt->execute([
            'title'            => $title,
            'slug'             => $slug,
            'content_html'     => $cleanHtml,
            'meta_title'       => $metaTitleDb,
            'meta_description' => $metaDescDb,
            'show_in_header'   => $showInHeader,
            'show_in_footer'   => $showInFooter,
            'sort_order'       => $sortOrder,
            'status'           => $status,
            'updated_by'       => $adminId,
            'id'               => $id,
        ]);

        if ($stmt->rowCount() === 0) {
            $check = $db->prepare("SELECT `id` FROM `site_pages` WHERE `id` = :id LIMIT 1");
            $check->execute(['id' => $id]);
            if (!$check->fetch()) {
                respond(404, 'Page not found.');
            }
        }

        respond(200, 'Page updated successfully.', [
            'id' => $id,
        ]);
    }
} catch (Throwable $e) {
    if ($e instanceof PDOException && (int)($e->errorInfo[1] ?? 0) === 1062) {
        respond(409, 'This page slug already exists.');
    }

    if ($e instanceof InvalidArgumentException) {
        respond(422, $e->getMessage());
    }

    error_log('Pages AJAX error: ' . $e->getMessage());
    respond(500, 'Unable to save page.');
}