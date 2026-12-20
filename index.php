<?php
require_once __DIR__ . '/config.php';
$user = require_login();

page_header('nav_play', 'Oyna', 'index.php');
?>
<section class="game-controls">
    <div class="seg" id="langSeg" role="group" aria-label="Kelime dili">
        <button type="button" data-value="tr">Türkçe</button>
        <button type="button" data-value="en">English</button>
    </div>
    <div class="seg" id="modeSeg" role="group">
        <button type="button" data-value="daily" data-i18n="mode_daily">Günlük</button>
        <button type="button" data-value="unlimited" data-i18n="mode_unlimited">Sınırsız</button>
    </div>
    <div class="hard-wrap" id="hardWrap">
        <label class="hard-switch">
            <input type="checkbox" id="hardToggle" role="switch" aria-describedby="hardTip">
            <span class="track"><span class="knob"></span></span>
            <span class="hard-label" data-i18n="hard_mode">Zor mod</span>
            <svg class="lock-icon" viewBox="0 0 24 24" aria-hidden="true">
                <path class="shackle" d="M8 11V8a4 4 0 0 1 8 0v3" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/>
                <rect x="5" y="11" width="14" height="10" rx="2.5" fill="currentColor"/>
            </svg>
        </label>
        <div class="tooltip" id="hardTip" role="tooltip">
            <b data-i18n="hard_mode">Zor mod</b>
            <span data-i18n="hard_tip">Doğru yerde bulunan harfler aynı yerde kalmalı, kelimede olan harfler sonraki tahminlerde kullanılmalı. Liderlikte +1 puan.</span>
            <span class="tip-locked" data-i18n="hard_locked">Zor mod sadece ilk tahminden önce değiştirilebilir.</span>
        </div>
    </div>
    <a class="timed-chip" href="timed.php" title="1 ve 2 dakikalık zamanlı mod" data-i18n-title="timed_chip_title"><span class="tc-ico" aria-hidden="true">⏱️</span><span data-i18n="nav_timed">Zamanlı</span></a>
</section>

<p class="game-sub" id="gameSub"></p>
<p class="prev-word" id="prevWord" hidden></p>
<p class="result-link"><button type="button" class="btn small" id="showResultBtn" hidden><span class="bi" aria-hidden="true">📊</span><span data-i18n="show_result">Sonucu gör</span></button></p>

<div id="toast" class="toast" role="status" aria-live="polite"></div>

<div class="game-area">
    <div class="board-wrap">
        <section id="board" class="board" aria-label="Oyun tahtası"></section>
        <?= nerdy_tag('idle', 'game-nerdy left', 'gameNerdy') ?>
        <?= nerdy_tag('idle', 'game-nerdy right', 'gameNerdyR') ?>
    </div>
    <section id="rivals" class="live-boards rivals" hidden aria-live="polite"></section>
</div>

<section id="keyboard" class="keyboard" aria-label="Klavye"></section>

<?php $forfeitC = get_challenge(get_text('challenge')); ?>
<?php if ($forfeitC !== null && is_player($forfeitC, $user['username']) && !has_forfeited($forfeitC, $user['username'])
          && count($forfeitC['players']) >= $forfeitC['size'] && !challenge_series($forfeitC)['finished']): ?>
    <form method="post" action="challenge.php?id=<?= e($forfeitC['id']) ?>" class="forfeit-form" id="forfeitForm"
          onsubmit="return confirm(WN.t('confirm_forfeit'))">
        <?= csrf_field() ?>
        <button class="btn danger small" name="action" value="forfeit" data-i18n="forfeit_challenge">Meydan okumadan çekil</button>
    </form>
<?php endif; ?>

<dialog id="hardDialog" class="dialog small-dialog">
    <h2 data-i18n="hard_cap_title">Zor mod</h2>
    <p data-i18n="hard_cap_text">Bugün bu dilde zor moddan ekstra puan almayacaksın. Yine de zor modda devam etmek istiyor musun?</p>
    <div class="dialog-actions">
        <button type="button" class="btn primary" id="hardKeep" data-i18n="hard_cap_keep">Zor modda devam et</button>
        <button type="button" class="btn" id="hardOff" data-i18n="hard_cap_off">Normal moda geç</button>
    </div>
</dialog>

<dialog id="resultDialog" class="dialog" data-user="<?= e($user['username']) ?>" data-avatar="<?= e(json_encode(avatar_of($user))) ?>">
    <div class="result-head">
        <span class="avatar" id="resultAvatar" style="width:72px;height:72px"></span>
        <div class="result-text">
            <h2 id="resultTitle"></h2>
            <p><span data-i18n="the_word_was">Kelime:</span> <strong id="resultAnswer" class="answer"></strong></p>
        </div>
        <?= nerdy_tag('cheer', 'result-nerdy', 'resultNerdy') ?>
    </div>
    <div class="definition" id="definitionBox" aria-live="polite"></div>
    <pre id="shareText" class="share-text"></pre>
    <div class="dialog-actions result-actions">
        <button type="button" class="btn primary wide" id="shareBtn"><span class="bi" aria-hidden="true">📋</span><span class="bl" data-i18n="share">Sonucu kopyala</span></button>
        <button type="button" class="btn primary wide" id="nextRoundBtn" hidden><span class="bi" aria-hidden="true">▶️</span><span class="bl" data-i18n="next_round">Sonraki tur</span></button>
        <button type="button" class="btn" id="cardBtn"><span class="bi" aria-hidden="true">🖼️</span><span class="bl" data-i18n="share_card">Kartı paylaş</span></button>
        <button type="button" class="btn" id="newGameBtn"><span class="bi" aria-hidden="true">🔄</span><span class="bl" data-i18n="new_game">Yeni oyun</span></button>
        <a class="btn" id="seriesLink" href="#" hidden><span class="bi" aria-hidden="true">🏁</span><span class="bl" data-i18n="back_to_series">Seriye dön</span></a>
        <a class="btn" id="commentsLink" href="sohbet.php" hidden><span class="bi" aria-hidden="true">💬</span><span class="bl" data-i18n="chat_comments">Yorumlar</span></a>
        <?php if (!is_guest($user)): ?>
            <button type="button" class="btn" id="noteBtn"><span class="bi" aria-hidden="true">📒</span><span class="bl" data-i18n="note_add_btn">Deftere ekle</span></button>
            <a class="btn" href="profile.php"><span class="bi" aria-hidden="true">👤</span><span class="bl" data-i18n="nav_profile">Profil</span></a>
        <?php endif; ?>
        <button type="button" class="btn ghost wide" id="closeDialogBtn"><span class="bi" aria-hidden="true">✖️</span><span class="bl" data-i18n="close">Kapat</span></button>
    </div>
</dialog>
<?php page_footer(['assets/js/challenge.js', 'assets/js/game.js']); ?>
