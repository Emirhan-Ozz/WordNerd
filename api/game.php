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

$lang = (string)($in['lang'] ?? '');
$mode = (string)($in['mode'] ?? '');

$challenge = null;
if ($mode === 'challenge') {
    $challenge = get_challenge((string)($in['challenge'] ?? ''));
    if ($challenge === null) {
        json_response(['ok' => false, 'error' => 'err_challenge_not_found'], 404);
    }
    if (!is_player($challenge, $user['username'])) {
        json_response(['ok' => false, 'error' => 'err_challenge_join', 'id' => $challenge['id']], 409);
    }
    $lang = $challenge['lang'];
} elseif (!in_array($lang, LANGS, true) || !in_array($mode, MODES, true)) {
    json_response(['ok' => false, 'error' => 'err_bad_request'], 400);
}
$key = $challenge !== null ? 'challenge_' . $challenge['id'] : game_key($mode, $lang);

switch ($in['action'] ?? '') {

    case 'start':
        if ($challenge !== null) {
            $game = start_challenge($user, $challenge);
            if ($game === null) {
                json_response(['ok' => false, 'error' => 'err_challenge_wait', 'id' => $challenge['id']], 409);
            }
            json_response(['ok' => true, 'state' => challenge_state($game, $user['username'])]);
        }
        $saved = (is_array($in['saved'] ?? null) && ($in['savedDate'] ?? '') === date('Y-m-d'))
            ? $in['saved'] : [];
        $state = start_game($user, $lang, $mode, !empty($in['hard']), $saved, !empty($in['new']));
        json_response(['ok' => true, 'state' => $state]);

    case 'guess':
        if (!isset($_SESSION['games'][$key])) {
            json_response(['ok' => false, 'error' => 'err_no_game'], 409);
        }
        $game = $_SESSION['games'][$key];

        if ($mode === 'daily' && $game['date'] !== date('Y-m-d')) {
            json_response(['ok' => false, 'error' => 'err_new_day'], 409);
        }

        $err = apply_guess($game, (string)($in['word'] ?? ''));
        if ($err !== null) {
            json_response(['ok' => false, 'error' => $err[0], 'params' => $err[1]]);
        }

        if ($challenge !== null && $game['status'] === 'playing') {
            record_live($challenge['id'], $user['username'], $game);
        }
        finish_if_needed($game, $user);
        $_SESSION['games'][$key] = $game;
        json_response(['ok' => true, 'state' => $challenge !== null ? challenge_state($game, $user['username']) : public_state($game)]);

    default:
        json_response(['ok' => false, 'error' => 'err_bad_request'], 400);
}
