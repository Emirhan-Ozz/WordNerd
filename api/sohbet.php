<?php
define('WN_BACKGROUND', true);
require_once __DIR__ . '/../config.php';

$user = current_user();
if ($user === null) {
    json_response(['ok' => false, 'error' => 'err_auth'], 401);
}

function chat_room_from(array $src): array
{
    $room = (string)($src['room'] ?? '');
    $lang = (string)($src['lang'] ?? '');
    $key = chat_thread_key($room, $lang);
    if ($key === null) {
        json_response(['ok' => false, 'error' => 'err_bad_request'], 400);
    }
    return [$room, $lang, $key];
}

function chat_view(array $msgs, array $user): array
{
    $avatars = [];
    foreach (users_by_names(array_values(array_unique(array_column($msgs, 'u')))) as $u) {
        $avatars[$u['username']] = avatar_of($u);
    }
    $admin = $user['role'] === 'admin';
    return array_map(fn($m) => [
        'id'     => $m['id'],
        'u'      => $m['u'],
        'avatar' => $avatars[$m['u']] ?? avatar_of([]),
        't'      => $m['t'],
        'gif'    => $m['gif'],
        'sp'     => !empty($m['sp']),
        'at'     => $m['at'],
        'mine'   => $m['u'] === $user['username'],
        'del'    => $admin || $m['u'] === $user['username'],
    ], $msgs);
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    session_write_close();
    [$room, $lang, $key] = chat_room_from($_GET);
    $after = max(0, (int)($_GET['after'] ?? 0));
    $msgs = chat_messages($key, $after);
    if ($after === 0) {
        $msgs = array_slice($msgs, -80);
    }
    $out = ['ok' => true, 'messages' => chat_view($msgs, $user), 'deleted' => chat_deleted($key),
            'canPost' => !is_guest($user)];
    if ($room === 'daily') {
        $out['solved'] = find_daily_score($user['username'], $lang, date('Y-m-d')) !== null;
        $out['date'] = date('Y-m-d');
    }
    json_response($out);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'err_method'], 405);
}
if (!check_csrf()) {
    json_response(['ok' => false, 'error' => 'err_csrf'], 403);
}
$in = json_decode(file_get_contents('php://input'), true);
if (!is_array($in)) {
    json_response(['ok' => false, 'error' => 'err_bad_request'], 400);
}
[$room, $lang, $key] = chat_room_from($in);

switch ($in['action'] ?? '') {
    case 'send':
        if ($room === 'daily' && find_daily_score($user['username'], $lang, date('Y-m-d')) === null) {
            json_response(['ok' => false, 'error' => 'err_chat_solve_first']);
        }
        [$msg, $err] = chat_post($user, $key, (string)($in['text'] ?? ''), (string)($in['gif'] ?? ''), !empty($in['spoiler']), $lang);
        if ($err !== null) {
            json_response(['ok' => false, 'error' => $err]);
        }
        json_response(['ok' => true, 'message' => chat_view([$msg], $user)[0]]);

    case 'delete':
        $ok = chat_delete($user, $key, (int)($in['id'] ?? 0));
        json_response(['ok' => $ok, 'error' => $ok ? null : 'err_bad_request']);

    default:
        json_response(['ok' => false, 'error' => 'err_bad_request'], 400);
}
