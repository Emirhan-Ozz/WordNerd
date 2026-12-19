<?php
function all_challenges(): array
{
    return read_json('challenges.json');
}

function get_challenge(string $id): ?array
{
    if (!preg_match('/^[a-f0-9]{12}$/', $id)) {
        return null;
    }
    return read_json('challenges.json')[$id] ?? null;
}

function save_challenge(array $c): void
{
    $all = read_json('challenges.json');
    $all[$c['id']] = $c;
    write_json('challenges.json', $all);
}

function challenge_player_names(): array
{
    $names = [];
    foreach (all_challenges() as $c) {
        $names = array_merge($names, $c['players']);
    }
    return array_unique($names);
}

function create_challenge(array $creator, string $lang, string $format, int $size, bool $hard, array $invite): array
{
    if (is_guest($creator)) {
        return [null, ['err_guest_challenge', []]];
    }
    if (!in_array($lang, LANGS, true) || !isset(CHALLENGE_FORMATS[$format]) || !in_array($size, CHALLENGE_SIZES, true)) {
        return [null, ['err_bad_request', []]];
    }

    $invited = [];
    foreach ($invite as $name) {
        $name = ltrim(trim((string)$name), '@');
        if ($name === '') {
            continue;
        }
        $user = is_guest_name($name) ? null : find_user($name);
        if ($user === null) {
            return [null, ['err_user_not_found', ['u' => '@' . $name]]];
        }
        if ($user['username'] === $creator['username']) {
            return [null, ['err_invite_self', []]];
        }
        $invited[$user['username']] = true;
    }
    $invited = array_keys($invited);
    if (count($invited) > $size - 1) {
        return [null, ['err_too_many_invites', ['n' => $size - 1]]];
    }

    $all = read_json('challenges.json');
    do {
        $id = bin2hex(random_bytes(6));
    } while (isset($all[$id]));

    $c = [
        'id'          => $id,
        'creator'     => $creator['username'],
        'lang'        => $lang,
        'format'      => $format,
        'size'        => $size,
        'hard'        => $hard,
        'players'     => [$creator['username']],
        'invited'     => $invited,
        'answers'     => [],
        'results'     => [],
        'ended_by'    => null,
        'created_at'  => date('c'),
        'finished_at' => null,
    ];
    save_challenge($c);

    foreach ($invited as $name) {
        notify($name, 'challenge_invite', $creator['username'], ['id' => $id, 'format' => $format, 'size' => $size]);
    }
    return [$id, null];
}

function open_slots(array $c): int
{
    return $c['size'] - count($c['players']) - count($c['invited']);
}

function is_player(array $c, string $name): bool
{
    return in_array($name, $c['players'], true);
}

function can_join(array $c, string $name): bool
{
    if (is_player($c, $name) || $c['finished_at'] !== null) {
        return false;
    }
    return in_array($name, $c['invited'], true) || open_slots($c) > 0;
}

function join_challenge(array $c, array $user): bool
{
    $name = $user['username'];
    if (!can_join($c, $name)) {
        return false;
    }
    $c['invited'] = array_values(array_diff($c['invited'], [$name]));
    $c['players'][] = $name;
    save_challenge($c);
    notify($c['creator'], 'challenge_joined', $name, ['id' => $c['id']]);
    return true;
}

function decline_challenge(array $c, string $name): bool
{
    if (!in_array($name, $c['invited'], true)) {
        return false;
    }
    $c['invited'] = array_values(array_diff($c['invited'], [$name]));
    save_challenge($c);
    notify($c['creator'], 'challenge_declined', $name, ['id' => $c['id']]);
    return true;
}

function cancel_challenge(array $c, string $name): bool
{
    if ($c['creator'] !== $name || count($c['players']) >= $c['size']) {
        return false;
    }
    $all = read_json('challenges.json');
    unset($all[$c['id']]);
    write_json('challenges.json', $all);
    return true;
}

function end_challenge(array $c, string $name): bool
{
    if ($c['format'] !== 'endless' || !is_player($c, $name) || $c['finished_at'] !== null) {
        return false;
    }
    $c['ended_by'] = $name;
    $c['finished_at'] = date('c');
    save_challenge($c);
    foreach ($c['players'] as $p) {
        notify($p, 'challenge_finished', $name, ['id' => $c['id']]);
    }
    return true;
}

function has_forfeited(array $c, string $name): bool
{
    return in_array($name, $c['forfeits'] ?? [], true);
}

/** A player leaves a running series: the rest play on, and the last one standing wins at once. */
function forfeit_challenge(array $c, string $name): bool
{
    if (!is_player($c, $name) || $c['finished_at'] !== null || has_forfeited($c, $name)
        || count($c['players']) < $c['size'] || challenge_series($c)['finished']) {
        return false;
    }
    $c['forfeits'][] = $name;
    $after = challenge_series($c);
    if ($after['finished']) {
        $c['finished_at'] = date('c');
    }
    save_challenge($c);
    foreach ($c['players'] as $p) {
        if ($p !== $name) {
            notify($p, $after['finished'] ? 'challenge_finished' : 'challenge_forfeit', $name, ['id' => $c['id']]);
        }
    }
    return true;
}

function round_winner(array $results): ?string
{
    $best = null;
    $winners = [];
    foreach ($results as $name => $r) {
        if (!$r['won']) {
            continue;
        }
        if ($best === null || $r['attempts'] < $best) {
            $best = $r['attempts'];
            $winners = [$name];
        } elseif ($r['attempts'] === $best) {
            $winners[] = $name;
        }
    }
    return count($winners) === 1 ? $winners[0] : null;
}

function challenge_series(array $c): array
{
    $nominal = CHALLENGE_FORMATS[$c['format']];
    $wins = array_fill_keys($c['players'], 0);
    $forfeits = $c['forfeits'] ?? [];
    $active = array_values(array_diff($c['players'], $forfeits));
    // players who left can never top the table
    $rank = function () use (&$wins, $forfeits): array {
        $sorted = array_diff_key($wins, array_flip($forfeits));
        arsort($sorted);
        return $sorted;
    };
    $rounds = [];
    $length = $nominal;
    $winner = null;
    $decided = false;

    while (count($c['players']) >= $c['size']) {
        $i = count($rounds);
        $res = [];
        $any = false;
        foreach ($c['players'] as $p) {
            if (!isset($c['results'][$p][$i])) {
                if (in_array($p, $forfeits, true)) {
                    // a player who left loses every round they did not play
                    $res[$p] = ['won' => false, 'attempts' => MAX_GUESSES + 1];
                    continue;
                }
                break 2;
            }
            $any = true;
            $res[$p] = $c['results'][$p][$i];
        }
        if (!$any) {
            break;
        }
        $w = round_winner($res);
        $rounds[] = $w;
        if ($w !== null) {
            $wins[$w]++;
        }
        if ($nominal === 0) {
            continue;
        }
        $sorted = $rank();
        $top = array_values($sorted);
        $remaining = $length - count($rounds);
        if ($top[0] - ($top[1] ?? 0) > $remaining) {
            $decided = true;
            $winner = array_key_first($sorted);
            break;
        }
        if ($remaining === 0) {
            $decided = true;
            break;
        }
    }

    if ($forfeits && count($active) <= 1 && !$decided) {
        $decided = true;
        $winner = $active[0] ?? null;
    } elseif ($nominal === 0 && $c['ended_by'] !== null) {
        $decided = true;
        $sorted = $rank();
        $top = array_values($sorted);
        if ($top && $top[0] > ($top[1] ?? 0)) {
            $winner = array_key_first($sorted);
        }
    }

    return [
        'wins'     => $wins,
        'rounds'   => $rounds,
        'length'   => $nominal === 0 ? null : $length,
        'finished' => $decided,
        'winner'   => $winner,
    ];
}

function next_round(array $c, array $series, string $name): ?int
{
    if (!is_player($c, $name) || has_forfeited($c, $name) || $series['finished'] || count($c['players']) < $c['size']) {
        return null;
    }
    $i = count($c['results'][$name] ?? []);
    if ($series['length'] !== null && $i >= $series['length']) {
        return null;
    }
    return $i;
}

function round_answer(array &$c, int $i): string
{
    if (!isset($c['answers'][$i])) {
        $word = random_word($c['lang']);
        for ($try = 0; $try < 20 && in_array($word, $c['answers'], true); $try++) {
            $word = random_word($c['lang']);
        }
        $c['answers'][$i] = $word;
        save_challenge($c);
    }
    return $c['answers'][$i];
}

function challenge_result(array $game): array
{
    return [
        'won'      => $game['status'] === 'won',
        'attempts' => count($game['rows']),
        'words'    => array_column($game['rows'], 'word'),
        'at'       => date('c'),
    ];
}

function challenge_version(array $c): string
{
    return md5(json_encode([$c['players'], $c['invited'], array_map('count', $c['results']), $c['finished_at'], $c['forfeits'] ?? []]));
}

const TYPING_TTL = 20;

function set_typing(string $id, string $username, int $round, int $count): void
{
    $path   = DATA_DIR . '/typing.json';
    $handle = @fopen($path, 'c+');
    if ($handle === false) {
        return;
    }
    flock($handle, LOCK_EX);
    $data = json_decode(stream_get_contents($handle) ?: '[]', true);
    $data = is_array($data) ? $data : [];
    $now  = time();
    foreach ($data as $cid => $users) {
        $data[$cid] = array_filter((array)$users, fn($t) => ($t['t'] ?? 0) > $now - TYPING_TTL);
        if (!$data[$cid]) {
            unset($data[$cid]);
        }
    }
    $data[$id][$username] = ['r' => $round, 'n' => $count, 't' => $now];
    ftruncate($handle, 0);
    rewind($handle);
    fwrite($handle, json_encode($data));
    fflush($handle);
    flock($handle, LOCK_UN);
    fclose($handle);
}

function typing_counts(string $id, int $round): array
{
    try {
        $data = read_json('typing.json');
    } catch (StorageException $ex) {
        return [];
    }
    $out = [];
    foreach ((array)($data[$id] ?? []) as $name => $t) {
        if (($t['r'] ?? -1) === $round && ($t['t'] ?? 0) > time() - TYPING_TTL) {
            $out[$name] = (int)$t['n'];
        }
    }
    return $out;
}

function record_live(string $id, string $username, array $game): void
{
    $c = get_challenge($id);
    if ($c === null || !is_player($c, $username)) {
        return;
    }
    $c['live'][$username][$game['round']] = array_column($game['rows'], 'word');
    save_challenge($c);
}

function record_round(string $id, string $username, array $game): void
{
    $c = get_challenge($id);
    if ($c === null || !is_player($c, $username)) {
        return;
    }
    $i = $game['round'];
    if (count($c['results'][$username] ?? []) !== $i) {
        return;
    }
    $before = challenge_series($c);
    $c['results'][$username][$i] = challenge_result($game);
    $c['live'][$username][$i] = array_column($game['rows'], 'word');
    $after = challenge_series($c);
    if (!$before['finished'] && $after['finished']) {
        $c['finished_at'] = date('c');
        foreach ($c['players'] as $p) {
            notify($p, 'challenge_finished', $username, ['id' => $id]);
        }
    }
    save_challenge($c);
}

function challenges_of(string $username): array
{
    $list = array_filter(all_challenges(), function ($c) use ($username) {
        return is_player($c, $username) || in_array($username, $c['invited'], true);
    });
    usort($list, fn($a, $b) => strcmp($b['created_at'], $a['created_at']));
    return $list;
}

function challenge_stats(string $username): array
{
    $stats = ['played' => 0, 'won' => 0, 'draw' => 0, 'lost' => 0, 'active' => 0, 'rounds' => 0, 'round_wins' => 0];
    foreach (challenges_of($username) as $c) {
        if (!is_player($c, $username)) {
            continue;
        }
        $s = challenge_series($c);
        $stats['rounds'] += count($s['rounds']);
        $stats['round_wins'] += $s['wins'][$username] ?? 0;
        if (!$s['finished']) {
            $stats['active']++;
            continue;
        }
        $stats['played']++;
        if ($s['winner'] === $username) {
            $stats['won']++;
        } elseif ($s['winner'] === null) {
            $stats['draw']++;
        } else {
            $stats['lost']++;
        }
    }
    return $stats;
}

function remove_challenges_of(string $username): void
{
    $all = read_json('challenges.json');
    foreach ($all as $id => $c) {
        if (is_player($c, $username)) {
            unset($all[$id]);
            continue;
        }
        $all[$id]['invited'] = array_values(array_diff($c['invited'], [$username]));
    }
    write_json('challenges.json', $all);
}

function format_label(string $format): string
{
    return $format === 'endless' ? '∞' : strtoupper($format);
}

function challenge_status(array $c, array $series, string $name): array
{
    if ($series['finished']) {
        if ($series['winner'] === null) {
            return ['st_draw', []];
        }
        return $series['winner'] === $name ? ['st_won', []] : ['st_winner', ['u' => '@' . $series['winner']]];
    }
    if (in_array($name, $c['invited'], true)) {
        return ['st_invited', ['u' => '@' . $c['creator']]];
    }
    if (has_forfeited($c, $name)) {
        return ['st_forfeited', []];
    }
    $next = next_round($c, $series, $name);
    if ($next !== null) {
        return ['st_your_turn', ['r' => $next + 1]];
    }
    if (count($c['players']) < $c['size']) {
        return ['st_waiting_players', ['n' => count($c['players']), 'm' => $c['size']]];
    }
    return ['st_waiting_others', []];
}

function series_score(array $series): string
{
    return implode(' - ', array_values($series['wins']));
}
