<?php

require_once __DIR__ . '/config/autoload.php';

requireAdminLogin();

if (!isSuperAdmin() && !canAccessPage('user-guide')) {
    http_response_code(403);
    exit('Access Denied.');
}

$page = 'user-guide';
$title = 'User Guide';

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
                padding: 24px;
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
                transition: none !important;
                scroll-behavior: auto !important;
            }

        }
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
                        Learn how to create and customize Astro Domains.
                    </p>

                </div>

                <!-- ==========================
                     HERO
                =========================== -->

                <section class="ug-hero">

                    <div class="ug-hero-content">

                        <div class="text-[11px] font-semibold
                                    tracking-[.2em] text-amber-300 mb-4">

                            AARADHANAI HELP CENTER

                        </div>

                        <h2 class="text-2xl sm:text-3xl
                                   font-bold leading-tight">

                            Astro Domain Builder Guide

                        </h2>

                        <p class="text-sm text-stone-300
                                  max-w-2xl leading-7 mt-3">

                            Create astrology services, customize
                            customer forms and generate reusable
                            JSON configurations with the help of AI.

                            No coding knowledge required.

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

                <!-- ==========================
                     QUICK NAVIGATION
                =========================== -->

                <?php

                $guideLinks = [

                    [
                        'Import JSON',
                        'Create or update a configuration.',
                        'ug-import',
                        'M12 16V3 M7 8l5-5 5 5 M4 16v5h16v-5'
                    ],

                    [
                        'Export JSON',
                        'Save a reusable configuration.',
                        'ug-export',
                        'M12 3v13 M7 11l5 5 5-5 M4 16v5h16v-5'
                    ],

                    [
                        'Design with AI',
                        'Customize forms using AI.',
                        'ug-ai',
                        'M12 3l2.5 6.5L21 12l-6.5 2.5L12 21l-2.5-6.5L3 12l6.5-2.5L12 3z'
                    ],

                    [
                        'Sample JSON',
                        'Copy a ready-to-use example.',
                        'ug-sample',
                        'M8 6L2 12l6 6 M16 6l6 6-6 6 M14 4l-4 16'
                    ]

                ];

                ?>

                <div class="grid grid-cols-1 sm:grid-cols-2
                            xl:grid-cols-4 gap-4">

                    <?php foreach ($guideLinks as $guideLink): ?>

                        <a href="#<?= escapeHtml($guideLink[2]) ?>"
                            class="ug-card ug-quick">

                            <div class="ug-icon mb-4">

                                <svg viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.7"
                                    stroke-linecap="round"
                                    stroke-linejoin="round">

                                    <path d="<?= escapeHtml(
                                                    $guideLink[3]
                                                ) ?>" />

                                </svg>

                            </div>

                            <h3 class="font-semibold text-stone-800">

                                <?= escapeHtml($guideLink[0]) ?>

                            </h3>

                            <p class="text-xs text-stone-500
                                      leading-6 mt-1">

                                <?= escapeHtml($guideLink[1]) ?>

                            </p>

                        </a>

                    <?php endforeach; ?>

                </div>

                <!-- ==========================
                     IMPORT & EXPORT
                =========================== -->

                <div class="grid grid-cols-1 xl:grid-cols-2 gap-5">

                    <section id="ug-import" class="ug-card">

                        <h2 class="text-lg font-bold text-stone-800">
                            01. How to Import JSON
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
                                'Use Import JSON for a complete domain or Import form-only JSON for form design.'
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
                                'Choose Export form-only JSON instead.'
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

                            Your builder exports configuration,
                            not the stored AI API key.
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

                        </div>

                    </div>

                    <div class="flex flex-wrap gap-2 mb-5"
                        role="tablist"
                        aria-label="AI prompt types">

                        <button type="button"
                            class="ug-tab"
                            role="tab"
                            aria-selected="true"
                            aria-controls="ugPrompt"
                            data-prompt="form">

                            Form Design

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
                                                $guidePrompts['form']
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
                                id="ugDownloadJson"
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

                <section class="ug-card">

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
                        structure only. The Astro Domain Builder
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
                                Can I use ChatGPT or Gemini?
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

                                Yes. Use Export form-only JSON and
                                Import form-only JSON.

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

                    AARADHANAI · Astro Domain User Guide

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

            let currentPrompt = 'form';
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
                        data.form_config.length +
                        ' form fields found. Preview and test in the builder.'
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