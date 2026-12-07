<?php
/**
 * Application Configuration
 */

// Application Info
define('APP_NAME', 'Speech Translator');
define('BASE_URL', '/Speech_Translator');

// Database Configuration (XAMPP Defaults)
define('DB_HOST', 'localhost');
define('DB_NAME', 'speech_translator');
define('DB_USER', 'root');
define('DB_PASS', '123456');
define('DB_CHARSET', 'utf8mb4');

/**
 * Translation API Configuration
 *
 * By default, the system uses the free MyMemory Translation API (no API key required
 * for standard usage, up to 5000 chars/day).
 *
 * Optionally, you can configure Google Cloud Translation API by setting
 * TRANSLATION_PROVIDER to 'google' and providing your GOOGLE_TRANSLATE_API_KEY.
 */
define('TRANSLATION_PROVIDER', 'mymemory'); // Options: 'mymemory', 'google'
define('GOOGLE_TRANSLATE_API_KEY', '');     // Required only if TRANSLATION_PROVIDER === 'google'
define('MYMEMORY_EMAIL', '');               // Optional: increases MyMemory daily limit

// Supported Languages (Code => [Name, SpeechRecognition BCP-47, TTS BCP-47])
define('SUPPORTED_LANGUAGES', [
    'en' => ['name' => 'English',  'stt' => 'en-US', 'tts' => 'en-US'],
    'ms' => ['name' => 'Malay',    'stt' => 'ms-MY', 'tts' => 'ms-MY'],
    'zh' => ['name' => 'Chinese',  'stt' => 'zh-CN', 'tts' => 'zh-CN'],
    'ja' => ['name' => 'Japanese', 'stt' => 'ja-JP', 'tts' => 'ja-JP'],
    'ko' => ['name' => 'Korean',   'stt' => 'ko-KR', 'tts' => 'ko-KR'],
    'fr' => ['name' => 'French',   'stt' => 'fr-FR', 'tts' => 'fr-FR'],
    'es' => ['name' => 'Spanish',  'stt' => 'es-ES', 'tts' => 'es-ES'],
    'ar' => ['name' => 'Arabic',   'stt' => 'ar-SA', 'tts' => 'ar-SA'],
]);
