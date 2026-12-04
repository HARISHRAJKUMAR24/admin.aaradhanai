<?php

require_once __DIR__ . '/config/autoload.php';

requireAdminLogin();

header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');

$apiKey = '';

/**
 * Gemini API Request
 */
function geminiTestRequest(
    string $url,
    string $apiKey,
    ?array $payload = null
): array {

    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'x-goog-api-key: ' . $apiKey
        ],
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_TIMEOUT => 60,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_FOLLOWLOCATION => false
    ]);

    if ($payload !== null) {

        curl_setopt($ch, CURLOPT_POST, true);

        curl_setopt(
            $ch,
            CURLOPT_POSTFIELDS,
            json_encode(
                $payload,
                JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
            )
        );
    }

    $response = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);

    curl_close($ch);

    if ($response === false) {
        throw new RuntimeException($error);
    }

    return [
        'status' => $status,
        'body' => json_decode(
            $response,
            true,
            512,
            JSON_THROW_ON_ERROR
        )
    ];
}

try {

    // Fixed domain ID
    $id = 2;

    $stmt = $db->prepare("
        SELECT
            id,
            name,
            slug,
            ai_config,
            ai_api_key_encrypted
        FROM astro_domains
        WHERE id = ?
        LIMIT 1
    ");

    $stmt->execute([$id]);

    $domain = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$domain) {
        throw new RuntimeException(
            'Astro domain ID 2 not found.'
        );
    }

    $ai = json_decode(
        $domain['ai_config'],
        true,
        32,
        JSON_THROW_ON_ERROR
    );

    $provider = trim($ai['provider'] ?? '');
    $baseUrl = rtrim(
        trim($ai['base_url'] ?? ''),
        '/'
    );

    $savedModel = preg_replace(
        '~^models/~',
        '',
        trim($ai['model'] ?? '')
    );

    if (strcasecmp($provider, 'Gemini') !== 0) {
        throw new RuntimeException(
            'This test page supports Gemini only.'
        );
    }

    // Prevent sending the API key to an untrusted URL
    if (!in_array($baseUrl, [
        'https://generativelanguage.googleapis.com/v1beta',
        'https://generativelanguage.googleapis.com/v1'
    ], true)) {
        throw new RuntimeException(
            'Invalid Gemini Base URL.'
        );
    }

    if (
        empty($savedModel) ||
        !preg_match('/^[a-zA-Z0-9._-]+$/', $savedModel)
    ) {
        throw new RuntimeException(
            'Invalid saved model.'
        );
    }

    if (empty($domain['ai_api_key_encrypted'])) {
        throw new RuntimeException(
            'API key is not configured.'
        );
    }

    $apiKey = decryptAstroApiKey(
        (string)$domain['ai_api_key_encrypted']
    );

    if (empty($apiKey)) {
        throw new RuntimeException(
            'API key decryption failed.'
        );
    }

    echo "AARADHANAI - ASTRO API TEST\n";
    echo "========================================\n\n";

    echo "Domain ID    : " . $domain['id'] . "\n";
    echo "Domain Name  : " . $domain['name'] . "\n";
    echo "Slug         : " . $domain['slug'] . "\n";
    echo "Provider     : " . $provider . "\n";
    echo "Base URL     : " . $baseUrl . "\n";
    echo "Saved Model  : " . $savedModel . "\n";
    echo "Decryption   : SUCCESS\n\n";

    /*
    |--------------------------------------------------------------------------
    | STEP 1: API Connection & Available Models
    |--------------------------------------------------------------------------
    */

    echo "STEP 1: API CONNECTION TEST\n";
    echo "----------------------------------------\n";

    $availableModels = [];
    $pageToken = '';
    $pageCount = 0;

    do {

        $params = [
            'pageSize' => 100
        ];

        if ($pageToken !== '') {
            $params['pageToken'] = $pageToken;
        }

        $url = $baseUrl . '/models?' .
            http_build_query($params);

        $result = geminiTestRequest(
            $url,
            $apiKey
        );

        if ($pageCount === 0) {
            echo "HTTP Status: " .
                $result['status'] . "\n";
        }

        if ($result['status'] !== 200) {

            throw new RuntimeException(
                $result['body']['error']['message']
                ?? 'Gemini API connection failed.'
            );
        }

        foreach (
            $result['body']['models'] ?? [] as $model
        ) {

            $methods =
                $model['supportedGenerationMethods'] ?? [];

            if (!in_array(
                'generateContent',
                $methods,
                true
            )) {
                continue;
            }

            $modelId = preg_replace(
                '~^models/~',
                '',
                $model['name'] ?? ''
            );

            if ($modelId !== '') {
                $availableModels[] = $modelId;
            }
        }

        $pageToken =
            $result['body']['nextPageToken'] ?? '';

        $pageCount++;

    } while ($pageToken !== '' && $pageCount < 20);

    $availableModels = array_values(
        array_unique($availableModels)
    );

    echo "API KEY STATUS: VALID\n";
    echo "CONNECTION: SUCCESS\n\n";

    /*
    |--------------------------------------------------------------------------
    | STEP 2: Available Generation Models
    |--------------------------------------------------------------------------
    */

    echo "STEP 2: AVAILABLE GENERATION MODELS\n";
    echo "----------------------------------------\n";

    foreach ($availableModels as $modelId) {

        echo $modelId;

        if ($modelId === $savedModel) {
            echo " [CURRENT SAVED MODEL]";
        }

        echo "\n";
    }

    echo "\nTotal Models: " .
        count($availableModels) . "\n\n";

    /*
    |--------------------------------------------------------------------------
    | STEP 3: Saved Model Verification
    |--------------------------------------------------------------------------
    */

    echo "STEP 3: SAVED MODEL VERIFICATION\n";
    echo "----------------------------------------\n";

    echo "Saved Model: " . $savedModel . "\n";

    if (!in_array(
        $savedModel,
        $availableModels,
        true
    )) {

        echo "MODEL STATUS: NOT FOUND IN MODEL LIST\n";

        if ($pageToken !== '') {
            echo "Model listing is incomplete.\n";
        }

        echo "Attempting direct generation test.\n\n";

    } else {

        echo "MODEL STATUS: AVAILABLE\n\n";
    }

    /*
    |--------------------------------------------------------------------------
    | STEP 4: Actual AI Generation Test
    |--------------------------------------------------------------------------
    */

    echo "STEP 4: AI GENERATION TEST\n";
    echo "----------------------------------------\n";

    $generateUrl = $baseUrl .
        '/models/' .
        rawurlencode($savedModel) .
        ':generateContent';

    $payload = [

        'contents' => [
            [
                'role' => 'user',
                'parts' => [
                    [
                        'text' => 'Reply only with: AARADHANAI API connection successful.'
                    ]
                ]
            ]
        ],

        'generationConfig' => [
            'temperature' => 0.1,
            'maxOutputTokens' => 512
        ]
    ];

    $generation = geminiTestRequest(
        $generateUrl,
        $apiKey,
        $payload
    );

    echo "HTTP Status: " .
        $generation['status'] . "\n";

    if ($generation['status'] !== 200) {

        throw new RuntimeException(
            $generation['body']['error']['message']
            ?? 'AI generation failed.'
        );
    }

    $generatedText = '';

    foreach (
        $generation['body']['candidates'][0]
        ['content']['parts'] ?? [] as $part
    ) {

        if (!empty($part['thought'])) {
            continue;
        }

        $generatedText .= $part['text'] ?? '';
    }

    if (trim($generatedText) === '') {

        throw new RuntimeException(
            'API returned no generated text.'
        );
    }

    echo "GENERATION STATUS: SUCCESS\n\n";

    echo "AI RESPONSE:\n";
    echo trim($generatedText) . "\n\n";

    /*
    |--------------------------------------------------------------------------
    | Final Result
    |--------------------------------------------------------------------------
    */

    echo "========================================\n";
    echo "FINAL RESULT\n";
    echo "========================================\n\n";

    echo "Database Connection : SUCCESS\n";
    echo "Domain ID 2         : SUCCESS\n";
    echo "API Key Decryption  : SUCCESS\n";
    echo "Gemini Connection   : SUCCESS\n";
    echo "Model Generation    : SUCCESS\n\n";

    echo "ALL TESTS PASSED SUCCESSFULLY.\n";

} catch (Throwable $e) {

    $message = $e->getMessage();

    if ($apiKey !== '') {
        $message = str_replace(
            $apiKey,
            '[REDACTED]',
            $message
        );
    }

    echo "\n========================================\n";
    echo "TEST FAILED\n";
    echo "========================================\n\n";
    echo "ERROR: " . $message . "\n";
}