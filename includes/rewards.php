<?php
const AVATAR_CATALOG = [
    'skin'      => ['s1' => null, 's2' => null, 's3' => null, 's4' => null,
                    's5' => null, 's6' => null, 's7' => null, 's8' => null],
    'hair'      => ['short' => null, 'long' => null, 'curly' => null, 'spiky' => null, 'bob' => null,
                    'ponytail' => null, 'mohawk' => null, 'buzz' => null, 'none' => null,
                    'afro' => 'unlimited_win1', 'bun' => 'unlimited_play10', 'braids' => 'unlimited_wins25',
                    'sidepart' => 'challenge_series3', 'longcurly' => 'unlimited_streak10'],
    'hairColor' => ['h1' => null, 'h2' => null, 'h3' => null, 'h4' => null, 'h5' => null,
                    'h6' => null, 'h7' => null, 'h8' => null, 'h9' => null, 'h10' => null],
    'face'      => ['smile' => null, 'surprised' => null, 'calm' => null, 'grin' => null,
                    'tongue' => null, 'sleepy' => null, 'shy' => null,
                    'wink' => 'streak3', 'starry' => 'first_try', 'fire' => 'hard10', 'cool' => 'streak2'],
    'bg'        => ['b1' => null, 'b2' => null, 'b3' => null, 'b4' => null, 'b5' => null,
                    'b6' => null, 'b7' => null, 'b8' => null, 'sunset' => null, 'ocean' => null,
                    'aurora' => null, 'candy' => null, 'dots' => null, 'stripes' => null, 'stars' => null,
                    'confetti' => 'wins5', 'bronze' => 'season_bronze', 'silver' => 'season_silver', 'gold' => 'season_gold'],
    'outfit'    => ['tshirt' => null, 'sweater' => null, 'stripes' => null, 'jersey' => null,
                    'medal' => 'challenge_win', 'hoodie' => 'streak7', 'leather' => 'hard10', 'suit' => 'wins25', 'cape' => 'streak30'],
    'hat'       => ['none' => null, 'cap' => null, 'bow' => null, 'flower' => null,
                    'party' => 'play10', 'headband' => 'challenge1',
                    'beanie' => 'first_win', 'headphones' => 'streak14', 'gradcap' => 'wins25', 'crown' => 'streak60',
                    'bandana' => 'follow3', 'laurel' => 'challenge_series10', 'wizard' => 'wins100'],
    'glasses'   => ['none' => null, 'shades' => null, 'hearts' => 'quick3', 'glasses' => 'bilingual',
                    'monocle' => 'notebook5', 'stars' => 'two_try'],
    'banner'    => ['none' => null, 'drift' => null, 'ripple' => null, 'dots' => null, 'grid' => null,
                    'shimmer' => null, 'bubbles' => null, 'stripes' => null, 'glow' => null, 'tiles' => null,
                    'aurora' => 'streak7', 'starfield' => 'challenge_series10', 'flames' => 'hard10'],
    'title'     => ['none' => null, 'rookie' => 'first_game', 'brave' => 'hard1', 'bookworm' => 'notebook1',
                    'social' => 'follow1', 'challenger' => 'challenge1',
                    'warming' => 'streak3', 'weekly' => 'streak7', 'oneshot' => 'first_try',
                    'bilingual' => 'bilingual', 'star' => 'streak30', 'legend' => 'streak60'],
];

const AVATAR_DEFAULT = [
    'skin' => 's2', 'hair' => 'short', 'hairColor' => 'h1', 'face' => 'smile',
    'bg' => 'b1', 'outfit' => 'tshirt', 'hat' => 'none', 'glasses' => 'none', 'title' => 'none', 'banner' => 'none',
];

const ACHIEVEMENTS = [
    'first_game'    => 1,
    'first_win'     => 1,
    'streak2'       => 2,
    'quick3'        => 1,
    'notebook1'     => 1,
    'follow1'       => 1,
    'challenge1'    => 1,
    'wins5'         => 5,
    'hard1'         => 1,
    'play10'        => 10,
    'challenge_win' => 1,
    'streak3'   => 3,
    'streak7'   => 7,
    'first_try' => 1,
    'bilingual' => 2,
    'streak14'  => 14,
    'hard10'    => 10,
    'wins25'    => 25,
    'streak30'  => 30,
    'streak60'  => 60,
    'unlimited_win1'     => 1,
    'unlimited_play10'   => 10,
    'notebook5'          => 5,
    'follow3'            => 3,
    'two_try'            => 1,
    'unlimited_wins25'   => 25,
    'challenge_series3'  => 3,
    'unlimited_streak10' => 10,
    'challenge_series10' => 10,
    'wins100'            => 100,
    'season_bronze'      => 1,
    'season_silver'      => 1,
    'season_gold'        => 1,
];

const ACHIEVEMENT_LEVELS = [
    'first_game' => 'easy', 'first_win' => 'easy', 'notebook1' => 'easy', 'follow1' => 'easy',
    'challenge1' => 'easy', 'hard1' => 'easy', 'quick3' => 'easy', 'streak2' => 'easy',
    'unlimited_win1' => 'easy', 'unlimited_play10' => 'easy', 'notebook5' => 'easy', 'follow3' => 'easy',
    'wins5' => 'medium', 'play10' => 'medium', 'challenge_win' => 'medium', 'streak3' => 'medium',
    'streak7' => 'medium', 'first_try' => 'medium', 'bilingual' => 'medium',
    'two_try' => 'medium', 'unlimited_wins25' => 'medium', 'challenge_series3' => 'medium',
    'streak14' => 'hard', 'hard10' => 'hard', 'wins25' => 'hard', 'streak30' => 'hard', 'streak60' => 'hard',
    'unlimited_streak10' => 'hard', 'challenge_series10' => 'hard', 'wins100' => 'hard',
    'season_bronze' => 'hard', 'season_silver' => 'hard', 'season_gold' => 'hard',
];

function daily_scores(string $username): array
{
    return filter_scores(['username' => $username, 'mode' => 'daily']);
}

function game_points(array $s): int
{
    if (!$s['won']) {
        return 0;
    }
    $hard = array_key_exists('hard_bonus', $s) && $s['hard_bonus'] !== null ? (int)$s['hard_bonus'] : ($s['hard'] ? 1 : 0);
    return (MAX_GUESSES + 1 - $s['attempts']) + $hard;
}

function won_dates(array $dailyScores): array
{
    $dates = [];
    foreach ($dailyScores as $s) {
        if ($s['won']) {
            $dates[$s['date']] = true;
        }
    }
    return $dates;
}

function streaks(array $dailyScores): array
{
    $dates = won_dates($dailyScores);

    $current = 0;
    $day = date('Y-m-d');
    if (!isset($dates[$day])) {
        $day = date('Y-m-d', strtotime('-1 day'));
    }
    while (isset($dates[$day])) {
        $current++;
        $day = date('Y-m-d', strtotime($day . ' -1 day'));
    }

    $best = 0;
    $run = 0;
    $prev = null;
    $sorted = array_keys($dates);
    sort($sorted);
    foreach ($sorted as $d) {
        $run = ($prev !== null && date('Y-m-d', strtotime($prev . ' +1 day')) === $d) ? $run + 1 : 1;
        $best = max($best, $run);
        $prev = $d;
    }

    return ['current' => $current, 'best' => $best];
}

function achievements(array $dailyScores, array $extra = []): array
{
    $wins = array_filter($dailyScores, fn($s) => $s['won']);
    $streak = streaks($dailyScores);
    $langs = array_unique(array_column($wins, 'lang'));
    $firstTry = count(array_filter($wins, fn($s) => $s['attempts'] === 1));
    $hardWins = count(array_filter($wins, fn($s) => $s['hard']));

    $progress = $extra + [
        'first_game' => 0, 'quick3' => 0, 'notebook1' => 0, 'follow1' => 0, 'challenge1' => 0,
        'wins5' => 0, 'hard1' => 0, 'play10' => 0, 'challenge_win' => 0,
        'unlimited_win1' => 0, 'unlimited_play10' => 0, 'notebook5' => 0, 'follow3' => 0, 'two_try' => 0,
        'unlimited_wins25' => 0, 'challenge_series3' => 0, 'unlimited_streak10' => 0,
        'challenge_series10' => 0, 'wins100' => 0,
        'season_bronze' => 0, 'season_silver' => 0, 'season_gold' => 0,
    ];
    $progress += [
        'first_win' => count($wins),
        'streak2'   => $streak['best'],
        'streak3'   => $streak['best'],
        'streak7'   => $streak['best'],
        'first_try' => $firstTry,
        'bilingual' => count($langs),
        'streak14'  => $streak['best'],
        'hard10'    => $hardWins,
        'wins25'    => count($wins),
        'streak30'  => $streak['best'],
        'streak60'  => $streak['best'],
    ];

    $list = [];
    foreach (ACHIEVEMENTS as $id => $target) {
        $list[$id] = [
            'id'       => $id,
            'target'   => $target,
            'progress' => min($progress[$id], $target),
            'unlocked' => $progress[$id] >= $target,
            'level'    => ACHIEVEMENT_LEVELS[$id] ?? 'easy',
        ];
    }
    return $list;
}

function achievement_extras(string $username): array
{
    $all   = filter_scores(['username' => $username]);
    $wins  = array_filter($all, fn($s) => $s['won']);
    $unl   = array_values(array_filter($all, fn($s) => $s['mode'] === 'unlimited'));
    $unlWins = count(array_filter($unl, fn($s) => $s['won']));
    $notes = count(notes_of($username));
    $follows = count(following_of($username));
    $ch    = challenge_stats($username);
    $medals = season_medals(find_user($username) ?? []);
    $chPlayed = 0;
    foreach (challenges_of($username) as $c) {
        $chPlayed += count($c['results'][$username] ?? []);
    }
    return [
        'first_game'    => count($all),
        'quick3'        => count(array_filter($wins, fn($s) => $s['attempts'] <= 3)),
        'notebook1'     => $notes,
        'follow1'       => $follows,
        'challenge1'    => $chPlayed,
        'wins5'         => count($wins),
        'hard1'         => count(array_filter($wins, fn($s) => $s['hard'])),
        'play10'        => count($all),
        'challenge_win' => $ch['round_wins'],
        'unlimited_win1'     => $unlWins,
        'unlimited_play10'   => count($unl),
        'notebook5'          => $notes,
        'follow3'            => $follows,
        'two_try'            => count(array_filter($wins, fn($s) => $s['attempts'] <= 2)),
        'unlimited_wins25'   => $unlWins,
        'challenge_series3'  => $ch['won'],
        'unlimited_streak10' => user_stats($unl)['best'],
        'challenge_series10' => $ch['won'],
        'wins100'            => count($wins),
        'season_gold'        => $medals[1],
        'season_silver'      => $medals[2],
        'season_bronze'      => $medals[3],
    ];
}

function avatar_of(array $user): array
{
    $avatar = array_merge(AVATAR_DEFAULT, $user['avatar'] ?? []);
    $seasonTitles = season_titles_of($user);
    foreach ($avatar as $slot => $value) {
        if ($slot === 'title' && in_array($value, $seasonTitles, true)) {
            continue;
        }
        if (!isset(AVATAR_CATALOG[$slot]) || !array_key_exists($value, AVATAR_CATALOG[$slot])) {
            $avatar[$slot] = AVATAR_DEFAULT[$slot];
        }
    }
    return $avatar;
}

function validate_avatar(array $input, array $achievements, array $seasonTitles = []): array
{
    $clean = [];
    foreach (AVATAR_DEFAULT as $slot => $default) {
        $value = is_string($input[$slot] ?? null) ? $input[$slot] : $default;
        if ($slot === 'title' && in_array($value, $seasonTitles, true)) {
            $clean[$slot] = $value;
            continue;
        }
        if (!array_key_exists($value, AVATAR_CATALOG[$slot])) {
            $value = $default;
        }
        $need = AVATAR_CATALOG[$slot][$value];
        if ($need !== null && empty($achievements[$need]['unlocked'])) {
            $value = $default;
        }
        $clean[$slot] = $value;
    }
    return $clean;
}

function save_avatar(string $username, array $avatar): void
{
    $users = read_json('users.json');
    foreach ($users as &$u) {
        if ($u['username'] === $username) {
            $u['avatar'] = $avatar;
        }
    }
    unset($u);
    write_json('users.json', $users);
}

function unlocks_all(array $user): bool
{
    return ($user['role'] ?? '') === 'admin' && !empty($user['unlock_all']);
}

function set_unlock_all(string $username, bool $on): void
{
    update_user($username, ['unlock_all' => $on]);
}

function with_all_unlocked(array $achievements): array
{
    foreach ($achievements as &$a) {
        $a['unlocked'] = true;
    }
    unset($a);
    return $achievements;
}

function avatar_tag(array $avatar, int $size, string $mood = ''): string
{
    $json = e(json_encode($avatar));
    $moodAttr = $mood !== '' ? ' data-mood="' . e($mood) . '"' : '';
    return '<span class="avatar" style="width:' . $size . 'px;height:' . $size . 'px" data-avatar="' . $json . '"' . $moodAttr . '></span>';
}

function users_indexed(): array
{
    $users = [];
    foreach (read_json('users.json') as $u) {
        $users[$u['username']] = $u;
    }
    return $users;
}

function daily_leaderboard(array $scores): array
{
    return score_leaderboard($scores, 'daily');
}

function score_leaderboard(array $scores, string $mode): array
{
    $users = users_indexed();

    $history = [];
    if ($mode === 'daily') {
        foreach (filter_scores(['mode' => 'daily']) as $s) {
            $history[$s['username']][] = $s;
        }
    }

    $table = [];
    $byUser = [];
    foreach ($scores as $s) {
        $u = $s['username'];
        $byUser[$u][] = $s;
        $table[$u] ??= ['username' => $u, 'points' => 0, 'played' => 0, 'wins' => 0, 'attempt_sum' => 0];
        $table[$u]['played']++;
        $table[$u]['points'] += game_points($s);
        if ($s['won']) {
            $table[$u]['wins']++;
            $table[$u]['attempt_sum'] += $s['attempts'];
        }
    }

    foreach ($table as $name => &$row) {
        $row['avg'] = $row['wins'] > 0 ? round($row['attempt_sum'] / $row['wins'], 2) : null;
        $row['win_rate'] = round($row['wins'] / $row['played'] * 100);
        $row['streak'] = $mode === 'daily'
            ? streaks($history[$name] ?? [])['current']
            : user_stats($byUser[$name])['best'];
        $row['avatar'] = avatar_of($users[$name] ?? []);
        $row['title'] = $row['avatar']['title'];
    }
    unset($row);

    usort($table, function ($a, $b) {
        return [$b['points'], $b['wins'], $a['avg'] ?? 99] <=> [$a['points'], $a['wins'], $b['avg'] ?? 99];
    });
    return array_values($table);
}

function challenge_leaderboard(array $f): array
{
    [$from, $to] = period_range($f['period'] ?? '');
    $from = $f['from'] ?? $from;
    $to   = $f['to'] ?? $to;

    $table = [];
    foreach (all_challenges() as $c) {
        if (!empty($f['lang']) && $c['lang'] !== $f['lang']) {
            continue;
        }
        $s = challenge_series($c);
        if (!$s['finished']) {
            continue;
        }
        $day = substr((string)($c['finished_at'] ?? $c['created_at']), 0, 10);
        if (!in_range($day, $from, $to)) {
            continue;
        }
        foreach ($c['players'] as $p) {
            if (isset($f['usernames']) && !in_array($p, $f['usernames'], true)) {
                continue;
            }
            $table[$p] ??= ['username' => $p, 'played' => 0, 'won' => 0, 'draw' => 0, 'lost' => 0, 'round_wins' => 0];
            $table[$p]['played']++;
            $table[$p]['round_wins'] += $s['wins'][$p] ?? 0;
            if ($s['winner'] === $p) {
                $table[$p]['won']++;
            } elseif ($s['winner'] === null) {
                $table[$p]['draw']++;
            } else {
                $table[$p]['lost']++;
            }
        }
    }

    $users = users_indexed();
    foreach ($table as $name => &$row) {
        $row['win_rate'] = round($row['won'] / $row['played'] * 100);
        $row['avatar'] = avatar_of($users[$name] ?? []);
        $row['title'] = $row['avatar']['title'];
    }
    unset($row);

    usort($table, function ($a, $b) {
        return [$b['won'], $b['win_rate'], $b['round_wins'], $a['lost']] <=> [$a['won'], $a['win_rate'], $a['round_wins'], $b['lost']];
    });
    return array_values($table);
}
