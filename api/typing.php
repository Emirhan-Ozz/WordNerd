<?php
// Meydan okumada oyuncu harf yazdıkça/sildikçe bu adrese kaç harf yazdığını bildirir.
// Rakipler sadece dolu kutuları görür; harflerin kendisi sunucuya hiç gönderilmez.
require_once __DIR__ . '/../config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'err_method'], 405);
}
$user = current_user();
if ($user === null) {
    json_response(['ok' => false, 'error' => 'err_auth'], 401);
}
if (!check_csrf()) {
    json_response(['ok' => false, 'error' => 'err_csrf'], 403);
}

$in = json_decode(file_get_contents('php://input'), true);
if (!is_array($in) || !is_string($in['id'] ?? null) || !is_int($in['round'] ?? null) || !is_int($in['n'] ?? null)) {
    json_response(['ok' => false, 'error' => 'err_bad_request'], 400);
}
$c = get_challenge($in['id']);
if ($c === null || !is_player($c, $user['username'])) {
    json_response(['ok' => false, 'error' => 'err_challenge_not_found'], 404);
}

set_typing($c['id'], $user['username'], max(0, $in['round']), max(0, min(WORD_LENGTH, $in['n'])));
json_response(['ok' => true]);
