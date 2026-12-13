<?php
const AVATAR_CATALOG = [
    'skin'      => ['s1' => null, 's2' => null, 's3' => null, 's4' => null,
                    's5' => null, 's6' => null, 's7' => null, 's8' => null],
    'hair'      => ['short' => null, 'long' => null, 'curly' => null, 'spiky' => null, 'bob' => null,
                    'ponytail' => null, 'mohawk' => null, 'buzz' => null, 'none' => null],
    'hairColor' => ['h1' => null, 'h2' => null, 'h3' => null, 'h4' => null, 'h5' => null,
                    'h6' => null, 'h7' => null, 'h8' => null, 'h9' => null, 'h10' => null],
    'face'      => ['smile' => null, 'surprised' => null, 'calm' => null, 'grin' => null,
                    'tongue' => null, 'sleepy' => null, 'shy' => null,
                    'wink' => 'streak3', 'starry' => 'first_try', 'fire' => 'hard10', 'cool' => 'streak2'],
    'bg'        => ['b1' => null, 'b2' => null, 'b3' => null, 'b4' => null, 'b5' => null,
                    'b6' => null, 'b7' => null, 'b8' => null, 'sunset' => null, 'ocean' => null,
                    'aurora' => null, 'candy' => null, 'dots' => null, 'stripes' => null, 'stars' => null,
                    'confetti' => 'wins5'],
    'outfit'    => ['tshirt' => null, 'sweater' => null, 'stripes' => null, 'jersey' => null,
                    'medal' => 'challenge_win', 'hoodie' => 'streak7', 'leather' => 'hard10', 'suit' => 'wins25', 'cape' => 'streak30'],
    'hat'       => ['none' => null, 'cap' => null, 'bow' => null, 'flower' => null,
                    'party' => 'play10', 'headband' => 'challenge1',
                    'beanie' => 'first_win', 'headphones' => 'streak14', 'gradcap' => 'wins25', 'crown' => 'streak60'],
    'glasses'   => ['none' => null, 'shades' => null, 'hearts' => 'quick3', 'glasses' => 'bilingual'],
    'title'     => ['none' => null, 'rookie' => 'first_game', 'brave' => 'hard1', 'bookworm' => 'notebook1',
                    'social' => 'follow1', 'challenger' => 'challenge1',
                    'warming' => 'streak3', 'weekly' => 'streak7', 'oneshot' => 'first_try',
                    'bilingual' => 'bilingual', 'star' => 'streak30', 'legend' => 'streak60'],
];

const AVATAR_DEFAULT = [
    'skin' => 's2', 'hair' => 'short', 'hairColor' => 'h1', 'face' => 'smile',
    'bg' => 'b1', 'outfit' => 'tshirt', 'hat' => 'none', 'glasses' => 'none', 'title' => 'none',
];

// Liste kolaydan zora sıralıdır. İlk on başarım birkaç oyunda açılır, diğerleri uzun soluklu hedeflerdir.
const ACHIEVEMENTS = [
    'first_game'    => 1,  // herhangi bir modda 1 oyun bitir
    'first_win'     => 1,
    'streak2'       => 2,
    'quick3'        => 1,  // 3 veya daha az tahminde kazan
    'notebook1'     => 1,  // deftere 1 kelime ekle
    'follow1'       => 1,  // 1 kişiyi takip et
    'challenge1'    => 1,  // 1 meydan okuma turu oyna
    'wins5'         => 5,  // herhangi bir modda 5 galibiyet
    'hard1'         => 1,  // zor modda 1 galibiyet
    'play10'        => 10, // herhangi bir modda 10 oyun
    'challenge_win' => 1,  // 1 meydan okuma turu kazan
    'streak3'   => 3,
    'streak7'   => 7,
    'first_try' => 1,
    'bilingual' => 2,
    'streak14'  => 14,
    'hard10'    => 10,
    'wins25'    => 25,
    'streak30'  => 30,
    'streak60'  => 60,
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
    return (MAX_GUESSES + 1 - $s['attempts']) + ($s['hard'] ? 1 : 0);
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

// $extra: günlük olmayan ilerlemeler (achievement_extras() ile hesaplanır).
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
        ];
    }
    return $list;
}

// Tüm modlar (günlük, sınırsız), meydan okuma, defter ve takip üzerinden kolay başarımların ilerlemesi.
function achievement_extras(string $username): array
{
    $all   = filter_scores(['username' => $username]);
    $wins  = array_filter($all, fn($s) => $s['won']);
    $ch    = challenge_stats($username);
    $chPlayed = 0; // kendi bitirdiği meydan okuma turları (rakibin bitirmesini beklemez)
    foreach (challenges_of($username) as $c) {
        $chPlayed += count($c['results'][$username] ?? []);
    }
    return [
        'first_game'    => count($all),
        'quick3'        => count(array_filter($wins, fn($s) => $s['attempts'] <= 3)),
        'notebook1'     => count(notes_of($username)),
        'follow1'       => count(following_of($username)),
        'challenge1'    => $chPlayed,
        'wins5'         => count($wins),
        'hard1'         => count(array_filter($wins, fn($s) => $s['hard'])),
        'play10'        => count($all),
        'challenge_win' => $ch['round_wins'],
    ];
}

function avatar_of(array $user): array
{
    $avatar = array_merge(AVATAR_DEFAULT, $user['avatar'] ?? []);
    foreach ($avatar as $slot => $value) {
        if (!isset(AVATAR_CATALOG[$slot]) || !array_key_exists($value, AVATAR_CATALOG[$slot])) {
            $avatar[$slot] = AVATAR_DEFAULT[$slot];
        }
    }
    return $avatar;
}

function validate_avatar(array $input, array $achievements): array
{
    $clean = [];
    foreach (AVATAR_DEFAULT as $slot => $default) {
        $value = is_string($input[$slot] ?? null) ? $input[$slot] : $default;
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

function avatar_tag(array $avatar, int $size, string $mood = ''): string
{
    $json = e(json_encode($avatar));
    $moodAttr = $mood !== '' ? ' data-mood="' . e($mood) . '"' : '';
    return '<span class="avatar" style="width:' . $size . 'px;height:' . $size . 'px" data-avatar="' . $json . '"' . $moodAttr . '></span>';
}

function daily_leaderboard(array $scores): array
{
    $users = [];
    foreach (read_json('users.json') as $u) {
        $users[$u['username']] = $u;
    }

    $history = [];
    foreach (filter_scores(['mode' => 'daily']) as $s) {
        $history[$s['username']][] = $s;
    }

    $table = [];
    foreach ($scores as $s) {
        $u = $s['username'];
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
        $row['streak'] = streaks($history[$name] ?? [])['current'];
        $row['avatar'] = avatar_of($users[$name] ?? []);
        $row['title'] = $row['avatar']['title'];
    }
    unset($row);

    usort($table, function ($a, $b) {
        return [$b['points'], $b['wins'], $a['avg'] ?? 99] <=> [$a['points'], $a['wins'], $b['avg'] ?? 99];
    });
    return array_values($table);
}
