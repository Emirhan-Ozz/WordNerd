<?php
function game_key(string $mode, string $lang): string
{
    return "{$mode}_{$lang}";
}

function evaluate_guess(string $guess, string $answer): array
{
    $g = letters($guess);
    $a = letters($answer);
    $n = count($a);
    $marks = array_fill(0, $n, 'absent');
    $left  = [];

    for ($i = 0; $i < $n; $i++) {
        if ($g[$i] === $a[$i]) {
            $marks[$i] = 'correct';
        } else {
            $left[$a[$i]] = ($left[$a[$i]] ?? 0) + 1;
        }
    }
    for ($i = 0; $i < $n; $i++) {
        if ($marks[$i] !== 'correct' && !empty($left[$g[$i]])) {
            $marks[$i] = 'present';
            $left[$g[$i]]--;
        }
    }
    return $marks;
}

/** Letters that every earlier row marked grey: the guess may not use them again. */
function known_absent_letters(array $rows): array
{
    $rank = ['absent' => 1, 'present' => 2, 'correct' => 3];
    $best = [];
    foreach ($rows as $row) {
        foreach (letters($row['word']) as $i => $ch) {
            $m = $row['marks'][$i] ?? 'absent';
            if (!isset($best[$ch]) || $rank[$m] > $rank[$best[$ch]]) {
                $best[$ch] = $m;
            }
        }
    }
    return array_keys(array_filter($best, fn($m) => $m === 'absent'));
}

function repeat_rule_error(string $word, array $rows, array $known, string $lang): ?array
{
    foreach ($rows as $row) {
        if ($row['word'] === $word) {
            return ['err_repeat_word', []];
        }
    }
    $absent = known_absent_letters(array_merge($known, $rows));
    foreach (letters($word) as $ch) {
        if (in_array($ch, $absent, true)) {
            return ['err_absent_letter', ['l' => upper($ch, $lang)]];
        }
    }
    return null;
}

function hard_mode_error(string $guess, array $rows, string $lang): ?array
{
    $g = letters($guess);
    foreach ($rows as $row) {
        $prev = letters($row['word']);
        $need = [];
        foreach ($row['marks'] as $i => $mark) {
            if ($mark === 'correct' && $g[$i] !== $prev[$i]) {
                return ['err_hard_green', ['n' => $i + 1, 'l' => upper($prev[$i], $lang)]];
            }
            if ($mark !== 'absent') {
                $need[$prev[$i]] = ($need[$prev[$i]] ?? 0) + 1;
            }
        }
        $have = array_count_values($g);
        foreach ($need as $letter => $count) {
            if (($have[$letter] ?? 0) < $count) {
                return ['err_hard_yellow', ['l' => upper($letter, $lang)]];
            }
        }
    }
    return null;
}

function new_game(string $lang, string $mode, bool $hard, ?string $answer = null): array
{
    if ($answer === null) {
        $answer = $mode === 'daily' ? daily_word($lang) : random_word($lang);
    }
    return [
        'lang'   => $lang,
        'mode'   => $mode,
        'hard'   => $hard,
        'date'   => date('Y-m-d'),
        'answer' => $answer,
        'rows'   => [],
        'status' => 'playing',
    ];
}

function apply_guess(array &$game, string $word): ?array
{
    if ($game['status'] !== 'playing') {
        return ['err_finished', []];
    }
    $word = lower($word, $game['lang']);

    if (mb_strlen($word, 'UTF-8') !== WORD_LENGTH) {
        return ['err_length', ['n' => WORD_LENGTH]];
    }
    $err = repeat_rule_error($word, $game['rows'], $game['known'] ?? [], $game['lang']);
    if ($err !== null) {
        return $err;
    }
    if (is_banned_word($word, $game['lang'])) {
        return ['err_banned_word', []];
    }
    if (!is_valid_word($word, $game['lang'])) {
        return ['err_not_in_list', []];
    }
    if ($game['hard']) {
        $err = hard_mode_error($word, $game['rows'], $game['lang']);
        if ($err !== null) {
            return $err;
        }
    }

    $marks = evaluate_guess($word, $game['answer']);
    $game['rows'][] = ['word' => $word, 'marks' => $marks];

    if ($word === $game['answer']) {
        $game['status'] = 'won';
    } elseif (count($game['rows']) >= MAX_GUESSES) {
        $game['status'] = 'lost';
    }
    return null;
}

function finish_if_needed(array &$game, array $user): void
{
    if ($game['status'] === 'playing' || !empty($game['saved'])) {
        return;
    }
    $username = $user['username'];
    if ($game['mode'] === 'challenge') {
        record_round($game['challenge'], $username, $game);
    } elseif (!is_guest($user) && $game['mode'] === 'daily') {
        $before = daily_points($username);
        add_score($username, $game);
        notify_passed($username, $before, daily_points($username));
    } elseif (!is_guest($user)) {
        add_score($username, $game);
    }
    $game['saved'] = true;
}

function public_state(array $game): array
{
    $state = [
        'lang'   => $game['lang'],
        'length' => WORD_LENGTH,
        'mode'   => $game['mode'],
        'hard'   => $game['hard'],
        'date'   => $game['date'],
        'max'    => MAX_GUESSES,
        'rows'   => $game['rows'],
        'status' => $game['status'],
    ];
    if ($game['status'] !== 'playing') {
        $state['answer'] = $game['answer'];
    }
    if (isset($game['previous'])) {
        $state['previous'] = $game['previous'];
    }
    if (!empty($game['hard_capped'])) {
        $state['hard_capped'] = true;
    }
    if ($game['mode'] === 'challenge') {
        $state['challenge'] = $game['challenge'];
        $state['creator'] = $game['creator'];
        $state['round'] = $game['round'] + 1;
    }
    return $state;
}

function start_game(array $user, string $lang, string $mode, bool $hard, array $saved, bool $forceNew): array
{
    $key   = game_key($mode, $lang);
    $game  = $_SESSION['games'][$key] ?? null;
    $today = date('Y-m-d');

    if ($mode === 'daily') {
        $done = find_daily_score($user['username'], $lang, $today);
        if ($done !== null) {
            $game = new_game($lang, 'daily', $done['hard'], $done['answer']);
            foreach ($done['words'] as $w) {
                $game['rows'][] = ['word' => $w, 'marks' => evaluate_guess($w, $game['answer'])];
            }
            $game['status'] = $done['won'] ? 'won' : 'lost';
            $game['saved']  = true;
        } elseif ($game === null || $game['date'] !== $today) {
            $game = new_game($lang, 'daily', $hard);
            foreach (array_slice($saved, 0, MAX_GUESSES) as $w) {
                if (!is_string($w) || apply_guess($game, $w) !== null) {
                    break;
                }
            }
            finish_if_needed($game, $user);
        }
    } else {
        if ($game !== null && $game['status'] !== 'playing') {
            $_SESSION['prev_word'][$lang] = $game['answer'];
        }
        if ($game === null || ($forceNew && $game['status'] !== 'playing')) {
            $game = new_game($lang, 'unlimited', $hard);
        }
        if (!isset($_SESSION['prev_word'][$lang]) && !is_guest($user)) {
            $last = array_values(array_filter(filter_scores(['username' => $user['username'], 'mode' => 'unlimited', 'lang' => $lang]), fn($s) => isset($s['answer'])));
            $_SESSION['prev_word'][$lang] = $last ? end($last)['answer'] : null;
        }
        $prev = $_SESSION['prev_word'][$lang] ?? null;
        $game['previous'] = $prev !== null && $prev !== $game['answer'] ? $prev : null;
        $game['hard_capped'] = !is_guest($user) && hard_capped($user['username'], $lang);
    }
    if ($mode === 'daily') {
        $game['previous'] = yesterday_word($lang);
    }

    if ($game['status'] === 'playing' && count($game['rows']) === 0) {
        $game['hard'] = $hard;
    }

    $_SESSION['games'][$key] = $game;
    return public_state($game);
}

function challenge_game(array &$c, int $i): array
{
    $game = new_game($c['lang'], 'challenge', $c['hard'], round_answer($c, $i));
    $game['challenge'] = $c['id'];
    $game['creator'] = $c['creator'];
    $game['round'] = $i;
    return $game;
}

function start_challenge(array $user, array $c): ?array
{
    $key = 'challenge_' . $c['id'];
    $name = $user['username'];
    $game = $_SESSION['games'][$key] ?? null;
    $next = next_round($c, challenge_series($c), $name);
    $played = $c['results'][$name] ?? [];

    if ($game !== null && $game['status'] === 'playing' && !isset($played[$game['round']]) && $next === $game['round']) {
        return $game;
    }
    if ($next !== null) {
        $game = challenge_game($c, $next);
        foreach ($c['live'][$name][$next] ?? [] as $w) {
            $game['rows'][] = ['word' => $w, 'marks' => evaluate_guess($w, $game['answer'])];
        }
        $last = end($game['rows']);
        if ($last && $last['word'] === $game['answer']) {
            $game['status'] = 'won';
        } elseif (count($game['rows']) >= MAX_GUESSES) {
            $game['status'] = 'lost';
        }
        finish_if_needed($game, $user);
    } elseif ($played) {
        $last = count($played) - 1;
        $game = challenge_game($c, $last);
        foreach ($played[$last]['words'] as $w) {
            $game['rows'][] = ['word' => $w, 'marks' => evaluate_guess($w, $game['answer'])];
        }
        $game['status'] = $played[$last]['won'] ? 'won' : 'lost';
        $game['saved'] = true;
    } else {
        return null;
    }
    $_SESSION['games'][$key] = $game;
    return $game;
}

function challenge_state(array $game, string $username): array
{
    $state = public_state($game);
    $c = get_challenge($game['challenge']);
    if ($c === null) {
        return $state;
    }
    $series = challenge_series($c);
    $state['format'] = $c['format'];
    $state['rounds'] = $series['length'];
    $state['next'] = next_round($c, $series, $username) !== null;
    $state['seriesOver'] = $series['finished'];
    return $state;
}
