<?php

declare(strict_types=1);

function wbTypes(): array
{
    return [
        'announcement',
        'header',
        'hero',
        'services',
        'products',
        'pooja',
        'yantra',
        'steps',
        'offers',
        'about',
        'testimonials',
        'faq',
        'contact',
        'footer',
        'custom'
    ];
}

function wbDataSources(): array
{
    return [
        'none',
        'astro_domains',
        'admin_settings'
    ];
}

function wbText($value, int $max = 150): string
{
    return is_string($value)
        ? mb_substr($value, 0, $max, 'UTF-8')
        : '';
}

function wbEsc($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function wbChoice($value, array $allowed, string $default): string
{
    return is_string($value) && in_array($value, $allowed, true)
        ? $value
        : $default;
}

function wbColor($value, string $default): string
{
    return is_string($value)
        && preg_match('/^#[a-f0-9]{6}$/iD', $value)
        ? $value
        : $default;
}

function wbNumber($value, int $min, int $max, int $default): int
{
    if (!is_numeric($value)) {
        return $default;
    }

    return max($min, min($max, (int) $value));
}

function wbJson($value): string
{
    return json_encode(
        $value,
        JSON_UNESCAPED_UNICODE |
            JSON_UNESCAPED_SLASHES |
            JSON_THROW_ON_ERROR
    );
}

function wbDecode(?string $value): array
{
    $result = json_decode($value ?? '{}', true);

    return is_array($result) ? $result : [];
}

function wbId($value): string
{
    if (
        !is_string($value) ||
        !preg_match(
            '/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/iD',
            $value
        )
    ) {
        throw new InvalidArgumentException('Invalid section ID.');
    }

    return strtolower($value);
}

function wbUrl($value): string
{
    $value = wbText($value, 500);

    if (
        $value === '' ||
        !preg_match('/^\/(?!\/)[a-zA-Z0-9\/_?&=.#%~-]*$/D', $value)
    ) {
        return '';
    }

    return $value;
}

function wbCleanSection(array $input): array
{
    $type = wbChoice($input['type'] ?? '', wbTypes(), '');

    if ($type === '') {
        throw new InvalidArgumentException('Invalid section type.');
    }

    $title = trim(wbText($input['title'] ?? '', 150));

    if ($title === '') {
        throw new InvalidArgumentException('Section title is required.');
    }

    $content = is_array($input['content'] ?? null)
        ? $input['content']
        : [];

    $design = is_array($input['design'] ?? null)
        ? $input['design']
        : [];

    $responsive = is_array($input['responsive'] ?? null)
        ? $input['responsive']
        : [];

    $custom = is_array($input['custom'] ?? null)
        ? $input['custom']
        : [];

    $asset = $input['asset'] ?? null;

    if ($asset === '') {
        $asset = null;
    }

    if (
        $asset !== null &&
        (
            !is_string($asset) ||
            !preg_match('/^[a-f0-9]{32}$/D', $asset)
        )
    ) {
        throw new InvalidArgumentException('Invalid image reference.');
    }

    return [
        'id' => wbId($input['id'] ?? ''),
        'version' => 1,
        'type' => $type,
        'title' => $title,
        'layout' => wbChoice(
            $input['layout'] ?? '',
            ['stack', 'split', 'cards'],
            'stack'
        ),
        'content' => [
            'heading' => wbText($content['heading'] ?? '', 250),
            'subtitle' => wbText($content['subtitle'] ?? '', 500),
            'body' => wbText($content['body'] ?? '', 10000),
            'buttonText' => wbText($content['buttonText'] ?? '', 120),
            'buttonUrl' => wbUrl($content['buttonUrl'] ?? ''),
            'menu' => ($content['menu'] ?? true) === true,
            'imageSide' => wbChoice(
                $content['imageSide'] ?? '',
                ['left', 'right'],
                'right'
            ),
            'dataSource' => wbChoice(
                $content['dataSource'] ?? '',
                wbDataSources(),
                'none'
            ),
            'itemLimit' => wbNumber(
                $content['itemLimit'] ?? null,
                1,
                24,
                6
            )
        ],
        'design' => [
            'background' => wbColor(
                $design['background'] ?? '',
                '#ffffff'
            ),
            'textColor' => wbColor(
                $design['textColor'] ?? '',
                '#292524'
            ),
            'accentColor' => wbColor(
                $design['accentColor'] ?? '',
                '#c69a48'
            ),
            'fontFamily' => wbChoice(
                $design['fontFamily'] ?? '',
                ['Arial', 'Georgia', 'Verdana', 'system-ui'],
                'Arial'
            ),
            'fontSize' => wbNumber(
                $design['fontSize'] ?? null,
                12,
                72,
                24
            ),
            'padding' => wbNumber(
                $design['padding'] ?? null,
                0,
                120,
                20
            ),
            'radius' => wbNumber(
                $design['radius'] ?? null,
                0,
                50,
                0
            ),
            'logoSize' => wbNumber(
                $design['logoSize'] ?? null,
                20,
                150,
                44
            ),
            'align' => wbChoice(
                $design['align'] ?? '',
                ['left', 'center', 'right'],
                'left'
            ),
            'animation' => wbChoice(
                $design['animation'] ?? '',
                ['none', 'fade', 'rise'],
                'none'
            )
        ],
        'responsive' => [
            'mobileFontSize' => wbNumber(
                $responsive['mobileFontSize'] ?? null,
                12,
                48,
                18
            ),
            'mobilePadding' => wbNumber(
                $responsive['mobilePadding'] ?? null,
                0,
                60,
                12
            ),
            'hideMobileButton' => ($responsive['hideMobileButton'] ?? false) === true
        ],
        'custom' => [
            'html' => wbText($custom['html'] ?? '', 30000),
            'css' => wbText($custom['css'] ?? '', 12000)
        ],
        'asset' => $asset,
        'visible' => ($input['visible'] ?? true) === true
    ];
}

function wbRowToSection(array $row): array
{
    $content = wbDecode($row['content_config']);
    $content['dataSource'] = wbChoice($content['dataSource'] ?? '', wbDataSources(), 'none');
    $content['itemLimit'] = wbNumber($content['itemLimit'] ?? null, 1, 24, 6);

    return [
        'id' => $row['id'],
        'version' => 1,
        'type' => $row['section_type'],
        'title' => $row['section_title'],
        'layout' => $row['layout_type'],
        'content' => $content,
        'design' => wbDecode($row['design_config']),
        'responsive' => wbDecode($row['responsive_config']),
        'custom' => [
            'html' => $row['custom_html'] ?? '',
            'css' => $row['custom_css'] ?? ''
        ],
        'asset' => $row['asset_id'],
        'visible' => (bool) $row['status'],
        'revision' => (int) $row['revision']
    ];
}

function wbSanitizeHtml(string $html): string
{
    if (trim($html) === '') {
        return '';
    }

    $allowedTags = [
        'div',
        'span',
        'p',
        'h1',
        'h2',
        'h3',
        'h4',
        'h5',
        'h6',
        'strong',
        'em',
        'b',
        'i',
        'ul',
        'ol',
        'li',
        'br',
        'hr',
        'blockquote',
        'small'
    ];

    $doc = new DOMDocument();
    $prev = libxml_use_internal_errors(true);
    $doc->loadHTML(
        '<?xml encoding="UTF-8"><div>' . $html . '</div>',
        LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
    );
    libxml_clear_errors();
    libxml_use_internal_errors($prev);

    $root = $doc->getElementsByTagName('div')->item(0);
    if (!$root) {
        return '';
    }

    $walk = static function (DOMNode $node) use (&$walk, $allowedTags): string {
        if ($node->nodeType === XML_TEXT_NODE) {
            return wbEsc($node->nodeValue);
        }

        if ($node->nodeType !== XML_ELEMENT_NODE) {
            return '';
        }

        $tag = strtolower($node->nodeName);
        if (!in_array($tag, $allowedTags, true)) {
            return '';
        }

        if ($tag === 'br' || $tag === 'hr') {
            return '<' . $tag . '>';
        }

        $classAttr = '';
        if ($node instanceof DOMElement && $node->hasAttribute('class')) {
            $classes = preg_split('/\s+/', trim($node->getAttribute('class'))) ?: [];
            $safeClasses = array_filter(
                $classes,
                static fn(string $c): bool => (bool) preg_match('/^[a-zA-Z0-9:_\/-]{1,80}$/', $c)
            );
            if ($safeClasses) {
                $classAttr = ' class="' . wbEsc(implode(' ', $safeClasses)) . '"';
            }
        }

        $inner = '';
        foreach ($node->childNodes as $child) {
            $inner .= $walk($child);
        }

        return '<' . $tag . $classAttr . '>' . $inner . '</' . $tag . '>';
    };

    $out = '';
    foreach ($root->childNodes as $child) {
        $out .= $walk($child);
    }

    return $out;
}

function wbSanitizeCss(string $css, string $id): string
{
    if (!preg_match('/^[a-f0-9-]{36}$/i', $id) || trim($css) === '') {
        return '';
    }

    $allowedProps = [
        'color',
        'background',
        'background-color',
        'background-image',
        'font-size',
        'font-family',
        'font-weight',
        'line-height',
        'letter-spacing',
        'padding',
        'margin',
        'padding-top',
        'padding-bottom',
        'padding-left',
        'padding-right',
        'margin-top',
        'margin-bottom',
        'margin-left',
        'margin-right',
        'border',
        'border-color',
        'border-width',
        'border-style',
        'border-radius',
        'border-bottom',
        'border-top',
        'width',
        'height',
        'max-width',
        'min-height',
        'aspect-ratio',
        'position',
        'inset',
        'top',
        'left',
        'right',
        'bottom',
        'z-index',
        'display',
        'gap',
        'opacity',
        'overflow',
        'text-align',
        'text-transform',
        'text-shadow',
        'justify-content',
        'align-items',
        'place-items',
        'flex-direction',
        'flex-wrap',
        'grid-template-columns',
        'animation',
        'animation-direction',
        'animation-duration',
        'transform',
        'transform-style',
        'perspective',
        'box-shadow',
        'transition',
        'filter',
        'backdrop-filter'
    ];

    $cleanDecls = static function (string $block) use ($allowedProps): string {
        $parts = explode(';', $block);
        $valid = [];
        foreach ($parts as $part) {
            $part = trim($part);
            $colon = strpos($part, ':');
            if ($colon === false || $colon < 1) {
                continue;
            }
            $prop = strtolower(trim(substr($part, 0, $colon)));
            $val = trim(substr($part, $colon + 1));

            if (!in_array($prop, $allowedProps, true)) {
                continue;
            }
            if (preg_match('/url\s*\(|expression|@import|javascript:|behavior/i', $val)) {
                continue;
            }
            if (!preg_match('/^[a-zA-Z0-9 #.,%_()-]+$/', $val)) {
                continue;
            }
            $valid[] = $prop . ':' . $val;
        }
        return implode(';', $valid);
    };

    $output = '';

    // 1. Safe @keyframes
    if (preg_match_all('/@keyframes\s+([a-zA-Z][a-zA-Z0-9_-]{0,40})\s*\{((?:[^{}]|\{[^{}]*\})*)\}/i', $css, $kfMatches, PREG_SET_ORDER)) {
        foreach ($kfMatches as $kf) {
            $kfName = $kf[1];
            $kfBody = $kf[2];
            $frames = '';
            if (preg_match_all('/(from|to|\d{1,3}%)\s*\{([^{}]*)\}/i', $kfBody, $stepMatches, PREG_SET_ORDER)) {
                foreach ($stepMatches as $step) {
                    $decls = $cleanDecls($step[2]);
                    if ($decls !== '') {
                        $frames .= strtolower($step[1]) . '{' . $decls . '}';
                    }
                }
            }
            if ($frames !== '') {
                $output .= '@keyframes ' . $kfName . '{' . $frames . '}';
            }
        }
    }

    // 2. Scoped selectors
    $strippedCss = preg_replace('/@keyframes\s+[a-zA-Z][a-zA-Z0-9_-]{0,40}\s*\{(?:[^{}]|\{[^{}]*\})*\}/i', '', $css) ?? '';
    if (preg_match_all('/([^{}@]+)\{([^{}]*)\}/', $strippedCss, $rules, PREG_SET_ORDER)) {
        $scope = '#section-' . strtolower($id);
        foreach ($rules as $rule) {
            $selector = trim($rule[1]);
            if (!preg_match('/^(?:&|[a-zA-Z][a-zA-Z0-9-]*|\.[a-zA-Z][a-zA-Z0-9_-]*)(?:[ ]+(?:[a-zA-Z][a-zA-Z0-9-]*|\.[a-zA-Z][a-zA-Z0-9_-]*))*$/', $selector)) {
                continue;
            }
            $decls = $cleanDecls($rule[2]);
            if ($decls !== '') {
                $target = $selector === '&' ? '' : ' ' . preg_replace('/^&\s*/', '', $selector);
                $output .= $scope . $target . '{' . $decls . '}';
            }
        }
    }

    return $output;
}

function wbFetchLiveData(PDO $db): array
{
    $domains = [];
    try {
        $stmt = $db->query("
            SELECT id, name, slug, short_description, actual_price, is_free, main_image
            FROM astro_domains
            WHERE status = 1 AND publish_status = 'published'
            ORDER BY id DESC
            LIMIT 24
        ");
        $domains = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable $e) {
        $domains = [];
    }

    $settings = [];
    try {
        $stmt = $db->query("
            SELECT site_name, header_top_content, mobile_number, email_address, address, currency, logo_image
            FROM admin_settings
            WHERE id = 1
            LIMIT 1
        ");
        $settings = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable $e) {
        $settings = [];
    }

    return [
        'astro_domains' => $domains,
        'admin_settings' => $settings
    ];
}

function wbRenderPublicWebsite(PDO $db, string $assetBaseUrl = ''): array
{
    $base = rtrim($assetBaseUrl, '/');
    $live = wbFetchLiveData($db);

    $stmt = $db->query("
        SELECT s.*, a.file_name AS asset_path
        FROM website_sections s
        LEFT JOIN website_assets a ON a.id = s.asset_id
        WHERE s.status = 1
        ORDER BY s.sort_order ASC, s.created_at ASC, s.id ASC
    ");

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    $htmlParts = [];
    $cssParts = [];

    foreach ($rows as $row) {
        $sec = wbRowToSection($row);
        $c = $sec['content'];
        $d = $sec['design'];
        $r = $sec['responsive'];

        $bg = wbColor($d['background'] ?? '', '#ffffff');
        $fg = wbColor($d['textColor'] ?? '', '#292524');
        $accent = wbColor($d['accentColor'] ?? '', '#c69a48');
        $font = wbChoice($d['fontFamily'] ?? '', ['Arial', 'Georgia', 'Verdana', 'system-ui'], 'Arial');
        $align = wbChoice($d['align'] ?? '', ['left', 'center', 'right'], 'left');
        $anim = wbChoice($d['animation'] ?? '', ['none', 'fade', 'rise'], 'none');
        $size = wbNumber($d['fontSize'] ?? null, 12, 72, 24);
        $pad = wbNumber($d['padding'] ?? null, 0, 120, 20);
        $radius = wbNumber($d['radius'] ?? null, 0, 50, 0);
        $logo = wbNumber($d['logoSize'] ?? null, 20, 150, 44);
        $mSize = wbNumber($r['mobileFontSize'] ?? null, 12, 48, 18);
        $mPad = wbNumber($r['mobilePadding'] ?? null, 0, 60, 12);

        $imgSrc = !empty($row['asset_path'])
            ? ($base !== '' ? $base . '/' . ltrim($row['asset_path'], '/') : '/' . ltrim($row['asset_path'], '/'))
            : '';

        if ($imgSrc === '' && $sec['type'] === 'header' && !empty($live['admin_settings']['logo_image'])) {
            $logoPath = ltrim((string) $live['admin_settings']['logo_image'], '/');
            $imgSrc = $base !== '' ? $base . '/' . $logoPath : '/' . $logoPath;
        }

        $imageHtml = $imgSrc !== ''
            ? '<img class="section-image" src="' . wbEsc($imgSrc) . '" alt="' . wbEsc($sec['title']) . '" loading="lazy">'
            : '';

        $btnUrl = wbUrl($c['buttonUrl'] ?? '');
        $btnText = (string) ($c['buttonText'] ?? '');
        $actionHtml = $btnText !== ''
            ? '<a href="' . wbEsc($btnUrl !== '' ? $btnUrl : '#') . '" class="action' . (!empty($r['hideMobileButton']) ? ' hide-mobile' : '') . '">' . wbEsc($btnText) . '</a>'
            : '';

        $dataSource = wbChoice($c['dataSource'] ?? '', wbDataSources(), 'none');
        $itemLimit = wbNumber($c['itemLimit'] ?? null, 1, 24, 6);

        $bodyHtml = '';
        if ($dataSource === 'astro_domains') {
            $items = array_slice($live['astro_domains'], 0, $itemLimit);
            $cards = [];
            $curr = wbEsc($live['admin_settings']['currency'] ?? '₹');
            foreach ($items as $dom) {
                $domImg = !empty($dom['main_image'])
                    ? ($base !== '' ? $base . '/' . ltrim((string) $dom['main_image'], '/') : '/' . ltrim((string) $dom['main_image'], '/'))
                    : '';
                $priceLabel = !empty($dom['is_free'])
                    ? 'Free'
                    : $curr . number_format((float) ($dom['actual_price'] ?? 0), 0);
                $cards[] = '<article class="wb-db-card">'
                    . ($domImg !== '' ? '<img src="' . wbEsc($domImg) . '" alt="' . wbEsc($dom['name']) . '" loading="lazy">' : '')
                    . '<h3>' . wbEsc($dom['name']) . '</h3>'
                    . (!empty($dom['short_description']) ? '<p>' . wbEsc($dom['short_description']) . '</p>' : '')
                    . '<div class="wb-db-meta"><span>' . $priceLabel . '</span>'
                    . '<a href="/domain/' . wbEsc($dom['slug']) . '">Explore &rarr;</a></div>'
                    . '</article>';
            }
            $bodyHtml = '<div class="card-grid wb-db-grid">' . implode('', $cards) . '</div>';
        } elseif ($dataSource === 'admin_settings' && !empty($live['admin_settings'])) {
            $st = $live['admin_settings'];
            $lines = array_filter([
                !empty($st['header_top_content']) ? '<p>' . wbEsc($st['header_top_content']) . '</p>' : '',
                !empty($st['mobile_number']) ? '<p><strong>Phone:</strong> ' . wbEsc($st['mobile_number']) . '</p>' : '',
                !empty($st['email_address']) ? '<p><strong>Email:</strong> ' . wbEsc($st['email_address']) . '</p>' : '',
                !empty($st['address']) ? '<p><strong>Address:</strong> ' . wbEsc($st['address']) . '</p>' : '',
            ]);
            $bodyHtml = '<div class="' . ($sec['layout'] === 'cards' ? 'card-grid' : '') . '">' . implode('', $lines) . '</div>';
        } else {
            $lines = array_filter(explode("\n", (string) ($c['body'] ?? '')), static fn(string $v): bool => trim($v) !== '');
            $paras = array_map(static fn(string $v): string => '<p>' . wbEsc($v) . '</p>', $lines);
            $bodyHtml = '<div class="' . ($sec['layout'] === 'cards' ? 'card-grid' : '') . '">' . implode('', $paras) . '</div>';
        }

        $headingVal = (string) ($c['heading'] ?? '');
        if ($headingVal === '' && $dataSource === 'admin_settings' && !empty($live['admin_settings']['site_name'])) {
            $headingVal = (string) $live['admin_settings']['site_name'];
        }

        $customSafe = wbSanitizeHtml((string) ($sec['custom']['html'] ?? ''));

        if ($sec['type'] === 'header') {
            $inner = '<div class="site-header"><div class="brand">' . $imageHtml
                . '<div><div class="heading">' . wbEsc($headingVal) . '</div><small>' . wbEsc($c['subtitle'] ?? '') . '</small></div></div>'
                . '<div class="header-actions">' . $actionHtml
                . (!empty($c['menu']) ? '<details><summary aria-label="Open menu">&#9776;</summary><div class="menu-content">' . $customSafe . '</div></details>' : '')
                . '</div></div>';
        } elseif ($sec['type'] === 'custom') {
            $inner = $imageHtml . $customSafe . $bodyHtml;
        } else {
            $copy = '<div class="section-copy">'
                . (!empty($c['subtitle']) ? '<small>' . wbEsc($c['subtitle']) . '</small>' : '')
                . ($headingVal !== '' ? '<h2 class="heading">' . wbEsc($headingVal) . '</h2>' : '')
                . $bodyHtml
                . $customSafe
                . $actionHtml
                . '</div>';

            $split = $sec['layout'] === 'split';
            $imageFirst = !$split || ($c['imageSide'] ?? 'right') === 'left';
            $inner = '<div class="section-layout ' . wbEsc($sec['layout']) . '">'
                . ($imageFirst ? $imageHtml . $copy : $copy . $imageHtml)
                . '</div>';
        }

        $htmlParts[] = '<section id="section-' . wbEsc($sec['id']) . '" class="' . wbEsc($anim) . '" '
            . 'style="--bg:' . $bg . ';--fg:' . $fg . ';--accent:' . $accent . ';--size:' . $size . 'px;--mobile-size:' . $mSize . 'px;--pad:' . $pad . 'px;--mobile-pad:' . $mPad . 'px;--logo-size:' . $logo . 'px;--radius:' . $radius . 'px;font-family:' . $font . ';text-align:' . $align . ';">'
            . $inner
            . '</section>';

        $cssSafe = wbSanitizeCss((string) ($sec['custom']['css'] ?? ''), $sec['id']);
        if ($cssSafe !== '') {
            $cssParts[] = $cssSafe;
        }
    }

    return [
        'html' => implode("\n", $htmlParts),
        'css' => implode("\n", $cssParts)
    ];
}
