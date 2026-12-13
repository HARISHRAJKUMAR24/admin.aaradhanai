<?php

require_once __DIR__ . '/config/autoload.php';

// Redirect if already logged in
if (isAdminLoggedIn()) {
    header("Location: " . ADMIN_URL . "/index.php");
    exit;
}

// Get branding from database
$siteName = getSiteSetting('site_name', 'AARADHANAI');
$siteLogo = getSiteImageUrl('logo_image');
$siteFavicon = getSiteImageUrl('favicon_image');

// Generate CSRF token
$csrfToken = generateCsrfToken();

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>AARADHANAI | Admin Portal</title>
    <!-- Tailwind CSS for responsive layout utilities -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Google Fonts: Cinzel Decorative / Cinzel for majestic gold headings, Noto Sans Tamil for Tamil verse, Inter for clean UI -->
    <title><?= escapeHtml($siteName) ?> | Admin Portal</title>

    <?php if (!empty($siteFavicon)): ?>

        <link rel="icon"
            href="<?= escapeHtml($siteFavicon) ?>">

    <?php elseif (!empty($siteLogo)): ?>

        <link rel="icon"
            href="<?= escapeHtml($siteLogo) ?>">

    <?php endif; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700;800&family=Inter:wght@300;400;500;600&family=Noto+Sans+Tamil:wght@500;600;700&display=swap" rel="stylesheet" />

    <style>
        :root {
            --bg-deep: #120702;
            --bg-brown: #241005;
            --gold-light: #fff0a8;
            --gold-mid: #f5b935;
            --gold-dark: #b87414;
            --kumkum-red: #e61c1c;
            --kumkum-glow: rgba(230, 28, 28, 0.85);
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-deep);
            color: #fdf6e7;
            margin: 0;
            padding: 0;
            overflow-x: hidden;
        }

        .font-temple {
            font-family: 'Cinzel', serif;
        }

        .font-tamil {
            font-family: 'Noto Sans Tamil', sans-serif;
        }

        /* Metallic Gold Text Gradient matching AARADHANAI banner */
        .gold-gradient-text {
            background: linear-gradient(180deg, #fff5be 0%, #f7c348 45%, #c98216 85%, #fce181 100%);
            background-clip: text;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            filter: drop-shadow(0 2px 6px rgba(245, 185, 53, 0.25));
        }

        /* Left Panel Subtle Temple Texture */
        .left-panel-bg {
            background: radial-gradient(circle at 20% 15%, #2c1407 0%, #160903 65%, #0e0501 100%);
        }

        /* Right Panel Sunburst Rays & Deep Temple Gradient */
        .right-panel-bg {
            background: radial-gradient(circle at 50% 45%, #3d1d09 0%, #210e04 52%, #110601 100%);
            position: relative;
            overflow: hidden;
        }

        /* Rotating Sunbeam Rays in Background */
        .sunbeams {
            position: absolute;
            top: 45%;
            left: 50%;
            width: 140vmax;
            height: 140vmax;
            transform: translate(-50%, -50%);
            background: repeating-conic-gradient(from 0deg,
                    rgba(245, 185, 53, 0.055) 0deg 6deg,
                    transparent 6deg 15deg);
            animation: rotateClockwise 120s linear infinite;
            pointer-events: none;
        }

        /* Ambient Golden Aura behind the Vel & Circles */
        .divine-aura {
            position: absolute;
            width: 340px;
            height: 340px;
            border-radius: 9999px;
            background: radial-gradient(circle,
                    rgba(255, 215, 100, 0.24) 0%,
                    rgba(218, 138, 22, 0.12) 45%,
                    rgba(230, 28, 28, 0.04) 70%,
                    transparent 80%);
            animation: pulseAura 4.5s ease-in-out infinite;
            pointer-events: none;
        }

        /* Concentric Mandala Ring Animations */
        .spin-slow-cw {
            transform-origin: 250px 250px;
            animation: rotateSvgCW 42s linear infinite;
        }

        .spin-med-ccw {
            transform-origin: 250px 250px;
            animation: rotateSvgCCW 28s linear infinite;
        }

        .spin-fast-cw {
            transform-origin: 250px 250px;
            animation: rotateSvgCW 18s linear infinite;
        }

        .spin-outer-ccw {
            transform-origin: 250px 250px;
            animation: rotateSvgCCW 65s linear infinite;
        }

        /* Gentle Divine Levitation for the Vel */
        .vel-float {
            animation: floatVel 4s ease-in-out infinite;
        }

        /* Kumkum Pottu Radiant Pulse */
        .kumkum-glow {
            animation: kumkumPulse 2.8s ease-in-out infinite;
        }

        /* Floating Sacred Embers / Particles */
        .spark {
            position: absolute;
            background: radial-gradient(circle, #fff3b0 0%, #f5b935 60%, transparent 100%);
            border-radius: 50%;
            pointer-events: none;
            opacity: 0;
            animation: riseSpark var(--dur, 7s) ease-in infinite;
            animation-delay: var(--delay, 0s);
        }

        /* Gold Button Styling */
        .btn-gold {
            background: linear-gradient(135deg, #fce079 0%, #e5a124 50%, #b87310 100%);
            color: #1a0b02;
            box-shadow: 0 4px 20px rgba(245, 185, 53, 0.3), inset 0 1px 1px rgba(255, 255, 255, 0.6);
            transition: all 0.25s ease;
        }

        .btn-gold:hover:not(:disabled) {
            transform: translateY(-1px);
            box-shadow: 0 6px 26px rgba(245, 185, 53, 0.5), inset 0 1px 2px rgba(255, 255, 255, 0.8);
            filter: brightness(1.06);
        }

        .btn-gold:active:not(:disabled) {
            transform: translateY(0);
        }

        /* Custom Input Focus Glow */
        .temple-input {
            background-color: rgba(18, 8, 2, 0.78);
            border: 1px solid rgba(217, 155, 48, 0.28);
            color: #fdf6e7;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .temple-input:focus {
            outline: none;
            border-color: #f5b935;
            box-shadow: 0 0 0 3px rgba(245, 185, 53, 0.16);
        }

        .temple-input::placeholder {
            color: rgba(235, 208, 165, 0.4);
        }

        @keyframes rotateClockwise {
            from {
                transform: translate(-50%, -50%) rotate(0deg);
            }

            to {
                transform: translate(-50%, -50%) rotate(360deg);
            }
        }

        @keyframes rotateSvgCW {
            from {
                transform: rotate(0deg);
            }

            to {
                transform: rotate(360deg);
            }
        }

        @keyframes rotateSvgCCW {
            from {
                transform: rotate(360deg);
            }

            to {
                transform: rotate(0deg);
            }
        }

        @keyframes pulseAura {

            0%,
            100% {
                transform: scale(0.95);
                opacity: 0.75;
            }

            50% {
                transform: scale(1.08);
                opacity: 1;
            }
        }

        @keyframes floatVel {

            0%,
            100% {
                transform: translateY(0px);
            }

            50% {
                transform: translateY(-7px);
            }
        }

        @keyframes kumkumPulse {

            0%,
            100% {
                filter: drop-shadow(0 0 4px rgba(230, 28, 28, 0.85));
                transform: scale(1);
            }

            50% {
                filter: drop-shadow(0 0 10px rgba(255, 55, 55, 1));
                transform: scale(1.08);
            }
        }

        @keyframes riseSpark {
            0% {
                transform: translateY(20px) scale(0.4);
                opacity: 0;
            }

            25% {
                opacity: 0.85;
            }

            85% {
                opacity: 0.4;
            }

            100% {
                transform: translateY(-140px) scale(1.1);
                opacity: 0;
            }
        }

        @media (prefers-reduced-motion: reduce) {

            *,
            *::before,
            *::after {
                animation: none !important;
                transition: none !important;
            }
        }
    </style>
</head>

<body class="min-h-screen flex flex-col lg:flex-row selection:bg-amber-500/30 selection:text-amber-200">

    <!-- =====================================================================
       LEFT SIDE: SACRED VEL, 3 PATTAI (THIRUNEERU), KUMKUM POTTU &
       ROTATING CONCENTRIC CIRCLE MANDALA ANIMATION 
  ====================================================================== -->
    <section class="w-full lg:w-[54%] xl:w-[56%] min-h-[540px] lg:min-h-screen right-panel-bg flex flex-col items-center justify-center px-6 py-12 relative select-none">

        <!-- Rotating Sunbeam Rays -->
        <div class="sunbeams"></div>

        <!-- Subtle Temple Gopuram / Arch Silhouette in the far background -->
        <div class="absolute inset-x-0 bottom-0 h-44 opacity-15 pointer-events-none flex justify-center items-end overflow-hidden">
            <svg class="w-full max-w-3xl h-full text-amber-500" viewBox="0 0 800 180" fill="currentColor" preserveAspectRatio="none">
                <path d="M0,180 L0,145 L60,145 L60,125 L110,125 L110,145 L190,145 L190,110 L220,110 L220,90 L250,90 L250,110 L280,110 L280,145 L350,145 L350,95 L370,95 L370,65 L388,65 L388,35 L400,15 L412,35 L412,65 L430,65 L430,95 L450,95 L450,145 L520,145 L520,110 L550,110 L550,90 L580,90 L580,110 L610,110 L610,145 L690,145 L690,125 L740,125 L740,145 L800,145 L800,180 Z" />
            </svg>
        </div>

        <!-- Floating Golden Sparks Container (Populated by JS) -->
        <div id="sparkContainer" class="absolute inset-0 pointer-events-none overflow-hidden"></div>

        <!-- Ambient Center Glow -->
        <div class="divine-aura"></div>

        <!-- CENTRAL SACRED ANIMATION STAGE (Concentric Circles + Vel + 3 Pattai + Kumkum Pottu) -->
        <div class="relative w-full max-w-[430px] sm:max-w-[490px] aspect-square flex items-center justify-center z-10">
            <svg viewBox="0 0 500 500" class="w-full h-full overflow-visible" xmlns="http://www.w3.org/2000/svg">
                <defs>
                    <!-- Rich Metallic Gold Gradients for Vel & Circles -->
                    <linearGradient id="velBladeGold" x1="0%" y1="0%" x2="100%" y2="100%">
                        <stop offset="0%" stop-color="#FFF7C2" />
                        <stop offset="30%" stop-color="#F7C548" />
                        <stop offset="65%" stop-color="#C67D12" />
                        <stop offset="100%" stop-color="#FFE680" />
                    </linearGradient>

                    <linearGradient id="velShaftGold" x1="0%" y1="0%" x2="100%" y2="0%">
                        <stop offset="0%" stop-color="#9E5E08" />
                        <stop offset="35%" stop-color="#FCE07A" />
                        <stop offset="65%" stop-color="#D9901A" />
                        <stop offset="100%" stop-color="#8A4F05" />
                    </linearGradient>

                    <linearGradient id="ringGold" x1="0%" y1="0%" x2="100%" y2="100%">
                        <stop offset="0%" stop-color="#FFE885" stop-opacity="0.95" />
                        <stop offset="50%" stop-color="#D98A16" stop-opacity="0.7" />
                        <stop offset="100%" stop-color="#FFF3B0" stop-opacity="0.95" />
                    </linearGradient>

                    <!-- Radiant Kumkum Red Gradient -->
                    <radialGradient id="kumkumGradient" cx="38%" cy="35%" r="65%">
                        <stop offset="0%" stop-color="#FF5959" />
                        <stop offset="45%" stop-color="#E31212" />
                        <stop offset="100%" stop-color="#7A0000" />
                    </radialGradient>

                    <!-- Sacred Vibhuti (Thiruneeru) White-Ash Gradient -->
                    <linearGradient id="vibhutiWhite" x1="0%" y1="0%" x2="100%" y2="0%">
                        <stop offset="0%" stop-color="#D6CFC2" stop-opacity="0.88" />
                        <stop offset="25%" stop-color="#FFFFFF" stop-opacity="0.98" />
                        <stop offset="50%" stop-color="#FFFDF8" stop-opacity="1" />
                        <stop offset="75%" stop-color="#FFFFFF" stop-opacity="0.98" />
                        <stop offset="100%" stop-color="#D6CFC2" stop-opacity="0.88" />
                    </linearGradient>

                    <!-- Outer Soft Drop Shadow / Glow Filter -->
                    <filter id="goldGlow" x="-25%" y="-25%" width="150%" height="150%">
                        <feGaussianBlur stdDeviation="4" result="blur" />
                        <feComposite in="SourceGraphic" in2="blur" operator="over" />
                    </filter>
                </defs>

                <!-- LAYER 1: OUTERMOST COUNTER-ROTATING SACRED RING -->
                <g class="spin-outer-ccw">
                    <circle cx="250" cy="250" r="232" fill="none" stroke="url(#ringGold)" stroke-width="1" stroke-dasharray="3 9" opacity="0.55" />
                    <circle cx="250" cy="250" r="222" fill="none" stroke="url(#ringGold)" stroke-width="1.5" stroke-dasharray="45 15 6 15" opacity="0.65" />
                    <g fill="#F7C548" opacity="0.85">
                        <circle cx="250" cy="18" r="3.5" />
                        <circle cx="366" cy="49" r="2.5" />
                        <circle cx="451" cy="134" r="3.5" />
                        <circle cx="482" cy="250" r="2.5" />
                        <circle cx="451" cy="366" r="3.5" />
                        <circle cx="366" cy="451" r="2.5" />
                        <circle cx="250" cy="482" r="3.5" />
                        <circle cx="134" cy="451" r="2.5" />
                        <circle cx="49" cy="366" r="3.5" />
                        <circle cx="18" cy="250" r="2.5" />
                        <circle cx="49" cy="134" r="3.5" />
                        <circle cx="134" cy="49" r="2.5" />
                    </g>
                </g>

                <!-- LAYER 2: ROTATING LOTUS PETAL MANDALA RING (Clockwise) -->
                <g class="spin-slow-cw" opacity="0.78">
                    <circle cx="250" cy="250" r="192" fill="none" stroke="url(#ringGold)" stroke-width="1.4" />
                    <circle cx="250" cy="250" r="176" fill="none" stroke="url(#ringGold)" stroke-width="1" stroke-dasharray="8 6" />
                    <g stroke="url(#ringGold)" stroke-width="1.3" fill="rgba(245, 185, 53, 0.05)">
                        <path d="M250,58 Q260,72 250,84 Q240,72 250,58 Z" />
                        <path d="M250,58 Q260,72 250,84 Q240,72 250,58 Z" transform="rotate(22.5 250 250)" />
                        <path d="M250,58 Q260,72 250,84 Q240,72 250,58 Z" transform="rotate(45 250 250)" />
                        <path d="M250,58 Q260,72 250,84 Q240,72 250,58 Z" transform="rotate(67.5 250 250)" />
                        <path d="M250,58 Q260,72 250,84 Q240,72 250,58 Z" transform="rotate(90 250 250)" />
                        <path d="M250,58 Q260,72 250,84 Q240,72 250,58 Z" transform="rotate(112.5 250 250)" />
                        <path d="M250,58 Q260,72 250,84 Q240,72 250,58 Z" transform="rotate(135 250 250)" />
                        <path d="M250,58 Q260,72 250,84 Q240,72 250,58 Z" transform="rotate(157.5 250 250)" />
                        <path d="M250,58 Q260,72 250,84 Q240,72 250,58 Z" transform="rotate(180 250 250)" />
                        <path d="M250,58 Q260,72 250,84 Q240,72 250,58 Z" transform="rotate(202.5 250 250)" />
                        <path d="M250,58 Q260,72 250,84 Q240,72 250,58 Z" transform="rotate(225 250 250)" />
                        <path d="M250,58 Q260,72 250,84 Q240,72 250,58 Z" transform="rotate(247.5 250 250)" />
                        <path d="M250,58 Q260,72 250,84 Q240,72 250,58 Z" transform="rotate(270 250 250)" />
                        <path d="M250,58 Q260,72 250,84 Q240,72 250,58 Z" transform="rotate(292.5 250 250)" />
                        <path d="M250,58 Q260,72 250,84 Q240,72 250,58 Z" transform="rotate(315 250 250)" />
                        <path d="M250,58 Q260,72 250,84 Q240,72 250,58 Z" transform="rotate(337.5 250 250)" />
                    </g>
                </g>

                <!-- LAYER 3: SHATKONA / SACRED GEOMETRY RING (Counter-Clockwise) -->
                <g class="spin-med-ccw" opacity="0.82">
                    <circle cx="250" cy="250" r="146" fill="none" stroke="url(#ringGold)" stroke-width="1.6" stroke-dasharray="22 8 3 8" />
                </g>
                <g stroke-linejoin="miter" opacity="0.32">
                    <polygon points="250,90 389,330 111,330" fill="none" stroke="url(#velBladeGold)" stroke-width="10" opacity=".88" />
                    <polygon points="250,410 389,170 111,170" fill="none" stroke="url(#velBladeGold)" stroke-width="10" opacity=".88" />
                    <g fill="#ffe5a0" font-size="15" font-weight="600" text-anchor="middle" dominant-baseline="middle" font-family="serif">
                        <text x="250" y="145">ச</text>
                        <text x="341" y="197">ர</text>
                        <text x="341" y="304">வ</text>
                        <text x="250" y="355">ண</text>
                        <text x="159" y="304">ப</text>
                        <text x="159" y="197">வ</text>
                    </g>
                    <text x="250" y="250" fill="#ffdb75" opacity=".75" font-size="76" font-family="Noto Sans Tamil, serif" text-anchor="middle" dominant-baseline="middle">ௐ</text>
                </g>

                <!-- LAYER 4: INNER FAST-SPINNING AURA RING (Clockwise) -->
                <g class="spin-fast-cw" opacity="0.9">
                    <circle cx="250" cy="250" r="112" fill="none" stroke="#FFE98A" stroke-width="1.5" stroke-dasharray="4 10" />
                    <circle cx="250" cy="250" r="102" fill="none" stroke="#D98A16" stroke-width="1" stroke-dasharray="30 12" />
                </g>

                <!-- LAYER 5: CENTERPIECE - LORD MURUGAN'S GOLDEN VEL WITH 3 PATTAI & KUMKUM POTTU -->
                <g class="vel-float" filter="url(#goldGlow)">
                    <defs>
                        <linearGradient id="bladeMetal">
                            <stop stop-color="#694006" />
                            <stop offset=".24" stop-color="#b78023" />
                            <stop offset=".49" stop-color="#eac66c" />
                            <stop offset=".5" stop-color="#fff1b0" />
                            <stop offset=".73" stop-color="#dca943" />
                            <stop offset="1" stop-color="#82500c" />
                        </linearGradient>
                    </defs>
                    <rect x="245" y="143" width="10" height="318" rx="3" fill="url(#velShaftGold)" stroke="#e8bb59" stroke-width=".7" />
                    <path d="M248 158 V451" stroke="#fff0a8" stroke-width="1.2" opacity=".8" />
                    <g fill="url(#velShaftGold)" stroke="#ffe3a0" stroke-width=".8">
                        <rect x="240" y="145" width="20" height="8" rx="3" />
                        <rect x="242" y="155" width="16" height="6" rx="2" />
                        <path d="M250 295 L259 305 L250 315 L241 305 Z" />
                    </g>
                    <g transform="translate(112.5 0) scale(.55)">
                        <path d="M250 48 C230 85 173 137 173 187 C173 229 208 246 238 267 L238 279 H262 V267 C292 246 327 229 327 187 C327 137 270 85 250 48Z" fill="url(#bladeMetal)" stroke="#ffe3a0" stroke-width="1.5" />
                        <path d="M250 50 V265" stroke="#fff1b0" stroke-width="1.3" opacity=".8" />
                        <path d="M250 56 C225 99 180 145 180 187 C180 224 210 241 240 262" fill="none" stroke="#ffe3a0" opacity=".6" />
                        <!-- Three white Thiruneeru Pattai -->
                        <g fill="url(#vibhutiWhite)" stroke="#e6c675" stroke-width=".7">
                            <rect x="192" y="164" width="116" height="8" rx="3" />
                            <rect x="188" y="179" width="124" height="8" rx="3" />
                            <rect x="192" y="194" width="116" height="8" rx="3" />
                        </g>
                        <!-- Center red Kumkum Pottu -->
                        <g class="kumkum-glow" style="transform-origin:250px 183px">
                            <ellipse cx="250" cy="183" rx="19" ry="23" fill="url(#velShaftGold)" stroke="#fff0b0" />
                            <ellipse cx="250" cy="183" rx="14" ry="18" fill="url(#kumkumGradient)" stroke="#ffe3a0" />
                            <ellipse cx="245" cy="176" rx="3" ry="5" fill="#ffb6a6" opacity=".65" />
                        </g>
                    </g>
                </g>
            </svg>
        </div>

        <!-- Devotional Tamil Mantra / Verse from the AARADHANAI Banner -->
        <div class="relative z-10 text-center max-w-lg mt-4 px-4">
            <div class="flex items-center justify-center gap-3 mb-3 opacity-75">
                <span class="h-[1px] w-12 bg-gradient-to-r from-transparent to-amber-400"></span>
                <span class="w-2 h-2 rotate-45 border border-amber-400 bg-amber-500/40"></span>
                <span class="h-[1px] w-12 bg-gradient-to-l from-transparent to-amber-400"></span>
            </div>

            <p class="font-tamil text-base sm:text-lg md:text-xl font-semibold leading-relaxed gold-gradient-text tracking-wide">
                வேல் உண்டு வினை இல்லை,<br />
                முருகன் அருள் உண்டு கவலை இல்லை.
            </p>

            <p class="text-[11px] sm:text-xs uppercase tracking-[0.22em] text-amber-200/55 mt-3 font-medium">
                AARADHANAI • Sacred Administration
            </p>
        </div>
    </section>

    <!-- =====================================================================
       RIGHT SIDE: ADMIN LOGIN CARD PANEL
  ====================================================================== -->
    <section class="w-full lg:w-[46%] xl:w-[44%] min-h-[auto] lg:min-h-screen left-panel-bg flex flex-col justify-between px-6 py-8 sm:px-12 lg:px-14 relative z-10 border-b lg:border-b-0 lg:border-r border-amber-500/20">

        <!-- Top Subtle Ornamental Line -->
        <div class="w-full flex items-center justify-center gap-3 opacity-60">
            <span class="h-[1px] flex-1 bg-gradient-to-r from-transparent via-amber-500/50 to-amber-400/80"></span>
            <span class="text-amber-400 text-xs tracking-[0.25em] uppercase font-medium">ॐ சரவணபவ</span>
            <span class="h-[1px] flex-1 bg-gradient-to-l from-transparent via-amber-500/50 to-amber-400/80"></span>
        </div>

        <!-- Center Login Card Container -->
        <div class="w-full max-w-md mx-auto my-auto py-6">
            <div class="rounded-2xl bg-[#1c0c04]/85 backdrop-blur-md border border-amber-500/25 p-7 sm:p-9 shadow-[0_20px_60px_rgba(0,0,0,0.75)]">

                <!-- Dynamic Logo & Branding -->

                <div class="flex flex-col items-center text-center mb-7">

                    <div class="relative mb-4 group">

                        <div class="absolute -inset-1.5 rounded-full bg-gradient-to-tr from-amber-600 via-yellow-300 to-amber-500 opacity-75 blur-sm group-hover:opacity-100 transition duration-500"></div>

                        <div class="relative w-24 h-24 sm:w-28 sm:h-28 rounded-full p-1 bg-gradient-to-b from-yellow-200 via-amber-500 to-amber-800 shadow-xl">

                            <?php if (!empty($siteLogo)): ?>

                                <img
                                    id="brandLogo"
                                    src="<?= escapeHtml($siteLogo) ?>"
                                    alt="<?= escapeHtml($siteName) ?> Logo"
                                    class="w-full h-full object-cover rounded-full bg-[#1a0a03]"
                                    onerror="this.onerror=null; this.style.display='none'; this.nextElementSibling.classList.remove('hidden');" />

                            <?php endif; ?>

                            <!-- Fallback Logo -->

                            <div class="<?= !empty($siteLogo) ? 'hidden' : '' ?> w-full h-full rounded-full bg-[#1a0a03] flex items-center justify-center text-4xl font-bold text-amber-400">

                                <?= escapeHtml(strtoupper(substr($siteName, 0, 1))) ?>

                            </div>

                        </div>

                    </div>

                    <!-- Dynamic Site Name -->

                    <h1 class="font-temple text-2xl sm:text-3xl font-extrabold tracking-[0.14em] gold-gradient-text uppercase">

                        <?= escapeHtml($siteName) ?>

                    </h1>

                    <!-- Admin Portal Heading -->

                    <div class="flex items-center gap-2.5 mt-1.5">

                        <span class="w-6 h-[1px] bg-amber-500/50"></span>

                        <h2 class="text-sm sm:text-base font-semibold tracking-[0.18em] uppercase text-amber-200/90">

                            Admin Portal

                        </h2>

                        <span class="w-6 h-[1px] bg-amber-500/50"></span>

                    </div>

                </div>

                <!-- Inline Status / Alert Banner -->
                <div id="statusBox" class="hidden mb-5 rounded-xl px-4 py-3 text-xs sm:text-sm border transition-all duration-300" role="alert">
                    <div class="flex items-start gap-2.5">
                        <span id="statusIcon" class="mt-0.5 shrink-0"></span>
                        <div class="flex-1">
                            <p id="statusTitle" class="font-semibold"></p>
                            <p id="statusMessage" class="opacity-90 mt-0.5 text-xs"></p>
                        </div>
                    </div>
                </div>

                <!-- Login Form -->
                <form id="adminLoginForm" class="space-y-5" method="post" novalidate>
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>" />

                    <!-- Email or Admin Username -->
                    <div>
                        <label for="adminEmail" class="block text-xs font-medium uppercase tracking-wider text-amber-200/80 mb-1.5">
                            Admin Email or ID
                        </label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-amber-400/70 pointer-events-none">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                </svg>
                            </span>
                            <input
                                type="email"
                                id="adminEmail"
                                name="email"
                                autocomplete="username"
                                required
                                placeholder="Your Email or Admin ID"
                                class="temple-input w-full rounded-xl pl-10 pr-4 py-3 text-sm" />
                        </div>
                    </div>

                    <!-- Password with Show/Hide Toggle -->
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="adminPassword" class="block text-xs font-medium uppercase tracking-wider text-amber-200/80">
                                Password
                            </label>
                        </div>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-amber-400/70 pointer-events-none">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                </svg>
                            </span>
                            <input
                                type="password"
                                id="adminPassword"
                                name="password"
                                autocomplete="current-password"
                                required
                                placeholder="••••••••••••"
                                class="temple-input w-full rounded-xl pl-10 pr-11 py-3 text-sm" />
                            <button
                                type="button"
                                id="togglePasswordBtn"
                                aria-label="Toggle password visibility"
                                class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-amber-300/60 hover:text-amber-300 transition">
                                <svg id="eyeOpenIcon" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                                <svg id="eyeClosedIcon" class="w-4 h-4 hidden" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <button
                        type="submit"
                        id="submitBtn"
                        class="btn-gold w-full rounded-xl py-3.5 px-5 font-semibold text-sm tracking-wider uppercase flex items-center justify-center gap-2 cursor-pointer">
                        <span id="submitBtnText">Sign In to Portal</span>

                        <!-- Loading Spinner (Hidden by default) -->
                        <svg id="submitSpinner" class="w-4 h-4 animate-spin hidden" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                        </svg>
                    </button>
                </form>
            </div>
        </div>

        <!-- Bottom Copyright -->
        <footer class="text-center text-[11px] text-amber-200/40 tracking-wide">
            © <span id="currentYear"></span> AARADHANAI. All Rights Reserved.
        </footer>
    </section>

    <!-- jQuery & Ajax Login Script -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="javascripts/login.js"></script>
</body>

</html>