<?php

require_once __DIR__ . '/config/autoload.php';

requireAdminLogin();

if (!isSuperAdmin() && !canAccessPage('user-guide')) {
    http_response_code(403);
    exit('Access Denied.');
}

$page = 'user-guide';
$title = 'User Guide';
$siteName = getSiteSetting('site_name', 'AARADHANAI');
$siteLogo = getSiteImageUrl('logo_image');


/* ==========================================
   SAMPLE FORM JSON
========================================== */

$guideSample = [

    'form_config' => [

        [
            'id' => 'field_name',
            'type' => 'text',
            'key' => 'name',
            'label' => 'Full Name',
            'placeholder' => 'Enter your name',
            'required' => true,
            'width' => 'full',
            'options' => [],
            'progress' => 20,
            'translations' => [
                'ta' => [
                    'label' => 'உங்கள் பெயர்',
                    'placeholder' => 'பெயரை உள்ளிடவும்'
                ],
                'ml' => [
                    'label' => 'നിങ്ങളുടെ പേര്',
                    'placeholder' => 'പേര് നൽകുക'
                ]
            ]
        ],

        [
            'id' => 'field_gender',
            'type' => 'radio',
            'key' => 'gender',
            'label' => 'Gender',
            'required' => true,
            'options' => ['Male', 'Female'],
            'iconCards' => true,
            'progress' => 40,
            'translations' => [
                'ta' => [
                    'label' => 'பாலினம்',
                    'options' => ['ஆண்', 'பெண்']
                ],
                'ml' => [
                    'label' => 'ലിംഗം',
                    'options' => ['പുരുഷൻ', 'സ്ത്രീ']
                ]
            ]
        ],

        [
            'id' => 'field_dob',
            'type' => 'date',
            'key' => 'dob',
            'label' => 'Date of Birth',
            'required' => true,
            'options' => [],
            'progress' => 60,
            'translations' => [
                'ta' => [
                    'label' => 'பிறந்த தேதி'
                ],
                'ml' => [
                    'label' => 'ജനന തീയതി'
                ]
            ]
        ],

        [
            'id' => 'field_time',
            'type' => 'time',
            'key' => 'birth_time',
            'label' => 'Birth Time',
            'required' => true,
            'approximate' => true,
            'options' => [],
            'progress' => 80,
            'translations' => [
                'ta' => [
                    'label' => 'பிறந்த நேரம்'
                ],
                'ml' => [
                    'label' => 'ജനന സമയം'
                ]
            ]
        ],

        [
            'id' => 'field_place',
            'type' => 'location',
            'key' => 'birth_place',
            'label' => 'Birth Place',
            'placeholder' => 'Search city or village',
            'required' => true,
            'options' => [],
            'progress' => 100,
            'translations' => [
                'ta' => [
                    'label' => 'பிறந்த இடம்',
                    'placeholder' => 'ஊர் அல்லது நகரத்தை தேடவும்'
                ],
                'ml' => [
                    'label' => 'ജനന സ്ഥലം',
                    'placeholder' => 'സ്ഥലം തിരയുക'
                ]
            ]
        ]

    ],

    'design_config' => [
        'wizard' => true,
        'previewLanguage' => 'en'
    ]

];

$guideSampleJson = json_encode(
    $guideSample,
    JSON_PRETTY_PRINT |
        JSON_UNESCAPED_UNICODE |
        JSON_UNESCAPED_SLASHES |
        JSON_THROW_ON_ERROR
);

/* ==========================================
   AI PROMPTS
========================================== */

$guidePrompts = [

    'tool_astro' => 'Use my exported Add-on Tool JSON. For astronomical tools use dob and birth_time (IST), and include {{calculated_data}} in engine.system_prompt. Read calculated_data from the request JSON; its longitudes are already sidereal and indices zero based. If unavailable, return localized unavailable values matching output_schema. Do not invent positions or claim exact precision. Preserve all other settings. Return valid JSON only.',
    'tool_form' => 'I use AARADHANAI Add-on Tools. Follow my current exported JSON exactly. Improve form_config and form_design only. Preserve field keys, types, option values, translations and required settings. Return valid JSON only, without executable code.',
    'tool_output' => 'I use AARADHANAI Add-on Tools. Follow my exported output_schema and output_design. Create a premium responsive result layout using supported blocks and styles only. Every result key must match output_schema. Return only output_design JSON. Do not change AI settings or sample data.',
    'tool_full' => 'Create an Add-on Tool using my current exported configuration as the exact reference. Preserve its structure, supported field types and AI mode. Update form_config, form_design, engine system_prompt, output_schema, output_design and sample_output consistently. All Add-on Tools must be free: is_free=1, mrp=0, actual_price=0; use draft or published only. Preserve the exported structure; do not add scheduled publication. Never include API keys or customer data. Return valid JSON only.',
    'design' => <<<'PROMPT'
I use the AARADHANAI Astro Domain Builder. I have attached my exported design JSON.
Improve the existing form appearance with a clean, responsive, premium design.
Use only properties supported by my exported design_config. Preserve existing fields, mappings, translations, AI settings and report topics.
Return only a valid JSON object containing design_config and no other top-level keys. No Markdown or executable code.
PROMPT,

    'form' => <<<'PROMPT'
I am using the AARADHANAI Astro Domain Builder.

I have attached my exported form-only JSON.

Redesign the form with a premium, professional astrology UI.

Requirements:
- Preserve all existing field keys and field mappings.
- Preserve the existing field types and required settings.
- Use only properties supported by the exported JSON.
- Improve labels, placeholders and form presentation.
- Make the form responsive and mobile friendly.
- Use a clean step-by-step wizard if supported.
- Add suitable progress values for each step.
- Support English, Tamil and Malayalam translations.
- Keep gender icon cards if supported.
- Keep approximate birth time support.
- Preserve birthplace autocomplete.
- Do not change AI settings or report topics.
- Do not add HTML, JavaScript or unsupported properties.

Return only valid JSON containing form_config and design_config.
Do not include Markdown or explanations.
PROMPT,

    'domain' => <<<'PROMPT'
I am using the AARADHANAI Astro Domain Builder.

I have attached a complete exported Astro Domain JSON.

Use this JSON as the exact configuration reference.

Create a new astrology domain for:
[ENTER YOUR ASTROLOGY SERVICE NAME]

Requirements:
- Preserve the exported JSON structure and version.
- Use only supported field types and configuration properties.
- Preserve existing birth field keys and mappings.
- Update the service name, slug and description.
- Create relevant astrology report topics.
- Improve the AI system prompt for this service.
- Use only supplied horoscope calculations.
- Do not invent planetary positions or guaranteed outcomes.
- Support the languages configured in the exported JSON.
- Preserve AI provider settings unless I request changes.
- Do not include API keys, passwords or customer information.
- Keep pricing and report delivery settings unchanged unless requested.
- Do not add unsupported properties.

Return the complete valid JSON only.
Do not include Markdown or explanations.
PROMPT,

    'translation' => <<<'PROMPT'
I have attached my AARADHANAI Astro Domain form JSON.

Add or improve translations for:
English, Tamil and Malayalam.

Translate only customer-facing labels, placeholders, help text
and option display labels.

Preserve:
- Field IDs and keys.
- Field types and mappings.
- Original option values and their order.
- Required field settings.
- Design configuration.
- All existing functional settings.

Use the existing translations structure in the exported JSON.

Return only valid JSON.
Do not include Markdown or explanations.
PROMPT

];

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <?php require __DIR__ . '/includes/header.php'; ?>

    <title><?= escapeHtml(getPageTitle($title)) ?></title>

    <style>
        .ug-page {
            --ug-primary: #b45309;
            --ug-dark: #292524;
            --ug-border: #e7e5e4;
            --ug-muted: #78716c;
        }

        .ug-card {
            background: #fff;
            border: 1px solid var(--ug-border);
            border-radius: 16px;
            padding: 24px;
        }

        .ug-hero {
            position: relative;
            overflow: hidden;
            padding: 36px;
            border-radius: 20px;
            background:
                radial-gradient(circle at 95% 15%,
                    rgba(245, 158, 11, .18),
                    transparent 40%),
                linear-gradient(135deg,
                    #292524,
                    #1c1917);
            color: #fff;
        }

        .ug-hero::after {
            content: "";
            position: absolute;
            width: 260px;
            height: 260px;
            border: 1px solid rgba(251, 191, 36, .14);
            border-radius: 50%;
            right: -50px;
            top: -70px;
            box-shadow:
                0 0 0 28px rgba(251, 191, 36, .04),
                0 0 0 56px rgba(251, 191, 36, .03);
            pointer-events: none;
        }

        .ug-hero-content {
            position: relative;
            z-index: 1;
            padding-right: 170px;
        }

        /* 3D Animated Top-Right Logo with Inside Ring Glow Animation */
        .ug-3d-stage {
            position: absolute;
            top: 20px;
            right: 28px;
            z-index: 3;
            width: 152px;
            height: 152px;
            perspective: 900px;
            pointer-events: none;
        }

        .ug-3d-card {
            position: relative;
            width: 100%;
            height: 100%;
            transform-style: preserve-3d;
            animation: ugLogoFloat3D 6.5s ease-in-out infinite;
        }

        .ug-3d-halo {
            position: absolute;
            inset: 6px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(251, 191, 36, 0.34) 0%, rgba(180, 83, 9, 0.12) 62%, transparent 75%);
            transform: translateZ(-8px);
            animation: ugLogoHaloPulse 3.6s ease-in-out infinite;
        }

        .ug-3d-orbit {
            position: absolute;
            inset: 2px;
            border-radius: 50%;
            border: 1.5px dashed rgba(251, 191, 36, 0.55);
            transform: translateZ(14px) rotateX(58deg);
            animation: ugOrbitSpin 12s linear infinite;
        }

        .ug-3d-inner-ring {
            position: absolute;
            top: 14px;
            left: 14px;
            width: 124px;
            height: 124px;
            border-radius: 30px;
            border: 2px solid rgba(254, 240, 138, 0.85);
            box-shadow:
                0 0 18px rgba(251, 191, 36, 0.75),
                0 0 36px rgba(245, 158, 11, 0.45),
                inset 0 0 14px rgba(254, 240, 138, 0.55);
            transform: translateZ(20px);
            animation: ugInnerRingGlow 2.8s ease-in-out infinite;
        }

        .ug-3d-logo-wrap {
            position: relative;
            z-index: 2;
            width: 108px;
            height: 108px;
            margin: 22px auto;
            border-radius: 26px;
            padding: 7px;
            background: linear-gradient(145deg, rgba(254, 240, 138, 0.95), rgba(217, 119, 6, 0.88), rgba(69, 26, 3, 0.96));
            transform: translateZ(28px);
            box-shadow:
                0 16px 32px rgba(0, 0, 0, 0.55),
                0 0 32px rgba(251, 191, 36, 0.48),
                inset 0 1px 1px rgba(255, 255, 255, 0.7);
        }

        .ug-3d-logo-wrap img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            border-radius: 20px;
            background: #1c1917;
            display: block;
        }

        @keyframes ugLogoFloat3D {

            0%,
            100% {
                transform: rotateX(12deg) rotateY(-16deg) translateY(0px);
            }

            50% {
                transform: rotateX(18deg) rotateY(16deg) translateY(-6px);
            }
        }

        @keyframes ugLogoHaloPulse {

            0%,
            100% {
                transform: translateZ(-8px) scale(0.96);
                opacity: 0.75;
            }

            50% {
                transform: translateZ(-4px) scale(1.12);
                opacity: 1;
            }
        }

        @keyframes ugOrbitSpin {
            from {
                transform: translateZ(14px) rotateX(58deg) rotateZ(0deg);
            }

            to {
                transform: translateZ(14px) rotateX(58deg) rotateZ(360deg);
            }
        }

        @keyframes ugInnerRingGlow {

            0%,
            100% {
                transform: translateZ(20px) scale(0.97);
                border-color: rgba(251, 191, 36, 0.65);
                box-shadow:
                    0 0 14px rgba(251, 191, 36, 0.5),
                    0 0 28px rgba(245, 158, 11, 0.25),
                    inset 0 0 10px rgba(251, 191, 36, 0.35);
            }

            50% {
                transform: translateZ(24px) scale(1.04);
                border-color: rgba(254, 249, 195, 1);
                box-shadow:
                    0 0 24px rgba(254, 240, 138, 0.95),
                    0 0 46px rgba(245, 158, 11, 0.65),
                    inset 0 0 18px rgba(254, 240, 138, 0.75);
            }
        }

        @media (max-width: 768px) {
            .ug-hero {
                display: flex;
                flex-direction: column;
                padding: 24px;
            }

            .ug-hero-content {
                order: 2;
                padding-right: 0;
            }

            .ug-3d-stage {
                position: relative;
                top: auto;
                right: auto;
                order: 1;
                align-self: flex-end;
                margin-bottom: 12px;
                width: 118px;
                height: 118px;
            }

            .ug-3d-inner-ring {
                top: 10px;
                left: 10px;
                width: 98px;
                height: 98px;
                border-radius: 24px;
            }

            .ug-3d-logo-wrap {
                width: 84px;
                height: 84px;
                margin: 17px auto;
                border-radius: 21px;
            }

            .ug-3d-logo-wrap img {
                border-radius: 15px;
            }
        }

        .ug-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: grid;
            place-items: center;
            background: #fffbeb;
            color: var(--ug-primary);
            flex-shrink: 0;
        }

        .ug-icon svg {
            width: 22px;
            height: 22px;
        }

        .ug-quick {
            display: block;
            transition:
                border-color .2s,
                transform .2s,
                box-shadow .2s;
        }

        .ug-quick:hover {
            transform: translateY(-3px);
            border-color: #d6a85b;
            box-shadow: 0 8px 24px rgba(120, 80, 20, .07);
        }

        .ug-step {
            display: flex;
            align-items: flex-start;
            gap: 14px;
            padding: 16px 0;
        }

        .ug-step+.ug-step {
            border-top: 1px solid #f0eeeb;
        }

        .ug-step-number {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: #fef3c7;
            color: #92400e;
            font-weight: 700;
            font-size: 13px;
            display: grid;
            place-items: center;
            flex-shrink: 0;
        }

        .ug-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 10px 15px;
            border-radius: 9px;
            border: 1px solid #e7e5e4;
            background: #fff;
            color: #44403c;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: .2s;
        }

        .ug-btn:hover {
            background: #fffbeb;
            border-color: #d6a85b;
            color: #92400e;
        }

        .ug-btn-primary {
            background: #b45309;
            color: #fff;
            border-color: #b45309;
        }

        .ug-btn-primary:hover {
            background: #92400e;
            color: #fff;
        }

        .ug-code {
            background: #1c1917;
            border: 1px solid #44403c;
            color: #e7e5e4;
            border-radius: 12px;
            overflow: hidden;
        }

        .ug-code-header {
            padding: 12px 16px;
            background: #292524;
            border-bottom: 1px solid #44403c;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
        }

        .ug-code pre {
            padding: 20px;
            max-height: 420px;
            overflow: auto;
            font-size: 12px;
            line-height: 1.8;
            white-space: pre;
            tab-size: 4;
            font-family:
                Consolas,
                Monaco,
                monospace;
        }

        .ug-prompt {
            width: 100%;
            min-height: 320px;
            resize: vertical;
            border: 1px solid #e7e5e4;
            border-radius: 12px;
            padding: 18px;
            background: #fcfbf9;
            color: #44403c;
            font-size: 13px;
            line-height: 1.85;
            outline: none;
        }

        .ug-prompt:focus {
            border-color: #b45309;
        }

        .ug-tab {
            border: 1px solid #e7e5e4;
            padding: 10px 15px;
            border-radius: 9px;
            color: #57534e;
            background: #fff;
            font-size: 13px;
            font-weight: 600;
        }

        .ug-tab[aria-selected="true"] {
            background: #fffbeb;
            border-color: #d6a85b;
            color: #92400e;
        }

        .ug-note {
            background: #fffbeb;
            border: 1px solid #fde68a;
            border-radius: 12px;
            padding: 16px;
            color: #92400e;
            font-size: 13px;
            line-height: 1.8;
        }

        .ug-success {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            border-radius: 12px;
            padding: 16px;
            color: #166534;
            font-size: 13px;
            line-height: 1.8;
        }

        .ug-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }

        .ug-table th,
        .ug-table td {
            padding: 13px 15px;
            border-bottom: 1px solid #e7e5e4;
            text-align: left;
            vertical-align: top;
        }

        .ug-table th {
            background: #f5f5f4;
            color: #57534e;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: .04em;
        }

        .ug-table td {
            color: #57534e;
        }

        .ug-table code {
            color: #92400e;
            background: #fffbeb;
            padding: 3px 6px;
            border-radius: 5px;
            font-size: 12px;
        }

        .ug-page section {
            scroll-margin-top: 20px;
        }

        .ug-page details {
            border: 1px solid #e7e5e4;
            border-radius: 10px;
            padding: 15px 18px;
            background: #fcfbf9;
        }

        .ug-page details summary {
            cursor: pointer;
            font-weight: 600;
            font-size: 14px;
            color: #44403c;
        }

        .ug-page details p {
            margin-top: 12px;
            color: #78716c;
            font-size: 13px;
            line-height: 1.8;
        }

        .ug-toast {
            position: fixed;
            right: 24px;
            bottom: 24px;
            z-index: 100;
            padding: 13px 20px;
            border-radius: 12px;
            background: #292524;
            color: #fff;
            font-size: 13px;
            box-shadow: 0 10px 30px #0002;
            opacity: 0;
            transform: translateY(15px);
            pointer-events: none;
            transition: .2s;
        }

        .ug-toast.show {
            opacity: 1;
            transform: translateY(0);
        }

        @media(max-width: 640px) {

            .ug-card {
                padding: 18px;
                border-radius: 13px;
            }

            .ug-hero {
                padding: 20px;
            }

            .ug-code pre {
                font-size: 11px;
                padding: 14px;
            }

            .ug-prompt {
                min-height: 380px;
            }

        }

        @media(prefers-reduced-motion: reduce) {

            .ug-page *,
            .ug-toast {
                animation: none !important;
                transition: none !important;
                scroll-behavior: auto !important;
            }

        }

        .ug-page {
            --ug-primary: #8c5020;
            --ug-border: #e5ded2;
            color: #292524
        }

        .ug-brand {
            position: relative;
            z-index: 1;
            display: flex;
            align-items: center;
            gap: 14px;
            margin-bottom: 22px
        }

        .ug-brand strong {
            display: block;
            color: #fcd34d;
            letter-spacing: .18em;
            font-size: 12px;
            font-weight: 700
        }

        .ug-brand small {
            display: block;
            color: #d6d3d1;
            font-size: 11px;
            letter-spacing: .08em;
            margin-top: 5px
        }

        .ug-flow {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 12px;
            margin-top: 18px
        }

        .ug-flow a {
            display: flex;
            flex-direction: column;
            gap: 8px;
            padding: 15px;
            border: 1px solid var(--ug-border);
            border-radius: 12px;
            background: #fcfaf6;
            text-decoration: none;
            color: #39271d
        }

        .ug-flow a:hover {
            border-color: #b98c51
        }

        .ug-flow span {
            display: grid;
            place-items: center;
            width: 30px;
            height: 30px;
            background: #f0e1c7;
            color: #81501f;
            border-radius: 9px;
            font-weight: 700
        }

        .ug-flow small {
            font-size: 12px;
            line-height: 1.6;
            color: #706255
        }

        .ug-card {
            box-shadow: 0 3px 12px #55331105
        }

        .ug-page a:focus-visible,
        .ug-page button:focus-visible {
            outline: 2px solid #a76b2d;
            outline-offset: 3px
        }

        @media(max-width:1000px) {
            .ug-flow {
                grid-template-columns: repeat(2, minmax(0, 1fr))
            }
        }

        @media(max-width:480px) {
            .ug-flow {
                grid-template-columns: 1fr
            }

            .ug-hero {
                padding: 20px
            }

            .ug-prompt {
                min-height: 260px
            }
        }
    
.ug-page {font-family:system-ui,sans-serif;min-width:0;--ug-border:#e6dfd5}
.ug-card {padding:clamp(16px,2.5vw,30px);border-radius:18px;min-width:0;box-shadow:0 5px 24px #38230d06}
.ug-card h2 {font-size:clamp(18px,2vw,23px);font-weight:750;letter-spacing:-.025em}
.ug-intro {font-size:14px;color:#71665b;line-height:1.75;margin-top:8px}
.ug-nav {display:flex;flex-wrap:wrap;gap:8px;padding:12px;background:#fff;border:1px solid var(--ug-border);border-radius:14px}
.ug-nav a {padding:9px 13px;border-radius:8px;background:#f7f3ed;color:#68421f;font-size:13px;font-weight:650;text-decoration:none}
.ug-nav a:hover {background:#efdfc6}
.ug-module-grid {display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,240px),1fr));gap:12px;margin-top:20px}
.ug-module {display:flex;flex-direction:column;align-items:flex-start;gap:10px;padding:18px;border:1px solid var(--ug-border);border-radius:13px;background:#fcfaf7;min-width:0}
.ug-module h3 {font-weight:700;font-size:15px}.ug-module p {font-size:13px;line-height:1.65;color:#71665b;flex:1}
.ug-flow-item {display:flex;flex-direction:column;gap:10px;padding:14px;border:1px solid var(--ug-border);border-radius:12px;background:#fcfaf6;font-size:13px}
.ug-code pre {max-width:100%;overflow:auto}.ug-code-header .ug-btn {color:#44403c}.ug-btn-primary {color:#fff!important}.ug-prompt {min-width:0;max-width:100%}
@media(max-width:640px){.ug-nav {gap:6px}.ug-nav a {flex:1 1 42%;text-align:center}.ug-card .ug-btn {min-height:42px}.ug-hero-content {padding-right:0}.ug-code pre {white-space:pre-wrap;overflow-wrap:anywhere}.ug-tab {flex:1 1 42%}.ug-page {overflow-wrap:anywhere}}
</style>

</head>

<body class="h-screen overflow-hidden flex
             bg-[#f6f4f0] text-[#1f242d]">

    <div id="sidebarOverlay"
        class="fixed inset-0 bg-black/40 z-30
                hidden lg:hidden">
    </div>

    <?php require __DIR__ . '/includes/sidebar.php'; ?>

    <div class="flex-1 h-screen flex flex-col
                min-w-0 overflow-hidden">

        <?php require __DIR__ . '/includes/topbar.php'; ?>

        <main class="flex-1 overflow-y-auto p-4 sm:p-7">

            <div class="ug-page max-w-[1400px]
                        mx-auto space-y-6 pb-10">

                <!-- ==========================
                     PAGE HEADER
                =========================== -->

                <div>

                    <div class="text-xs text-stone-500 mb-2">
                        Administration / User Guide
                    </div>

                    <h1 class="text-2xl font-bold text-stone-800">
                        User Guide
                    </h1>

                    <p class="text-sm text-stone-500 mt-1">
                        Learn how to create Astro Domains, Add-on Tools and customer experiences.
                    </p>

                </div>

                <!-- ==========================
                     HERO
                =========================== -->

                <section class="ug-hero">
                    <?php if ($siteLogo !== ''): ?>
                        <div class="ug-3d-stage" aria-hidden="true">
                            <div class="ug-3d-card">
                                <div class="ug-3d-halo"></div>
                                <div class="ug-3d-orbit"></div>
                                <div class="ug-3d-inner-ring"></div>
                                <div class="ug-3d-logo-wrap">
                                    <img src="<?= escapeHtml($siteLogo) ?>" alt="<?= escapeHtml($siteName) ?> logo" onerror="this.closest('.ug-3d-stage').hidden=true">
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="ug-hero-content">

                        <div class="ug-brand">
                            <div><strong><?= escapeHtml($siteName) ?> HELP CENTER</strong><small>ADMIN USER GUIDE</small></div>
                        </div>

                        <h2 class="text-2xl sm:text-3xl
                                   font-bold leading-tight">

                            Astro Domains & Add-on Tools Guide

                        </h2>

                        <p class="text-sm text-stone-300
                                  max-w-2xl leading-7 mt-3">

                            Create astrology services and instant tools, customize forms and result designs, and reuse JSON configurations with AI assistance.

                        </p>

                        <div class="flex flex-wrap gap-3 mt-6">

                            <?php if (
                                isSuperAdmin() ||
                                canAccessPage('astro-domains')
                            ): ?>

                                <a class="ug-btn ug-btn-primary"
                                    href="<?= escapeHtml(
                                                adminUrl('astro-domains')
                                            ) ?>">

                                    Open Astro Domains

                                </a>

                            <?php endif; ?>

                            <a class="ug-btn" href="#ug-sample">

                                View Sample JSON

                            </a>

                        </div>

                    </div>

                </section>

                <nav class="ug-nav" aria-label="Guide sections"><a href="#ug-tools">Add-on Tools</a><a href="#ug-data">AI workflow</a><a href="#ug-admin">Admin modules</a><a href="#ug-workflow">Astro Domains</a><a href="#ug-ai">AI prompts</a><a href="#ug-sample">Form examples</a><a href="#ug-check">JSON checker</a></nav><section class="ug-card" id="ug-tools">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="text-xs font-semibold text-amber-800">ADD-ON TOOLS · BUILDER REFERENCE</p>
                            <h2 class="text-xl font-bold mt-2">Create instant astrology tools</h2>
                            <p class="text-sm text-stone-500 mt-2">Use the current tool export as your configuration reference.</p>
                        </div><?php if (isSuperAdmin() || canAccessPage('addon-tools')): ?><a class="ug-btn ug-btn-primary" href="<?= escapeHtml(adminUrl('addon-tools')) ?>">Open Add-on Tools</a><?php endif; ?>
                    </div>
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mt-5">
                        <?php foreach (
                            [
                                'General & publication' => 'Set name, unique slug, descriptions, terms and main image. All Add-on Tools are free. Choose Draft or Publish. Main image: JPEG, PNG or WebP, up to 3 MB.',
                                'Icon configuration' => 'Choose None, Bootstrap class (bi-stars), Unicode (U+F79C), sanitized SVG or HTTPS SVG URL. Use an image for cards and an icon for compact lists where supported. Never paste scripts or event handlers.',
                                'Form controls' => 'Use text, textarea, date, time, number, select, radio, location or checkbox. Each field needs a unique lowercase key, type and label. Set required, options and placeholder. Use string labels and placeholders; preserve translations only where supported by your current export. Location must resolve to a real place; do not hardcode coordinates.',
                                'Form design' => 'Use the Form Builder visual controls or form_design JSON. Set title, buttonText, color, background, padding, radius, input colors and desktop/tablet/mobile columns where supported. Date controls support native or dropdown; time controls support native, dropdown or separate inputs, 12/24-hour display and minute intervals. Preview on mobile and desktop; preserve field keys.',
                                'AI configuration & system prompt' => 'Configure provider, API base URL, model and encrypted API key. The PHP + JavaScript update supports Gemini, OpenAI, Anthropic, DeepSeek, Groq, Mistral, xAI, OpenRouter, Together and Perplexity. Use AI mode. Ask for JSON matching output_schema, selected language and supplied inputs. Never export credentials or invent horoscope calculations.',
                                'Output schema & sample data' => 'Under Advanced result fields, define keys and data types. sample_output supplies demonstration values only; it does not run AI. Match each output block key to the schema.',
                                'Output design' => 'Use text, number, heading, list, table, status or cards blocks. Set columns, gap, padding, radius, animation and colors. Block style can include labelSize, valueSize, gradientTo, depth and coin effect for number blocks. Apply the design in the editor, preview and click Save tool.',
                                'Inter-Connect' => 'Choose related Astro Domains and tools, and set heading and subheading. Review links and publication status before release.',
                                'Test & publish' => 'Save the tool, open Test Tool, check valid and invalid inputs, language, result mapping and mobile layout. Test the free customer flow and mobile unlock before publishing.',
                                'Contacts & activity' => 'Ask Mobile is a separate tool setting. Review Add-on Tool Customers for collected contacts and activity tracking for usage events. Do not count tool contacts as registered customers or free Astro Domain reports.'
                            ] as $heading => $description
                        ): ?><div class="border border-stone-200 rounded-xl p-4 bg-stone-50">
                                <h3 class="font-semibold text-sm"><?= escapeHtml($heading) ?></h3>
                                <p class="text-sm text-stone-600 leading-7 mt-2"><?= escapeHtml($description) ?></p>
                            </div><?php endforeach; ?>
                    </div>
                    <div class="ug-note mt-4">Tool JSON uses <code>form_design</code> and <code>output_design</code>; Astro Domains use <code>design_config</code>. Do not interchange these formats. Export a backup before editing.</div>
                    <?php
                    $toolExamples = [
                        'Form fields' => ['form_config' => [['key' => 'dob', 'type' => 'date', 'label' => 'Date of Birth', 'required' => true, 'width' => 'half', 'dateStyle' => 'dropdown'], ['key' => 'birth_time', 'type' => 'time', 'label' => 'Birth Time (IST)', 'required' => true, 'width' => 'half', 'timeStyle' => 'separate', 'timeFormat' => '12', 'minuteInterval' => 1]]],
                        'Form design' => ['form_design' => ['title' => 'Lucky Number Calculator', 'buttonText' => 'Find My Lucky Numbers', 'color' => '#641D2C', 'background' => '#FFF8EB', 'padding' => 20, 'radius' => 16]],
                        'Result schema and sample' => ['output_schema' => ['number' => 'number', 'description' => 'string'], 'sample_output' => ['number' => 6, 'description' => 'Illustrative numerology interpretation.']],
                        'Output design' => ['output_design' => ['title' => 'Your Lucky Number', 'color' => '#54290F', 'background' => '#FFF8EB', 'columns' => 1, 'blocks' => [['type' => 'number', 'key' => 'number', 'label' => 'Lucky Number', 'fullWidth' => true, 'style' => ['background' => '#54290F', 'gradientTo' => '#75431F', 'color' => '#FFE5A5', 'labelSize' => 13, 'valueSize' => 80, 'effect' => 'coin', 'depth' => true]], ['type' => 'text', 'key' => 'description', 'label' => 'Interpretation']]]]
                    ]; ?>
                    <h3 class="font-bold mt-6">Copy-ready JSON examples</h3>
                    <p class="text-sm text-stone-500 mt-2">These are separate configuration fragments, not a complete import. For the raw form fields editor paste the form_config array only. For Advanced schema and sample editors paste each corresponding object separately.</p>
                    <div class="grid grid-cols-1 xl:grid-cols-2 gap-4 mt-4"><?php foreach ($toolExamples as $label => $example): ?><div class="ug-code min-w-0">
                                <div class="ug-code-header"><span><?= escapeHtml($label) ?></span><button type="button" class="ug-btn" data-tool-copy>Copy JSON</button></div>
                                <pre><?= escapeHtml(json_encode($example, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)) ?></pre>
                            </div><?php endforeach; ?></div>
                </section>
                <section class="ug-card" id="ug-data"><h2>AI data delivery &amp; future tools</h2><p class="ug-intro">PHP + JavaScript workflow · no Python installation required</p><div class="ug-flow"><?php foreach (['Dynamic form','Astronomy when available','PHP validation','AI system prompt','JSON result design'] as $i=>$step): ?><div class="ug-flow-item"><span><?= $i+1 ?></span><strong><?= escapeHtml($step) ?></strong></div><?php endforeach; ?></div><div class="ug-note mt-4">The latest supplied helper supports one birth profile using <code>dob</code> and <code>birth_time</code> in IST. Astronomy Engine 2.1.19 calculates approximate sidereal natal and transit positions in the browser. PHP validates shape and birth instant, not independent astronomical accuracy. Two-person charts, Lagna and Dasha require additional calculation support. Missing data must never be guessed.</div><h3 class="mt-5 font-bold">System prompt reference</h3><div class="ug-code mt-3"><div class="ug-code-header"><span>Copy into System Prompt</span><button type="button" class="ug-btn" data-tool-copy>Copy prompt</button></div><pre>Customer details: {{form_data}}
Astronomical data: {{calculated_data}}
Language: {{language}}
Current date: {{current_date}}
Current time: {{current_time}}
Output schema: {{output_schema}}
Use the supplied request JSON. Never invent missing facts.
Return only the configured JSON keys in the requested language.</pre></div><p class="ug-intro mt-3">These placeholders refer to request JSON data; the adapter does not insert raw customer input into system instructions. General tools such as love percentage, friendship and dream interpretation can use dynamic inputs and prompts without a dedicated slug branch. Treat subjective scores as entertainment, not scientific measurements.</p></section>
<section class="ug-card" id="ug-admin"><h2>Admin operations</h2><p class="ug-intro">Choose an available module. Access depends on your staff permissions.</p><div class="ug-module-grid"><?php foreach ([
'index'=>['Dashboard','Review customer, revenue and report summaries.'], 'customers'=>['Customers','Review customer profiles and report history.'], 'customer-tracking'=>['Activity tracking','Filter activity and review customer journeys.'], 'subscription-history'=>['Subscriptions','Review subscription and payment history.'], 'manual-billing'=>['Manual billing','Verify customer and payment details before recording billing.'], 'astro-domains'=>['Astro Domains','Configure services, report topics, delivery and pricing.'], 'addon-tools'=>['Add-on Tools','Build, test and publish free instant tools.'], 'addon-tool-customers'=>['Tool contacts','Review captured mobile contacts separately from registered customers.'], 'report-data'=>['Report data','Review generated reports with authorized access.'], 'ai-errors'=>['AI errors','Review failed report jobs and retry using available controls.'], 'astro-domains-trash'=>['Trash','Review removed domains before restoring or deleting.'], 'discounts'=>['Discounts','Manage offers for eligible paid services.'], 'pages'=>['Pages','Manage website content pages.'], 'website-basic-settings'=>['Website basics','Manage website identity and basic configuration.'], 'website-builder'=>['Website Builder','Edit sections, preview responsive layouts and save.'], 'settings'=>['Settings','Review general, branding and available payment settings.'], 'staff'=>['Staff','Super admin only: manage staff access.']
] as $route=>$item): ?><article class="ug-module"><h3><?= escapeHtml($item[0]) ?></h3><p><?= escapeHtml($item[1]) ?></p><?php if (($route==='staff' ? isSuperAdmin() : (isSuperAdmin() || canAccessPage($route)))): ?><a class="ug-btn" href="<?= escapeHtml(adminUrl($route)) ?>">Open module</a><?php endif; ?></article><?php endforeach; ?></div></section>
<section class="ug-card" id="ug-workflow">
                    <h2 class="text-lg font-bold">Astro Domains · Start here · 5 simple steps</h2>
                    <div class="ug-flow">
                        <?php foreach ([['Export', 'Open a domain and export the matching JSON.', '#ug-export'], ['Customize', 'Upload the export to AI and copy a prompt.', '#ug-ai'], ['Import', 'Use the matching import option.', '#ug-import'], ['Preview', 'Check mobile, desktop, languages and fields.', '#ug-sample'], ['Publish', 'Save, test and review publishing settings.', '#ug-import']] as $i => $step): ?>
                            <a href="<?= escapeHtml($step[2]) ?>"><span><?= $i + 1 ?></span><strong><?= escapeHtml($step[0]) ?></strong><small><?= escapeHtml($step[1]) ?></small></a>
                        <?php endforeach; ?>
                    </div>
                    <div class="ug-note mt-4"><strong>Only changing colors or layout?</strong> Use Import Design JSON with <code>design_config</code> only. Do not include <code>form_config</code>.</div>
                </section>
                <!-- ==========================
                     IMPORT & EXPORT
                =========================== -->

                <div class="grid grid-cols-1 xl:grid-cols-2 gap-5">

                    <section id="ug-import" class="ug-card">

                        <h2 class="text-lg font-bold text-stone-800">
                            1. How to Import JSON
                        </h2>

                        <p class="text-sm text-stone-500 mt-2 mb-4">
                            Import an existing configuration
                            instead of creating everything manually.
                        </p>

                        <?php

                        $importSteps = [

                            [
                                'Open Astro Domains',
                                'Select Add Astro Domain or edit an existing domain.'
                            ],

                            [
                                'Choose the import option',
                                'Use Import JSON for a complete domain, Import form-only JSON for fields, or Import Design JSON for styling only.'
                            ],

                            [
                                'Provide your JSON',
                                'Select the JSON file for full import, or paste the JSON into the form-only import prompt.'
                            ],

                            [
                                'Review the preview',
                                'Check fields, languages, layout, topics and settings.'
                            ],

                            [
                                'Save the domain',
                                'Test the customer form before publishing.'
                            ]

                        ];

                        foreach ($importSteps as $guideIndex => $guideStep):

                        ?>

                            <div class="ug-step">

                                <div class="ug-step-number">
                                    <?= $guideIndex + 1 ?>
                                </div>

                                <div>

                                    <h3 class="text-sm font-semibold">
                                        <?= escapeHtml($guideStep[0]) ?>
                                    </h3>

                                    <p class="text-xs text-stone-500
                                              leading-6 mt-1">
                                        <?= escapeHtml($guideStep[1]) ?>
                                    </p>

                                </div>

                            </div>

                        <?php endforeach; ?>

                        <div class="ug-note mt-4">

                            Export a backup before importing into
                            an existing domain. Importing can replace
                            its current configuration.

                        </div>

                    </section>

                    <section id="ug-export" class="ug-card">

                        <h2 class="text-lg font-bold text-stone-800">
                            02. How to Export JSON
                        </h2>

                        <p class="text-sm text-stone-500 mt-2 mb-4">

                            Use an existing domain as a reference
                            for another domain or AI design.

                        </p>

                        <?php

                        $exportSteps = [

                            [
                                'Open an existing domain',
                                'Select the astrology service you want to reuse.'
                            ],

                            [
                                'Click Export JSON',
                                'Export the complete configuration, including form, topics and design.'
                            ],

                            [
                                'For design changes only',
                                'Use the design-only export for styling, or Export form-only JSON for fields and layout.'
                            ],

                            [
                                'Share the exported JSON with AI',
                                'Upload the file to ChatGPT, Gemini or another AI assistant.'
                            ],

                            [
                                'Import the AI-generated JSON',
                                'Use the corresponding import option, preview and save.'
                            ]

                        ];

                        foreach ($exportSteps as $guideIndex => $guideStep):

                        ?>

                            <div class="ug-step">

                                <div class="ug-step-number">
                                    <?= $guideIndex + 1 ?>
                                </div>

                                <div>

                                    <h3 class="text-sm font-semibold">
                                        <?= escapeHtml($guideStep[0]) ?>
                                    </h3>

                                    <p class="text-xs text-stone-500
                                              leading-6 mt-1">
                                        <?= escapeHtml($guideStep[1]) ?>
                                    </p>

                                </div>

                            </div>

                        <?php endforeach; ?>

                        <div class="ug-success mt-4">

                            Review exported configuration before sharing.
                            Never share passwords, API keys
                            or customer personal information with AI.

                        </div>

                    </section>

                </div>

                <!-- ==========================
                     AI PROMPT GENERATOR
                =========================== -->

                <section id="ug-ai" class="ug-card">

                    <div class="flex flex-wrap items-start
                                justify-between gap-4 mb-5">

                        <div>

                            <h2 class="text-lg font-bold text-stone-800">

                                03. Customize with AI

                            </h2>

                            <p class="text-sm text-stone-500 mt-2">

                                Export your JSON, upload it to AI
                                and copy a prompt below.

                            </p>

                        </div>

                        <div class="flex flex-wrap gap-2">

                            <a href="https://chatgpt.com/"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="ug-btn">

                                Open ChatGPT

                            </a>

                            <a href="https://gemini.google.com/"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="ug-btn">

                                Open Gemini

                            </a>
                            <a href="https://claude.ai/" target="_blank" rel="noopener noreferrer" class="ug-btn">Open Claude</a>

                        </div>

                    </div>

                    <div class="flex flex-wrap gap-2 mb-5"
                        role="tablist"
                        aria-label="AI prompt types">

                        <?php foreach (['tool_form' => 'Tool Form', 'tool_output' => 'Tool Output Design', 'tool_full' => 'Complete Add-on Tool', 'tool_astro' => 'Astronomy Data'] as $key => $label): ?><button type="button" class="ug-tab" role="tab" aria-selected="false" aria-controls="ugPrompt" data-prompt="<?= escapeHtml($key) ?>"><?= escapeHtml($label) ?></button><?php endforeach; ?>
                        <button type="button"
                            class="ug-tab"
                            role="tab"
                            aria-selected="true"
                            aria-controls="ugPrompt"
                            data-prompt="design">
                            Design Only
                        </button>
                        <button type="button" class="ug-tab" role="tab" aria-selected="false" aria-controls="ugPrompt" data-prompt="form">

                            Form Fields & Layout

                        </button>

                        <button type="button"
                            class="ug-tab"
                            role="tab"
                            aria-selected="false"
                            aria-controls="ugPrompt"
                            data-prompt="domain">

                            Complete Domain

                        </button>

                        <button type="button"
                            class="ug-tab"
                            role="tab"
                            aria-selected="false"
                            aria-controls="ugPrompt"
                            data-prompt="translation">

                            Translations

                        </button>

                    </div>

                    <div class="mb-4">

                        <label for="ugServiceName"
                            class="block text-xs font-semibold
                                      text-stone-600 mb-2">

                            Astrology Service Name (Optional)

                        </label>

                        <input
                            id="ugServiceName"
                            type="text"
                            maxlength="150"
                            placeholder="Example: Elarai Sani Prediction"
                            class="w-full sm:max-w-lg px-4 py-3
                                   border border-stone-200 rounded-xl
                                   bg-[#fcfbf9] text-sm
                                   outline-none focus:border-amber-600">

                    </div>

                    <textarea
                        id="ugPrompt"
                        aria-label="Editable AI prompt"
                        class="ug-prompt"
                        spellcheck="false"><?= escapeHtml(
                                                $guidePrompts['design']
                                            ) ?></textarea>

                    <div class="flex flex-wrap gap-2 mt-4">

                        <button type="button"
                            class="ug-btn ug-btn-primary"
                            id="ugCopyPrompt">

                            Copy AI Prompt

                        </button>

                        <button type="button"
                            class="ug-btn"
                            id="ugResetPrompt">

                            Reset Prompt

                        </button>

                    </div>

                    <div class="ug-note mt-5">

                        <strong>Recommended method:</strong>

                        Always give AI an exported JSON file from
                        your current builder. This helps AI preserve
                        supported configuration properties instead
                        of inventing new ones.

                    </div>

                </section>

                <!-- ==========================
                     SAMPLE JSON
                =========================== -->

                <section id="ug-sample" class="ug-card">

                    <h2 class="text-lg font-bold text-stone-800">

                        04. Sample Astrology Form JSON

                    </h2>

                    <p class="text-sm text-stone-500 mt-2 leading-6">

                        A beginner-friendly sample containing name,
                        gender, date of birth, birth time and birthplace.

                        This example is intended for the
                        Import form-only JSON option.

                    </p>

                    <div class="grid grid-cols-1 lg:grid-cols-3
                                gap-4 mt-5">

                        <div class="lg:col-span-2 min-w-0">

                            <div class="ug-code">

                                <div class="ug-code-header">

                                    <span class="text-xs text-stone-300">

                                        sample-astro-form.json

                                    </span>

                                    <button type="button"
                                        id="ugCopyJson"
                                        class="ug-btn">

                                        Copy JSON

                                    </button>

                                </div>

                                <pre id="ugJson"><?= escapeHtml(
                                                        $guideSampleJson
                                                    ) ?></pre>

                            </div>

                            <button type="button"
                                id="ugCopyDesign" class="ug-btn mt-4">Copy Design-only JSON</button>
                            <button type="button" id="ugDownloadJson"
                                class="ug-btn mt-4">

                                Download Sample JSON

                            </button>

                        </div>

                        <!-- Sample visual preview -->

                        <div class="border border-stone-200
                                    rounded-2xl bg-[#fcfbf9] p-5">

                            <div class="text-center">

                                <div class="text-[10px] font-semibold
                                            tracking-[.15em] text-amber-700">

                                    SAMPLE FORM PREVIEW

                                </div>

                                <h3 class="font-bold text-stone-800 mt-3">

                                    Birth Details

                                </h3>

                                <p class="text-xs text-stone-500 mt-2">

                                    Example customer form

                                </p>

                            </div>

                            <div class="mt-5 space-y-4">

                                <div>

                                    <label class="text-xs font-semibold">

                                        Full Name

                                    </label>

                                    <div class="mt-2 p-3 rounded-lg
                                                bg-white border
                                                border-stone-200
                                                text-xs text-stone-400">

                                        Enter your name

                                    </div>

                                </div>

                                <div>

                                    <label class="text-xs font-semibold">

                                        Gender

                                    </label>

                                    <div class="grid grid-cols-2 gap-2 mt-2">

                                        <div class="p-3 text-center
                                                    border border-amber-500
                                                    bg-amber-50 rounded-lg
                                                    text-xs text-amber-800">

                                            Male

                                        </div>

                                        <div class="p-3 text-center
                                                    border border-stone-200
                                                    bg-white rounded-lg
                                                    text-xs text-stone-600">

                                            Female

                                        </div>

                                    </div>

                                </div>

                                <div>

                                    <label class="text-xs font-semibold">

                                        Date of Birth

                                    </label>

                                    <div class="mt-2 p-3 rounded-lg
                                                bg-white border
                                                border-stone-200
                                                text-xs text-stone-400">

                                        DD / MM / YYYY

                                    </div>

                                </div>

                                <div>

                                    <label class="text-xs font-semibold">

                                        Birth Time

                                    </label>

                                    <div class="mt-2 p-3 rounded-lg
                                                bg-white border
                                                border-stone-200
                                                text-xs text-stone-400">

                                        HH : MM AM / PM

                                    </div>

                                </div>

                                <div>

                                    <label class="text-xs font-semibold">

                                        Birth Place

                                    </label>

                                    <div class="mt-2 p-3 rounded-lg
                                                bg-white border
                                                border-stone-200
                                                text-xs text-stone-400">

                                        Search city or village

                                    </div>

                                </div>

                                <div class="rounded-lg bg-amber-700
                                            text-white text-center
                                            p-3 text-sm font-semibold">

                                    Continue

                                </div>

                            </div>

                            <p class="text-[11px] text-stone-400
                                      text-center mt-4">

                                Illustrative preview only

                            </p>

                        </div>

                    </div>

                </section>

                <!-- ==========================
                     JSON STRUCTURE
                =========================== -->

                <section class="ug-card">

                    <h2 class="text-lg font-bold text-stone-800">

                        05. Understanding JSON Configuration

                    </h2>

                    <p class="text-sm text-stone-500 mt-2 mb-5">

                        You do not need to memorize these properties.
                        Use your exported JSON as the reference.

                    </p>

                    <div class="overflow-x-auto
                                border border-stone-200 rounded-xl">

                        <table class="ug-table">

                            <thead>

                                <tr>
                                    <th>JSON Property</th>
                                    <th>Purpose</th>
                                </tr>

                            </thead>

                            <tbody>

                                <?php

                                $guideProperties = [

                                    'version' =>
                                    'Configuration format version.',

                                    'general' =>
                                    'Domain name, slug, pricing and general settings.',

                                    'languages' =>
                                    'Available report languages.',

                                    'form_config' =>
                                    'Customer input fields and field settings.',

                                    'design_config' =>
                                    'Form layout and visual design settings.',

                                    'ai_config' =>
                                    'AI provider and model configuration.',

                                    'topics_config' =>
                                    'Astrology report sections to generate.',

                                    'system_prompt' =>
                                    'Instructions for AI prediction generation.',

                                    'report_time_config' =>
                                    'Available report delivery time options.',

                                    'translations' =>
                                    'Language-specific field labels and placeholders.',

                                    'wizard' =>
                                    'Enables step-by-step form layout.',

                                    'progress' =>
                                    'Progress percentage after a form step.',

                                    'iconCards' =>
                                    'Enables supported icon-based choice cards.',

                                    'approximate' =>
                                    'Allows approximate birth time where supported.'

                                ];

                                foreach (
                                    $guideProperties
                                    as $guideKey => $guideDescription
                                ):

                                ?>

                                    <tr>

                                        <td>
                                            <code><?= escapeHtml(
                                                        $guideKey
                                                    ) ?></code>
                                        </td>

                                        <td><?= escapeHtml(
                                                $guideDescription
                                            ) ?></td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                </section>

                <!-- ==========================
                     JSON VALIDATOR
                =========================== -->

                <section class="ug-card" id="ug-check">

                    <h2 class="text-lg font-bold text-stone-800">

                        06. Check Your JSON

                    </h2>

                    <p class="text-sm text-stone-500 mt-2 mb-4">

                        Paste your AI-generated JSON here
                        to check its basic structure before importing.

                    </p>

                    <textarea
                        id="ugValidateInput"
                        class="ug-prompt"
                        style="min-height:220px"
                        spellcheck="false"
                        aria-label="JSON to validate"
                        placeholder="Paste your JSON here..."></textarea>

                    <div class="flex flex-wrap gap-2 mt-4">

                        <button type="button"
                            id="ugValidateBtn"
                            class="ug-btn ug-btn-primary">

                            Validate JSON

                        </button>

                        <button type="button"
                            id="ugFormatBtn"
                            class="ug-btn">

                            Format JSON

                        </button>

                        <button type="button"
                            id="ugLoadSample"
                            class="ug-btn">

                            Load Sample

                        </button>

                        <button type="button"
                            id="ugClearJson"
                            class="ug-btn">

                            Clear

                        </button>

                    </div>

                    <div id="ugValidationResult"
                        class="mt-4 text-sm hidden"
                        role="status"
                        aria-live="polite">
                    </div>

                    <p class="text-xs text-stone-400 mt-4">

                        Validation checks JSON syntax and basic form
                        structure only. The relevant builder
                        performs its own configuration validation.

                        Nothing entered here is saved to the database.

                    </p>

                </section>

                <!-- ==========================
                     FREQUENTLY ASKED QUESTIONS
                =========================== -->

                <section class="ug-card">

                    <h2 class="text-lg font-bold text-stone-800 mb-5">

                        Frequently Asked Questions

                    </h2>

                    <div class="space-y-3">

                        <details>

                            <summary>
                                Can I use ChatGPT, Gemini or Claude?
                            </summary>

                            <p>

                                Yes. Export your current configuration
                                and provide it to AI with one of the
                                prompts available on this page.

                            </p>

                        </details>

                        <details>

                            <summary>
                                Can I change only the form design?
                            </summary>

                            <p>

                                Yes. Use Import Design JSON with only design_config.

                                This avoids replacing AI configuration
                                and report topics.

                            </p>

                        </details>

                        <details>

                            <summary>
                                Can I use the same JSON for another domain?
                            </summary>

                            <p>

                                Yes. Export an existing domain and
                                customize the service name, unique slug,
                                report topics and system prompt.

                                Review pricing, language and delivery
                                settings before saving.

                            </p>

                        </details>

                        <details>

                            <summary>
                                Why is my JSON import failing?
                            </summary>

                            <p>

                                Check for missing commas, invalid quotes,
                                unsupported field types, duplicate field
                                keys or missing form_config.

                                Ask AI to follow the exact structure
                                of your exported configuration.

                            </p>

                        </details>

                        <details>

                            <summary>
                                Can I add Tamil and Malayalam?
                            </summary>

                            <p>

                                Yes. Use the translations property
                                and enable the corresponding languages
                                in your Astro Domain settings.

                            </p>

                        </details>

                        <details>

                            <summary>
                                Can I add custom HTML or JavaScript?
                            </summary>

                            <p>

                                Do not add executable code to the
                                Astro Domain form JSON.

                                Use the supported field and design
                                configuration properties.

                            </p>

                        </details>

                        <details>

                            <summary>
                                Does importing JSON publish the domain?
                            </summary>

                            <p>

                                Importing updates the builder configuration.
                                Review the domain, save it and check
                                its publishing settings separately.

                            </p>

                        </details>

                        <details>

                            <summary>
                                Are existing customer reports changed?
                            </summary>

                            <p>

                                This guide page does not modify any
                                customer reports.

                                When editing a live domain, changing
                                form keys or report topics can affect
                                future report processing.

                                Always export a backup and test first.

                            </p>

                        </details>

                    </div>

                </section>

                <div class="text-center text-xs text-stone-400 py-4">

                    <?= escapeHtml($siteName) ?> · Administration User Guide

                </div>

            </div>

        </main>

    </div>

    <div id="ugToast"
        class="ug-toast"
        role="status"
        aria-live="polite">
    </div>

    <!-- Safe JSON configuration -->

    <script type="application/json" id="ugPromptData">
        <?=
        json_encode(
            $guidePrompts,
            JSON_HEX_TAG |
                JSON_HEX_AMP |
                JSON_HEX_APOS |
                JSON_HEX_QUOT |
                JSON_UNESCAPED_UNICODE |
                JSON_THROW_ON_ERROR
        )
        ?>
    </script>

    <script>
        (() => {

            'use strict';

            const $ = id => document.getElementById(id);

            const prompts = JSON.parse(
                $('ugPromptData').textContent
            );

            const sampleJson = $('ugJson').textContent;
            const designJson = JSON.stringify({
                design_config: JSON.parse(sampleJson).design_config
            }, null, 4);
            $('ugCopyDesign').addEventListener('click', () => copyText(designJson));

            document.querySelectorAll('[data-tool-copy]').forEach(b => b.addEventListener('click', () => copyText(b.closest('.ug-code').querySelector('pre').textContent)));
            let currentPrompt = 'design';
            let toastTimer;

            /* ==================================
               TOAST MESSAGE
            ================================== */

            function toast(message) {

                const element = $('ugToast');

                clearTimeout(toastTimer);

                element.textContent = message;

                element.classList.add('show');

                toastTimer = setTimeout(() => {

                    element.classList.remove('show');

                }, 2500);

            }

            /* ==================================
               COPY TEXT
            ================================== */

            async function copyText(value) {

                try {

                    if (
                        navigator.clipboard &&
                        window.isSecureContext
                    ) {

                        await navigator.clipboard.writeText(value);

                    } else {

                        const input = document.createElement(
                            'textarea'
                        );

                        input.value = value;

                        input.style.position = 'fixed';
                        input.style.opacity = '0';

                        document.body.appendChild(input);

                        input.select();

                        let copied = false;

                        try {

                            copied = document.execCommand('copy');

                        } finally {

                            input.remove();

                        }

                        if (!copied) {
                            throw new Error('Copy unavailable');
                        }

                    }

                    toast('Copied successfully');

                } catch (error) {

                    toast('Copy failed. Please select and copy manually.');

                }

            }

            /* ==================================
               AI PROMPT TABS
            ================================== */

            function updatePrompt() {

                const serviceName = $('ugServiceName')
                    .value
                    .trim();

                let value = prompts[currentPrompt];

                if (currentPrompt === 'domain') {

                    value = value.replace(
                        '[ENTER YOUR ASTROLOGY SERVICE NAME]',
                        () => serviceName ||
                        '[ENTER YOUR ASTROLOGY SERVICE NAME]'
                    );

                } else if (serviceName) {

                    value =
                        'Astrology service: ' +
                        serviceName +
                        '\n\n' +
                        value;

                }

                $('ugPrompt').value = value;

            }

            document.querySelectorAll('[data-prompt]')
                .forEach(button => {

                    button.addEventListener('click', () => {

                        currentPrompt = button.dataset.prompt;

                        document.querySelectorAll('[data-prompt]')
                            .forEach(item => {

                                item.setAttribute(
                                    'aria-selected',
                                    String(item === button)
                                );

                            });

                        updatePrompt();

                    });

                });

            $('ugServiceName').addEventListener(
                'change',
                updatePrompt
            );

            $('ugCopyPrompt').addEventListener('click', () => {

                copyText($('ugPrompt').value);

            });

            $('ugResetPrompt').addEventListener('click', () => {

                updatePrompt();

                toast('Prompt reset');

            });

            /* ==================================
               SAMPLE JSON
            ================================== */

            $('ugCopyJson').addEventListener('click', () => {

                copyText(sampleJson);

            });

            $('ugDownloadJson').addEventListener('click', () => {

                const blob = new Blob(
                    [sampleJson], {
                        type: 'application/json'
                    }
                );

                const url = URL.createObjectURL(blob);

                const link = document.createElement('a');

                link.href = url;

                link.download = 'sample-astro-form.json';

                document.body.appendChild(link);

                link.click();

                link.remove();

                setTimeout(() => {

                    URL.revokeObjectURL(url);

                }, 1000);

            });

            /* ==================================
               BASIC JSON VALIDATION
            ================================== */

            const allowedTypes = new Set([

                'text',
                'number',
                'email',
                'tel',
                'password',
                'textarea',
                'date',
                'time',
                'radio',
                'checkbox',
                'select',
                'search',
                'multiselect',
                'location',
                'file',
                'image',
                'toggle',
                'range',
                'heading',
                'description',
                'divider',
                'button'

            ]);

            function showResult(success, message) {

                const result = $('ugValidationResult');

                result.className = success ?
                    'ug-success mt-4' :
                    'ug-note mt-4';

                result.textContent = message;

            }

            function validateJson() {

                const raw = $('ugValidateInput')
                    .value
                    .trim();

                if (!raw) {

                    throw new Error('Please paste your JSON first.');

                }

                if (raw.length > 1000000) {

                    throw new Error('JSON is too large for this checker.');

                }

                const data = JSON.parse(raw);

                if (
                    !data ||
                    typeof data !== 'object' ||
                    Array.isArray(data)
                ) {

                    throw new Error('JSON must contain an object.');

                }

                if (['form_design', 'output_design', 'output_schema', 'sample_output', 'engine', 'interconnect'].some(k => Object.hasOwn(data, k))) {
                    for (const k of ['form_design', 'output_design', 'output_schema', 'sample_output', 'engine', 'interconnect'])
                        if (Object.hasOwn(data, k) && (!data[k] || typeof data[k] !== 'object' || Array.isArray(data[k]))) throw Error('Invalid ' + k);
                    if (data.form_config !== undefined) {
                        const keys = new Set();
                        if (!Array.isArray(data.form_config)) throw Error('Invalid form_config');
                        for (const f of data.form_config) {
                            if (!f || !/^[a-z][a-z0-9_]{0,63}$/.test(f.key || '') || keys.has(f.key) || !['text', 'textarea', 'date', 'time', 'number', 'select', 'radio', 'location', 'checkbox'].includes(f.type)) throw Error('Invalid or duplicate tool field');
                            keys.add(f.key);
                        }
                    }
                    if (data.output_design) {
                        if (!Array.isArray(data.output_design.blocks) || !data.output_design.blocks.length) throw Error('Output design requires blocks');
                        for (const b of data.output_design.blocks) {
                            if (!b || !['number', 'text', 'heading', 'list', 'table', 'status', 'cards'].includes(b.type)) throw Error('Unsupported result block');
                            if (b.type !== 'heading' && (!b.key || (data.output_schema && !Object.hasOwn(data.output_schema, b.key)))) throw Error('Invalid result key');
                        }
                    }
                    return data;
                }
                if (Object.keys(data).length === 1 && Object.prototype.hasOwnProperty.call(data, 'design_config')) {
                    if (!data.design_config || typeof data.design_config !== 'object' || Array.isArray(data.design_config)) throw new Error('Invalid design_config.');
                    return data;
                }
                if (!Array.isArray(data.form_config)) {

                    throw new Error('Missing or invalid form_config.');

                }

                if (!data.form_config.length) {

                    throw new Error('Add at least one form field.');

                }

                if (data.form_config.length > 200) {

                    throw new Error('Maximum 200 fields are allowed.');

                }

                const keys = new Set();

                data.form_config.forEach((field, index) => {

                    if (
                        !field ||
                        typeof field !== 'object' ||
                        Array.isArray(field)
                    ) {

                        throw new Error(
                            'Invalid field at position ' + (index + 1)
                        );

                    }

                    if (!allowedTypes.has(field.type)) {

                        throw new Error(
                            'Unsupported field type at position ' +
                            (index + 1)
                        );

                    }

                    if (
                        typeof field.key !== 'string' ||
                        !/^[a-zA-Z][a-zA-Z0-9_]{0,79}$/.test(field.key)
                    ) {

                        throw new Error(
                            'Invalid field key at position ' +
                            (index + 1)
                        );

                    }

                    if (keys.has(field.key)) {

                        throw new Error(
                            'Duplicate field key: ' + field.key
                        );

                    }

                    keys.add(field.key);

                });

                if (
                    data.design_config !== undefined &&
                    (
                        !data.design_config ||
                        typeof data.design_config !== 'object' ||
                        Array.isArray(data.design_config)
                    )
                ) {

                    throw new Error('Invalid design_config.');

                }

                return data;

            }

            $('ugValidateBtn').addEventListener('click', () => {

                try {

                    const data = validateJson();

                    showResult(
                        true,
                        'Basic JSON validation passed. ' +
                        (Array.isArray(data.form_config) ? data.form_config.length + ' form fields found.' : 'Configuration object found.') + ' Preview and test in the builder.'
                    );

                } catch (error) {

                    showResult(false, error.message);

                }

            });

            $('ugFormatBtn').addEventListener('click', () => {

                try {

                    const data = JSON.parse(
                        $('ugValidateInput').value
                    );

                    $('ugValidateInput').value = JSON.stringify(
                        data,
                        null,
                        4
                    );

                    toast('JSON formatted');

                } catch (error) {

                    showResult(false, error.message);

                }

            });

            $('ugLoadSample').addEventListener('click', () => {

                $('ugValidateInput').value = sampleJson;

                $('ugValidationResult').classList.add('hidden');

            });

            $('ugClearJson').addEventListener('click', () => {

                $('ugValidateInput').value = '';

                $('ugValidationResult').classList.add('hidden');

            });

            /* ==================================
               SMOOTH SECTION NAVIGATION
            ================================== */

            document.querySelectorAll('.ug-page a[href^="#"]')
                .forEach(link => {

                    link.addEventListener('click', event => {

                        const target = document.getElementById(
                            link.getAttribute('href').slice(1)
                        );

                        if (!target) return;

                        event.preventDefault();

                        target.scrollIntoView({

                            behavior: window.matchMedia(
                                '(prefers-reduced-motion: reduce)'
                            ).matches ? 'auto' : 'smooth',

                            block: 'start'

                        });

                    });

                });

            /* ==================================
               MOBILE SIDEBAR
            ================================== */

            function openSidebar() {

                $('sidebar')?.classList.remove('-translate-x-full');

                $('sidebarOverlay')?.classList.remove('hidden');

            }

            function closeSidebar() {

                $('sidebar')?.classList.add('-translate-x-full');

                $('sidebarOverlay')?.classList.add('hidden');

            }

            $('openSidebarBtn')?.addEventListener(
                'click',
                openSidebar
            );

            $('closeSidebarBtn')?.addEventListener(
                'click',
                closeSidebar
            );

            $('sidebarOverlay')?.addEventListener(
                'click',
                closeSidebar
            );

        })();
    </script>
    <script src="javascripts/main.js"></script>
</body>

</html>