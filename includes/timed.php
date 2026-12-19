<?php
const TIMED_GRACE     = 2;
const TIMED_TRIES     = 3;
const TIMED_BONUS     = 10;
const TIMED_MAX_POINT = 5;
const TIMED_MAX_CANDS = 3;
const TIMED_COMMON    = 1200;
const TIMED_FILE      = 'timed_v2.json';

function mark_code(array $guess, array $answer): string
{
    $n = count($answer);
    $m = array_fill(0, $n, 'a');
    $left = [];
    for ($i = 0; $i < $n; $i++) {
        if ($guess[$i] === $answer[$i]) {
            $m[$i] = 'c';
        } else {
            $left[$answer[$i]] = ($left[$answer[$i]] ?? 0) + 1;
        }
    }
    for ($i = 0; $i < $n; $i++) {
        if ($m[$i] !== 'c' && !empty($left[$guess[$i]])) {
            $m[$i] = 'p';
            $left[$guess[$i]]--;
        }
    }
    return implode('', $m);
}

function timed_candidates(array $clues, array $answer, array $words, int $limit): int
{
    $want = array_map(fn($c) => mark_code($c, $answer), $clues);
    $count = 0;
    foreach ($words as $w) {
        foreach ($clues as $i => $c) {
            if (mark_code($c, $w) !== $want[$i]) {
                continue 2;
            }
        }
        if (++$count >= $limit) {
            break;
        }
    }
    return $count;
}

function timed_clues(string $lang, string $answer): array
{
    static $cache = [];
    $cache[$lang] ??= array_map('letters', array_slice(load_words($lang)['answers'], 0, TIMED_COMMON));
    $words = $cache[$lang];
    $ans = letters($answer);
    $set = array_unique($ans);
    $pool = array_values(array_filter($words, fn($w) => $w !== $ans && count(array_intersect(array_unique($w), $set)) >= 2));
    if (count($pool) < 2) {
        $pool = array_values(array_filter($words, fn($w) => $w !== $ans));
    }

    // İpucunun yardımı: yeşil 2, sarı 1 sayılır. 4+ yeşil cevabı neredeyse verir, alınmaz.
    $scored = [];
    foreach ($pool as $w) {
        $m = mark_code($w, $ans);
        $g = substr_count($m, 'c');
        if ($g >= count($ans) - 1) {
            continue;
        }
        $scored[] = [$w, 2 * $g + substr_count($m, 'p')];
    }
    shuffle($scored);
    usort($scored, fn($a, $b) => $b[1] <=> $a[1]);

    $best = null;
    $bestCount = PHP_INT_MAX;
    $tested = 0;
    foreach (array_chunk($scored, 25) as $chunk) {
        shuffle($chunk);
        foreach ($chunk as [$w, $help]) {
            $n = timed_candidates([$w], $ans, $words, TIMED_MAX_CANDS + 1);
            if ($n <= TIMED_MAX_CANDS) {
                $best = [$w];
                break 2;
            }
            if ($n < $bestCount) {
                $bestCount = $n;
                $best = [$w];
            }
            if (++$tested >= 300) {
                break 2;
            }
        }
    }
    $best ??= [$pool[array_rand($pool)]];
    return array_map(function ($c) use ($answer) {
        $word = implode('', $c);
        return ['word' => $word, 'marks' => evaluate_guess($word, $answer)];
    }, $best);
}

function timed_next_word(array &$run): void
{
    $used = array_column($run['done'], 'answer');
    $common = array_slice(load_words($run['lang'])['answers'], 0, TIMED_COMMON);
    do {
        $word = $common[array_rand($common)];
    } while (in_array($word, $used, true) && count($used) < count($common));
    $run['answer'] = $word;
    $run['clues'] = timed_clues($run['lang'], $word);
    $run['rows'] = [];
}

function timed_start(string $lang, int $minutes): array
{
    $run = [
        'v'       => 2,
        'lang'    => $lang,
        'minutes' => $minutes,
        'started' => microtime(true),
        'ends'    => microtime(true) + $minutes * 60,
        'done'    => [],
        'guesses' => 0,
        'score'   => 0,
        'streak'  => 0,
        'bonus'   => 0,
        'status'  => 'playing',
        'saved'   => false,
    ];
    timed_next_word($run);
    return $run;
}

function timed_expired(array $run, int $grace = 0): bool
{
    return microtime(true) > $run['ends'] + $grace;
}

function timed_next_points(array $run): int
{
    return min($run['streak'] + 1, TIMED_MAX_POINT);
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
    $game = ['lang' => $run['lang'], 'mode' => 'timed', 'hard' => false, 'answer' => $run['answer'], 'rows' => $run['rows'], 'known' => $run['clues'] ?? [], 'status' => 'playing'];
    $err = apply_guess($game, $word);
    if ($err !== null) {
        return $err;
    }
    $run['guesses']++;
    $run['rows'] = $game['rows'];
    $run['completed'] = null;

    $won = $game['status'] === 'won';
    if ($won || count($run['rows']) >= TIMED_TRIES) {
        $points = 0;
        $bonus = 0;
        if ($won) {
            $points = timed_next_points($run) + (TIMED_TRIES - count($run['rows']));
            $run['streak']++;
            $run['score'] += $points;
            if (count($run['rows']) === 1) {
                $bonus = TIMED_BONUS;
                $run['ends'] += $bonus;
                $run['bonus'] += $bonus;
            }
        } else {
            $run['streak'] = 0;
        }
        $run['done'][] = ['answer' => $run['answer'], 'won' => $won, 'attempts' => count($run['rows']), 'points' => $points];
        $run['completed'] = ['answer' => $run['answer'], 'won' => $won, 'clues' => $run['clues'], 'rows' => $run['rows'], 'points' => $points, 'bonus' => $bonus];
        timed_next_word($run);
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
    $all = read_json(TIMED_FILE);
    $all[] = [
        'id'         => bin2hex(random_bytes(6)),
        'username'   => $user['username'],
        'lang'       => $run['lang'],
        'minutes'    => $run['minutes'],
        'score'      => $run['score'],
        'solved'     => timed_solved($run),
        'words'      => count($run['done']),
        'guesses'    => $run['guesses'],
        'bonus'      => $run['bonus'],
        'date'       => date('Y-m-d'),
        'created_at' => date('c'),
    ];
    write_json(TIMED_FILE, $all);
    $run['saved'] = true;
}

function timed_state(array $run): array
{
    $state = [
        'lang'      => $run['lang'],
        'minutes'   => $run['minutes'],
        'remaining' => max(0, (int)round(($run['ends'] - microtime(true)) * 1000)),
        'length'    => WORD_LENGTH,
        'tries'     => TIMED_TRIES,
        'clues'     => $run['clues'],
        'rows'      => $run['rows'],
        'score'     => $run['score'],
        'solved'    => timed_solved($run),
        'streak'    => $run['streak'],
        'next'      => timed_next_points($run),
        'words'     => count($run['done']),
        'status'    => $run['status'],
        'completed' => $run['completed'] ?? null,
    ];
    if ($run['status'] === 'finished') {
        $state['done'] = $run['done'];
        $state['bonus'] = $run['bonus'];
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
    return array_values(array_filter(read_json(TIMED_FILE), function ($s) use ($f, $from, $to) {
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
        $table[$u] ??= ['username' => $u, 'best' => 0, 'best_solved' => 0, 'best_guesses' => PHP_INT_MAX, 'runs' => 0, 'total' => 0];
        $row = &$table[$u];
        $row['runs']++;
        $row['total'] += $s['score'];
        if ($s['score'] > $row['best'] || ($s['score'] === $row['best'] && $s['guesses'] < $row['best_guesses'])) {
            $row['best'] = $s['score'];
            $row['best_solved'] = $s['solved'];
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
        $best = max($best, $s['score']);
    }
    return $best;
}
