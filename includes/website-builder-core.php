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

function wbText($value, int $max = 150): string
{
    return is_string($value)
        ? mb_substr($value, 0, $max, 'UTF-8')
        : '';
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
        !preg_match('~^/(?!/)[a-zA-Z0-9/_?&=.#%~-]*$~D', $value)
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
            'menu' => ($content['menu'] ?? true) === true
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

        // Stored as untrusted source.
        // Never output directly into a public website.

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
    return [
        'id' => $row['id'],
        'version' => 1,
        'type' => $row['section_type'],
        'title' => $row['section_title'],
        'layout' => $row['layout_type'],
        'content' => wbDecode($row['content_config']),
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
