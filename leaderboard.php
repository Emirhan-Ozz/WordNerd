<?php
require_once __DIR__ . '/config.php';
$user = require_login();

$tab = in_array($_GET['tab'] ?? '', ['unlimited', 'challenge'], true) ? $_GET['tab'] : 'daily';

$f = read_filters(['lang', 'period', 'scope']);
$query = $f;
if ($f['scope'] === 'following') {
    $query['usernames'] = array_merge(following_of($user['username']), [$user['username']]);
}
if ($tab === 'challenge') {
    $rows = challenge_leaderboard($query);
} else {
    $rows = score_leaderboard(filter_scores($query + ['mode' => $tab]), $tab);
}

$hints = [
    'daily'     => ['leaderboard_hint', 'Sadece günlük kelimeler sayılır. 1. denemede 6 puan … 6. denemede 1 puan, zor modda +1.'],
    'unlimited' => ['leaderboard_hint_unlimited', 'Sınırsız moddaki oyunlar sayılır. Puanlama günlük modla aynı.'],
    'challenge' => ['leaderboard_hint_challenge', 'Biten meydan okuma serileri sayılır. Sıralama kazanılan seriye göre.'],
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
<section class="card">
    <div class="card-head">
        <div>
            <h2 data-i18n="leaderboard_title">Liderlik tablosu</h2>
            <p class="muted small" data-i18n="<?= $hints[$tab][0] ?>"><?= $hints[$tab][1] ?></p>
        </div>
        <?php filter_form($f, $tab === 'daily' ? 'wn_lb_filter' : 'wn_lb_filter_' . $tab, ['tab' => $tab]); ?>
    </div>
    <nav class="tabs lb-tabs">
        <a href="?tab=daily" class="<?= $tab === 'daily' ? 'active' : '' ?>" data-i18n="mode_daily">Günlük</a>
        <a href="?tab=unlimited" class="<?= $tab === 'unlimited' ? 'active' : '' ?>" data-i18n="mode_unlimited">Sınırsız</a>
        <a href="?tab=challenge" class="<?= $tab === 'challenge' ? 'active' : '' ?>" data-i18n="challenges">Meydan okumalar</a>
    </nav>

    <?php if (!$rows && array_filter($f)): ?>
        <p class="muted" data-i18n="filter_no_match">Seçilen filtreye uygun kayıt bulunamadı.</p>
    <?php elseif (!$rows): ?>
        <p class="muted" data-i18n="no_games">Henüz oyun yok.</p>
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
