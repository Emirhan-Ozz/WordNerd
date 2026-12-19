<?php
require_once __DIR__ . '/config.php';
$user = require_login();

$room = ($_GET['room'] ?? '') === 'general' ? 'general' : 'daily';
$lang = in_array($_GET['lang'] ?? '', LANGS, true) ? $_GET['lang'] : 'tr';
$giphy = defined('GIPHY_KEY') ? (string)GIPHY_KEY : '';

page_header('nav_chat', 'Sohbet', 'sohbet.php');
?>
<section class="card chat-card" id="chat" data-room="<?= e($room) ?>" data-lang="<?= e($lang) ?>"
         data-guest="<?= is_guest($user) ? '1' : '0' ?>" data-giphy="<?= e($giphy) ?>">
    <div class="card-head chat-head">
        <h2 data-i18n="nav_chat">Sohbet</h2>
        <nav class="tabs chat-tabs">
            <a href="sohbet.php?room=daily&amp;lang=<?= e($lang) ?>" class="<?= $room === 'daily' ? 'active' : '' ?>" data-i18n="chat_daily">Günün kelimesi</a>
            <a href="sohbet.php?room=general" class="<?= $room === 'general' ? 'active' : '' ?>" data-i18n="chat_general">Genel sohbet</a>
        </nav>
    </div>

    <?php if ($room === 'daily'): ?>
        <div class="chat-sub">
            <p class="muted small" data-i18n="chat_daily_hint">Bugünün kelimesi hakkında konuş. Cevabı yazan mesajlar otomatik olarak spoiler olarak gizlenir.</p>
            <div class="seg chat-lang" role="group">
                <a class="seg-btn <?= $lang === 'tr' ? 'active' : '' ?>" href="sohbet.php?room=daily&amp;lang=tr" data-i18n="lang_tr">Türkçe</a>
                <a class="seg-btn <?= $lang === 'en' ? 'active' : '' ?>" href="sohbet.php?room=daily&amp;lang=en" data-i18n="lang_en">İngilizce</a>
            </div>
        </div>
    <?php endif; ?>

    <div class="chat-wrap">
        <div class="chat-list" id="chatList" aria-live="polite"></div>
        <div class="chat-gate" id="chatGate" hidden>
            <div class="chat-gate-box">
                <b data-i18n="chat_spoiler_title">Spoiler uyarısı</b>
                <p data-i18n="chat_spoiler_text">Bugünkü kelimeyi henüz bitirmedin. Yorumlarda cevap ya da ipuçları olabilir.</p>
                <div class="chat-gate-actions">
                    <a class="btn primary" href="index.php" data-i18n="chat_play_first">Önce oyna</a>
                    <button type="button" class="btn" id="chatReveal" data-i18n="chat_show_anyway">Yine de göster</button>
                </div>
            </div>
        </div>
    </div>

    <form class="chat-form" id="chatForm" autocomplete="off">
        <p class="chat-note muted small" id="chatNote" hidden></p>
        <div class="chat-gif-preview" id="gifPreview" hidden>
            <img alt="GIF" id="gifPreviewImg">
            <button type="button" class="btn small ghost" id="gifClear" aria-label="GIF'i kaldır">✕</button>
        </div>
        <div class="chat-gif-panel" id="gifPanel" hidden>
            <input type="text" id="gifInput" placeholder="Giphy / Tenor GIF linki yapıştır" data-i18n-placeholder="chat_gif_placeholder">
            <div class="gif-results" id="gifResults"></div>
            <p class="muted small" id="gifHelp" data-i18n="chat_gif_help">giphy.com veya tenor.com'da bir GIF'e sağ tıklayıp "Resim adresini kopyala" de, buraya yapıştır.</p>
        </div>
        <div class="chat-row">
            <button type="button" class="btn small chat-gif-btn" id="gifBtn" aria-expanded="false">GIF</button>
            <textarea id="chatText" rows="1" maxlength="<?= CHAT_MAX_LEN ?>" placeholder="Mesaj yaz…" data-i18n-placeholder="chat_placeholder"></textarea>
            <label class="chat-spoiler" title="Spoiler olarak gizle" data-i18n-title="chat_spoiler_label">
                <input type="checkbox" id="chatSpoiler"> <span data-i18n="chat_spoiler_short">Spoiler</span>
            </label>
            <button class="btn primary" id="chatSend" data-i18n="chat_send">Gönder</button>
        </div>
    </form>
</section>
<?php page_footer(['assets/js/sohbet.js']); ?>
