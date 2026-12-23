<?php
/**
 * KONFIGURASI MYNIKAH AI ASSISTANT (Google Gemini API)
 *
 * Cara aktifkan Google Gemini API:
 * 1. Dapatkan API key percuma di Google AI Studio: https://aistudio.google.com/apikey
 * 2. Masukkan key anda ke dalam pemboleh ubah persekitaran GEMINI_API_KEY
 *    ATAU gantikan nilai kosong '' di bawah dengan API key anda.
 *
 * Jika API key belum ditetapkan, chatbot akan menggunakan mod bantuan tempatan
 * berasaskan pengetahuan sistem MyNikah secara automatik.
 */

if (!defined('GEMINI_API_KEY')) {
    $envKey = getenv('GEMINI_API_KEY');
    define('GEMINI_API_KEY', ($envKey !== false && trim($envKey) !== '') ? trim($envKey) : '');
}

if (!defined('GEMINI_MODEL')) {
    $envModel = getenv('GEMINI_MODEL');
    define('GEMINI_MODEL', ($envModel !== false && trim($envModel) !== '') ? trim($envModel) : 'gemini-2.0-flash');
}

if (!defined('GEMINI_TIMEOUT_SECONDS')) {
    define('GEMINI_TIMEOUT_SECONDS', 20);
}

if (!function_exists('aiIsConfigured')) {
    function aiIsConfigured() {
        return defined('GEMINI_API_KEY') && trim((string)GEMINI_API_KEY) !== '';
    }
}
