<?php
// Meydan okumanın canlı durumu. Sayfalar bunu birkaç saniyede bir sorar; böylece katılan oyuncular
// ve herkesin turdaki ilerlemesi sayfa yenilenmeden görünür. Başkalarının harfleri gönderilmez, sadece renkleri.
define('WN_BACKGROUND', true); // otomatik yoklama: oturum zaman aşımı sayacını sıfırlamaz
require_once __DIR__ . '/../config.php';

$user = current_user();
if ($user === null) {
    json_response(['ok' => false, 'error' => 'err_auth'], 401);
}
$c = get_challenge(get_text('id'));
if ($c === null) {
    json_response(['ok' => false, 'error' => 'err_challenge_not_found'], 404);
}

$name   = $user['username'];
$series = challenge_series($c);
$next   = next_round($c, $series, $name);
$mine   = $c['results'][$name] ?? [];

// Gösterilecek tur: istenen tur, yoksa bakanın sıradaki/son turu, o da yoksa en son oynanan tur.
$played = 0;
foreach ($c['players'] as $p) {
    $played = max($played, count($c['results'][$p] ?? []), count($c['live'][$p] ?? []));
}
$round = get_text('round') !== '' ? max(0, (int)get_text('round'))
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
        'status'   => $result !== null ? ($result['won'] ? 'won' : 'lost') : ($rows ? 'playing' : 'waiting'),
        'attempts' => count($rows),
        // Tur bitmediyse o an yazdığı harf sayısı (harfler gönderilmez).
        'typing'   => $result === null && $p !== $name ? ($typing[$p] ?? 0) : 0,
    ];
}

json_response([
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
]);
