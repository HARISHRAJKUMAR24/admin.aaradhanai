<?php
require_once __DIR__ . '/config/autoload.php';

requireAdminLogin();
if (!canAccessPage('manual-billing')) { http_response_code(403); exit('Access denied.'); }
$page = 'manual-billing';
$title = 'Manual Billing';

$mbDomainId = (int)($_GET['id'] ?? 0);

$mbPageError = '';
$mbDomains = []; $mbDomainRow = false;
try {
$mbDomains = $db->query("
    SELECT id, name
    FROM astro_domains WHERE status=1 AND trash_status=0 AND publish_status IN ('published','scheduled')
    ORDER BY id DESC
")->fetchAll(PDO::FETCH_ASSOC);

$mbDomainId = $mbDomainId ?: (int)($mbDomains[0]['id'] ?? 0);

$q = $db->prepare("
    SELECT *
    FROM astro_domains
    WHERE id = ? AND status=1 AND trash_status=0 AND publish_status IN ('published','scheduled')
");

$q->execute([$mbDomainId]);

$mbDomainRow = $q->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Manual billing page: '.$e->getMessage());
    $code = (int)($e->errorInfo[1] ?? 0);
    $mbPageError = match($code) {1054 => 'Required database column missing. Check the database structure.', 1146 => 'Required database table missing.', default => 'Unable to load Manual Billing. Check the server logs.'};
    $mbPageError .= ' (MySQL '.$code.')';
}

// ==========================================
// VALIDATE CUSTOM API URL
// ==========================================

// ==========================================
// LOAD FRONTEND CONFIGURATION
// ==========================================

$mbDomainConfig = null;

if ($mbDomainRow) {
    $mbDomainConfig = [
        'general' => [
            'name' => $mbDomainRow['name'],
            'short_description' => $mbDomainRow['short_description'],
            'languages' => json_decode($mbDomainRow['languages'], true)
        ],
        'form_config' => json_decode($mbDomainRow['form_config'], true),
        'design_config' => json_decode($mbDomainRow['design_config'], true),
        'topics_config' => json_decode($mbDomainRow['topics_config'], true),
        'ai_config' => [
            'configured' => true
        ],
        'system_prompt' => 'Server-side'
    ];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php include __DIR__ . '/includes/header.php'; ?>
    <title><?= getPageTitle('Manual Billing') ?></title>
    <script src="https://cdn.jsdelivr.net/npm/astronomy-engine@2.1.19/astronomy.browser.min.js"></script>
    <style>
        
.mb-scope{
            --wine: #92400e;
            --dk: #292524;
            --gold: #d6a65e;
            --gl: #fff7ed;
            --paper: #fff;
            --ink: #292524;
            --mut: #78716c;
            --line: #e7e5e4;
        }


        
.mb-scope *, .mb-scope *::before, .mb-scope *::after{
            box-sizing: border-box;
        }


        
.mb-scope{
            margin: 0;
            background: #f7f7f5;
            color: var(--ink);
            font-family: system-ui, "Noto Sans Tamil", Arial, sans-serif;
            font-size: 14px;
            line-height: 1.6;
        }


        
.mb-scope button, .mb-scope input, .mb-scope select, .mb-scope textarea{
            font: inherit;
        }


        
.mb-scope button{
            cursor: pointer;
        }


        
.mb-scope [hidden]{
            display: none !important;
        }


        
.mb-scope .top{
            background: #fff;
            color: #292524;
            border-bottom: 1px solid var(--line);
            letter-spacing: 1px;
            padding: 16px max(4%, calc((100% - 1080px) / 2));
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            font-weight: 750;
        }


        
.mb-scope .top small{
            font: 10px Arial;
            color: var(--mut);
            display: block;
            letter-spacing: 1px;
            margin-top: 3px;
        }


        
.mb-scope .wrap{
            width: min(1080px, 94%);
            margin: 28px auto 60px;
        }


        
.mb-scope .panel{
            background: var(--paper);
            border: 1px solid var(--line);
            border-radius: 14px;
            padding: 26px;
            margin-bottom: 22px;
            box-shadow: 0 2px 8px #29252406;
            min-width: 0;
        }


        
.mb-scope h2{
            font-weight: 650;
            font-size: 19px;
            color: var(--ink);
            line-height: 1.5;
            margin: 0 0 16px;
        }


        
.mb-scope h3{
            font-weight: 600;
            color: var(--ink);
            text-align: center;
            margin: 0 0 10px;
        }


        
.mb-scope .grid{
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 14px;
        }


        
.mb-scope label{
            display: block;
            font: 600 13px/1.5 system-ui, sans-serif;
            color: #44403c;
            margin-bottom: 7px;
        }


        
.mb-scope input, .mb-scope select, .mb-scope textarea{
            width: 100%;
            min-height: 44px;
            padding: 11px;
            border: 1px solid #d6d3d1;
            border-radius: 8px;
            background: #fff;
            color: #292524;
            max-width: 100%;
        }


        
.mb-scope input[type=radio], .mb-scope input[type=checkbox]{
            min-height: 0;
            width: auto;
            accent-color: #92400e;
        }


        
.mb-scope input:focus, .mb-scope select:focus, .mb-scope textarea:focus{
            outline: 2px solid #d6a65e;
            outline-offset: 2px;
        }


        
/* Fast Location Autocomplete Dropdown */

        
.mb-scope .loc-wrap{
            position: relative;
            width: 100%;
        }


        
.mb-scope .loc-meta{
            margin-top: 5px;
            font-size: 12px;
            font-weight: 500;
            line-height: 1.35;
        }


        
.mb-scope .loc-meta.searching{
            color: #92400e;
        }


        
.mb-scope .loc-meta.confirmed{
            color: #047857;
        }


        
.mb-scope .loc-meta.warn{
            color: #a13232;
        }


        
.mb-scope .loc-suggestions{
            position: absolute;
            top: calc(100% + 4px);
            left: 0;
            right: 0;
            background: #fff;
            border: 1px solid #d6a65e;
            border-radius: 10px;
            box-shadow: 0 12px 28px rgba(41, 37, 36, 0.14);
            max-height: 240px;
            overflow-y: auto;
            z-index: 1000;
        }


        
.mb-scope .loc-item{
            padding: 9px 12px;
            border-bottom: 1px solid #f5f5f4;
            cursor: pointer;
            transition: background 0.1s ease;
        }


        
.mb-scope .loc-item:last-child{
            border-bottom: 0;
        }


        
.mb-scope .loc-item:hover, .mb-scope .loc-item.active{
            background: #fff7ed;
        }


        
.mb-scope .loc-item strong{
            display: block;
            font-size: 13.5px;
            color: #292524;
            margin-bottom: 1px;
        }


        
.mb-scope .loc-item small{
            display: block;
            font-size: 11.5px;
            color: #78716c;
        }


        
.mb-scope .loc-empty{
            padding: 10px 12px;
            font-size: 12.5px;
            color: #78716c;
            text-align: center;
        }


        
.mb-scope .time-row{
            display: flex;
            gap: 8px;
            align-items: center;
        }


        
.mb-scope .time-row input{
            width: 70px;
            text-align: center;
        }


        
.mb-scope .time-row select{
            width: 90px;
        }


        
.mb-scope .row{
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 18px;
            align-items: center;
        }


        
.mb-scope .btn{
            border: 0;
            border-radius: 8px;
            color: #fff;
            background: #92400e;
            padding: 13px 22px;
            font: 600 14px system-ui, sans-serif;
            min-height: 44px;
        }


        
.mb-scope .btn.s{
            background: white;
            color: #44403c;
            border: 1px solid #d6d3d1;
        }


        
.mb-scope .note{
            font: 12px/1.6 Arial;
            color: var(--mut);
        }


        
.mb-scope .err{
            color: #a02020;
            font: 13px/1.5 Arial;
            margin-top: 10px;
            white-space: pre-wrap;
        }


        
.mb-scope #domainSelect{
            padding-bottom: 18px;
            border-bottom: 1px solid var(--line);
        }


        
.mb-scope #configStatus{
            font-size: 12px;
            color: #57534e;
            margin: 10px 0;
        }


        
.mb-scope #domainTitle{
            margin: 16px 0 4px;
            font-size: 23px;
        }


        
.mb-scope #domainDesc{
            color: var(--mut);
            margin: 0 0 18px;
        }


        
.mb-scope #dynamicFields{
            border-radius: 10px;
            margin-bottom: 18px;
            min-width: 0;
        }


        
.mb-scope #dynamicFields>div{
            min-width: 0;
        }


        
.mb-scope #report{
            display: none;
        }


        
.mb-scope .cover{
            background: #fff;
            color: var(--ink);
            text-align: center;
            border: 1px solid var(--line);
            border-top: 4px solid #b45309;
            border-radius: 14px;
            padding: 30px 20px;
            margin-bottom: 20px;
        }


        
.mb-scope .cover h1{
            color: #92400e;
            font-weight: 750;
            margin: 6px 0;
            letter-spacing: 1px;
            font-size: 25px;
        }


        
.mb-scope .cover .note{
            color: var(--mut) !important;
        }


        
.mb-scope #cvn{
            color: var(--ink) !important;
            font-weight: 650;
        }


        
.mb-scope table{
            width: 100%;
            border-collapse: collapse;
            font: 13px/1.6 system-ui, "Noto Sans Tamil", sans-serif;
        }


        
.mb-scope th, .mb-scope td{
            border: 1px solid var(--line);
            padding: 10px 12px;
            text-align: left;
            overflow-wrap: anywhere;
        }


        
.mb-scope th{
            background: #fafaf9;
            color: #44403c;
            font-weight: 650;
        }


        
.mb-scope tr:nth-child(even) td{
            background: #fafaf9;
        }


        
.mb-scope .charts{
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
        }


        
.mb-scope .charts>div{
            min-width: 0;
        }


        
.mb-scope .chart{
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            grid-template-rows: repeat(4, 1fr);
            aspect-ratio: 1;
            background: #fff;
            border: 1px solid #d6d3d1;
            border-radius: 8px;
            overflow: hidden;
        }


        
.mb-scope .c{
            border: 1px solid #e7e5e4;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            gap: 4px;
            padding: 4px;
            text-align: center;
            font: 12px/1.4 system-ui, sans-serif;
            color: #704a35;
            min-width: 0;
        }


        
.mb-scope .c b{
            color: var(--wine);
        }


        
.mb-scope .c i{
            position: static;
            font-style: normal;
            font-size: 10px;
            color: #78716c;
            overflow-wrap: anywhere;
        }


        
.mb-scope .c.lg, .mb-scope .mid{
            background: #fff7ed;
        }


        
.mb-scope .mid{
            grid-column: 2 / 4;
            grid-row: 2 / 4;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            color: var(--wine);
        }


        
.mb-scope .hl td{
            background: #f6ead4 !important;
            font-weight: bold;
        }


        
.mb-scope .bg{
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }


        
.mb-scope .bg>div{
            border: 1px solid var(--line);
            border-radius: 8px;
            padding: 12px;
            min-width: 0;
            break-inside: avoid;
        }


        
.mb-scope .bg table{
            font-size: 11px;
            margin-top: 8px;
        }


        
.mb-scope .bg b{
            color: var(--wine);
            font: bold 13px Arial;
        }


        
.mb-scope .pt{
            white-space: normal;
            text-align: start;
            line-height: 1.85;
            font-size: 15px;
            overflow-wrap: anywhere;
            min-height: 24px;
        }


        
.mb-scope .pt h3, .mb-scope .pt h4, .mb-scope .pt h5{
            font-size: 17px;
            text-align: start;
            margin: 24px 0 10px;
            color: #78350f;
            line-height: 1.6;
        }


        
.mb-scope .pt p{
            margin: 0 0 14px;
        }


        
.mb-scope .pt ul, .mb-scope .pt ol{
            padding-inline-start: 24px;
            margin: 8px 0 18px;
        }


        
.mb-scope .pt li{
            margin: 6px 0;
        }


        
.mb-scope .pt hr{
            border: 0;
            border-top: 1px solid var(--line);
            margin: 22px 0;
        }


        
.mb-scope .pt strong{
            font-weight: 700;
        }


        
.mb-scope .pred h2{
            border-bottom: 1px solid var(--line);
            padding-bottom: 14px;
            margin-bottom: 18px;
        }


        
.mb-scope .pt.failed{
            background: #fff7ed;
            border: 1px solid #fed7aa;
            border-radius: 8px;
            padding: 14px;
            color: #9a3412;
            font-size: 14px;
        }


        
.mb-scope .sp{
            width: 42px;
            height: 42px;
            border: 4px solid #eadfce;
            border-top-color: var(--wine);
            border-radius: 50%;
            animation: sp .8s linear infinite;
            margin: 0 auto 12px;
        }


        
@keyframes sp {
            to {
                transform: rotate(360deg);
            }
        }


        
.mb-scope .pb{
            height: 8px;
            background: #eadfce;
            margin: 14px 0 6px;
            overflow: hidden;
            border-radius: 4px;
        }


        
.mb-scope #lb{
            height: 100%;
            width: 0;
            background: var(--wine);
            transition: width .3s;
        }


        
.mb-scope #ld{
            position: sticky;
            bottom: 12px;
            z-index: 2;
            box-shadow: 0 4px 24px #29252420;
        }


        
@media(max-width:700px) {

            
.mb-scope .grid, .mb-scope .charts, .mb-scope .bg{
                grid-template-columns: 1fr;
            }


            
.mb-scope .panel{
                padding: 16px;
            }


            
.mb-scope .top{
                padding: 12px 4%;
            }


            
.mb-scope .wrap{
                margin-top: 16px;
            }


            
.mb-scope .pt{
                font-size: 14px;
            }


            
.mb-scope th, .mb-scope td{
                padding: 7px;
            }


            
.mb-scope .cover{
                padding: 22px 12px;
            }

        }


        
@media print {
            
@page {
                size: A4;
                margin: 14mm;
            }


            
.mb-scope{
                background: #fff;
            }


            
.mb-scope .top, .mb-scope .form, .mb-scope .noprint{
                display: none !important;
            }


            
.mb-scope .wrap{
                width: 100%;
                margin: 0;
            }


            
.mb-scope .panel{
                box-shadow: none;
                border: 0;
                padding: 8px 0;
            }


            
.mb-scope .pred{
                break-inside: auto;
            }


            
.mb-scope .cover{
                break-after: auto;
            }


            
.mb-scope h2{
                break-after: avoid;
            }


            
.mb-scope .pt{
                font-size: 11pt;
            }


            
.mb-scope .bg{
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

        }


        
.mb-scope #wizardProgress{
            text-align: center;
            margin: 24px 0;
            color: #92400e
        }


        
.mb-scope #wizardBar{
            height: 100%;
            background: linear-gradient(90deg, #e8b65d, #b45309);
            transition: width .3s
        }


        
.mb-scope #dynamicFields.wizard{
            max-width: 720px;
            margin: 20px auto;
            grid-template-columns: 1fr
        }


        
.mb-scope .wizard>div>label{
            font-size: clamp(20px, 4vw, 32px);
            text-align: center;
            margin: 15px 0 24px
        }


        
.mb-scope .choice-grid{
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px
        }


        
.mb-scope .choice-card{
            position: relative;
            border: 1px solid #e7d5b7;
            border-radius: 16px;
            padding: 18px;
            text-align: center;
            background: white;
            cursor: pointer
        }


        
.mb-scope .choice-card:has(input:checked){
            border-color: #b45309;
            background: #fff3dd;
            box-shadow: 0 4px 18px #b4530915
        }


        
.mb-scope .choice-card input{
            position: absolute;
            top: 8px;
            left: 8px
        }


        
.mb-scope .choice-icon{
            display: block;
            font-size: 28px;
            background: #ffce80;
            border-radius: 50%;
            width: 52px;
            height: 52px;
            line-height: 52px;
            margin: 0 auto 10px
        }


        
.mb-scope .time-row>*{
            flex: 1;
            min-width: 0;
            width: 100% !important
        }


        
.mb-scope .approx-box{
            background: #fff7e8;
            padding: 14px;
            border-radius: 16px;
            margin-top: 12px
        }


        
.mb-scope .form .row{
            justify-content: center
        }


        
.mb-scope .form .btn{
            border-radius: 30px;
            min-width: 110px
        }


        
@media(max-width:420px) {
            
.mb-scope .choice-grid{
                grid-template-columns: 1fr
            }


            
.mb-scope .choice-card{
                padding: 12px
            }

        }


        
@media(prefers-reduced-motion:reduce) {

            
.mb-scope *, .mb-scope *::before, .mb-scope *::after{
                transition: none !important;
                animation: none !important
            }

        }

    
.mb-scope .wrap {width:100%;max-width:1200px;margin:0 auto;} .mb-scope fieldset{border:1px solid #e7e5e4;border-radius:12px;padding:16px;margin:0 0 20px;} .mb-scope legend{font-weight:700;padding:0 8px;} .mb-scope #mbSuggestions{display:grid;gap:6px;margin:8px 0;} .mb-scope #mbSuggestions button{text-align:left;} .mb-scope .panel{padding:clamp(14px,3vw,26px);} @media print{#mbAdminShell{display:block!important;height:auto!important;overflow:visible!important;} #mbAdminMain{overflow:visible!important;height:auto!important;} #mbAdminTop,#mbAdminSidebar,#sidebarOverlay{display:none!important;} body{display:block!important;height:auto!important;overflow:visible!important;}} 
.mb-scope .mb-customer-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px}.mb-scope .mb-customer-field{position:relative;min-width:0}.mb-scope .mb-customer-field:last-child{grid-column:1/-1}.mb-scope .mb-customer-field label{display:block;margin-bottom:7px;font-size:13px;font-weight:650}.mb-scope .mb-customer-field input{width:100%;height:46px;border-radius:10px;background:#fff}.mb-scope #mbSuggestions[hidden]{display:none!important}.mb-scope #mbSuggestions{position:absolute;top:100%;left:0;right:0;z-index:50;display:block;margin:6px 0 0;padding:5px;background:#fff;border:1px solid #e7e5e4;border-radius:12px;box-shadow:0 12px 32px #29252420;max-height:270px;overflow:auto}.mb-scope #mbSuggestions .mb-match{display:flex;align-items:center;gap:12px;width:100%;border:0;border-radius:8px;background:#fff;padding:11px;text-align:left;color:#292524;cursor:pointer}.mb-scope #mbSuggestions .mb-match:hover,.mb-scope #mbSuggestions .mb-match:focus-visible{background:#fdf5e8;outline:1px solid #d6ad69}.mb-match-avatar{display:grid;place-items:center;flex:0 0 36px;height:36px;border-radius:50%;background:#f4ead9;color:#80551d;font-weight:700}.mb-match-info{display:grid;gap:3px;min-width:0;flex:1}.mb-match-info strong,.mb-match-info small{overflow-wrap:anywhere}.mb-match-info small{font-size:12px;color:#78716c}.mb-match-tag{font-size:10px;color:#80551d;white-space:nowrap}.mb-scope .mb-customer-status{margin:14px 0 0;font-size:12px;color:#78716c}.mb-scope .mb-customer-status[data-selected="true"]{color:#166534}.mb-match-empty{padding:12px;color:#78716c;font-size:13px}@media(max-width:640px){.mb-scope .mb-customer-grid{grid-template-columns:1fr}.mb-match-tag{display:none}}
</style>
<style>
#mbErrorDialog{border:1px solid #e7e5e4;border-radius:20px;padding:0;width:min(440px,calc(100% - 32px));max-height:85vh;color:#292524;background:white;box-shadow:0 24px 80px #0004;font-family:system-ui,sans-serif}
#mbErrorDialog::backdrop{background:#1c191766;backdrop-filter:blur(3px)}
#mbErrorDialog .mb-error-inner{padding:26px} #mbErrorDialog h2{font-size:20px;font-weight:700;margin:14px 0 8px} #mbErrorDialog p{font-size:14px;line-height:1.7;color:#57534e;white-space:pre-wrap;overflow-wrap:anywhere;max-height:40vh;overflow:auto} #mbErrorDialog button{width:100%;margin-top:22px;padding:12px;background:#92400e;color:white;border:0;border-radius:10px;font-weight:600;cursor:pointer} #mbErrorDialog .mb-error-icon{display:grid;place-items:center;width:48px;height:48px;border-radius:50%;background:#fef2f2;color:#b91c1c;font-size:26px;font-weight:700}
</style><style>.mb-scope .mb-pay{background:#fffcf5;border-color:#e2d4b8}.mb-pay-amount{font-size:22px;font-weight:750;color:#78350f;margin:0 0 16px}.mb-paid-label{background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0;padding:12px;border-radius:8px}.mb-scope .mb-pay-confirm{display:flex;align-items:center;gap:10px;margin-top:14px;padding:12px;background:white;border:1px solid #e2d4b8;border-radius:8px}.mb-pay-confirm input{flex-shrink:0}</style>
<style>
@media screen {
.mb-scope{--wine:#641d2c;--gold:#b58b49;--gl:#fff8eb;--line:#e8dfd3;background:transparent;color:#30252a}
.mb-scope .wrap{max-width:1200px}.mb-scope .panel{border-radius:20px;border-color:#e8dfd3;box-shadow:0 8px 28px #39251b09;padding:clamp(16px,3vw,32px)}
.mb-scope .mb-page-heading{background:linear-gradient(115deg,#491522,#762c3b);border:1px solid #8d4a50;border-radius:20px;padding:24px 28px;color:#fff;box-shadow:0 8px 24px #49152219}.mb-scope .mb-page-heading h1{color:#fff;font-size:26px;letter-spacing:-.5px}.mb-scope .mb-page-heading p{color:#f1d9c5;margin-top:5px}.mb-scope .mb-page-heading .btn{background:#fff;color:#641d2c}
.mb-scope fieldset{padding:clamp(14px,2vw,24px);border-color:#e8dfd3;border-radius:16px;margin-bottom:24px;min-width:0}.mb-scope legend{color:#641d2c;font-size:15px;letter-spacing:.15px}.mb-scope h2{color:#641d2c}.mb-scope #domainSelect{padding:12px 0 20px}.mb-scope #domainTitle{font-size:24px}.mb-scope #configStatus{color:#75665c}.mb-scope #dynamicFields{padding:16px 0}
.mb-scope input:not([type=checkbox]):not([type=radio]),.mb-scope select,.mb-scope textarea{border-color:#ded5ca;border-radius:11px;min-height:48px}.mb-scope input:focus,.mb-scope select:focus,.mb-scope textarea:focus{outline:2px solid #b58b49;outline-offset:1px}.mb-scope input[type=checkbox],.mb-scope input[type=radio]{accent-color:#641d2c}
.mb-scope .mb-pay{background:#fffcf5;border-color:#decba9}.mb-scope .mb-pay-amount{background:#641d2c;color:#fff4df;border-radius:12px;padding:18px 20px;font-size:25px;letter-spacing:-.4px}.mb-scope .mb-paid-label{background:#f7efe0;color:#795522;border-color:#e6d5b6;min-height:48px}.mb-scope .mb-pay:has(#mbPaidConfirm:checked) .mb-paid-label{background:#eaf6ef;color:#17603b;border-color:#b9dec8}.mb-scope .mb-pay-confirm{padding:16px;align-items:flex-start;border-radius:12px;cursor:pointer}.mb-scope .mb-pay-confirm input{margin-top:4px;width:18px;height:18px}.mb-scope .mb-pay-confirm:has(input:checked){border-color:#91c6a6;background:#f2faf5}
.mb-scope .btn{background:#641d2c;border-radius:11px;box-shadow:0 3px 8px #641d2c15;transition:background .15s}.mb-scope .btn:hover:not(:disabled){background:#812d40}.mb-scope .btn.s{background:#fff;color:#641d2c;border:1px solid #dfd1c1}.mb-scope .btn:disabled{opacity:.55;cursor:not-allowed}.mb-scope #generate{min-height:50px;padding-inline:26px}.mb-scope #ld{border-top:3px solid #b58b49}.mb-scope .pb{background:#eee3d2;border-radius:20px}.mb-scope .cover{border-top-color:#641d2c;border-radius:18px}.mb-scope .cover h1{color:#641d2c}
#mbShareDialog{font-family:system-ui,sans-serif;color:#24372e;inset:0;max-width:calc(100vw - 24px)}#mbShareDialog label{display:grid;gap:6px;font-size:13px;font-weight:650}#mbShareDialog input,#mbShareDialog select,#mbShareDialog textarea{font:inherit;font-weight:400;background:#f8fbf9;color:#24372e;box-sizing:border-box}#mbShareDialog textarea{resize:vertical;line-height:1.65;min-height:150px}#mbShareDialog button{font-weight:650;cursor:pointer;min-height:44px}#mbShareClose{border:1px solid #cddbd2;border-radius:8px;padding:10px 16px;background:#fff}#mbShareDialog :focus-visible{outline:2px solid #16845b;outline-offset:2px}#mbErrorDialog{margin:auto;inset:0}#mbErrorDialog button{background:#641d2c}
@media(max-width:640px){.mb-scope .mb-page-heading{padding:20px}.mb-scope .mb-page-heading h1{font-size:22px}.mb-scope .panel{border-radius:14px}.mb-scope .mb-pay-amount{font-size:21px}.mb-scope #generate,.mb-scope #mbSend,.mb-scope #mbShare{width:100%}.mb-scope .grid{grid-template-columns:minmax(0,1fr)}}
}
</style>
</head>

<body class="h-screen overflow-hidden flex bg-[#f6f4f0] text-[#1f242d]">
<div id="sidebarOverlay" class="fixed inset-0 bg-black/50 z-30 hidden lg:hidden"></div>
<?php include __DIR__ . '/includes/sidebar.php'; ?>
<div id="mbAdminShell" class="flex-1 h-screen flex flex-col min-w-0 overflow-hidden">
<div id="mbAdminTop"><?php include __DIR__ . '/includes/topbar.php'; ?></div>
<main id="mbAdminMain" class="flex-1 overflow-y-auto p-4 sm:p-7">
<div class="mb-scope">
<div class="mb-page-heading flex flex-wrap items-center justify-between gap-3 mb-5"><div><h1 class="text-2xl font-bold text-stone-900">Manual Billing</h1><p class="text-sm text-stone-500">Create customer astrology reports and record offline payments.</p></div><button class="btn s" onclick="print()" id="printReport" hidden>Print / Save PDF</button></div>

    <div class="wrap">
        <section class="panel form">
            <h2>New customer report</h2>
            <form id="f" novalidate><fieldset><legend>01 · Customer details</legend><div class="mb-customer-grid"><div class="mb-customer-field"><label for="mbName">Customer name *</label><input id="mbName" autocomplete="off" placeholder="Enter customer name" aria-controls="mbSuggestions" aria-expanded="false"></div><div class="mb-customer-field"><label for="mbMobile">Mobile number *</label><input id="mbMobile" autocomplete="off" type="tel" placeholder="Enter mobile number" aria-controls="mbSuggestions" aria-expanded="false"></div><div class="mb-customer-field"><label for="mbEmail">Email (optional)</label><input id="mbEmail" type="email" placeholder="Enter email address"></div></div><div id="mbSuggestions" role="list" hidden></div><p id="mbCustomerStatus" class="mb-customer-status" aria-live="polite">New customer · Search by name or mobile</p></fieldset>
                <h2>02 · Astrology service</h2><div id="domainSelect"><label>Choose saved domain<select id="mbDomainSelect" name="id" onchange="location.search='id='+encodeURIComponent(this.value)"><?php foreach ($mbDomains as $row): ?><option value="<?= (int)$row['id'] ?>" <?= $mbDomainId == (int)$row['id'] ? 'selected' : '' ?>><?= htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach ?></select></label></div>
                <p id="configStatus"></p><?php if (!$mbDomainRow): ?><p class="text-amber-800">No active published or scheduled domain found.</p><?php endif; ?>
                <h2 id="domainTitle"></h2>
                <p id="domainDesc"></p>
                <label>Report / Form language<select id="lang"></select></label>
                <div id="wizardProgress" hidden><strong id="wizardPercent"></strong>
                    <div class="pb">
                        <div id="wizardBar"></div>
                    </div>
                </div>
                <div class="grid" id="dynamicFields"></div>
                <fieldset class="mb-pay"><legend>03 · Payment details</legend><p class="mb-pay-amount">Amount received: ₹<?= htmlspecialchars(number_format((float)($mbDomainRow['is_free']??0)===1.0?0:(float)($mbDomainRow['actual_price']??0),2)) ?></p><div class="grid"><label>Method<select id="mbMethod"><option value="cash">Cash</option><option value="gpay">GPay</option><option value="phonepe">PhonePe</option><option value="bank">Bank transfer</option><option value="razorpay">Razorpay (external payment)</option><option value="manual">Manual / Other</option></select></label><div><label>Payment status</label><div class="mb-paid-label">Confirmation required</div><input type="hidden" id="mbPayment" value="confirmed"></div></div><label>Transaction / payment ID <input id="mbReference" maxlength="190" placeholder="Enter actual transaction reference (optional for cash)"></label><label class="mb-pay-confirm"><input type="checkbox" id="mbPaidConfirm"> I confirm that the full payment has been received (or this service is free).</label></fieldset><div class="row"><button class="btn s" type="button" id="wizardBack" hidden>Back</button><button class="btn" type="button" id="wizardNext" hidden>Next</button><button class="btn" id="generate" type="submit">Save &amp; Generate Report</button><span class="note">Approximate sidereal calculations · IST</span></div>
                <div class="err" id="err"></div>
            </form>
        </section>

        <section id="report">
            <div class="cover">
                
                <h1>AARADHANAI</h1>
                <div class="note"><span id="reportDomain"></span></div>
                <div id="cvn" style="font-size:22px;margin-top:12px"></div>
            </div>
            <section class="panel">
                <h2>Birth Profile & Panchanga / பஞ்சாங்கம்</h2>
                <table id="prof"></table>
            </section>
            <section class="panel">
                <h2>Rasi & Navamsa / ராசி & நவாம்சம்</h2>
                <div class="charts">
                    <div>
                        <h3>Rasi — D1</h3>
                        <div class="chart" id="d1"></div>
                    </div>
                    <div>
                        <h3>Navamsa — D9</h3>
                        <div class="chart" id="d9"></div>
                    </div>
                </div>
            </section>
            <section class="panel">
                <h2>Planetary Positions / கிரக நிலைகள்</h2>
                <div style="overflow-x:auto">
                    <table id="pl_t"></table>
                </div>
                <p class="note" id="refnote"></p>
            </section>
            <section class="panel">
                <h2>Yogas & Doshas / யோகங்கள் & தோஷங்கள்</h2>
                <div style="overflow-x:auto">
                    <table id="yg"></table>
                </div>
            </section>
            <section class="panel">
                <h2>Vimshottari Dasha / விம்சோத்தரி தசை</h2>
                <div style="overflow-x:auto">
                    <table id="ds"></table>
                </div>
                <h3 style="margin-top:18px">Bhukti / புக்தி (all dashas)</h3>
                <div class="bg" id="bh"></div>
            </section>
            <div class="noprint panel" id="ld" style="display:none;text-align:center">
                <div class="sp"></div>
                <h2 id="lt" style="margin-bottom:6px">உங்கள் ஜாதக பலன்கள் தயாராகின்றன…</h2>
                <div class="note" id="lc">தயவுசெய்து பக்கத்தை மூட வேண்டாம்.</div>
                <div class="pb">
                    <div id="lb"></div>
                </div>
                <div class="note" style="display:flex;justify-content:space-between"><span id="ln">0 / 0</span><span id="le"></span><span id="lp">0%</span></div>
                <div class="row" style="justify-content:center"><button class="btn s" type="button" id="stop">நிறுத்து / Stop</button></div>
            </div>
            <div id="preds" style="display:none"></div><div class="row" style="margin-top:20px"><button class="btn" type="button" id="mbSend" hidden disabled>Save to Customer</button><button class="btn" type="button" id="mbShare" hidden style="background:#087b49">Share on WhatsApp</button><span id="mbSendStatus" role="status"></span></div>
        </section>
    </div></div></main></div>
    <dialog id="mbErrorDialog" aria-labelledby="mbErrorTitle" aria-describedby="mbErrorMessage"><div class="mb-error-inner"><div class="mb-error-icon" aria-hidden="true">!</div><h2 id="mbErrorTitle">Unable to continue</h2><p id="mbErrorMessage"></p><form method="dialog"><button autofocus>OK, understood</button></form></div></dialog>
<dialog id="mbShareDialog" style="margin:auto;width:min(480px,94vw);max-height:90dvh;overflow:auto;scrollbar-width:none;border:1px solid #ddd;border-radius:16px;padding:0;box-shadow:0 20px 70px #0003"><div style="background:#075e46;color:white;padding:18px;font-weight:700">Share customer report</div><div style="padding:20px;display:grid;gap:12px"><label>Recipient<input id="mbSharePhone" readonly style="width:100%;padding:10px;border:1px solid #ddd;border-radius:8px"></label><label>Language<select id="mbShareLang" style="width:100%;padding:10px;border:1px solid #ddd;border-radius:8px"><option value="ta">Tamil</option><option value="en">English</option><option value="hi">Hindi</option></select></label><label>Editable message<textarea id="mbShareText" rows="9" style="width:100%;padding:12px;border:1px solid #ddd;border-radius:8px;scrollbar-width:none"></textarea></label><div style="display:flex;gap:10px;justify-content:flex-end"><button type="button" id="mbShareClose">Close</button><button type="button" id="mbShareOpen" style="background:#075e46;color:white;padding:10px 16px;border-radius:8px">Open WhatsApp</button></div></div></dialog><style>#mbShareDialog::backdrop{background:#0008;backdrop-filter:blur(3px)}#mbShareDialog::-webkit-scrollbar,#mbShareText::-webkit-scrollbar{display:none}</style>
    <script type="application/json" id="mbConfig"><?= json_encode(['pageError'=>$mbPageError,'config'=>$mbDomainConfig,'csrf'=>generateCsrfToken(),'slug'=>(string)($mbDomainRow['slug'] ?? ''),'id'=>(int)($mbDomainRow['id'] ?? 0),'endpoint'=>adminUrl('ajax/manual-billing.php')],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?></script><script src="<?= escapeHtml(adminUrl('javascripts/manual-billing.js?v=paid3')) ?>"></script>
</body></html>