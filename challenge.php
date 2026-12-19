<?php
require_once __DIR__ . '/config.php';
$me = require_login();
$name = $me['username'];

$challenge = get_challenge(get_text('id'));
if ($challenge === null) {
    http_response_code(404);
}

if ($challenge !== null && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post_text('action');
    $ok = check_csrf();
    if ($ok && $action === 'join') {
        $ok = join_challenge($challenge, $me);
        $joined = get_challenge($challenge['id']);
        if ($ok && $joined !== null && count($joined['players']) >= $joined['size']) {
            header('Location: index.php?challenge=' . $challenge['id']);
            exit;
        }
    } elseif ($ok && $action === 'decline') {
        $ok = decline_challenge($challenge, $name);
    } elseif ($ok && $action === 'cancel') {
        if (cancel_challenge($challenge, $name)) {
            header('Location: challenges.php');
            exit;
        }
        $ok = false;
    } elseif ($ok && $action === 'end') {
        $ok = end_challenge($challenge, $name);
    } elseif ($ok && $action === 'forfeit') {
        $ok = forfeit_challenge($challenge, $name);
    }
    if (!$ok) {
        flash('err_bad_request', 'error');
    }
    header('Location: ' . ($action === 'decline' && $ok ? 'challenges.php' : 'challenge.php?id=' . $challenge['id']));
    exit;
}

if ($challenge !== null) {
    $c = $challenge;
    $series = challenge_series($c);
    $isPlayer = is_player($c, $name);
    $next = next_round($c, $series, $name);
    [$statusKey, $statusParams] = challenge_status($c, $series, $name);
    $mine = $c['results'][$name] ?? [];

    $avatars = [];
    foreach (users_by_names(array_merge($c['players'], $c['invited'])) as $u) {
        $avatars[$u['username']] = avatar_of($u);
    }
    $playedRounds = 0;
    foreach ($c['results'] as $list) {
        $playedRounds = max($playedRounds, count($list));
    }
}

page_header('challenge_title', 'Meydan okuma', 'challenges.php');
?>
<?php if (isset($_GET['created'])): ?><?= alert_box('msg_challenge_created', 'success') ?><?php endif; ?>

<section class="card">
    <?php if ($challenge === null): ?>
        <h2 data-i18n="challenge_title">Meydan okuma</h2>
        <p class="muted" data-i18n="err_challenge_not_found">Meydan okuma bulunamadı.</p>
    <?php else: ?>
        <div class="card-head">
            <div>
                <h2><span class="badge accent"><?= e(format_label($c['format'])) ?></span>
                    <span data-i18n="fmt_title_<?= e($c['format']) ?>"><?= e($c['format']) ?></span></h2>
                <p class="muted small">
                    <span data-i18n="challenge_by">Kuran</span>: <a href="profile.php?u=<?= e(rawurlencode($c['creator'])) ?>">@<?= e($c['creator']) ?></a>
                    · <?= $c['lang'] === 'tr' ? 'Türkçe' : 'English' ?>
                    · <?= $c['size'] ?> <span data-i18n="players">oyuncu</span>
                    <?= $c['hard'] ? '· <span data-i18n="hard_mode">Zor mod</span>' : '' ?>
                    · <?= e(substr($c['created_at'], 0, 10)) ?>
                </p>
            </div>
            <span class="ch-status st-<?= e($statusKey) ?>" data-i18n="<?= e($statusKey) ?>"
                  data-i18n-params="<?= e(json_encode($statusParams, JSON_UNESCAPED_UNICODE)) ?>"><?= e($statusKey) ?></span>
        </div>

        <div class="scoreboard">
            <?php foreach ($c['players'] as $p): ?>
                <a class="score-card <?= $p === $name ? 'me' : '' ?> <?= $series['winner'] === $p ? 'winner' : '' ?>"
                   href="<?= is_guest_name($p) ? '#' : 'profile.php?u=' . e(rawurlencode($p)) ?>">
                    <?= avatar_tag($avatars[$p] ?? avatar_of([]), 48, $series['winner'] === $p ? 'happy' : '') ?>
                    <b>@<?= e($p) ?></b>
                    <span class="score-num"><?= $series['wins'][$p] ?></span>
                    <?php if (has_forfeited($c, $p)): ?>
                        <small class="forfeit-tag" data-i18n="rival_forfeited">Çekildi</small>
                    <?php else: ?>
                        <small class="muted"><?= count($c['results'][$p] ?? []) ?> <span data-i18n="rounds_played">tur oynadı</span></small>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
            <?php foreach ($c['invited'] as $p): ?>
                <div class="score-card pending">
                    <?= avatar_tag($avatars[$p] ?? avatar_of([]), 48) ?>
                    <b>@<?= e($p) ?></b>
                    <small class="muted" data-i18n="invited">davet edildi</small>
                </div>
            <?php endforeach; ?>
            <?php for ($i = 0; $i < open_slots($c); $i++): ?>
                <div class="score-card slot">
                    <span class="slot-plus" aria-hidden="true">+</span>
                    <small class="muted" data-i18n="ch_open_slot">Boş yer</small>
                </div>
            <?php endfor; ?>
        </div>

        <div id="liveBoards" class="live-boards" data-id="<?= e($c['id']) ?>" data-ready="<?= count($c['players']) >= $c['size'] ? '1' : '0' ?>"
             data-version="<?= e(challenge_version($c)) ?>"></div>
        <?php if (count($c['players']) < $c['size']): ?>
            <p class="muted small live-wait" data-i18n="ch_wait_live">Herkes katılınca meydan okuma kendiliğinden başlar, sayfayı yenilemene gerek yok.</p>
        <?php endif; ?>

        <div class="ch-buttons">
            <?php if (can_join($c, $name)): ?>
                <form method="post">
                    <?= csrf_field() ?>
                    <button class="btn primary" name="action" value="join" data-i18n="join_challenge">Meydan okumaya katıl</button>
                    <?php if (in_array($name, $c['invited'], true)): ?>
                        <button class="btn ghost" name="action" value="decline" data-i18n="decline">Reddet</button>
                    <?php endif; ?>
                </form>
            <?php endif; ?>
            <?php if ($next !== null): ?>
                <a class="btn primary" href="index.php?challenge=<?= e($c['id']) ?>" data-i18n="play_round"
                   data-i18n-params="<?= e(json_encode(['r' => $next + 1])) ?>">Tur <?= $next + 1 ?>'i oyna</a>
            <?php endif; ?>
            <?php if ($c['creator'] === $name && count($c['players']) < $c['size']): ?>
                <form method="post" onsubmit="return confirm(WN.t('confirm_cancel_challenge'))">
                    <?= csrf_field() ?>
                    <button class="btn danger" name="action" value="cancel" data-i18n="cancel_challenge">Meydan okumayı iptal et</button>
                </form>
            <?php endif; ?>
            <?php if ($isPlayer && !$series['finished'] && count($c['players']) >= $c['size'] && !has_forfeited($c, $name)): ?>
                <form method="post" onsubmit="return confirm(WN.t('confirm_forfeit'))">
                    <?= csrf_field() ?>
                    <button class="btn danger" name="action" value="forfeit" data-i18n="forfeit_challenge">Meydan okumadan çekil</button>
                </form>
            <?php endif; ?>
            <?php if ($c['format'] === 'endless' && $isPlayer && !$series['finished']): ?>
                <form method="post" onsubmit="return confirm(WN.t('confirm_end_series'))">
                    <?= csrf_field() ?>
                    <button class="btn" name="action" value="end" data-i18n="end_series">Seriyi bitir</button>
                </form>
            <?php endif; ?>
        </div>

        <?php if (!$series['finished'] && (open_slots($c) > 0 || $c['invited'])): ?>
            <div class="challenge-share">
                <input type="text" readonly id="challengeShareLink" data-id="<?= e($c['id']) ?>" aria-label="Meydan okuma linki">
                <button type="button" class="btn small" id="copyChallengeBtn" data-i18n="copy_link">Linki kopyala</button>
            </div>
        <?php endif; ?>

        <p class="muted small" data-i18n="<?= $c['format'] === 'endless' ? 'rules_endless' : 'rules_bo' ?>"
           data-i18n-params="<?= e(json_encode(['n' => CHALLENGE_FORMATS[$c['format']]])) ?>"></p>

        <?php if ($playedRounds > 0): ?>
            <h3 data-i18n="rounds">Turlar</h3>
            <div class="table-wrap">
                <table class="table rounds-table">
                    <thead><tr>
                        <th>#</th>
                        <?php foreach ($c['players'] as $p): ?><th>@<?= e($p) ?></th><?php endforeach; ?>
                        <th data-i18n="word">Kelime</th>
                    </tr></thead>
                    <tbody>
                    <?php for ($i = 0; $i < $playedRounds; $i++):
                        $complete = array_key_exists($i, $series['rounds']);
                        $roundWinner = $complete ? $series['rounds'][$i] : null;
                        $visible = $series['finished'] || isset($mine[$i]);
                    ?>
                        <tr>
                            <td><b><?= $i + 1 ?></b></td>
                            <?php foreach ($c['players'] as $p): $r = $c['results'][$p][$i] ?? null; ?>
                                <td class="<?= $roundWinner === $p ? 'round-win' : '' ?>">
                                    <?php if ($r === null): ?>
                                        <span class="muted">…</span>
                                    <?php else: ?>
                                        <div class="round-cell">
                                            <b><?= $r['won'] ? $r['attempts'] : 'X' ?>/<?= MAX_GUESSES ?></b>
                                            <div class="mini-grid">
                                                <?php foreach ($r['words'] as $w): ?>
                                                    <div class="mini-row">
                                                        <span class="sq-row"><?php foreach (evaluate_guess($w, $c['answers'][$i]) as $m): ?><i class="sq <?= $m ?>"></i><?php endforeach; ?></span>
                                                        <?php if ($visible): ?><span class="mini-word mono"><?= e(upper($w, $c['lang'])) ?></span><?php endif; ?>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>
                            <td>
                                <?php if ($visible): ?><span class="mono"><?= e(upper($c['answers'][$i], $c['lang'])) ?></span><br><?php endif; ?>
                                <?php if ($complete && $roundWinner === null): ?>
                                    <small class="muted" data-i18n="round_draw">Berabere</small>
                                <?php elseif (!$complete): ?>
                                    <small class="muted" data-i18n="round_waiting">Bekleniyor</small>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endfor; ?>
                    </tbody>
                </table>
            </div>
            <?php if (!$series['finished']): ?>
                <p class="muted small" data-i18n="challenge_hidden">Bir turu kendin oynayana kadar diğerlerinin o turdaki tahminleri gizli, sadece renkleri görürsün.</p>
            <?php endif; ?>
        <?php endif; ?>
    <?php endif; ?>
</section>
<script>
(function () {
    const input = document.getElementById('challengeShareLink');
    if (!input) return;
    input.value = new URL('challenge.php?id=' + input.dataset.id, location.href).href;
    document.getElementById('copyChallengeBtn').addEventListener('click', async () => {
        input.select();
        try { await navigator.clipboard.writeText(input.value); } catch (e) { document.execCommand('copy'); }
        document.getElementById('copyChallengeBtn').textContent = WN.t('copied');
    });
})();
</script>
<?php page_footer(['assets/js/challenge.js']); ?>
