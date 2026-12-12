<?php
require_once __DIR__ . '/config.php';
$me = require_member();

$target = find_user(post_text('target'));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!check_csrf()) {
        flash('err_csrf', 'error');
    } elseif ($target === null) {
        flash('err_follow_user', 'error');
    } elseif ($target['username'] === $me['username']) {
        flash('err_follow_self', 'error');
    } else {
        set_follow($me['username'], $target['username'], post_text('action') === 'follow');
    }
}

// İstek hangi sayfadan geldiyse oraya dönülür; başka siteden gelen adres kabul edilmez.
$back = $_SERVER['HTTP_REFERER'] ?? '';
$host = $_SERVER['HTTP_HOST'] ?? '';
if ($back === '' || parse_url($back, PHP_URL_HOST) !== parse_url('http://' . $host, PHP_URL_HOST)) {
    $back = $target !== null ? 'profile.php?u=' . rawurlencode($target['username']) : 'search.php';
}
header('Location: ' . $back);
exit;
