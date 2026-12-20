<?php
require_once __DIR__ . '/config.php';
$user = require_login();

$room = ($_GET['room'] ?? '') === 'general' ? 'general' : 'daily';
$lang = in_array($_GET['lang'] ?? '', LANGS, true) ? $_GET['lang'] : 'tr';
$giphy = defined('GIPHY_KEY') ? (string)GIPHY_KEY : '';

page_header('nav_chat', 'Sohbet', 'sohbet.php');
?>
<section class="card chat-card chat-ui" id="chat" data-room="<?= e($room) ?>" data-lang="<?= e($lang) ?>"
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

    <?php chat_ui(); ?>
</section>
<?php page_footer(['assets/js/sohbet.js']); ?>
