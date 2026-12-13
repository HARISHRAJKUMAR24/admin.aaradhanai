<?php

require_once __DIR__ . '/config/autoload.php';

requireAdminLogin();

if (!isSuperAdmin() && !canAccessPage('customer-tracking')) {

    http_response_code(403);

    exit('Access Denied.');

}



$page = 'customer-tracking';

$title = 'Customer Tracking Details';

header('Cache-Control: no-store, private');



/* =========================================================================

- BUILT-IN CACHE & FORMATTING HELPERS
- \========================================================================= */



function ctH($v): string

{

    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

}



function ctDate($v): string

{

    $t = strtotime((string)$v);

    return $t === false ? '—' : date('d M Y, h:i:s A', $t);

}



function ctAction(array $a): string

{

    $labels = [

        'mobile_login_click'        => 'Mobile submitted',

        'google_login_click'        => 'Google sign-in selected',

        'login_identity_sync'       => 'Customer login',

        'dob_continue_click'        => 'Birth date confirmed',

        'language_option_click'     => 'Language selected',

        'language_continue_click'   => 'Language confirmed',

        'generate_prediction_click' => 'Generate preview clicked',

        'generate_click'            => 'Generate prediction clicked',

        'payment_click'             => 'Payment clicked',

        'coupon_ignore_click'       => 'Coupon ignored',

        'payment_cancel_click'      => 'Payment cancelled',

        'service_click'             => 'Service opened',

        'upcoming_click'            => 'Coming soon clicked',

    ];

    $e = (string)($a['event'] ?? '');

    return $labels[$e] ?? (ucfirst(str_replace('_', ' ', $e)) ?: 'Activity');

}



function ctHistory($json): array

{

    $d = json_decode((string)$json, true);

    $a = is_array($d['activities'] ?? null) ? array_values(array_filter($d['activities'], 'is_array')) : [];

    $a = array_reverse($a);

    usort($a, static fn($x, $y) => strcmp((string)($y['time'] ?? ''), (string)($x['time'] ?? '')));

    return $a;

}



function ctdLoadRecord(PDO $db, int $id): ?array

{

    // Read only. Contact values are taken from tracking or its linked customer account.

    $sql = "SELECT

                t.id,

                t.customer_id,

                t.event_data,

                t.updated_at,

                COALESCE(NULLIF(TRIM(c.name),''),NULLIF(TRIM(t.customer_name),''),'Visitor') AS name,

                COALESCE(NULLIF(TRIM(c.mobile),''),NULLIF(TRIM(t.mobile),''),'') AS mobile,

                COALESCE(NULLIF(TRIM(c.email),''),NULLIF(TRIM(t.email),''),'') AS email

            FROM customer_utm_tracking t

            LEFT JOIN customers c ON c.id = t.customer_id

            WHERE (

                COALESCE(NULLIF(TRIM(c.mobile),''),NULLIF(TRIM(t.mobile),'')) IS NOT NULL

                OR COALESCE(NULLIF(TRIM(c.email),''),NULLIF(TRIM(t.email),'')) IS NOT NULL

            )

            AND t.id = :id

            LIMIT 1";



    $stmt = $db->prepare($sql);

    $stmt->execute([':id' => $id]);

    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    $record = $row ?: null;





    return $record;

}



/* =========================================================================

- PAGE EXECUTION
- \========================================================================= */



$id = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;

if (!$id) {

    http_response_code(400);

    exit('Invalid tracking record.');

}



$record = null;

$error = false;



try {

    $record = ctdLoadRecord($db, $id);

    if (!$record) {

        http_response_code(404);

    }

} catch (Throwable $e) {

    $error = true;

    http_response_code(500);

    error_log('Customer tracking details: ' . get_class($e));

}



$backUrl = adminUrl('customer-tracking');

$activities = $record ? ctHistory($record['event_data']) : [];
$toolsUsedCount = count(array_filter($activities, static fn($a) => ($a['event'] ?? '') === 'addon_generate_success'));



$ctPhone = preg_replace('/[\s()+-]/', '', (string)($record['mobile'] ?? ''));

if (strlen($ctPhone) === 10) $ctPhone = '91' . $ctPhone;

$ctValidPhone = preg_match('/^[1-9][0-9]{7,14}$/D', $ctPhone);

// Each event uses its own service and action, never the latest event's status.
function ctEventPayload(array $v, array $record, string $phone): array {
    return ['name'=>$record['name'] ?? '', 'phone'=>$phone,
        'domain'=>is_string($v['domain_name'] ?? null) ? $v['domain_name'] : '',
        'event'=>is_string($v['event'] ?? null) ? $v['event'] : ''];
}

?>

<!doctype html>

<html lang="en">



<head>

    <?php include __DIR__ . '/includes/header.php'; ?>

    <title><?= ctH(getPageTitle($title)) ?></title>

    <style>

        .ct {

            max-width: 1400px;

            margin: 0 auto;

            color: #292524;

            font-size: 13.5px;

            line-height: 1.5;

        }



        .ct * {

            box-sizing: border-box;

        }



        .ct-head {

            display: flex;

            align-items: center;

            justify-content: space-between;

            gap: 12px 16px;

            flex-wrap: wrap;

            margin-bottom: 18px;

        }



        .ct h1 {

            font-size: clamp(20px, 2.4vw, 24px);

            font-weight: 700;

            letter-spacing: -0.015em;

            margin: 0;

            color: #351018;

        }



        .ct h2 {

            font-size: clamp(16px, 2vw, 18px);

            font-weight: 700;

            letter-spacing: -0.01em;

            margin: 0;

            color: #351018;

        }



        .ct-muted {

            color: #78716c;

            font-size: 12px;

            overflow-wrap: anywhere;

        }



        .ct-panel {

            background: #ffffff;

            border: 1px solid #e7e5e4;

            border-radius: 14px;

            overflow: hidden;

            margin-bottom: 14px;

            box-shadow: 0 2px 8px rgba(139, 63, 7, 0.04);

        }



        .ct-btn {

            display: inline-flex;

            align-items: center;

            justify-content: center;

            gap: 6px;

            padding: 9px 15px;

            min-height: 38px;

            border: 1px solid #ddd6cc;

            border-radius: 9px;

            background: #ffffff;

            color: #292524;

            text-decoration: none;

            font-weight: 600;

            font-size: 13px;

            white-space: nowrap;

            cursor: pointer;

            transition: background .15s ease, border-color .15s ease;

        }



        .ct-btn:hover {

            background: #faf6ed;

            border-color: #8b3f07;

        }



        .ct-primary {

            background: #8b3f07;

            color: #ffffff;

            border-color: #8b3f07;

        }



        .ct-primary:hover {

            background: #6e3004;

            border-color: #6e3004;

            color: #ffffff;

        }



        .ct-empty {

            padding: 36px 20px;

            text-align: center;

            color: #78716c;

        }



        .ct-profile {

            padding: 18px 20px;

            background: #fffdf8;

            border-color: #decba6;

            display: flex;

            align-items: flex-start;

            justify-content: space-between;

            gap: 14px 18px;

            flex-wrap: wrap;

        }



        .ct-profile-main {

            min-width: 0;

            flex: 1 1 280px;

        }



        .ct-contact {

            margin-top: 5px;

            font-size: 13px;

            color: #44403c;

            overflow-wrap: anywhere;

        }



        .ct-pills {

            display: flex;

            align-items: center;

            gap: 8px;

            flex-wrap: wrap;

        }



        .ct-summary-pill {

            padding: 6px 12px;

            border-radius: 999px;

            background: #fef3c7;

            color: #8b3f07;

            border: 1px solid #d97706;

            font-size: 12px;

            font-weight: 700;

            white-space: nowrap;

        }



        .ct-tools {

            padding: 15px 20px;

            border-bottom: 1px solid #eee;

            display: flex;

            align-items: center;

            justify-content: space-between;

            gap: 8px 12px;

            flex-wrap: wrap;

        }



        .ct-timeline {

            padding: 4px 20px 18px;

        }



        .ct-event {

            display: grid;

            grid-template-columns: 190px minmax(0, 1fr);

            gap: 8px 20px;

            padding: 15px 0;

            border-bottom: 1px solid #f0eeeb;

        }



        .ct-event:last-child {

            border-bottom: 0;

        }



        .ct-event-meta {

            min-width: 0;

        }



        .ct-event-body {

            min-width: 0;

            display: grid;

            gap: 4px;

        }



        .ct-event strong {

            font-size: 14px;

            color: #292524;

            overflow-wrap: anywhere;

        }



        .ct-tag {

            display: inline-block;

            margin-top: 6px;

            padding: 2px 8px;

            border-radius: 999px;

            background: #fef3c7;

            color: #8b3f07;

            border: 1px solid #d97706;

            font-size: 10px;

            font-weight: 700;

            letter-spacing: .4px;

        }



        .ct a:focus-visible,

        .ct button:focus-visible,

        #ctWa select:focus-visible,

        #ctWa textarea:focus-visible {

            outline: 2px solid #8b3f07;

            outline-offset: 2px;

        }



        .ct-wa-row {

            display: flex;

            align-items: center;

            gap: 8px;

            flex-wrap: wrap;

        }



        .ct-wa-icon {

            display: inline-grid;

            place-items: center;

            width: 34px;

            height: 34px;

            flex: none;

            border: 1px solid #b9e5cf;

            border-radius: 9px;

            background: #effaf4;

            color: #087b49;

            cursor: pointer;

            transition: background .15s ease, border-color .15s ease;

        }



        .ct-wa-icon:hover:not(:disabled) {

            background: #dcf5e8;

            border-color: #67c598;

        }



        .ct-wa-icon:disabled {

            opacity: .38;

            cursor: not-allowed;

        }



        #ctWa {

            width: min(460px, calc(100% - 24px));

            max-height: 90dvh;

            margin: auto;

            border: 1px solid #dce7df;

            border-radius: 16px;

            padding: 0;

            color: #24342c;

            background: #ffffff;

            box-shadow: 0 20px 70px rgba(0, 0, 0, 0.22);

            overflow-y: auto;

            scrollbar-width: none;

        }



        #ctWa::backdrop {

            background: rgba(21, 37, 29, 0.5);

            backdrop-filter: blur(3px);

        }



        #ctWa::-webkit-scrollbar,

        #ctWa textarea::-webkit-scrollbar {

            display: none;

        }



        #ctWa header,

        #ctWa footer {

            display: flex;

            align-items: center;

            justify-content: space-between;

            gap: 10px;

            padding: 14px 18px;

            background: #f2faf5;

        }



        #ctWa header {

            border-bottom: 1px solid #e1efe6;

            position: sticky;

            top: 0;

            z-index: 1;

        }



        #ctWa footer {

            border-top: 1px solid #e1efe6;

            justify-content: flex-end;

            flex-wrap: wrap;

        }



        #ctWa header strong {

            font-size: 16px;

        }



        #ctWa .wa-body {

            padding: 16px 18px;

            display: grid;

            gap: 8px;

        }



        #ctWa label {

            font-size: 12px;

            font-weight: 600;

            margin-top: 4px;

        }



        #ctWa select,

        #ctWa textarea {

            width: 100%;

            border: 1px solid #d5dfd8;

            border-radius: 9px;

            padding: 10px 12px;

            font: inherit;

            background: #ffffff;

            color: #24342c;

        }



        #ctWa textarea {

            min-height: 150px;

            resize: vertical;

            scrollbar-width: none;

        }



        #ctWa button {

            cursor: pointer;

            border: 1px solid #d5dfd8;

            border-radius: 8px;

            padding: 9px 14px;

            min-height: 38px;

            font-size: 13px;

            font-weight: 600;

            background: #ffffff;

            color: #24342c;

        }



        #ctWa button:hover {

            background: #f4f8f5;

        }



        #ctWa #ctWaSend {

            background: #087b49;

            color: #ffffff;

            border-color: #087b49;

        }



        #ctWa #ctWaSend:hover {

            background: #06633b;

            border-color: #06633b;

        }



        @media (max-width: 768px) {

            .ct-profile,

            .ct-tools {

                padding: 14px 16px;

            }



            .ct-timeline {

                padding: 4px 16px 16px;

            }



            .ct-event {

                grid-template-columns: 1fr;

                gap: 6px;

                padding: 14px 0;

            }



            .ct-event-meta {

                display: flex;

                align-items: center;

                justify-content: space-between;

                gap: 8px;

                flex-wrap: wrap;

            }



            .ct-tag {

                margin-top: 0;

            }

        }



        @media (max-width: 640px) {

            .ct-head .ct-btn {

                width: 100%;

            }



            .ct-pills {

                width: 100%;

            }



            .ct-summary-pill {

                white-space: normal;

            }



            .ct-btn,

            #ctWa button {

                min-height: 42px;

            }



            #ctWa footer {

                display: grid;

                grid-template-columns: 1fr 1fr;

            }

        }

    </style>

</head>



<body class="h-screen overflow-hidden flex bg-[#f6f4f0] text-[#1f242d]">

    <div id="sidebarOverlay" class="fixed inset-0 bg-black/50 z-30 hidden lg:hidden"></div>

    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <div class="flex-1 h-screen flex flex-col min-w-0 overflow-hidden">

        <?php include __DIR__ . '/includes/topbar.php'; ?>

        <main class="flex-1 overflow-y-auto p-3 sm:p-5">

            <section class="ct">

                <header class="ct-head">

                    <div>

                        <h1>Customer Tracking Details</h1>

                        <div class="ct-muted">Customer activity and website journey · IST</div>

                    </div>

                    <a class="ct-btn ct-primary" href="<?= ctH($backUrl) ?>">Back to tracking</a>

                </header>



                <?php if ($error): ?>

                    <div class="ct-panel ct-empty">Unable to load tracking. Check the server error log.</div>

                <?php elseif (!$record): ?>

                    <div class="ct-panel ct-empty">Tracking record not found.</div>

                <?php else: ?>

                    <div class="ct-panel ct-profile">

                        <div class="ct-profile-main">

                            <h2><?= ctH($record['name']) ?></h2>

                            <div class="ct-contact">

                                <?= ctH($record['mobile']) ?>

                                <?php if ($record['mobile'] !== '' && $record['email'] !== ''): ?> · <?php endif; ?>

                                <?= ctH($record['email']) ?>

                            </div>

                            <div class="ct-muted" style="margin-top: 4px;">

                                <?= count($activities) ?> saved activities · Latest first · Updated <?= ctH(ctDate($record['updated_at'])) ?>

                            </div>

                        </div>

                        <div class="ct-pills">

                            <span class="ct-summary-pill"><?= count($activities) ?> Events Recorded</span>

                            <span class="ct-summary-pill"><?= $toolsUsedCount ?> Tools Used · Successful generations</span>

                        </div>

                    </div>



                    <div class="ct-panel">

                        <div class="ct-tools">

                            <h2>Activity history</h2>

                            <span class="ct-muted">Chronological timeline (newest at top)</span>

                        </div>

                        <div class="ct-timeline">

                            <?php foreach ($activities as $i => $v): ?>

                                <article class="ct-event">

                                    <div class="ct-event-meta">

                                        <div class="ct-muted"><?= ctH(ctDate($v['time'] ?? '')) ?></div>

                                        <?php if (!$i): ?>

                                            <span class="ct-tag">LATEST</span>

                                        <?php endif; ?>

                                    </div>

                                    <div class="ct-event-body">

                                        <div class="ct-wa-row">

                                            <strong><?= ctH(ctAction($v)) ?></strong>

                                            <button type="button" class="ct-wa-icon" aria-label="Open WhatsApp message" title="WhatsApp message" <?= !$ctValidPhone ? 'disabled' : '' ?> data-wa="<?= ctH(json_encode(ctEventPayload($v, $record, $ctPhone), JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE)) ?>">

                                                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">

                                                    <path d="M20.5 11.5a8.5 8.5 0 0 1-12.6 7.4L3 20l1.2-4.7a8.5 8.5 0 1 1 16.3-3.8Z" />

                                                    <path d="M8 8c0 4 4 8 8 8l1-2-3-1-1 1c-2-1-3-2-4-4l1-1-1-3Z" />

                                                </svg>

                                            </button>

                                        </div>

                                        <?php if (!empty($v['button'])): ?>

                                            <div><?= ctH($v['button']) ?></div>

                                        <?php endif; ?>

                                        <div class="ct-muted">

                                            <?= ctH($v['domain_name'] ?? '') ?>

                                            <?php if (!empty($v['domain_name']) && !empty($v['page_name'])): ?> · <?php endif; ?>

                                            <?= ctH($v['page_name'] ?? '') ?>

                                        </div>

                                    </div>

                                </article>

                            <?php endforeach; ?>



                            <?php if (!$activities): ?>

                                <p class="ct-empty">No saved activities.</p>

                            <?php endif; ?>

                        </div>

                    </div>

                <?php endif; ?>

            </section>

        </main>

    </div>

    <dialog id="ctWa" aria-labelledby="ctWaTitle">

        <header><strong id="ctWaTitle">WhatsApp message</strong><button type="button" id="ctWaClose" aria-label="Close">×</button></header>

        <div class="wa-body"><strong id="ctWaName"></strong><small id="ctWaPhone"></small><small id="ctWaDomain"></small>

            <label for="ctWaLang">Language</label><select id="ctWaLang">

                <option value="ta">தமிழ்</option>

                <option value="en">English</option>

                <option value="hi">हिन्दी</option>

            </select>

            <label for="ctWaText">Message (editable)</label><textarea id="ctWaText" rows="7" maxlength="3000"></textarea><small>Review the recipient and message before sending.</small>

        </div>

        <footer><button type="button" id="ctWaReset">Reset</button><button type="button" id="ctWaSend">Open WhatsApp</button></footer>

    </dialog>

    <script>

        (() => {

            const $ = id => document.getElementById(id),

                dlg = $('ctWa'),

                lang = $('ctWaLang'),

                msg = $('ctWaText');

            let data = null;



            const eventMessages = {
  "coupon_ignore_click": {
    "ta": "தள்ளுபடி கூப்பனைப் பயன்படுத்தாமல் தொடர்ந்துள்ளீர்கள். வேறு கூப்பன் கிடைக்கிறதா என அறிய எங்களைத் தொடர்பு கொள்ளுங்கள்.",
    "en": "You continued without a coupon. Contact us to check whether another coupon is available.",
    "hi": "आपने कूपन के बिना जारी रखा। अन्य कूपन की उपलब्धता जानने के लिए संपर्क करें।"
  },
  "payment_click": {
    "ta": "கட்டணத்தை நிறைவு செய்ய உதவி வேண்டுமா?",
    "en": "Need help completing your payment?",
    "hi": "भुगतान पूरा करने में सहायता चाहिए?"
  },
  "payment_cancel_click": {
    "ta": "கட்டணத்தை ரத்து செய்துள்ளீர்கள். மீண்டும் முயற்சிக்க உதவி வேண்டுமா?",
    "en": "You cancelled the payment. Need help trying again?",
    "hi": "आपने भुगतान रद्द किया। दोबारा प्रयास करने में सहायता चाहिए?"
  },
  "delivery_continue_click": {
    "ta": "அறிக்கை பெறும் நேரத்தைத் தேர்வு செய்வதில் உதவி வேண்டுமா?",
    "en": "Need help with your report delivery option?",
    "hi": "रिपोर्ट प्राप्ति का विकल्प चुनने में सहायता चाहिए?"
  },
  "generate_prediction_click": {
    "ta": "கணிப்பு முன்னோட்டத்தைப் பார்க்க உதவி வேண்டுமா?",
    "en": "Need help viewing your prediction preview?",
    "hi": "पूर्वावलोकन देखने में सहायता चाहिए?"
  },
  "generate_click": {
    "ta": "உங்கள் கணிப்பை உருவாக்க உதவி வேண்டுமா?",
    "en": "Need help generating your prediction?",
    "hi": "भविष्यवाणी तैयार करने में सहायता चाहिए?"
  },
  "dob_continue_click": {
    "ta": "பிறந்த தேதி விவரங்களை உறுதிப்படுத்த உதவி வேண்டுமா?",
    "en": "Need help confirming your birth date?",
    "hi": "जन्म तिथि की पुष्टि में सहायता चाहिए?"
  },
  "language_continue_click": {
    "ta": "விருப்பமான மொழியில் அறிக்கையைப் பெற உதவி வேண்டுமா?",
    "en": "Need help getting your report in your preferred language?",
    "hi": "पसंदीदा भाषा में रिपोर्ट पाने में सहायता चाहिए?"
  },
  "language_option_click": {
    "ta": "மொழியைத் தேர்வு செய்ய உதவி வேண்டுமா?",
    "en": "Need help choosing a language?",
    "hi": "भाषा चुनने में सहायता चाहिए?"
  },
  "login_identity_sync": {
    "ta": "உள்நுழைந்த பிறகு சேவையைத் தொடர உதவி வேண்டுமா?",
    "en": "Need help continuing after signing in?",
    "hi": "साइन इन के बाद सेवा जारी रखने में सहायता चाहिए?"
  },
  "mobile_login_click": {
    "ta": "மொபைல் எண் மூலம் உள்நுழைய உதவி வேண்டுமா?",
    "en": "Need help signing in with your mobile number?",
    "hi": "मोबाइल नंबर से साइन इन करने में सहायता चाहिए?"
  },
  "google_login_click": {
    "ta": "Google மூலம் உள்நுழைய உதவி வேண்டுமா?",
    "en": "Need help signing in with Google?",
    "hi": "Google से साइन इन करने में सहायता चाहिए?"
  },
  "service_click": {
    "ta": "நீங்கள் பார்த்த ஜோதிட சேவை பற்றி மேலும் அறிய விரும்புகிறீர்களா?",
    "en": "Would you like to know more about the prediction you explored?",
    "hi": "आपने जो सेवा देखी उसके बारे में अधिक जानना चाहते हैं?"
  },
  "upcoming_click": {
    "ta": "வரவிருக்கும் சேவை பற்றிய தகவல் வேண்டுமா?",
    "en": "Would you like information about the upcoming service?",
    "hi": "आगामी सेवा की जानकारी चाहिए?"
  },
  "addon_card_click": {
    "ta": "நீங்கள் பார்த்த ஜோதிட கருவியைப் பயன்படுத்த உதவி வேண்டுமா?",
    "en": "Need help using the astrology tool you explored?",
    "hi": "ज्योतिष टूल इस्तेमाल करने में सहायता चाहिए?"
  },
  "addon_language_change": {
    "ta": "கருவியின் மொழியை மாற்ற உதவி வேண்டுமா?",
    "en": "Need help changing the tool language?",
    "hi": "टूल की भाषा बदलने में सहायता चाहिए?"
  },
  "addon_generate_success": {
    "ta": "உருவாக்கப்பட்ட முடிவைப் புரிந்துகொள்ள உதவி வேண்டுமா?",
    "en": "Need help understanding your generated result?",
    "hi": "प्राप्त परिणाम समझने में सहायता चाहिए?"
  },
  "addon_generate_click": {
    "ta": "கருவியின் முடிவை உருவாக்க உதவி வேண்டுமா?",
    "en": "Need help generating your tool result?",
    "hi": "टूल का परिणाम बनाने में सहायता चाहिए?"
  },
  "addon_result_locked": {
    "ta": "கருவியின் முடிவைத் திறக்க உதவி வேண்டுமா?",
    "en": "Need help unlocking your tool result?",
    "hi": "टूल का परिणाम खोलने में सहायता चाहिए?"
  }
};
           function render() {

                if (!data) return;

                const n = data.name === 'Visitor' ? '' : data.name,

                    d = data.domain,

                    st = data.event;

                const t = {

                    ta: {

                        hello: `வணக்கம் ${n}`.trim(),

                        service: 'சேவை',

                        paid: 'உங்கள் கட்டணம் பெறப்பட்டுள்ளது. உதவி தேவைப்பட்டால் எங்களைத் தொடர்பு கொள்ளுங்கள்.',

                        pending: 'கட்டணத்தை நிறைவு செய்ய உதவி தேவைப்பட்டால் எங்களைத் தொடர்பு கொள்ளுங்கள்.',

                        free: 'இலவச ஜோதிட சேவையைப் பயன்படுத்த உதவி தேவைப்பட்டால் எங்களைத் தொடர்பு கொள்ளுங்கள்.',

                        general: 'எங்கள் ஜோதிட சேவைகள் குறித்து உதவி தேவைப்பட்டால் எங்களைத் தொடர்பு கொள்ளுங்கள்.',

                        thanks: 'நன்றி, AARADHANAI'

                    },

                    en: {

                        hello: `Hello ${n}`.trim(),

                        service: 'Service',

                        paid: 'Your payment has been received. Contact us if you need any help.',

                        pending: 'Need help completing your payment? Please contact us.',

                        free: 'Need help accessing your free astrology service? Please contact us.',

                        general: 'Need help with our astrology services? Please contact us.',

                        thanks: 'Thank you, AARADHANAI'

                    },

                    hi: {

                        hello: `नमस्ते ${n}`.trim(),

                        service: 'सेवा',

                        paid: 'आपका भुगतान प्राप्त हो गया है। सहायता के लिए हमसे संपर्क करें।',

                        pending: 'भुगतान पूरा करने में सहायता चाहिए? हमसे संपर्क करें।',

                        free: 'निःशुल्क ज्योतिष सेवा के लिए सहायता चाहिए? हमसे संपर्क करें।',

                        general: 'ज्योतिष सेवाओं के बारे में सहायता चाहिए? हमसे संपर्क करें।',

                        thanks: 'धन्यवाद, AARADHANAI'

                    }

                } [lang.value];

                msg.value = [t.hello + ',', d ? `*${t.service}:* ${d}` : '', eventMessages[st]?.[lang.value] || t.general, 'https://aaradhanai.in/', t.thanks].filter(Boolean).join('\n\n');

            }

            document.querySelectorAll('[data-wa]').forEach(b => b.addEventListener('click', () => {

                try {

                    data = JSON.parse(b.dataset.wa)

                } catch {

                    return

                }

                if (!/^[1-9][0-9]{7,14}$/.test(data.phone)) return;

                $('ctWaName').textContent = data.name;

                $('ctWaPhone').textContent = '+' + data.phone;

                $('ctWaDomain').textContent = data.domain;

                lang.value = 'ta';
               lang.dataset.previous = 'ta';

                render();

                dlg.showModal()

            }));

            lang.addEventListener('change', () => {

                if (confirm('Replace the current message with the selected language template?')) render();

                else lang.value = lang.dataset.previous || 'ta';

                lang.dataset.previous = lang.value

            });

            lang.addEventListener('focus', () => lang.dataset.previous = lang.value);

            $('ctWaReset').onclick = render;

            $('ctWaClose').onclick = () => dlg.close();

            $('ctWaSend').onclick = () => {

                if (data && msg.value.trim()) window.open('https://wa.me/' + data.phone + '?text=' + encodeURIComponent(msg.value.trim()), '_blank', 'noopener,noreferrer')

            };

        })();

    </script>

</body>



</html>