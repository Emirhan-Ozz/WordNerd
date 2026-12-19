<?php
require_once __DIR__ . '/config.php';
$me = require_login();
$guest = is_guest($me);

$error = null;
$old = ['kind' => '', 'lang' => 'tr', 'format' => 'bo3', 'size' => 3, 'hard' => false, 'invite' => []];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kind = post_text('kind');
    $invite = array_values(array_filter((array)($_POST['invite'] ?? []), fn($n) => is_string($n) && trim($n) !== ''));
    $size = $kind === 'group' ? 3 : 2;
    $old = [
        'kind'   => $kind,
        'lang'   => post_text('lang'),
        'format' => post_text('format'),
        'size'   => $size,
        'hard'   => !empty($_POST['hard']),
        'invite' => $invite,
    ];
    if (!check_csrf()) {
        $error = ['err_csrf', []];
    } elseif ($guest) {
        $error = ['err_guest_challenge', []];
    } elseif (!in_array($kind, ['friend', 'link', 'group'], true)) {
        $error = ['err_bad_request', []];
    } elseif ($kind === 'friend' && count($invite) !== 1) {
        $error = ['err_invite_required', []];
    } else {
        [$id, $error] = create_challenge($me, $old['lang'], $old['format'], $size, $old['hard'], $kind === 'link' ? [] : $invite);
        if ($id !== null) {
            header('Location: challenge.php?id=' . $id . '&created=1');
            exit;
        }
    }
}

if (!$guest && !$old['invite'] && get_text('invite') !== '') {
    $old['kind'] = 'friend';
    $old['invite'] = [get_text('invite')];
}

$friends = $guest ? [] : array_values(array_unique(array_merge(following_of($me['username']), followers_of($me['username']))));

$invites = $active = $done = [];
foreach (challenges_of($me['username']) as $c) {
    $series = challenge_series($c);
    $row = ['c' => $c, 's' => $series, 'status' => challenge_status($c, $series, $me['username'])];
    if (!is_player($c, $me['username'])) {
        $invites[] = $row;
    } elseif ($series['finished']) {
        $done[] = $row;
    } else {
        $active[] = $row;
    }
}
$done = array_slice($done, 0, 15);

$avatars = [];
foreach (read_json('users.json') as $u) {
    $avatars[$u['username']] = avatar_of($u);
}

function challenge_row(array $row, array $avatars, string $me): void
{
    $c = $row['c'];
    [$key, $params] = $row['status'];
    $others = array_values(array_diff(array_merge($c['players'], $c['invited']), [$me]));
    ?>
    <li class="ch-row">
        <a class="ch-main" href="challenge.php?id=<?= e($c['id']) ?>">
            <span class="ch-avatars">
                <?php foreach (array_slice($others, 0, 3) as $name): ?>
                    <?= avatar_tag($avatars[$name] ?? avatar_of([]), 32) ?>
                <?php endforeach; ?>
                <?php if (!$others): ?><span class="ch-empty">?</span><?php endif; ?>
            </span>
            <span class="ch-text">
                <b><?= $others ? e(implode(', ', array_map(fn($n) => '@' . $n, $others))) : '<span data-i18n="ch_open_slot">Boş yer</span>' ?></b>
                <small class="muted">
                    <span class="badge"><?= e(format_label($c['format'])) ?></span>
                    <?= $c['lang'] === 'tr' ? 'TR' : 'EN' ?> · <?= $c['size'] ?> <span data-i18n="players">oyuncu</span>
                    <?= $c['hard'] ? ' · <span data-i18n="hard_short">zor</span>' : '' ?>
                    · <?= e(series_score($row['s'])) ?>
                </small>
            </span>
            <span class="ch-status st-<?= e($key) ?>" data-i18n="<?= e($key) ?>" data-i18n-params="<?= e(json_encode($params, JSON_UNESCAPED_UNICODE)) ?>"><?= e($key) ?></span>
        </a>
        <?php if ($key === 'st_invited'): ?>
            <form method="post" action="challenge.php?id=<?= e($c['id']) ?>" class="ch-actions">
                <?= csrf_field() ?>
                <button class="btn small primary" name="action" value="join" data-i18n="accept">Kabul et</button>
                <button class="btn small ghost" name="action" value="decline" data-i18n="decline">Reddet</button>
            </form>
        <?php endif; ?>
    </li>
    <?php
}

page_header('nav_challenges', 'Meydan oku', 'challenges.php');
?>
<?= $error ? '<div class="alert error" data-i18n="' . e($error[0]) . '" data-i18n-params="' . e(json_encode($error[1], JSON_UNESCAPED_UNICODE)) . '">' . e($error[0]) . '</div>' : '' ?>

<section class="card">
    <h2 data-i18n="nav_challenges">Meydan oku</h2>
    <p class="ch-intro" data-i18n="ch_intro">Arkadaşlarınla aynı kelimeler üzerinde kapış! 2 ya da 3 kişilik bir seri aç, linki paylaş veya birini davet et. Herkes aynı kelimeyi çözer; daha az denemede bilen turu alır.</p>
    <ul class="ch-intro-list">
        <li data-i18n="ch_intro_formats">🏆 Bo1, Bo3, Bo5 ya da Sınırsız seri: kaç tur oynanacağını sen seçersin.</li>
        <li data-i18n="ch_intro_live">👀 Rakiplerin tahtası canlı görünür; harfleri değil, sadece renkleri.</li>
        <li data-i18n="ch_intro_draw">🤝 Aynı denemede bilinen ya da kimsenin bilemediği tur berabere sayılır.</li>
    </ul>
    <?php if ($guest): ?>
    <p class="muted" data-i18n="guest_challenge_hint">Misafirler meydan okuma oluşturamaz. Sana gönderilen bir meydan okuma linkine katılabilirsin.</p>
    <a class="btn primary" href="register.php" data-i18n="register_link">Kayıt ol</a>
    <?php else: ?>
    <div class="create-grid">
        <button type="button" class="create-opt" data-kind="friend">
            <span class="create-icon" aria-hidden="true">⚔️</span>
            <b data-i18n="kind_friend">Arkadaşına meydan oku</b>
            <small class="muted" data-i18n="kind_friend_hint">Bir kullanıcı seç, ona bildirim gitsin.</small>
        </button>
        <button type="button" class="create-opt" data-kind="link">
            <span class="create-icon" aria-hidden="true">🔗</span>
            <b data-i18n="kind_link">Link ile meydan oku</b>
            <small class="muted" data-i18n="kind_link_hint">Linki ilk açan kişi rakibin olur.</small>
        </button>
        <button type="button" class="create-opt" data-kind="group">
            <span class="create-icon" aria-hidden="true">👥</span>
            <b data-i18n="kind_group">3 kişilik meydan okuma</b>
            <small class="muted" data-i18n="kind_group_hint">Profilden davet et veya linki paylaş.</small>
        </button>
    </div>
    <?php endif; ?>
</section>

<?php if ($invites): ?>
<section class="card">
    <h2 data-i18n="ch_invites">Gelen davetler</h2>
    <ul class="ch-list"><?php foreach ($invites as $row) { challenge_row($row, $avatars, $me['username']); } ?></ul>
</section>
<?php endif; ?>

<section class="card">
    <h2 data-i18n="ch_active_list">Devam eden meydan okumalar</h2>
    <?php if (!$active): ?>
        <p class="muted" data-i18n="ch_none_active">Devam eden meydan okuman yok. Yukarıdan yeni bir tane başlat.</p>
    <?php else: ?>
        <ul class="ch-list"><?php foreach ($active as $row) { challenge_row($row, $avatars, $me['username']); } ?></ul>
    <?php endif; ?>
</section>

<?php if ($done): ?>
<section class="card">
    <h2 data-i18n="ch_done_list">Biten meydan okumalar</h2>
    <ul class="ch-list"><?php foreach ($done as $row) { challenge_row($row, $avatars, $me['username']); } ?></ul>
</section>
<?php endif; ?>

<dialog id="createDialog" class="dialog create-dialog" data-open="<?= e($old['kind']) ?>">
    <form method="post" class="form" id="createForm">
        <?= csrf_field() ?>
        <input type="hidden" name="kind" id="kindInput" value="<?= e($old['kind']) ?>">
        <h2 id="createTitle"></h2>

        <fieldset class="field">
            <legend data-i18n="word_lang">Kelime dili</legend>
            <div class="choice">
                <label><input type="radio" name="lang" value="tr" <?= $old['lang'] !== 'en' ? 'checked' : '' ?>><span>Türkçe</span></label>
                <label><input type="radio" name="lang" value="en" <?= $old['lang'] === 'en' ? 'checked' : '' ?>><span>English</span></label>
            </div>
        </fieldset>

        <fieldset class="field">
            <legend data-i18n="series_length">Seri uzunluğu</legend>
            <div class="choice">
                <?php foreach (CHALLENGE_FORMATS as $format => $n): ?>
                    <label><input type="radio" name="format" value="<?= $format ?>" <?= $old['format'] === $format ? 'checked' : '' ?>>
                        <span data-i18n="fmt_<?= $format ?>"><?= e(format_label($format)) ?></span></label>
                <?php endforeach; ?>
            </div>
            <small class="muted" data-i18n="series_hint">Turu en az denemede bilen alır. Berabere biten tur seriyi 1 tur uzatır.</small>
        </fieldset>

        <fieldset class="field" data-only="friend group">
            <legend data-i18n="invite_players">Oyuncu davet et</legend>
            <div class="invite-list">
                <?php for ($i = 0; $i < max(CHALLENGE_SIZES) - 1; $i++): ?>
                    <input name="invite[]" list="friendList" value="<?= e($old['invite'][$i] ?? '') ?>" placeholder="@kullanıcı"
                           data-i18n-placeholder="search_placeholder" autocomplete="off" data-slot="<?= $i ?>">
                <?php endfor; ?>
            </div>
            <small class="muted" data-only="group" data-i18n="invite_group_hint">Boş bıraktığın yerler link ile dolar.</small>
            <datalist id="friendList">
                <?php foreach ($friends as $f): ?><option value="<?= e($f) ?>"><?php endforeach; ?>
            </datalist>
        </fieldset>

        <label class="check">
            <input type="checkbox" name="hard" value="1" <?= $old['hard'] ? 'checked' : '' ?>>
            <span data-i18n="hard_mode">Zor mod</span>
            <small class="muted" data-i18n="hard_all_hint">Herkes zor modda oynar.</small>
        </label>

        <div class="dialog-actions">
            <button class="btn primary" data-i18n="create_challenge">Meydan okumayı oluştur</button>
            <button type="button" class="btn ghost" id="cancelCreate" data-i18n="cancel">Vazgeç</button>
        </div>
    </form>
</dialog>

<script>
(function () {
    const dialog = document.getElementById('createDialog');
    const form = document.getElementById('createForm');
    const kindInput = document.getElementById('kindInput');
    const titles = { friend: 'kind_friend', link: 'kind_link', group: 'kind_group' };

    function sync() {
        const kind = kindInput.value;
        const size = kind === 'group' ? 3 : 2;
        form.querySelectorAll('[data-only]').forEach(el => {
            el.hidden = !el.dataset.only.split(' ').includes(kind);
        });
        form.querySelectorAll('input[data-slot]').forEach(input => {
            const slot = Number(input.dataset.slot);
            input.hidden = slot >= size - 1;
            input.disabled = input.hidden || kind === 'link';
            input.required = kind === 'friend' && slot === 0;
        });
        document.getElementById('createTitle').textContent = WN.t(titles[kind]);
    }

    function open(kind) {
        kindInput.value = kind;
        sync();
        dialog.showModal();
    }

    document.querySelectorAll('.create-opt').forEach(btn => btn.addEventListener('click', () => open(btn.dataset.kind)));
    document.getElementById('cancelCreate').addEventListener('click', () => dialog.close());
    document.addEventListener('wn:langchange', () => { if (kindInput.value) sync(); });
    if (dialog.dataset.open) open(dialog.dataset.open);
})();
</script>
<?php page_footer(); ?>
