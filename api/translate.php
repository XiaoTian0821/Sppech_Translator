<?php
/**
 * Translation API Endpoint
 * Translates text using MyMemory (default) or Google Cloud Translate,
 * then saves the record to the database for the logged-in user.
 */
require_once __DIR__ . '/../includes/auth_check.php';
requireAuthAPI();
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$text = trim($input['text'] ?? '');
$sourceLang = trim($input['source_language'] ?? '');
$targetLang = trim($input['target_language'] ?? '');

$supported = SUPPORTED_LANGUAGES;

if ($text === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Please enter or speak some text to translate.']);
    exit;
}

if (!isset($supported[$sourceLang]) || !isset($supported[$targetLang])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid source or target language selected.']);
    exit;
}

if ($sourceLang === $targetLang) {
    echo json_encode([
        'success'         => true,
        'translated_text' => $text,
    ]);
    exit;
}

$translatedText = '';
$errorMsg = '';

if (TRANSLATION_PROVIDER === 'google' && GOOGLE_TRANSLATE_API_KEY !== '') {
    // Google Cloud Translation API v2
    $url = 'https://translation.googleapis.com/language/translate/v2?key=' . urlencode(GOOGLE_TRANSLATE_API_KEY);
    $payload = json_encode([
        'q'      => $text,
        'source' => $sourceLang,
        'target' => $targetLang,
        'format' => 'text',
    ]);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_TIMEOUT        => 15,
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr = curl_error($ch);
    curl_close($ch);

    if ($curlErr || $httpCode !== 200) {
        $errorMsg = 'Google Translation API request failed.';
    } else {
        $data = json_decode($response, true);
        $translatedText = $data['data']['translations'][0]['translatedText'] ?? '';
        if ($translatedText === '') {
            $errorMsg = 'Empty translation returned from Google API.';
        }
    }
} else {
    // Default: MyMemory Free Translation API
    $params = [
        'q'        => $text,
        'langpair' => $sourceLang . '|' . $targetLang,
    ];
    if (MYMEMORY_EMAIL !== '') {
        $params['de'] = MYMEMORY_EMAIL;
    }

    $url = 'https://api.mymemory.translated.net/get?' . http_build_query($params);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 15,
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr = curl_error($ch);
    curl_close($ch);

    if ($curlErr || $httpCode !== 200) {
        $errorMsg = 'Translation service is currently unreachable. Please check your internet connection.';
    } else {
        $data = json_decode($response, true);
        if (isset($data['responseStatus']) && (int)$data['responseStatus'] === 200) {
            $translatedText = html_entity_decode($data['responseData']['translatedText'] ?? '', ENT_QUOTES, 'UTF-8');
        } else {
            $errorMsg = $data['responseDetails'] ?? 'Translation failed.';
        }
    }
}

if ($errorMsg !== '') {
    http_response_code(502);
    echo json_encode(['success' => false, 'error' => $errorMsg]);
    exit;
}

// Save translation to database
try {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare(
        'INSERT INTO translations (user_id, source_language, target_language, original_text, translated_text)
         VALUES (:user_id, :source_language, :target_language, :original_text, :translated_text)'
    );
    $stmt->execute([
        'user_id'         => $_SESSION['user_id'],
        'source_language' => $sourceLang,
        'target_language' => $targetLang,
        'original_text'   => $text,
        'translated_text' => $translatedText,
    ]);
} catch (PDOException $e) {
    error_log('Save Translation Error: ' . $e->getMessage());
    // Still return the translation even if DB logging fails
}

echo json_encode([
    'success'         => true,
    'translated_text' => $translatedText,
]);
