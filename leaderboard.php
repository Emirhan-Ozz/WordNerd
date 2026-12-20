<?php
require_once __DIR__ . '/config.php';
$user = require_login();

$tab = in_array($_GET['tab'] ?? '', ['unlimited', 'challenge', 'timed'], true) ? $_GET['tab'] : 'daily';
$minutes = in_array((int)($_GET['minutes'] ?? 1), TIMED_MINUTES, true) ? (int)($_GET['minutes'] ?? 1) : 1;
$season = current_season();
[$seasonFrom, $seasonTo] = season_range(max(0, $season));
$lastResults = $season > 0 ? (season_results()[(string)($season - 1)] ?? null) : null;

$f = read_filters(['lang', 'period', 'scope']);
$query = $f;
if ($f['scope'] === 'following') {
    $query['usernames'] = array_merge(following_of($user['username']), [$user['username']]);
}
if ($tab === 'challenge') {
    $rows = challenge_leaderboard($query);
} elseif ($tab === 'timed') {
    $rows = timed_leaderboard($query + ['minutes' => $minutes]);
} else {
    $rows = score_leaderboard(filter_scores($query + ['mode' => $tab]), $tab);
}

$hints = [
    'daily'     => ['leaderboard_hint', 'Sadece günlük kelimeler sayılır. 1. denemede 6 puan … 6. denemede 1 puan, zor modda +1.'],
    'unlimited' => ['leaderboard_hint_unlimited', 'Sınırsız moddaki oyunlar sayılır. Puanlama günlük modla aynı.'],
    'challenge' => ['leaderboard_hint_challenge', 'Biten meydan okuma serileri sayılır. Sıralama kazanılan seriye göre.'],
    'timed'     => ['leaderboard_hint_timed', 'Zamanlı modda bir oyunda topladığın en yüksek puan sayılır.'],
];

function player_cell(array $r): void
{
    ?>
    <td>
        <a class="player" href="profile.php?u=<?= e(rawurlencode($r['username'])) ?>">
            <?= avatar_tag($r['avatar'], 36) ?>
            <div>
                <div><?= e($r['username']) ?></div>
                <?php if ($r['title'] !== 'none'): ?>
                    <small class="muted" data-i18n="title_<?= e($r['title']) ?>"><?= e($r['title']) ?></small>
                <?php endif; ?>
            </div>
        </a>
    </td>
    <?php
}

page_header('nav_leaderboard', 'Liderlik', 'leaderboard.php');
?>
<section class="card season-card">
    <div class="season-head">
        <span class="season-badge">S<?= max(0, $season) ?></span>
        <div>
            <?php if ($season < 0): ?>
                <b data-i18n="season_upcoming" data-i18n-params="<?= e(json_encode(['s' => season_label(0), 'd' => date('d.m.Y', strtotime($seasonFrom))])) ?>">Sezon S0 yakında başlıyor</b>
            <?php else: ?>
                <b data-i18n="season_now" data-i18n-params="<?= e(json_encode(['s' => season_label($season), 'a' => date('d.m', strtotime($seasonFrom)), 'b' => date('d.m.Y', strtotime($seasonTo)), 'n' => (int)((strtotime($seasonTo) - strtotime(date('Y-m-d'))) / 86400) + 1])) ?>">Sezon</b>
            <?php endif; ?>
            <p class="muted small" data-i18n="season_hint">Her sezon 2 hafta sürer ve pazartesi başlar. Sezon sonunda her tabloda ilk 3'e özel unvan ve başarım verilir.</p>
        </div>
        <?php if ($season >= 0): ?>
            <a class="btn small" href="?tab=<?= e($tab) ?>&amp;period=season<?= $tab === 'timed' ? '&amp;minutes=' . $minutes : '' ?>" data-i18n="season_show">Bu sezonu göster</a>
        <?php endif; ?>
    </div>
    <?php if ($lastResults): ?>
        <div class="season-winners">
            <b data-i18n="season_last_winners" data-i18n-params="<?= e(json_encode(['s' => season_label($season - 1)])) ?>">Geçen sezonun kazananları</b>
            <ul>
                <?php foreach ($lastResults as $board => $names): if (!$names) continue; ?>
                    <li><span data-i18n="board_<?= e($board) ?>"><?= e($board) ?></span>:
                        <?php foreach ($names as $i => $name): ?>
                            <?= ['🥇', '🥈', '🥉'][$i] ?> <a href="profile.php?u=<?= e(rawurlencode($name)) ?>">@<?= e($name) ?></a>
                        <?php endforeach; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
</section>

<section class="card">
    <div class="card-head">
        <div>
            <h2 data-i18n="leaderboard_title">Liderlik tablosu</h2>
            <p class="muted small" data-i18n="<?= $hints[$tab][0] ?>"><?= $hints[$tab][1] ?></p>
        </div>
        <?php filter_form($f, $tab === 'daily' ? 'wn_lb_filter' : 'wn_lb_filter_' . $tab, $tab === 'timed' ? ['tab' => $tab, 'minutes' => $minutes] : ['tab' => $tab]); ?>
    </div>
    <nav class="tabs lb-tabs">
        <a href="?tab=daily" class="<?= $tab === 'daily' ? 'active' : '' ?>" data-i18n="mode_daily">Günlük</a>
        <a href="?tab=unlimited" class="<?= $tab === 'unlimited' ? 'active' : '' ?>" data-i18n="mode_unlimited">Sınırsız</a>
        <a href="?tab=challenge" class="<?= $tab === 'challenge' ? 'active' : '' ?>" data-i18n="challenges">Meydan okumalar</a>
        <a href="?tab=timed" class="<?= $tab === 'timed' ? 'active' : '' ?>" data-i18n="nav_timed">Zamanlı</a>
    </nav>
    <?php if ($tab === 'timed'): ?>
        <nav class="tabs lb-tabs sub-tabs">
            <?php foreach (TIMED_MINUTES as $m): ?>
                <a href="?tab=timed&amp;minutes=<?= $m ?>" class="<?= $minutes === $m ? 'active' : '' ?>" data-i18n="timed_n_min" data-i18n-params="<?= e(json_encode(['n' => $m])) ?>"><?= $m ?> dk</a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>

    <?php if (!$rows && array_filter($f)): ?>
        <p class="muted" data-i18n="filter_no_match">Seçilen filtreye uygun kayıt bulunamadı.</p>
    <?php elseif (!$rows): ?>
        <p class="muted" data-i18n="no_games">Henüz oyun yok.</p>
    <?php elseif ($tab === 'timed'): ?>
        <div class="table-wrap">
        <table class="table leaderboard">
            <thead><tr>
                <th>#</th><th data-i18n="player">Oyuncu</th><th data-i18n="timed_best">En iyi puan</th>
                <th data-i18n="timed_best_words">Kelime</th><th data-i18n="timed_avg">Ortalama</th><th data-i18n="timed_runs">Oyun</th>
            </tr></thead>
            <tbody>
            <?php foreach ($rows as $i => $r): ?>
                <tr class="<?= $r['username'] === $user['username'] ? 'me' : '' ?>">
                    <td class="rank"><?= ['🥇', '🥈', '🥉'][$i] ?? $i + 1 ?></td>
                    <?php player_cell($r); ?>
                    <td><b><?= $r['best'] ?></b></td>
                    <td><?= $r['best_solved'] ?></td>
                    <td><?= $r['avg'] ?></td>
                    <td><?= $r['runs'] ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php elseif ($tab === 'challenge'): ?>
        <div class="table-wrap">
        <table class="table leaderboard">
            <thead><tr>
                <th>#</th><th data-i18n="player">Oyuncu</th><th data-i18n="ch_won">Kazanılan</th>
                <th data-i18n="ch_draw">Berabere</th><th data-i18n="ch_lost">Kaybedilen</th>
                <th data-i18n="ch_played">Biten seri</th><th data-i18n="win_rate">Kazanma</th>
                <th data-i18n="ch_round_wins">Kazanılan tur</th>
            </tr></thead>
            <tbody>
            <?php foreach ($rows as $i => $r): ?>
                <tr class="<?= $r['username'] === $user['username'] ? 'me' : '' ?>">
                    <td class="rank"><?= ['🥇', '🥈', '🥉'][$i] ?? $i + 1 ?></td>
                    <?php player_cell($r); ?>
                    <td><b><?= $r['won'] ?></b></td>
                    <td><?= $r['draw'] ?></td>
                    <td><?= $r['lost'] ?></td>
                    <td><?= $r['played'] ?></td>
                    <td>%<?= $r['win_rate'] ?></td>
                    <td><?= $r['round_wins'] ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php else: ?>
        <div class="table-wrap">
        <table class="table leaderboard">
            <thead><tr>
                <th>#</th><th data-i18n="player">Oyuncu</th><th data-i18n="points">Puan</th>
                <th data-i18n="wins">Kazanılan</th><th data-i18n="played">Oynanan</th>
                <?php if ($tab === 'unlimited'): ?><th data-i18n="win_rate">Kazanma</th><?php endif; ?>
                <th data-i18n="avg_guesses">Ort. deneme</th>
                <?php if ($tab === 'daily'): ?>
                    <th data-i18n="daily_streak">Günlük seri</th>
                <?php else: ?>
                    <th data-i18n="best_streak">En iyi seri</th>
                <?php endif; ?>
            </tr></thead>
            <tbody>
            <?php foreach ($rows as $i => $r): ?>
                <tr class="<?= $r['username'] === $user['username'] ? 'me' : '' ?>">
                    <td class="rank"><?= ['🥇', '🥈', '🥉'][$i] ?? $i + 1 ?></td>
                    <?php player_cell($r); ?>
                    <td><b><?= $r['points'] ?></b></td>
                    <td><?= $r['wins'] ?></td>
                    <td><?= $r['played'] ?></td>
                    <?php if ($tab === 'unlimited'): ?><td>%<?= $r['win_rate'] ?></td><?php endif; ?>
                    <td><?= $r['avg'] ?? '–' ?></td>
                    <td><?= $r['streak'] > 0 ? '🔥 ' . $r['streak'] : '–' ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>
</section>
<?php page_footer(); ?>
