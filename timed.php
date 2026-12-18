<?php
require_once __DIR__ . '/config.php';
$user = require_login();
$guest = is_guest($user);

page_header('nav_timed', 'Zamanlı', 'timed.php');
?>
<section class="card timed-intro" id="timedIntro">
    <h2 data-i18n="timed_title">Zamanlı mod</h2>
    <p data-i18n="timed_desc">Süre bitene kadar olabildiğince çok kelime bil. Her kelime için 6 hakkın var; bilemezsen sıradaki kelimeye geçilir. 1 ve 2 dakikalık iki mod var ve ikisinin de ayrı liderlik tablosu var.</p>
    <?php if ($guest): ?>
        <p class="muted small" data-i18n="timed_guest">Misafir olarak oynayabilirsin ama skorun liderliğe yazılmaz.</p>
    <?php else: ?>
        <p class="muted small">
            <span data-i18n="timed_your_best">En iyi skorların</span>:
            <?php foreach (TIMED_MINUTES as $m): ?>
                <b><span data-i18n="timed_n_min" data-i18n-params="<?= e(json_encode(['n' => $m])) ?>"><?= $m ?> dk</span> · <?= timed_best($user['username'], $m) ?></b>&nbsp;
            <?php endforeach; ?>
        </p>
    <?php endif; ?>
    <div class="game-controls timed-controls">
        <div class="seg" id="timedLang" role="group">
            <button type="button" data-value="tr">Türkçe</button>
            <button type="button" data-value="en">English</button>
        </div>
        <div class="seg" id="timedMinutes" role="group">
            <?php foreach (TIMED_MINUTES as $m): ?>
                <button type="button" data-value="<?= $m ?>" data-i18n="timed_n_min" data-i18n-params="<?= e(json_encode(['n' => $m])) ?>"><?= $m ?> dk</button>
            <?php endforeach; ?>
        </div>
        <button type="button" class="btn primary" id="timedStart" data-i18n="timed_start">Başla</button>
    </div>
</section>

<div id="timedGame" hidden>
    <div class="timed-bar">
        <div class="timed-clock" id="timedClock" aria-live="off">1:00</div>
        <div class="timed-score"><b id="timedSolved">0</b> <span data-i18n="timed_solved_label">kelime</span></div>
    </div>
    <p class="game-sub timed-last" id="timedLast" hidden></p>
    <div id="toast" class="toast" role="status" aria-live="polite"></div>
    <section id="board" class="board" aria-label="Oyun tahtası"></section>
    <section id="keyboard" class="keyboard" aria-label="Klavye"></section>
</div>

<div class="countdown" id="countdown" hidden aria-live="assertive"><span id="countdownText"></span></div>

<dialog id="timedDialog" class="dialog">
    <h2 data-i18n="timed_over">Süre doldu!</h2>
    <p class="timed-result"><b id="timedFinal">0</b> <span data-i18n="timed_words_solved">kelime bildin</span></p>
    <p class="muted small" id="timedBestLine" hidden><span data-i18n="timed_your_best">En iyi skorların</span>: <b id="timedBest"></b></p>
    <ul class="timed-words" id="timedWords"></ul>
    <div class="dialog-actions">
        <button type="button" class="btn primary" id="timedAgain" data-i18n="timed_again">Tekrar oyna</button>
        <a class="btn" href="leaderboard.php?tab=timed" id="timedBoardLink" data-i18n="nav_leaderboard">Liderlik</a>
        <button type="button" class="btn ghost" id="timedClose" data-i18n="close">Kapat</button>
    </div>
</dialog>
<?php page_footer(['assets/js/timed.js']); ?>
