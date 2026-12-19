<?php
define('WN_BACKGROUND', true);
require_once __DIR__ . '/../config.php';

$user = current_user();
if ($user === null) {
    json_response(['ok' => false, 'error' => 'err_auth'], 401);
}
session_write_close();

$id = get_text('id');
$c = get_challenge($id);
if ($c === null) {
    json_response(['ok' => false, 'error' => 'err_challenge_not_found'], 404);
}

function challenge_payload(array $c, string $name, string $roundParam): array
{
    $series = challenge_series($c);
    $next   = next_round($c, $series, $name);
    $mine   = $c['results'][$name] ?? [];

    $played = 0;
    foreach ($c['players'] as $p) {
        $played = max($played, count($c['results'][$p] ?? []), count($c['live'][$p] ?? []));
    }
    $round = $roundParam !== '' ? max(0, (int)$roundParam)
        : ($next ?? ($mine ? count($mine) - 1 : max(0, $played - 1)));

    $avatars = [];
    foreach (users_by_names($c['players']) as $u) {
        $avatars[$u['username']] = avatar_of($u);
    }

    $typing = typing_counts($c['id'], $round);
    $boards = [];
    foreach ($c['players'] as $p) {
        $result = $c['results'][$p][$round] ?? null;
        $words  = $c['live'][$p][$round] ?? ($result['words'] ?? []);
        $rows   = isset($c['answers'][$round]) ? array_map(fn($w) => evaluate_guess($w, $c['answers'][$round]), $words) : [];
        $boards[] = [
            'name'     => $p,
            'me'       => $p === $name,
            'avatar'   => $avatars[$p] ?? avatar_of([]),
            'wins'     => $series['wins'][$p] ?? 0,
            'rows'     => $rows,
            'status'   => $result !== null ? ($result['won'] ? 'won' : 'lost') : (has_forfeited($c, $p) ? 'forfeit' : ($rows ? 'playing' : 'waiting')),
            'attempts' => count($rows),
            'typing'   => $result === null && $p !== $name ? ($typing[$p] ?? 0) : 0,
        ];
    }

    return [
        'ok'       => true,
        'version'  => challenge_version($c),
        'ready'    => count($c['players']) >= $c['size'],
        'player'   => is_player($c, $name),
        'next'     => $next,
        'round'    => $round,
        'rounds'   => $series['length'],
        'finished' => $series['finished'],
        'winner'   => $series['winner'],
        'boards'   => $boards,
        'max'      => MAX_GUESSES,
        'length'   => WORD_LENGTH,
    ];
}

function live_fingerprint(): string
{
    clearstatcache();
    return (@md5_file(DATA_DIR . '/typing.json') ?: '') . (@md5_file(DATA_DIR . '/challenges.json') ?: '');
}

$name       = $user['username'];
$roundParam = get_text('round');
$since      = get_text('since');
$longPoll   = PHP_SAPI !== 'cli-server';

$data  = challenge_payload($c, $name, $roundParam);
$stamp = md5(json_encode($data));

if ($longPoll && $since === $stamp) {
    @set_time_limit(30);
    $deadline = microtime(true) + 12;
    $print = live_fingerprint();
    while (microtime(true) < $deadline) {
        usleep(120000);
        $now = live_fingerprint();
        if ($now === $print) {
            continue;
        }
        $print = $now;
        $fresh = get_challenge($id);
        if ($fresh === null) {
            break;
        }
        $data  = challenge_payload($fresh, $name, $roundParam);
        $stamp = md5(json_encode($data));
        if ($stamp !== $since) {
            break;
        }
    }
}

$data['stamp'] = $stamp;
$data['lp']    = $longPoll;
json_response($data);
