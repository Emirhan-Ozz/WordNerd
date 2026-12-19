<?php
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
if (!is_array($in)) {
    json_response(['ok' => false, 'error' => 'err_bad_request'], 400);
}

$run = $_SESSION['timed'] ?? null;
if ($run !== null && ($run['v'] ?? 1) !== 2) {
    $run = null;
}

switch ($in['action'] ?? '') {
    case 'start':
        $lang = (string)($in['lang'] ?? '');
        $minutes = (int)($in['minutes'] ?? 0);
        if (!in_array($lang, LANGS, true) || !in_array($minutes, TIMED_MINUTES, true)) {
            json_response(['ok' => false, 'error' => 'err_bad_request'], 400);
        }
        $run = timed_start($lang, $minutes);
        break;

    case 'state':
        if ($run === null) {
            json_response(['ok' => true, 'state' => null]);
        }
        break;

    case 'guess':
        if ($run === null) {
            json_response(['ok' => false, 'error' => 'err_no_game'], 409);
        }
        $err = timed_guess($run, (string)($in['word'] ?? ''));
        if ($err !== null) {
            $_SESSION['timed'] = $run;
            json_response(['ok' => false, 'error' => $err[0], 'params' => $err[1]]);
        }
        break;

    case 'finish':
        if ($run === null) {
            json_response(['ok' => false, 'error' => 'err_no_game'], 409);
        }
        if (!timed_expired($run, -1)) {
            json_response(['ok' => false, 'error' => 'err_timed_running'], 409);
        }
        $run['status'] = 'finished';
        break;

    default:
        json_response(['ok' => false, 'error' => 'err_bad_request'], 400);
}

if ($run['status'] === 'playing' && timed_expired($run, TIMED_GRACE)) {
    $run['status'] = 'finished';
}
if ($run['status'] === 'finished') {
    timed_finish($run, $user);
}
$state = timed_state($run);
$run['completed'] = null;
$_SESSION['timed'] = $run;
if ($run['status'] === 'finished') {
    $state['best'] = is_guest($user) ? null : timed_best($user['username'], $run['minutes']);
}
json_response(['ok' => true, 'state' => $state]);
