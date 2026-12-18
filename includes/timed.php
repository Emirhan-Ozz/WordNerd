<?php
const TIMED_GRACE = 2;

function timed_new_word(array $run): string
{
    $used = array_column($run['done'], 'answer');
    $word = random_word($run['lang']);
    for ($try = 0; $try < 20 && in_array($word, $used, true); $try++) {
        $word = random_word($run['lang']);
    }
    return $word;
}

function timed_start(string $lang, int $minutes): array
{
    $run = [
        'lang'    => $lang,
        'minutes' => $minutes,
        'started' => microtime(true),
        'ends'    => microtime(true) + $minutes * 60,
        'rows'    => [],
        'done'    => [],
        'guesses' => 0,
        'status'  => 'playing',
        'saved'   => false,
    ];
    $run['answer'] = timed_new_word($run);
    return $run;
}

function timed_expired(array $run, int $grace = 0): bool
{
    return microtime(true) > $run['ends'] + $grace;
}

function timed_guess(array &$run, string $word): ?array
{
    if ($run['status'] !== 'playing') {
        return ['err_finished', []];
    }
    if (timed_expired($run, TIMED_GRACE)) {
        $run['status'] = 'finished';
        return null;
    }
    $game = ['lang' => $run['lang'], 'mode' => 'timed', 'hard' => false, 'answer' => $run['answer'], 'rows' => $run['rows'], 'status' => 'playing'];
    $err = apply_guess($game, $word);
    if ($err !== null) {
        return $err;
    }
    $run['guesses']++;
    $run['rows'] = $game['rows'];
    $run['completed'] = null;
    if ($game['status'] !== 'playing') {
        $run['done'][] = ['answer' => $run['answer'], 'won' => $game['status'] === 'won', 'attempts' => count($game['rows'])];
        $run['completed'] = ['answer' => $run['answer'], 'won' => $game['status'] === 'won', 'rows' => $game['rows']];
        $run['answer'] = timed_new_word($run);
        $run['rows'] = [];
    }
    if (timed_expired($run)) {
        $run['status'] = 'finished';
    }
    return null;
}

function timed_solved(array $run): int
{
    return count(array_filter($run['done'], fn($d) => $d['won']));
}

function timed_finish(array &$run, array $user): void
{
    $run['status'] = 'finished';
    if ($run['saved'] || is_guest($user)) {
        return;
    }
    $all = read_json('timed.json');
    $all[] = [
        'id'         => bin2hex(random_bytes(6)),
        'username'   => $user['username'],
        'lang'       => $run['lang'],
        'minutes'    => $run['minutes'],
        'solved'     => timed_solved($run),
        'guesses'    => $run['guesses'],
        'words'      => count($run['done']),
        'date'       => date('Y-m-d'),
        'created_at' => date('c'),
    ];
    write_json('timed.json', $all);
    $run['saved'] = true;
}

function timed_state(array $run): array
{
    $state = [
        'lang'      => $run['lang'],
        'minutes'   => $run['minutes'],
        'remaining' => max(0, (int)round(($run['ends'] - microtime(true)) * 1000)),
        'length'    => WORD_LENGTH,
        'max'       => MAX_GUESSES,
        'rows'      => $run['rows'],
        'solved'    => timed_solved($run),
        'words'     => count($run['done']),
        'status'    => $run['status'],
        'completed' => $run['completed'] ?? null,
    ];
    if ($run['status'] === 'finished') {
        $state['done'] = $run['done'];
        if ($run['rows']) {
            $state['unfinished'] = $run['answer'];
        }
    }
    return $state;
}

function timed_scores(array $f): array
{
    [$from, $to] = period_range($f['period'] ?? '');
    $from = $f['from'] ?? $from;
    $to   = $f['to'] ?? $to;
    return array_values(array_filter(read_json('timed.json'), function ($s) use ($f, $from, $to) {
        return (empty($f['username']) || $s['username'] === $f['username'])
            && (!isset($f['usernames']) || in_array($s['username'], $f['usernames'], true))
            && (empty($f['lang']) || $s['lang'] === $f['lang'])
            && (empty($f['minutes']) || (int)$s['minutes'] === (int)$f['minutes'])
            && in_range($s['date'], $from, $to);
    }));
}

function timed_leaderboard(array $f): array
{
    $table = [];
    foreach (timed_scores($f) as $s) {
        $u = $s['username'];
        $table[$u] ??= ['username' => $u, 'best' => 0, 'best_guesses' => PHP_INT_MAX, 'runs' => 0, 'total' => 0];
        $row = &$table[$u];
        $row['runs']++;
        $row['total'] += $s['solved'];
        if ($s['solved'] > $row['best'] || ($s['solved'] === $row['best'] && $s['guesses'] < $row['best_guesses'])) {
            $row['best'] = $s['solved'];
            $row['best_guesses'] = $s['guesses'];
        }
        unset($row);
    }
    $users = users_indexed();
    foreach ($table as $name => &$row) {
        $row['avg'] = round($row['total'] / $row['runs'], 1);
        $row['avatar'] = avatar_of($users[$name] ?? []);
        $row['title'] = $row['avatar']['title'];
    }
    unset($row);
    usort($table, fn($a, $b) => [$b['best'], $a['best_guesses'], $b['total']] <=> [$a['best'], $b['best_guesses'], $a['total']]);
    return array_values($table);
}

function timed_best(string $username, int $minutes): int
{
    $best = 0;
    foreach (timed_scores(['username' => $username, 'minutes' => $minutes]) as $s) {
        $best = max($best, $s['solved']);
    }
    return $best;
}
