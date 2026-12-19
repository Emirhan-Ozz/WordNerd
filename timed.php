<?php
require_once __DIR__ . '/config.php';
$user = require_login();
$guest = is_guest($user);

page_header('nav_timed', 'Zamanlı', 'timed.php');
?>
<section class="card timed-intro" id="timedIntro">
    <h2 data-i18n="timed_title">Zamanlı mod</h2>
    <p data-i18n="timed_desc">Her kelimede tahtada 1 hazır tahmin seni bekler. Renklerine bakıp gizli kelimeyi bul; her kelime için 3 hakkın var. Arka arkaya bildiğin kelimeler 1, 2, 3, 4, 5 puan getirir, kullanmadığın her hak +1 puan daha ekler. İlk hakta bilirsen süreye 10 saniye eklenir; bilemezsen seri baştan başlar.</p>
    <ul class="timed-rules">
        <li data-i18n="timed_rule_clue">🧩 1 hazır tahmin, en fazla 3 olası cevap bırakacak şekilde seçilir.</li>
        <li data-i18n="timed_rule_tries">🎯 Kelime başına 3 hak; kullanmadığın her hak +1 puan, ilk hakta bilirsen +10 sn.</li>
        <li data-i18n="timed_rule_streak">🔥 Seri puanı: 1 → 2 → 3 → 4 → 5 (en fazla 5).</li>
        <li data-i18n="timed_rule_modes">⏱️ 1 ve 2 dakikalık iki mod, ayrı liderlik tabloları.</li>
    </ul>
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
        <div class="timed-clock" id="timedClock" aria-live="off"><span id="timedTime">1:00</span><span class="timed-plus" id="timedPlus" aria-hidden="true"></span></div>
        <div class="timed-score"><b id="timedScore">0</b> <span data-i18n="timed_points_label">puan</span></div>
        <div class="timed-streak" id="timedStreak"></div>
    </div>
    <p class="game-sub timed-last" id="timedLast" hidden></p>
    <p class="timed-tries" id="timedTries" hidden></p>
    <div id="toast" class="toast" role="status" aria-live="polite"></div>
    <div class="timed-board-wrap">
        <section id="board" class="board" aria-label="Oyun tahtası"></section>
        <aside class="timed-misses" id="timedMisses" hidden aria-live="polite">
            <p class="timed-misses-title" data-i18n="timed_misses">Denemelerin</p>
            <div class="timed-misses-list" id="timedMissList"></div>
        </aside>
    </div>
    <section id="keyboard" class="keyboard" aria-label="Klavye"></section>
</div>

<div class="countdown" id="countdown" hidden aria-live="assertive"><span id="countdownText"></span></div>

<dialog id="timedDialog" class="dialog">
    <h2 data-i18n="timed_over">Süre doldu!</h2>
    <p class="timed-result"><b id="timedFinal">0</b> <span data-i18n="timed_points_label">puan</span></p>
    <p class="muted" id="timedSummary"></p>
    <p class="muted small" id="timedBestLine" hidden><span data-i18n="timed_your_best">En iyi skorların</span>: <b id="timedBest"></b></p>
    <ul class="timed-words" id="timedWords"></ul>
    <div class="dialog-actions">
        <button type="button" class="btn primary" id="timedAgain" data-i18n="timed_again">Tekrar oyna</button>
        <a class="btn" href="leaderboard.php?tab=timed" id="timedBoardLink" data-i18n="nav_leaderboard">Liderlik</a>
        <button type="button" class="btn ghost" id="timedClose" data-i18n="close">Kapat</button>
    </div>
</dialog>
<?php page_footer(['assets/js/timed.js']); ?>
