# Speech Translator System

A complete, beginner-friendly Speech Translator web application built with **PHP 8.2+**, **MySQL (PDO)**, **HTML5/CSS3**, **Bootstrap 5**, and **JavaScript (Fetch API, Web Speech API, SpeechSynthesis API)**.

## Features
- **User Authentication**: Registration, Login, Logout, Show/Hide Password, `password_hash()` / `password_verify()`, Session Management, and Profile Management.
- **Speech Recognition**: Record speech from your microphone, edit recognized text, and handle microphone/permission errors.
- **Language Translation**: Supports English, Malay, Chinese, Japanese, Korean, French, Spanish, and Arabic, with Swap Languages and Copy to Clipboard.
- **Text-to-Speech**: Play/Stop spoken translation with selectable voices, speed control, and volume control.
- **Translation History & Dashboard**: View total translations, most frequent target languages, recent activity, search history, and delete records.

## Installation & Setup (XAMPP)

1. **Place the Project in `htdocs`**:
   Ensure the folder is located at `c:\xampp\htdocs\Speech_Translator`.

2. **Start Apache and MySQL**:
   Open the **XAMPP Control Panel** and click **Start** on both **Apache** and **MySQL**.

3. **Import the Database**:
   - Open `http://localhost/phpmyadmin` in your browser.
   - Click **Import** (or **SQL**), select `database/speech_translator.sql`, and click **Go**.
   - This creates the `speech_translator` database with the `users` and `translations` tables.

4. **Configure Database & API Keys (`config/config.php`)**:
   - Default XAMPP MySQL credentials (`root` with empty password) are already configured.
   - **Translation API**:
     - By default, the app uses the **MyMemory Translation API** (`TRANSLATION_PROVIDER = 'mymemory'`), which works **without an API key** for standard usage.
     - Optionally, to use **Google Cloud Translation API**, set `TRANSLATION_PROVIDER` to `'google'` and add your `GOOGLE_TRANSLATE_API_KEY` in `config/config.php`.

5. **Run the Application**:
   Open your browser (Google Chrome or Microsoft Edge recommended for Web Speech API) and navigate to:
   `http://localhost/Speech_Translator/register.php`
