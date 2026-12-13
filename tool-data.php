<?php
/*
 * AARADHANAI shared tool data layer (admin + customer, identical file).
 *
 * GLOBAL RULE
 *   Anything that can be calculated or looked up is produced by CODE, never by AI.
 *   AI is used only for wording / interpretation.
 *
 *   A result field is "code-owned" when its key exists in tbOwnedFields() below.
 *   Code-owned fields:
 *     - are always filled by PHP (index -> localized name, numbers, percentages ...)
 *     - override whatever the AI returns
 *     - if EVERY field of a tool is code-owned, no AI call is made at all
 *       (100% consistent, free, instant)
 *
 *   To launch a new tool later (love strength, friendship percentage ...):
 *     1. add its result keys to tbOwnedFields() if they can be calculated, and
 *     2. let AI write only the remaining text keys.
 */

/* ------------------------------------------------------------------ names */
function tbAstroNames(): array
{
    return [
        'rasi' => [
            'en' => ['Mesha', 'Vrishabha', 'Mithuna', 'Karka', 'Simha', 'Kanya', 'Tula', 'Vrischika', 'Dhanu', 'Makara', 'Kumbha', 'Meena'],
            'ta' => ['மேஷம்', 'ரிஷபம்', 'மிதுனம்', 'கடகம்', 'சிம்மம்', 'கன்னி', 'துலாம்', 'விருச்சிகம்', 'தனுசு', 'மகரம்', 'கும்பம்', 'மீனம்'],
            'hi' => ['मेष', 'वृषभ', 'मिथुन', 'कर्क', 'सिंह', 'कन्या', 'तुला', 'वृश्चिक', 'धनु', 'मकर', 'कुंभ', 'मीन'],
            'ml' => ['മേടം', 'ഇടവം', 'മിഥുനം', 'കർക്കടകം', 'ചിങ്ങം', 'കന്നി', 'തുലാം', 'വൃശ്ചികം', 'ധനു', 'മകരം', 'കുംഭം', 'മീനം'],
        ],
        'nakshatra' => [
            'en' => ['Ashwini', 'Bharani', 'Krittika', 'Rohini', 'Mrigashira', 'Ardra', 'Punarvasu', 'Pushya', 'Ashlesha', 'Magha', 'Purva Phalguni', 'Uttara Phalguni', 'Hasta', 'Chitra', 'Swati', 'Vishakha', 'Anuradha', 'Jyeshtha', 'Mula', 'Purva Ashadha', 'Uttara Ashadha', 'Shravana', 'Dhanishta', 'Shatabhisha', 'Purva Bhadrapada', 'Uttara Bhadrapada', 'Revati'],
            'ta' => ['அஸ்வினி', 'பரணி', 'கார்த்திகை', 'ரோகிணி', 'மிருகசீரிடம்', 'திருவாதிரை', 'புனர்பூசம்', 'பூசம்', 'ஆயில்யம்', 'மகம்', 'பூரம்', 'உத்திரம்', 'அஸ்தம்', 'சித்திரை', 'சுவாதி', 'விசாகம்', 'அனுஷம்', 'கேட்டை', 'மூலம்', 'பூராடம்', 'உத்திராடம்', 'திருவோணம்', 'அவிட்டம்', 'சதயம்', 'பூரட்டாதி', 'உத்திரட்டாதி', 'ரேவதி'],
            'hi' => ['अश्विनी', 'भरणी', 'कृत्तिका', 'रोहिणी', 'मृगशिरा', 'आर्द्रा', 'पुनर्वसु', 'पुष्य', 'आश्लेषा', 'मघा', 'पूर्व फाल्गुनी', 'उत्तर फाल्गुनी', 'हस्त', 'चित्रा', 'स्वाति', 'विशाखा', 'अनुराधा', 'ज्येष्ठा', 'मूल', 'पूर्वाषाढ़ा', 'उत्तराषाढ़ा', 'श्रवण', 'धनिष्ठा', 'शतभिषा', 'पूर्वभाद्रपद', 'उत्तरभाद्रपद', 'रेवती'],
            'ml' => ['അശ്വതി', 'ഭരണി', 'കാർത്തിക', 'രോഹിണി', 'മകയിരം', 'തിരുവാതിര', 'പുണർതം', 'പൂയം', 'ആയില്യം', 'മകം', 'പൂരം', 'ഉത്രം', 'അത്തം', 'ചിത്തിര', 'ചോതി', 'വിശാഖം', 'അനിഴം', 'തൃക്കേട്ട', 'മൂലം', 'പൂരാടം', 'ഉത്രാടം', 'തിരുവോണം', 'അവിട്ടം', 'ചതയം', 'പൂരുരുട്ടാതി', 'ഉത്രട്ടാതി', 'രേവതി'],
        ],
    ];
}

// Index -> name in the selected language (English if that language has no table yet).
function tbAstroName(string $type, int $index, string $lang): string
{
    $all = tbAstroNames()[$type] ?? [];
    $list = $all[$lang] ?? $all['en'] ?? [];
    return $list[$index] ?? '';
}

/* --------------------------------------------------------- code-owned keys */
function tbReduceDigit(int $n): int
{
    while ($n > 9) {
        $n = array_sum(str_split((string)$n));
    }
    return $n;
}

/*
 * key => [type, needs ('astro'|'dob'|null), resolver(facts, input, lang)]
 * type = the output_schema type this key is allowed to own.
 */
function tbOwnedFields(): array
{
    $moonIdx = static fn(array $f, string $k): int => (int)$f['natal'][$k];
    return [
        'rasi'            => ['string', 'astro', fn($f, $i, $l) => tbAstroName('rasi', $moonIdx($f, 'rasi_index'), $l)],
        'rasi_en'         => ['string', 'astro', fn($f, $i, $l) => tbAstroName('rasi', $moonIdx($f, 'rasi_index'), 'en')],
        'nakshatra'       => ['string', 'astro', fn($f, $i, $l) => tbAstroName('nakshatra', $moonIdx($f, 'nakshatra_index'), $l)],
        'nakshatra_en'    => ['string', 'astro', fn($f, $i, $l) => tbAstroName('nakshatra', $moonIdx($f, 'nakshatra_index'), 'en')],
        'nakshatra_pada'  => ['number', 'astro', function ($f, $i, $l) {
            $lon = (float)$f['natal']['planets']['Moon']['longitude'];
            return min(4, max(1, (int)floor(fmod($lon, 360 / 27) / (360 / 108)) + 1));
        }],
        // Examples of non-astro calculations (pure code, no AI):
        'life_path_number' => ['number', 'dob', fn($f, $i, $l) => tbReduceDigit((int)array_sum(str_split(preg_replace('/\D/', '', $i['dob']))))],
        'birth_number'     => ['number', 'dob', fn($f, $i, $l) => tbReduceDigit((int)substr($i['dob'], 8, 2))],
    ];
}

function tbSchemaTypeOk(string $owned, $schemaType): bool
{
    return $owned === 'number' ? $schemaType === 'number' : in_array($schemaType, ['string', 'string|null'], true);
}

// Returns the code-owned values for this tool. Throws instead of letting AI guess.
function tbResolveOwned(array $schema, array $input, array $facts, string $lang): array
{
    $out = [];
    foreach (tbOwnedFields() as $key => [$type, $needs, $fn]) {
        if (!array_key_exists($key, $schema) || !tbSchemaTypeOk($type, $schema[$key])) continue;
        if ($needs === 'astro') {
            if (($facts['status'] ?? '') !== 'available') {
                throw new RuntimeException('Birth chart calculation unavailable.');
            }
        } elseif ($needs === 'dob') {
            if (!is_string($input['dob'] ?? null) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $input['dob'])) continue;
        }
        $out[$key] = $fn($facts, $input, $lang);
    }
    return $out;
}

/* ------------------------------------------------------------ chart facts */
function tbPrepareData(array $input, string $prompt, string $lang, array $schema, $raw = null): array
{
    $now = new DateTimeImmutable('now', new DateTimeZone('Asia/Kolkata'));
    $needsAstro = str_contains($prompt, '{{calculated_data}}');
    foreach (tbOwnedFields() as $key => [$type, $needs]) {
        if ($needs === 'astro' && isset($schema[$key])) $needsAstro = true;
    }
    $facts = ['status' => $needsAstro ? 'unavailable' : 'not_requested'];
    if ($needsAstro && isset($input['dob'], $input['birth_time'])) {
        $date = $input['dob'];
        $time = $input['birth_time'];
        if (!is_string($date) || !is_string($time) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date) || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/D', $time)) throw new RuntimeException('Invalid birth date or time.');
        if (strlen($time) === 5) $time .= ':00';
        // Fixed UTC+05:30 (same as the browser calculation). Do NOT use the Asia/Kolkata zone here:
        // it applies 1942-45 wartime offsets and made those births fail the match check.
        $birth = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', "$date $time", new DateTimeZone('+05:30'));
        if (!$birth || $birth->format('Y-m-d H:i:s') !== "$date $time" || $birth > $now || $date < '1900-01-01') throw new RuntimeException('Invalid birth instant.');
        $v = is_string($raw) && strlen($raw) <= 4096 ? json_decode($raw, true, 8) : null;
        if (is_array($v) && ($v['birth'] ?? null) === $birth->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s.000\Z')) {
            $facts = ['status' => 'available', 'source' => 'Unverified browser Astronomy Engine 2.1.19; approximate Lahiri'];
            foreach (['natal', 'transit'] as $group) {
                foreach (['Sun', 'Moon', 'Mercury', 'Venus', 'Mars', 'Jupiter', 'Saturn'] as $body) {
                    $x = $v[$group][$body] ?? null;
                    if ((!is_int($x) && !is_float($x)) || !is_finite((float)$x) || $x < 0 || $x >= 360) {
                        $facts = ['status' => 'unavailable'];
                        break 2;
                    }
                    $ri = (int)floor($x / 30);
                    $facts[$group]['planets'][$body] = ['longitude' => $x, 'rasi_index' => $ri, 'rasi' => tbAstroName('rasi', $ri, $lang)];
                }
                $m = $facts[$group]['planets']['Moon']['longitude'];
                $facts[$group]['rasi_index'] = (int)floor($m / 30);
                $facts[$group]['nakshatra_index'] = (int)floor($m / (360 / 27));
                // Names are resolved here so AI never has to count list positions or translate.
                $facts[$group]['rasi_name'] = tbAstroName('rasi', $facts[$group]['rasi_index'], $lang);
                $facts[$group]['nakshatra_name'] = tbAstroName('nakshatra', $facts[$group]['nakshatra_index'], $lang);
            }
        }
    }
    return ['language' => $lang, 'input' => $input, 'output_schema' => $schema, 'calculated_data' => $facts, 'current_date' => $now->format('Y-m-d'), 'current_time' => $now->format('H:i:s T')];
}
