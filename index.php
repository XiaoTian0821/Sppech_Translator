<?php
require_once __DIR__ . '/includes/auth_check.php';
requireAuth();

$languages = SUPPORTED_LANGUAGES;
$pageTitle = 'Speech Translator';
$extraScripts = ['translator.js'];
require_once __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-10">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
            <div>
                <h2 class="fw-bold mb-0"><i class="bi bi-translate text-primary me-2"></i>Speech Translator</h2>
                <p class="text-muted small mb-0">Speak into your microphone, edit if needed, translate, and listen to the result.</p>
            </div>
            <a href="<?= BASE_URL ?>/history.php" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-clock-history me-1"></i> View History
            </a>
        </div>

        <!-- Status / Error Alert -->
        <div id="statusAlert" class="alert d-none" role="alert"></div>

        <div class="card shadow-sm">
            <div class="card-body p-4">
                <!-- Language Selection Row -->
                <div class="row g-2 align-items-end mb-4">
                    <div class="col-md-5">
                        <label for="sourceLanguage" class="form-label fw-semibold">Source Language</label>
                        <select id="sourceLanguage" class="form-select">
                            <?php foreach ($languages as $code => $lang): ?>
                                <option value="<?= e($code) ?>" data-stt="<?= e($lang['stt']) ?>" <?= $code === 'en' ? 'selected' : '' ?>>
                                    <?= e($lang['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-2 text-center">
                        <button type="button" id="swapLanguagesBtn" class="btn btn-outline-primary w-100" title="Swap Languages">
                            <i class="bi bi-arrow-left-right"></i> <span class="d-md-none">Swap</span>
                        </button>
                    </div>

                    <div class="col-md-5">
                        <label for="targetLanguage" class="form-label fw-semibold">Target Language</label>
                        <select id="targetLanguage" class="form-select">
                            <?php foreach ($languages as $code => $lang): ?>
                                <option value="<?= e($code) ?>" data-tts="<?= e($lang['tts']) ?>" <?= $code === 'ms' ? 'selected' : '' ?>>
                                    <?= e($lang['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- Speech & Translation Text Areas -->
                <div class="row g-4">
                    <!-- Source / Speech Recognition -->
                    <div class="col-md-6">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label for="sourceText" class="form-label fw-semibold mb-0">Recognized Speech / Input</label>
                            <span id="recordingBadge" class="badge bg-danger d-none">
                                <i class="bi bi-record-circle me-1"></i>Listening...
                            </span>
                        </div>

                        <textarea id="sourceText" class="form-control translator-textarea mb-3" placeholder="Click 'Start Recording' and speak, or type text here..."></textarea>

                        <div class="d-flex flex-wrap gap-2">
                            <button type="button" id="startRecordBtn" class="btn btn-danger">
                                <i class="bi bi-mic-fill me-1"></i> Start Recording
                            </button>
                            <button type="button" id="stopRecordBtn" class="btn btn-secondary" disabled>
                                <i class="bi bi-stop-circle-fill me-1"></i> Stop Recording
                            </button>
                            <button type="button" id="clearSourceBtn" class="btn btn-outline-secondary ms-auto" title="Clear text">
                                <i class="bi bi-x-lg"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Target / Translated Text -->
                    <div class="col-md-6">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label for="translatedText" class="form-label fw-semibold mb-0">Translated Text</label>
                            <button type="button" id="copyBtn" class="btn btn-sm btn-outline-secondary" title="Copy translated text">
                                <i class="bi bi-clipboard me-1"></i> Copy
                            </button>
                        </div>

                        <textarea id="translatedText" class="form-control translator-textarea bg-light mb-3" placeholder="Translation will appear here..." readonly></textarea>

                        <!-- Translate Action -->
                        <div class="d-grid mb-3">
                            <button type="button" id="translateBtn" class="btn btn-primary fw-semibold">
                                <i class="bi bi-translate me-1"></i> Translate Now
                            </button>
                        </div>
                    </div>
                </div>

                <hr class="my-4">

                <!-- Text-to-Speech Controls -->
                <div class="bg-light rounded p-3 border">
                    <h6 class="fw-bold mb-3"><i class="bi bi-volume-up-fill text-primary me-2"></i>Text-to-Speech Controls</h6>
                    <div class="row g-3 align-items-center">
                        <div class="col-md-4">
                            <label for="voiceSelect" class="form-label small fw-semibold mb-1">Voice</label>
                            <select id="voiceSelect" class="form-select form-select-sm">
                                <option value="">Default System Voice</option>
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label for="speechRate" class="form-label small fw-semibold mb-1">
                                Speed: <span id="rateValue">1.0</span>x
                            </label>
                            <input type="range" class="form-range" id="speechRate" min="0.5" max="2.0" step="0.1" value="1.0">
                        </div>

                        <div class="col-md-3">
                            <label for="speechVolume" class="form-label small fw-semibold mb-1">
                                Volume: <span id="volumeValue">100</span>%
                            </label>
                            <input type="range" class="form-range" id="speechVolume" min="0" max="1" step="0.1" value="1.0">
                        </div>

                        <div class="col-md-2 d-flex gap-2">
                            <button type="button" id="playSpeechBtn" class="btn btn-success btn-sm flex-grow-1">
                                <i class="bi bi-play-fill"></i> Play
                            </button>
                            <button type="button" id="stopSpeechBtn" class="btn btn-outline-danger btn-sm flex-grow-1">
                                <i class="bi bi-stop-fill"></i> Stop
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    window.APP_BASE_URL = <?= json_encode(BASE_URL) ?>;
    window.SUPPORTED_LANGUAGES = <?= json_encode($languages) ?>;
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
