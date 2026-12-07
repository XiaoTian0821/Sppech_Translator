/**
 * Speech Translator Frontend Logic
 * - Module 2: Speech Recognition (Web Speech API)
 * - Module 3: Language Translation (Fetch API -> api/translate.php), Swap, Copy
 * - Module 4: Text-to-Speech (Web SpeechSynthesis API)
 */
document.addEventListener('DOMContentLoaded', () => {
    const baseUrl = window.APP_BASE_URL || '/Speech_Translator';
    const languages = window.SUPPORTED_LANGUAGES || {};

    // Elements
    const statusAlert = document.getElementById('statusAlert');
    const sourceLangSelect = document.getElementById('sourceLanguage');
    const targetLangSelect = document.getElementById('targetLanguage');
    const swapBtn = document.getElementById('swapLanguagesBtn');

    const sourceText = document.getElementById('sourceText');
    const translatedText = document.getElementById('translatedText');
    const startRecordBtn = document.getElementById('startRecordBtn');
    const stopRecordBtn = document.getElementById('stopRecordBtn');
    const clearSourceBtn = document.getElementById('clearSourceBtn');
    const recordingBadge = document.getElementById('recordingBadge');

    const translateBtn = document.getElementById('translateBtn');
    const copyBtn = document.getElementById('copyBtn');

    const voiceSelect = document.getElementById('voiceSelect');
    const speechRate = document.getElementById('speechRate');
    const rateValue = document.getElementById('rateValue');
    const speechVolume = document.getElementById('speechVolume');
    const volumeValue = document.getElementById('volumeValue');
    const playSpeechBtn = document.getElementById('playSpeechBtn');
    const stopSpeechBtn = document.getElementById('stopSpeechBtn');

    // Helper: Show Alert
    function showAlert(message, type = 'danger') {
        statusAlert.textContent = message;
        statusAlert.className = `alert alert-${type}`;
        statusAlert.classList.remove('d-none');
    }

    function hideAlert() {
        statusAlert.classList.add('d-none');
    }

    // ==========================================
    // MODULE 2: SPEECH RECOGNITION
    // ==========================================
    const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
    let recognition = null;
    let isStarting = false;
    let isRecording = false;

    if (!SpeechRecognition) {
        startRecordBtn.disabled = true;
        showAlert('Speech Recognition is not supported in this browser. Please use Google Chrome or Microsoft Edge, or type your text manually.', 'warning');
    } else {
        try {
            recognition = new SpeechRecognition();
            recognition.continuous = true;
            recognition.interimResults = true;

            recognition.onstart = () => {
                isStarting = false;
                isRecording = true;
                stopRecordBtn.disabled = false;
                recordingBadge.textContent = 'Listening...';
                hideAlert();
            };

            recognition.onresult = (event) => {
                let finalTranscript = '';
                for (let i = 0; i < event.results.length; i++) {
                    finalTranscript += event.results[i][0].transcript;
                }
                sourceText.value = finalTranscript;
            };

            recognition.onerror = (event) => {
                let msg = 'Speech recognition error: ' + event.error;
                if (event.error === 'not-allowed' || event.error === 'service-not-allowed') {
                    msg = 'Microphone access was denied. Please allow microphone permissions in your browser settings.';
                } else if (event.error === 'no-speech') {
                    msg = 'No speech was detected. Please try speaking again.';
                } else if (event.error === 'audio-capture') {
                    msg = 'No microphone was found. Please check your audio input device.';
                }
                showAlert(msg, 'danger');
                resetRecordingUI();
            };

            recognition.onend = () => {
                resetRecordingUI();
            };
        } catch (err) {
            startRecordBtn.disabled = true;
            showAlert('Speech recognition could not be initialized in this browser. Please use Google Chrome or Microsoft Edge, or type your text manually.', 'warning');
        }
    }

    function resetRecordingUI() {
        isStarting = false;
        isRecording = false;
        if (SpeechRecognition) {
            startRecordBtn.disabled = false;
        }
        startRecordBtn.classList.remove('recording-pulse');
        stopRecordBtn.disabled = true;
        recordingBadge.classList.add('d-none');
        recordingBadge.textContent = 'Listening...';
    }

    startRecordBtn.addEventListener('click', () => {
        if (!recognition || isStarting || isRecording) return;
        const selectedOption = sourceLangSelect.options[sourceLangSelect.selectedIndex];
        recognition.lang = selectedOption.getAttribute('data-stt') || 'en-US';
        isStarting = true;
        startRecordBtn.disabled = true;
        startRecordBtn.classList.add('recording-pulse');
        recordingBadge.textContent = 'Starting...';
        recordingBadge.classList.remove('d-none');
        showAlert('Requesting microphone access...', 'info');
        try {
            recognition.start();
        } catch (err) {
            resetRecordingUI();
            showAlert('Could not start recording: ' + err.message, 'danger');
        }
    });

    stopRecordBtn.addEventListener('click', () => {
        if (recognition && isRecording) {
            recognition.stop();
        }
    });

    clearSourceBtn.addEventListener('click', () => {
        sourceText.value = '';
        translatedText.value = '';
        hideAlert();
    });

    // ==========================================
    // MODULE 3: LANGUAGE TRANSLATION & CONTROLS
    // ==========================================
    swapBtn.addEventListener('click', () => {
        const tempLang = sourceLangSelect.value;
        sourceLangSelect.value = targetLangSelect.value;
        targetLangSelect.value = tempLang;

        const tempText = sourceText.value;
        sourceText.value = translatedText.value;
        translatedText.value = tempText;

        populateVoices();
    });

    translateBtn.addEventListener('click', async () => {
        const text = sourceText.value.trim();
        if (!text) {
            showAlert('Please speak or type some text to translate.', 'warning');
            return;
        }

        hideAlert();
        translateBtn.disabled = true;
        translateBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Translating...';

        try {
            const response = await fetch(`${baseUrl}/api/translate.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    text: text,
                    source_language: sourceLangSelect.value,
                    target_language: targetLangSelect.value,
                }),
            });

            const data = await response.json();

            if (!response.ok || !data.success) {
                showAlert(data.error || 'Translation failed.', 'danger');
            } else {
                translatedText.value = data.translated_text;
            }
        } catch (err) {
            showAlert('Network error while translating. Please try again.', 'danger');
        } finally {
            translateBtn.disabled = false;
            translateBtn.innerHTML = '<i class="bi bi-translate me-1"></i> Translate Now';
        }
    });

    copyBtn.addEventListener('click', async () => {
        const text = translatedText.value.trim();
        if (!text) return;

        try {
            await navigator.clipboard.writeText(text);
            const originalHtml = copyBtn.innerHTML;
            copyBtn.innerHTML = '<i class="bi bi-check2 me-1"></i> Copied!';
            copyBtn.classList.replace('btn-outline-secondary', 'btn-success');
            setTimeout(() => {
                copyBtn.innerHTML = originalHtml;
                copyBtn.classList.replace('btn-success', 'btn-outline-secondary');
            }, 2000);
        } catch (err) {
            showAlert('Failed to copy text to clipboard.', 'warning');
        }
    });

    // ==========================================
    // MODULE 4: TEXT-TO-SPEECH
    // ==========================================
    const synth = window.speechSynthesis;
    let availableVoices = [];

    function populateVoices() {
        if (!synth) return;
        availableVoices = synth.getVoices();
        const targetLangCode = targetLangSelect.value;
        const targetBcp47 = (languages[targetLangCode] && languages[targetLangCode].tts) || targetLangCode;
        const langPrefix = targetBcp47.split('-')[0].toLowerCase();

        voiceSelect.innerHTML = '<option value="">Default System Voice</option>';

        // Prioritize voices matching the target language
        const matchingVoices = availableVoices.filter(v => v.lang.toLowerCase().startsWith(langPrefix));
        const otherVoices = availableVoices.filter(v => !v.lang.toLowerCase().startsWith(langPrefix));

        matchingVoices.forEach((voice) => {
            const opt = document.createElement('option');
            opt.value = voice.name;
            opt.textContent = `${voice.name} (${voice.lang})`;
            voiceSelect.appendChild(opt);
        });

        if (matchingVoices.length > 0 && otherVoices.length > 0) {
            const divider = document.createElement('option');
            divider.disabled = true;
            divider.textContent = '── Other Voices ──';
            voiceSelect.appendChild(divider);
        }

        otherVoices.forEach((voice) => {
            const opt = document.createElement('option');
            opt.value = voice.name;
            opt.textContent = `${voice.name} (${voice.lang})`;
            voiceSelect.appendChild(opt);
        });
    }

    if (synth) {
        populateVoices();
        if (synth.onvoiceschanged !== undefined) {
            synth.onvoiceschanged = populateVoices;
        }
    }

    targetLangSelect.addEventListener('change', populateVoices);

    speechRate.addEventListener('input', () => {
        rateValue.textContent = parseFloat(speechRate.value).toFixed(1);
    });

    speechVolume.addEventListener('input', () => {
        volumeValue.textContent = Math.round(parseFloat(speechVolume.value) * 100);
    });

    playSpeechBtn.addEventListener('click', () => {
        if (!synth) {
            showAlert('Text-to-Speech is not supported in this browser.', 'warning');
            return;
        }

        const text = translatedText.value.trim();
        if (!text) {
            showAlert('There is no translated text to play.', 'warning');
            return;
        }

        synth.cancel();

        const utterance = new SpeechSynthesisUtterance(text);
        const targetLangCode = targetLangSelect.value;
        utterance.lang = (languages[targetLangCode] && languages[targetLangCode].tts) || 'en-US';
        utterance.rate = parseFloat(speechRate.value);
        utterance.volume = parseFloat(speechVolume.value);

        const selectedVoiceName = voiceSelect.value;
        if (selectedVoiceName) {
            const chosen = availableVoices.find(v => v.name === selectedVoiceName);
            if (chosen) utterance.voice = chosen;
        }

        utterance.onerror = () => {
            showAlert('An error occurred during speech playback.', 'danger');
        };

        synth.speak(utterance);
    });

    stopSpeechBtn.addEventListener('click', () => {
        if (synth) {
            synth.cancel();
        }
    });
});
