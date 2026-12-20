<?php
const SEASON_BOARDS = ['daily', 'unlimited', 'challenge', 'timed1', 'timed2'];

/** Short name of a season: S0 is the test season, the rest are S1, S2, ... */
function season_label(int $i): string
{
    return 'S' . $i . ($i === 0 ? ' (Test)' : '');
}

function season_index(?string $date = null): int
{
    $day  = new DateTimeImmutable($date ?? date('Y-m-d'));
    $from = new DateTimeImmutable(SEASON_START);
    $days = (int)$from->diff($day)->format('%r%a');
    return (int)floor($days / SEASON_DAYS);
}

function season_range(int $i): array
{
    $from = (new DateTimeImmutable(SEASON_START))->modify('+' . ($i * SEASON_DAYS) . ' days');
    $to   = $from->modify('+' . (SEASON_DAYS - 1) . ' days');
    return [$from->format('Y-m-d'), $to->format('Y-m-d')];
}

function current_season(): int
{
    return season_index();
}

function period_range(string $period): array
{
    if ($period === 'today') {
        return [date('Y-m-d'), null];
    }
    if ($period === 'week') {
        return [date('Y-m-d', strtotime('-6 days')), null];
    }
    if ($period === 'season') {
        return season_range(max(0, current_season()));
    }
    return [null, null];
}

function in_range(string $day, ?string $from, ?string $to): bool
{
    return ($from === null || $day >= $from) && ($to === null || $day <= $to);
}

function season_board_rows(string $board, string $from, string $to): array
{
    $f = ['from' => $from, 'to' => $to];
    if ($board === 'challenge') {
        return array_values(array_filter(challenge_leaderboard($f), fn($r) => $r['won'] > 0));
    }
    if ($board === 'timed1' || $board === 'timed2') {
        return array_values(array_filter(timed_leaderboard($f + ['minutes' => $board === 'timed1' ? 1 : 2]), fn($r) => $r['best'] > 0));
    }
    $rows = score_leaderboard(filter_scores($f + ['mode' => $board]), $board);
    return array_values(array_filter($rows, fn($r) => $r['points'] > 0));
}

function season_top3(int $i): array
{
    [$from, $to] = season_range($i);
    $top = [];
    foreach (SEASON_BOARDS as $board) {
        $top[$board] = array_column(array_slice(season_board_rows($board, $from, $to), 0, 3), 'username');
    }
    return $top;
}

function settle_seasons(): void
{
    $finished = current_season() - 1;
    if ($finished < 0) {
        return;
    }
    $state = read_json('seasons.json', ['settled' => -1, 'results' => []]);
    if (($state['settled'] ?? -1) >= $finished) {
        return;
    }

    $lock = @fopen(DATA_DIR . '/seasons.lock', 'c');
    if ($lock === false || !flock($lock, LOCK_EX | LOCK_NB)) {
        return;
    }
    $state = read_json('seasons.json', ['settled' => -1, 'results' => []]);
    for ($i = ($state['settled'] ?? -1) + 1; $i <= $finished; $i++) {
        $top = season_top3($i);
        $state['results'][(string)$i] = $top;
        award_season($i, $top);
        $state['settled'] = $i;
        write_json('seasons.json', $state);
    }
    flock($lock, LOCK_UN);
    fclose($lock);
}

function award_season(int $i, array $top): void
{
    $users = read_json('users.json');
    $won = [];
    foreach ($top as $board => $names) {
        foreach ($names as $rank => $name) {
            $won[$name][] = ['season' => $i, 'board' => $board, 'rank' => $rank + 1];
        }
    }
    foreach ($users as &$u) {
        foreach ($won[$u['username']] ?? [] as $title) {
            $have = $u['season_titles'] ?? [];
            if (!in_array(season_title_id($title), array_map('season_title_id', $have), true)) {
                $have[] = $title;
            }
            $u['season_titles'] = $have;
        }
    }
    unset($u);
    write_json('users.json', $users);

    foreach ($won as $name => $titles) {
        foreach ($titles as $t) {
            notify($name, 'season_award', 'WordNerd', ['title' => season_title_id($t)]);
        }
    }
}

function season_title_id(array $t): string
{
    return 's' . $t['season'] . '_' . $t['board'] . '_' . $t['rank'];
}

function season_titles_of(array $user): array
{
    return array_map('season_title_id', $user['season_titles'] ?? []);
}

function season_medals(array $user): array
{
    $count = [1 => 0, 2 => 0, 3 => 0];
    foreach ($user['season_titles'] ?? [] as $t) {
        $count[$t['rank']] = ($count[$t['rank']] ?? 0) + 1;
    }
    return $count;
}

function season_results(): array
{
    return read_json('seasons.json', ['settled' => -1, 'results' => []])['results'] ?? [];
}
