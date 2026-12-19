<?php
function add_score(string $username, array $game): void
{
    $scores = read_json('scores.json');
    $scores[] = [
        'id'         => bin2hex(random_bytes(6)),
        'username'   => $username,
        'lang'       => $game['lang'],
        'mode'       => $game['mode'],
        'hard'       => $game['hard'],
        'hard_bonus' => $game['mode'] === 'unlimited' && $game['hard'] ? ($game['status'] === 'won' ? hard_bonus_for($username, $game['lang']) : 0) : null,
        'won'        => $game['status'] === 'won',
        'attempts'   => count($game['rows']),
        'words'      => array_column($game['rows'], 'word'),
        'answer'     => $game['answer'],
        'date'       => $game['date'],
        'created_at' => date('c'),
    ];
    write_json('scores.json', $scores);
}

function todays_hard_games(string $username, string $lang): array
{
    $today = date('Y-m-d');
    return array_values(array_filter(read_json('scores.json'), fn($s) => $s['username'] === $username
        && $s['mode'] === 'unlimited' && $s['lang'] === $lang && $s['date'] === $today && !empty($s['hard'])));
}

function hard_bonus_for(string $username, string $lang): int
{
    $games = todays_hard_games($username, $lang);
    $used = count(array_filter($games, fn($s) => ($s['hard_bonus'] ?? 0) > 0));
    if ($used >= HARD_DAILY_BONUS) {
        return 0;
    }
    $streak = 0;
    foreach (array_reverse($games) as $s) {
        if (!$s['won']) {
            break;
        }
        $streak++;
    }
    return min($streak + 1, HARD_DAILY_BONUS);
}

function hard_capped(string $username, string $lang): bool
{
    $used = count(array_filter(todays_hard_games($username, $lang), fn($s) => ($s['hard_bonus'] ?? 0) > 0));
    return $used >= HARD_DAILY_BONUS;
}

function find_daily_score(string $username, string $lang, string $date): ?array
{
    foreach (read_json('scores.json') as $s) {
        if ($s['username'] === $username && $s['mode'] === 'daily'
            && $s['lang'] === $lang && $s['date'] === $date) {
            return $s;
        }
    }
    return null;
}

function can_see_answer(array $score, string $viewer): bool
{
    return $score['mode'] !== 'daily'
        || $score['date'] !== date('Y-m-d')
        || find_daily_score($viewer, $score['lang'], $score['date']) !== null;
}

function filter_scores(array $f): array
{
    [$from, $to] = period_range($f['period'] ?? '');
    $from = $f['from'] ?? $from;
    $to   = $f['to'] ?? $to;

    return array_values(array_filter(read_json('scores.json'), function ($s) use ($f, $from, $to) {
        return (empty($f['username']) || $s['username'] === $f['username'])
            && (!isset($f['usernames']) || in_array($s['username'], $f['usernames'], true))
            && (empty($f['lang'])     || $s['lang'] === $f['lang'])
            && (empty($f['mode'])     || $s['mode'] === $f['mode'])
            && in_range($s['date'], $from, $to);
    }));
}

function user_stats(array $scores): array
{
    $played = count($scores);
    $wins   = 0;
    $dist   = array_fill(1, MAX_GUESSES, 0);
    $streak = 0;
    $best   = 0;

    foreach ($scores as $s) {
        if ($s['won']) {
            $wins++;
            $dist[$s['attempts']]++;
            $streak++;
            $best = max($best, $streak);
        } else {
            $streak = 0;
        }
    }

    return [
        'played'   => $played,
        'wins'     => $wins,
        'win_rate' => $played > 0 ? round($wins / $played * 100) : 0,
        'streak'   => $streak,
        'best'     => $best,
        'dist'     => $dist,
    ];
}
