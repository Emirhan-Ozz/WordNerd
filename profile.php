<?php
require_once __DIR__ . '/config.php';
$me = require_login();
if (isset($_GET['u'])) {
    $user = find_user_or_404(get_text('u'));
} else {
    $user = require_member();
}
$isMe = $user['username'] === $me['username'];

$allDaily = daily_scores($user['username']);
$ach = achievements($allDaily, achievement_extras($user['username']));
$unlockAll = unlocks_all($user);
$itemAch = $unlockAll ? with_all_unlocked($ach) : $ach;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isMe) {
    if (!check_csrf()) {
        flash('err_csrf', 'error');
    } elseif (post_text('action') === 'unlock_all' && $user['role'] === 'admin') {
        set_unlock_all($user['username'], !$unlockAll);
        flash($unlockAll ? 'msg_unlock_all_off' : 'msg_unlock_all_on');
    } elseif (post_text('action') !== 'save_avatar') {
        flash('err_bad_request', 'error');
    } else {
        save_avatar($user['username'], validate_avatar(is_array($_POST['avatar'] ?? null) ? $_POST['avatar'] : [], $itemAch, season_titles_of($user)));
        flash('msg_avatar_saved');
    }
    header('Location: profile.php?' . ($_SERVER['QUERY_STRING'] ?? ''));
    exit;
}

$avatar = avatar_of($user);
$streak = streaks($allDaily);
$points = array_sum(array_map('game_points', $allDaily));

$tab = ($_GET['tab'] ?? '') === 'unlimited' ? 'unlimited' : 'daily';
$f = read_filters(['lang']);
$scores = filter_scores($f + ['username' => $user['username'], 'mode' => $tab]);
$stats = user_stats($scores);
$tabStreak = $tab === 'daily' ? streaks($scores) : ['current' => $stats['streak'], 'best' => $stats['best']];
$maxDist = max(1, max($stats['dist']));
$recent = array_slice(array_reverse($scores), 0, 10);

$rewardItems = [];
foreach (AVATAR_CATALOG as $slot => $items) {
    foreach ($items as $item => $need) {
        if ($need !== null) {
            $rewardItems[$need][] = "{$slot}_{$item}";
        }
    }
}

$cStats = challenge_stats($user['username']);
$followers = followers_of($user['username']);
$following = following_of($user['username']);
$qs = $isMe ? '' : 'u=' . rawurlencode($user['username']) . '&';

$colorSlots = ['skin', 'hairColor', 'bg'];
$shapeSlots = ['hair', 'face', 'outfit', 'hat', 'glasses'];

page_header('nav_profile', 'Profil', $isMe ? 'profile.php' : '');
?>
<section class="card profile-head" id="profileHead">
    <span class="profile-banner banner-<?= e($avatar['banner']) ?>" id="profileBanner" aria-hidden="true"></span>
    <div class="profile-avatar"><?= avatar_tag($avatar, 120) ?></div>
    <div class="profile-info">
        <h2>@<?= e($user['username']) ?></h2>
        <?php if ($avatar['title'] !== 'none'): ?>
            <span class="badge accent" data-i18n="title_<?= e($avatar['title']) ?>"><?= e($avatar['title']) ?></span>
        <?php endif; ?>
        <div class="profile-stats">
            <div><b>🔥 <?= $streak['current'] ?></b><span data-i18n="daily_streak">Günlük seri</span></div>
            <div><b><?= $streak['best'] ?></b><span data-i18n="best_streak">En iyi seri</span></div>
            <div><b><?= $points ?></b><span data-i18n="points">Puan</span></div>
            <div><b><?= count(array_filter($ach, fn($a) => $a['unlocked'])) ?>/<?= count($ach) ?></b><span data-i18n="rewards">Ödüller</span></div>
        </div>
        <div class="follow-stats">
            <?= follow_preview($user['username'], 'followers', $followers) ?>
            <?= follow_preview($user['username'], 'following', $following) ?>
        </div>
    </div>
    <?php if ($isMe): ?>
        <div class="profile-actions">
            <button type="button" class="btn primary" id="editAvatarBtn" data-i18n="edit_avatar">Avatarı düzenle</button>
            <?php if ($user['role'] === 'admin'): ?>
                <form method="post" class="inline-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="unlock_all">
                    <button class="btn <?= $unlockAll ? 'primary' : '' ?>" aria-pressed="<?= $unlockAll ? 'true' : 'false' ?>">
                        <span aria-hidden="true"><?= $unlockAll ? '🔓' : '🔒' ?></span>
                        <span data-i18n="<?= $unlockAll ? 'unlock_all_off' : 'unlock_all_on' ?>"><?= $unlockAll ? 'Kilitleri geri kapat' : 'Tüm kilitleri aç' ?></span>
                    </button>
                </form>
            <?php endif; ?>
            <?php if (!is_guest($me)): ?>
                <a class="btn" href="notebook.php"><span aria-hidden="true">📒</span> <span data-i18n="nav_notebook">Kelime defteri</span></a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="profile-actions">
            <?= follow_button($me['username'], $user['username']) ?>
            <?php if (!is_guest($me)): ?>
                <a class="btn small" href="challenges.php?invite=<?= e(rawurlencode($user['username'])) ?>" data-i18n="challenge_friend">Meydan oku</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</section>

<?php if ($isMe): ?>

<section class="card" id="avatarEditor" hidden>
    <div class="card-head">
        <h2 data-i18n="edit_avatar">Avatarı düzenle</h2>
    </div>
    <form method="post" class="avatar-editor" id="avatarForm">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_avatar">
        <div class="editor-preview"><span class="avatar" id="avatarPreview" style="width:160px;height:160px" data-avatar="<?= e(json_encode($avatar)) ?>"></span></div>
        <div class="editor-options">
            <?php foreach (array_merge($colorSlots, $shapeSlots) as $slot): ?>
            <fieldset class="opt-group">
                <legend data-i18n="slot_<?= $slot ?>"><?= $slot ?></legend>
                <div class="opts <?= in_array($slot, $colorSlots, true) ? 'swatches' : 'thumbs' ?>">
                <?php foreach (AVATAR_CATALOG[$slot] as $item => $need):
                    $locked = $need !== null && !$itemAch[$need]['unlocked'];
                    $preview = array_merge($avatar, [$slot => $item]);
                ?>
                    <label class="opt <?= $locked ? 'locked' : '' ?>" <?= $locked ? 'data-need="' . e($need) . '"' : '' ?> data-i18n-title="item_<?= $slot ?>_<?= $item ?>">
                        <input type="radio" name="avatar[<?= $slot ?>]" value="<?= e($item) ?>"
                               <?= $avatar[$slot] === $item ? 'checked' : '' ?> <?= $locked ? 'disabled' : '' ?>>
                        <?php if (in_array($slot, $colorSlots, true)): ?>
                            <span class="swatch" data-slot="<?= $slot ?>" data-item="<?= e($item) ?>"></span>
                        <?php else: ?>
                            <span class="avatar thumb" data-slot="<?= $slot ?>" data-avatar="<?= e(json_encode($preview)) ?>"></span>
                        <?php endif; ?>
                        <?php if ($locked): ?><span class="lock" aria-hidden="true">🔒</span><?php endif; ?>
                    </label>
                <?php endforeach; ?>
                </div>
            </fieldset>
            <?php endforeach; ?>
            <fieldset class="opt-group banner-group">
                <legend data-i18n="slot_banner">Profil arka planı</legend>
                <div class="opts banners">
                <?php foreach (AVATAR_CATALOG['banner'] as $item => $need):
                    $locked = $need !== null && !$itemAch[$need]['unlocked']; ?>
                    <label class="opt <?= $locked ? 'locked' : '' ?>" <?= $locked ? 'data-need="' . e($need) . '"' : '' ?> data-i18n-title="item_banner_<?= $item ?>">
                        <input type="radio" name="avatar[banner]" value="<?= e($item) ?>"
                               <?= $avatar['banner'] === $item ? 'checked' : '' ?> <?= $locked ? 'disabled' : '' ?>>
                        <span class="banner-swatch"><span class="profile-banner banner-<?= e($item) ?>"></span></span>
                        <?php if ($locked): ?><span class="lock" aria-hidden="true">🔒</span><?php endif; ?>
                    </label>
                <?php endforeach; ?>
                </div>
            </fieldset>
            <fieldset class="opt-group">
                <legend data-i18n="slot_title">Unvan</legend>
                <select name="avatar[title]">
                    <?php foreach (season_titles_of($user) as $item): ?>
                        <option value="<?= e($item) ?>" <?= $avatar['title'] === $item ? 'selected' : '' ?> data-i18n="title_<?= e($item) ?>"><?= e($item) ?></option>
                    <?php endforeach; ?>
                    <?php foreach (AVATAR_CATALOG['title'] as $item => $need):
                        $locked = $need !== null && !$itemAch[$need]['unlocked']; ?>
                        <option value="<?= e($item) ?>" <?= $avatar['title'] === $item ? 'selected' : '' ?> <?= $locked ? 'disabled' : '' ?>
                                data-i18n="title_<?= e($item) ?>"><?= e($item) ?></option>
                    <?php endforeach; ?>
                </select>
            </fieldset>
        </div>
        <div class="editor-actions">
            <button class="btn primary" data-i18n="save">Kaydet</button>
            <button type="button" class="btn ghost" id="cancelAvatarBtn" data-i18n="cancel">Vazgeç</button>
        </div>
    </form>
</section>
<?php endif; ?>

<section class="card" id="challenges">
    <div class="card-head">
        <h2 data-i18n="challenges">Meydan okumalar</h2>
        <?php if ($isMe): ?><a class="btn small" href="challenges.php" data-i18n="see_all">tümünü gör</a><?php endif; ?>
    </div>
    <div class="tiles">
        <div class="tile"><b><?= $cStats['played'] ?></b><span data-i18n="ch_played">Biten seri</span></div>
        <div class="tile"><b><?= $cStats['won'] ?></b><span data-i18n="ch_won">Kazanılan</span></div>
        <div class="tile"><b><?= $cStats['draw'] ?></b><span data-i18n="ch_draw">Berabere</span></div>
        <div class="tile"><b><?= $cStats['lost'] ?></b><span data-i18n="ch_lost">Kaybedilen</span></div>
    </div>
    <p class="muted small">
        <span data-i18n="ch_active">Devam eden</span>: <b><?= $cStats['active'] ?></b>
        · <span data-i18n="ch_rounds">Oynanan tur</span>: <b><?= $cStats['rounds'] ?></b>
        · <span data-i18n="ch_round_wins">Kazanılan tur</span>: <b><?= $cStats['round_wins'] ?></b>
    </p>
</section>

<section class="card" id="rewards">
    <h2 data-i18n="rewards">Ödüller</h2>
    <?php if (season_titles_of($user)): ?>
        <p class="muted small" data-i18n="season_titles_label">Sezon unvanları</p>
        <div class="season-titles">
            <?php foreach (season_titles_of($user) as $t): ?>
                <span class="badge accent" data-i18n="title_<?= e($t) ?>"><?= e($t) ?></span>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <?php if ($unlockAll && $isMe): ?>
        <p class="badge accent" data-i18n="unlock_all_note">Admin modu: tüm avatar parçaları açık. Başarım ilerlemen gerçek değerleri gösterir.</p>
    <?php endif; ?>
    <p class="muted" data-i18n="rewards_hint">Seriler günlük oyunlardan sayılır; diğer ödüller günlük, sınırsız ve meydan okuma oyunlarından kazanılır.</p>
    <?php
    $levelOrder = ['easy' => 0, 'medium' => 1, 'hard' => 2];
    $achList = array_values($ach);
    usort($achList, fn($x, $y) => $levelOrder[$x['level']] <=> $levelOrder[$y['level']]);
    ?>
    <div class="achievements">
        <?php foreach ($achList as $a): ?>
        <div class="ach <?= $a['unlocked'] ? 'done' : '' ?>">
            <div class="ach-icon" aria-hidden="true"><?= $a['unlocked'] ? '🏆' : '🔒' ?></div>
            <div class="ach-body">
                <div class="ach-title">
                    <b data-i18n="ach_<?= $a['id'] ?>"><?= $a['id'] ?></b>
                    <span class="lvl lvl-<?= $a['level'] ?>" data-i18n="lvl_<?= $a['level'] ?>"><?= $a['level'] ?></span>
                </div>
                <small class="muted">
                    <?php foreach ($rewardItems[$a['id']] ?? [] as $i => $itemKey): ?>
                        <?= $i > 0 ? ' + ' : '' ?><span data-i18n="item_<?= e($itemKey) ?>"><?= e($itemKey) ?></span>
                    <?php endforeach; ?>
                </small>
                <div class="progress" title="<?= $a['progress'] ?>/<?= $a['target'] ?>">
                    <span style="width: <?= round($a['progress'] / $a['target'] * 100) ?>%"></span>
                </div>
                <small class="muted"><?= $a['progress'] ?> / <?= $a['target'] ?></small>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</section>

<section class="card" id="stats">
    <div class="card-head">
        <nav class="tabs">
            <a href="?<?= $qs ?>tab=daily" class="<?= $tab === 'daily' ? 'active' : '' ?>" data-i18n="mode_daily">Günlük</a>
            <a href="?<?= $qs ?>tab=unlimited" class="<?= $tab === 'unlimited' ? 'active' : '' ?>" data-i18n="mode_unlimited">Sınırsız</a>
        </nav>
        <?php filter_form($f, ($isMe ? 'wn_profile_filter_' : 'wn_profile_other_') . $tab, $isMe ? ['tab' => $tab] : ['u' => $user['username'], 'tab' => $tab]); ?>
    </div>

    <div class="tiles">
        <div class="tile"><b><?= $stats['played'] ?></b><span data-i18n="played">Oynanan</span></div>
        <div class="tile"><b>%<?= $stats['win_rate'] ?></b><span data-i18n="win_rate">Kazanma</span></div>
        <div class="tile"><b><?= $tabStreak['current'] ?></b><span data-i18n="<?= $tab === 'daily' ? 'streak_days' : 'streak' ?>">Seri</span></div>
        <div class="tile"><b><?= $tabStreak['best'] ?></b><span data-i18n="best_streak">En iyi seri</span></div>
    </div>

    <h3 data-i18n="distribution">Tahmin dağılımı</h3>
    <div class="dist">
        <?php foreach ($stats['dist'] as $try => $count): ?>
            <div class="dist-row">
                <span class="dist-label"><?= $try ?></span>
                <div class="dist-bar" style="width: <?= max(6, round($count / $maxDist * 100)) ?>%"><?= $count ?></div>
            </div>
        <?php endforeach; ?>
    </div>

    <h3 data-i18n="recent_games">Son oyunlar</h3>
    <?php if (!$recent && $f['lang'] !== ''): ?>
        <p class="muted" data-i18n="filter_no_match">Seçilen filtreye uygun kayıt bulunamadı.</p>
    <?php elseif (!$recent): ?>
        <p class="muted" data-i18n="no_games">Henüz oyun yok.</p>
    <?php else: ?>
        <table class="table">
            <thead><tr>
                <th data-i18n="date">Tarih</th><th data-i18n="lang">Dil</th>
                <th data-i18n="word">Kelime</th><th data-i18n="result">Sonuç</th>
                <?php if ($tab === 'daily'): ?><th data-i18n="points">Puan</th><?php endif; ?>
            </tr></thead>
            <tbody>
            <?php foreach ($recent as $s): ?>
                <tr>
                    <td><?= e($s['date']) ?></td>
                    <td><?= e(strtoupper($s['lang'])) ?><?= $s['hard'] ? ' · <span data-i18n="hard_short">zor</span>' : '' ?></td>
                    <td class="mono"><?= can_see_answer($s, $me['username']) ? e(upper($s['answer'] ?? (end($s['words']) ?: ''), $s['lang'])) : '?????' ?></td>
                    <td><?= $s['won'] ? '✅ ' . $s['attempts'] . '/' . MAX_GUESSES : '❌ X/' . MAX_GUESSES ?></td>
                    <?php if ($tab === 'daily'): ?><td><?= game_points($s) ?></td><?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
<?php page_footer($isMe ? ['assets/js/profile.js'] : []); ?>
