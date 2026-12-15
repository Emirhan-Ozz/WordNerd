<?php
error_reporting(E_ALL);
ini_set('display_errors', '0'); // hatalar ekrana değil, sunucunun hata kaydına yazılır
ini_set('log_errors', '1');

date_default_timezone_set('Europe/Istanbul');

define('DATA_DIR',  __DIR__ . '/data');

// Sunucuya özel ayarlar (GitHub'a gönderilmez). Varsa buradaki ADMINS ve DEMO_USERS yerine oradakiler geçerli olur.
// Örnek: config.local.example.php
if (is_file(__DIR__ . '/config.local.php')) {
    require __DIR__ . '/config.local.php';
}

// Yönetici hesapları: 'kullanıcı adı' => password_hash çıktısı.
// Yeni yönetici eklemek için buraya bir satır ekle; hesap ilk sayfa açılışında oluşur.
// Aynı adlı bir oyuncu varsa yönetici olur ve şifresi buradaki şifreye döner.
defined('ADMINS') || define('ADMINS', [
    'Encorist' => '$2y$12$6kM8FXI2Rlt.6d7MWf/AMeWyWufiNk3lDjQPocI8e.kD9IhnDdRLO',
]);

// Hazır deneme (demo) hesapları: rolü oyuncudur, şifresi buradaki şifrede sabit kalır.
// GoncaHocam / php7227
defined('DEMO_USERS') || define('DEMO_USERS', [
    'GoncaHocam' => '$2y$10$MG2m5XxI0FD9HTPdNrixpOYWrw7iYreMB60qQH/5.WEsHRHcrHDe2',
]);

define('LANGS',       ['tr', 'en']);
define('WORD_LENGTH', 5);
define('MODES',       ['daily', 'unlimited']);
define('MAX_GUESSES', 6);

define('CHALLENGE_FORMATS', ['bo1' => 1, 'bo3' => 3, 'bo5' => 5, 'endless' => 0]);
define('CHALLENGE_SIZES',   [2, 3]);

define('SESSION_LIFETIME', 60 * 60 * 24 * 30);
define('IDLE_TIMEOUT', 60 * 30); // kullanıcı ya da yönetici 30 dakika hiçbir işlem yapmazsa oturumu kapanır
if (session_status() === PHP_SESSION_NONE) {
    $https = !in_array($_SERVER['HTTPS'] ?? '', ['', 'off'], true) || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    ini_set('session.gc_maxlifetime', (string)SESSION_LIFETIME);
    // Oturum güvenliği: oturum kimliği sadece çerezle taşınır (adres çubuğuna/linke asla eklenmez),
    // sunucunun üretmediği kimlikler kabul edilmez ve oturum dosyaları sitenin kendi korumalı klasöründe tutulur.
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cache_limiter', 'nocache');
    $sessionDir = DATA_DIR . '/sessions';
    if (is_dir($sessionDir) || @mkdir($sessionDir, 0700, true)) {
        session_save_path($sessionDir);
        ini_set('session.gc_probability', '1');
        ini_set('session.gc_divisor', '100');
    }
    session_name('WNSESSID'); // eski oturumlar geçersiz olur, herkes bir kez yeniden giriş yapar
    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'path'     => '/',
        'secure'   => $https, // site https ile açıldıysa çerez sadece https'te gönderilir
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
    // Kişiye özel sayfalar hiçbir ara sunucuda veya paylaşılan önbellekte saklanmasın.
    header('Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0');
    header('Vary: Cookie');
}

require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/storage.php';
require_once __DIR__ . '/includes/banned.php';
require_once __DIR__ . '/includes/words.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/game.php';
require_once __DIR__ . '/includes/scores.php';
require_once __DIR__ . '/includes/rewards.php';
require_once __DIR__ . '/includes/social.php';
require_once __DIR__ . '/includes/notifications.php';
require_once __DIR__ . '/includes/challenges.php';
require_once __DIR__ . '/includes/notebook.php';
require_once __DIR__ . '/includes/account.php';
require_once __DIR__ . '/includes/backup.php';
require_once __DIR__ . '/includes/dictionary.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/filters.php';

set_exception_handler(function (Throwable $ex): void {
    if ($ex instanceof StorageException) {
        show_storage_error($ex);
        return;
    }
    error_log((string)$ex);
    http_response_code(500);
    echo 'Beklenmeyen bir hata oluştu. Sayfayı yenileyip tekrar dene.';
});

sync_accounts();
