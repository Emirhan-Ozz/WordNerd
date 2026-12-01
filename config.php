<?php
error_reporting(E_ALL);
ini_set('display_errors', '1');

date_default_timezone_set('Europe/Istanbul');

define('DATA_DIR',  __DIR__ . '/data');

define('LANGS',       ['tr', 'en']);
define('LENGTHS',     [5]);
define('MODES',       ['daily', 'unlimited']);
define('MAX_GUESSES', 6);

define('OWNER_USERNAME', 'Encorist');
define('OWNER_PASSWORD_HASH', '$2y$10$FsRvbiw1j2oVS8Tw6Kesnew2gKg5OYBPVR7H7xmva8gPC2uIKfOLW');

define('SESSION_LIFETIME', 60 * 60 * 24 * 30);
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.gc_maxlifetime', (string)SESSION_LIFETIME);
    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/storage.php';
require_once __DIR__ . '/includes/words.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/game.php';
require_once __DIR__ . '/includes/scores.php';
require_once __DIR__ . '/includes/rewards.php';
require_once __DIR__ . '/includes/social.php';
require_once __DIR__ . '/includes/notifications.php';
require_once __DIR__ . '/includes/challenges.php';
require_once __DIR__ . '/includes/account.php';
require_once __DIR__ . '/includes/backup.php';
require_once __DIR__ . '/includes/dictionary.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/filters.php';

ensure_owner();
