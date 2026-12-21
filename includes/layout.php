<?php
function asset_url(string $path): string
{
    $time = @filemtime(__DIR__ . '/../' . $path);
    return $path . ($time ? '?v=' . $time : '');
}

function nerdy_tag(string $anim = 'idle', string $class = '', string $id = ''): string
{
    return '<span class="nerdy ' . e($class) . '"' . ($id !== '' ? ' id="' . e($id) . '"' : '')
        . ' data-anim="' . e($anim) . '" aria-hidden="true"><b></b><i></i><em class="nerdy-tile"></em></span>';
}

function page_header(string $titleKey, string $titleTr, string $active = ''): void
{
    $user = current_user();
    $guest = $user !== null && is_guest($user);
    $nav = [
        'index.php'      => ['nav_play', 'Oyna'],
        'challenges.php' => ['nav_challenges', 'Meydan oku'],
    ];
    $nav['leaderboard.php'] = ['nav_leaderboard', 'Liderlik'];
    ?>
<!DOCTYPE html>
<html lang="tr" data-theme="classic"<?= $user !== null && !$guest ? ' data-idle="' . IDLE_TIMEOUT . '"' : '' ?>>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf" content="<?= e(csrf_token()) ?>">
    <title><?= e($titleTr) ?> · WordNerd</title>
    <script>
        try {
            var t = localStorage.getItem('wn_theme'); document.documentElement.dataset.theme = t && t !== 'amethyst' ? t : 'classic';
            if (localStorage.getItem('wn_colorblind') === 'on') { document.documentElement.dataset.colorblind = 'on'; }
            document.documentElement.lang = localStorage.getItem('wn_ui_lang') || 'tr';
        } catch (e) {}
    </script>
    <?php $base = (($_SERVER['HTTPS'] ?? '') && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'wordnerd.gamer.free') . rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/\\'); $base = preg_replace('#/api$#', '', $base); ?>
    <meta name="description" content="WordNerd: Türkçe ve İngilizce kelime tahmin oyunu. Günlük kelime, sınırsız mod, zamanlı mod ve arkadaşlarınla canlı meydan okumalar.">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="WordNerd">
    <meta property="og:title" content="WordNerd · Türkçe ve İngilizce Wordle">
    <meta property="og:description" content="5 harfli kelimeyi 6 denemede bul. Günlük kelime, zamanlı mod, sezonlar ve canlı meydan okumalar.">
    <meta property="og:image" content="<?= e($base . '/assets/img/og.png') ?>">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="stylesheet" href="<?= e(asset_url('assets/css/style.css')) ?>">
    <link rel="icon" type="image/png" href="assets/img/favicon.png">
    <link rel="apple-touch-icon" href="assets/img/apple-touch-icon.png">
</head>
<body>
<div class="theme-fx" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div>
<header class="topbar">
    <a class="brand" href="index.php"><?= nerdy_tag('flick', 'brand-nerdy') ?><span class="brand-text">Word<span>Nerd</span></span></a>

    <?php if ($user !== null): ?>
    <nav class="nav">
        <?php foreach ($nav as $href => [$key, $label]): ?>
            <a href="<?= $href ?>" class="<?= $active === $href ? 'active' : '' ?>" data-i18n="<?= $key ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>
    <?php endif; ?>

    <?php if ($user !== null): ?>
    <form class="search-box" method="get" action="search.php" role="search">
        <input name="q" placeholder="@kullanıcı ara" data-i18n-placeholder="search_placeholder" aria-label="Kullanıcı ara" data-i18n-title="search_users" data-suggest="users">
    </form>
    <?php endif; ?>

    <div class="tools">
        <select id="themeSelect" title="Tema" data-i18n-title="theme">
            <option value="classic" data-i18n="theme_classic">Klasik</option>
            <option value="classic-dark" data-i18n="theme_classic_dark">Klasik Koyu</option>
            <option value="aqua" data-i18n="theme_aqua">Okyanus</option>
            <option value="neon" data-i18n="theme_neon">Neon</option>
            <option value="granite" data-i18n="theme_granite">Granit</option>
            <option value="chill" data-i18n="theme_chill">Toprak</option>
            <option value="ruby" data-i18n="theme_ruby">Yakut</option>
            <option value="forest" data-i18n="theme_forest">Orman</option>
            <option value="retro" data-i18n="theme_retro">Retro Dalga</option>
            <option value="gold" data-i18n="theme_gold">Altın</option>
            <option value="stardust" data-i18n="theme_stardust">Yıldız Tozu</option>
        </select>
        <?php $prefsInMenu = $user !== null && !$guest; ?>
        <?php if (!$prefsInMenu): ?>
        <button id="colorblindBtn" class="btn small" type="button" aria-pressed="false" title="Renk körü modu" data-i18n-title="colorblind_mode" aria-label="Renk körü modu"><svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="2"/><path d="M12 3a9 9 0 0 1 0 18z" fill="currentColor"/></svg><span class="tool-label" data-i18n="cb_short">Renk körü</span></button>
        <button id="uiLangBtn" class="btn small lang-btn" type="button" title="Arayüz dili" data-i18n-title="ui_language">TR</button>
        <?php endif; ?>
        <?php if ($guest): ?>
            <span class="who guest-who" title="Misafir" data-i18n-title="guest">
                <?= avatar_tag(avatar_of($user), 30) ?>
                <span>@<?= e($user['username']) ?></span>
            </span>
            <a class="btn small primary" href="register.php" data-i18n="register_link">Kayıt ol</a>
            <form method="post" action="logout.php" class="logout-form">
                <?= csrf_field() ?>
                <button class="btn small ghost logout-btn" title="Çıkış" data-i18n-title="logout"><svg class="ico-logout" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path class="door" d="M14 4h4a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-4" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/><g class="arrow"><path d="M3 12h11M10 8l4 4-4 4" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></g></svg> <span data-i18n="logout">Çıkış</span></button>
            </form>
        <?php elseif ($user !== null): ?>
            <?php $unread = unread_count($user['username']); $recent = array_slice(notifications_for($user['username']), 0, 5); ?>
            <div class="tool-menu">
                <a class="icon-btn labeled" href="notifications.php" title="Bildirimler" data-i18n-title="notifications" aria-label="Bildirimler">
                    <span class="bell<?= $unread > 0 ? ' ringing' : '' ?>"><svg class="ico-bell" viewBox="0 0 24 24" width="19" height="19" aria-hidden="true"><path d="M12 3.2a5.6 5.6 0 0 0-5.6 5.6v3.6c0 .9-.4 1.8-1 2.4l-.9 1h15l-.9-1c-.6-.6-1-1.5-1-2.4V8.8A5.6 5.6 0 0 0 12 3.2z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><path class="clapper" d="M9.8 18.8a2.3 2.3 0 0 0 4.4 0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                    <?php if ($unread > 0): ?><span class="badge-dot"><?= $unread > 9 ? '9+' : $unread ?></span><?php endif; ?></span>
                    <span class="tool-label" data-i18n="notifications">Bildirimler</span>
                </a>
                <div class="tool-pop notif-pop" role="menu">
                    <b class="pop-title" data-i18n="notifications">Bildirimler</b>
                    <?php if (!$recent): ?>
                        <p class="muted small pop-empty" data-i18n="no_notifications">Henüz bildirim yok.</p>
                    <?php else: ?>
                        <?php $actorsPop = []; foreach (users_by_names(array_unique(array_column($recent, 'actor'))) as $au) { $actorsPop[$au['username']] = $au; } ?>
                        <?php foreach ($recent as $n): [$href, $params] = notification_view($n); ?>
                            <a class="pop-item<?= $n['read'] ? '' : ' unread' ?>" href="<?= e($href) ?>" role="menuitem">
                                <?= avatar_tag(avatar_of($actorsPop[$n['actor']] ?? []), 28) ?>
                                <span class="pop-text"><span data-i18n="notif_<?= e($n['type']) ?>" data-i18n-params="<?= e(json_encode($params, JSON_UNESCAPED_UNICODE)) ?>"><?= e($n['actor']) ?></span>
                                <small class="muted"><?= e(date('d.m H:i', strtotime($n['at']))) ?></small></span>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    <a class="pop-more" href="notifications.php" data-i18n="notif_more">Tümünü gör</a>
                </div>
            </div>
            <div class="tool-menu">
                <a class="who" href="profile.php" title="Profil" data-i18n-title="nav_profile">
                    <?= avatar_tag(avatar_of($user), 30) ?>
                    <span>@<?= e($user['username']) ?></span>
                </a>
                <div class="tool-pop profile-pop" role="menu">
                    <div class="pp-head">
                        <?= avatar_tag(avatar_of($user), 40) ?>
                        <div><b>@<?= e($user['username']) ?></b><small class="muted"><?= daily_points($user['username']) ?> <span data-i18n="points">puan</span></small></div>
                    </div>
                    <a class="pop-link pp-link" href="profile.php" role="menuitem"><span class="pp-ico" aria-hidden="true">👤</span><span data-i18n="pm_profile">Profilim</span></a>
                    <a class="pop-link pp-link" href="profile.php#avatar" role="menuitem"><span class="pp-ico" aria-hidden="true">🎨</span><span data-i18n="edit_avatar">Avatarı düzenle</span></a>
                    <a class="pop-link pp-link" href="profile.php#rewards" role="menuitem"><span class="pp-ico" aria-hidden="true">🏆</span><span data-i18n="rewards">Ödüller</span></a>
                    <a class="pop-link pp-link" href="profile.php#stats" role="menuitem"><span class="pp-ico" aria-hidden="true">📊</span><span data-i18n="pm_stats">İstatistiklerim</span></a>
                    <a class="pop-link pp-link" href="challenges.php" role="menuitem"><span class="pp-ico" aria-hidden="true">⚔️</span><span data-i18n="challenges">Meydan okumalar</span></a>
                    <a class="pop-link pp-link" href="notebook.php" role="menuitem"><span class="pp-ico" aria-hidden="true">📒</span><span data-i18n="nav_notebook">Kelime defteri</span></a>
                    <a class="pop-link pp-link" href="follows.php" role="menuitem"><span class="pp-ico" aria-hidden="true">👥</span><span data-i18n="pm_follows">Takipçilerim</span></a>
                </div>
            </div>
            <div class="tool-menu">
                <a class="icon-btn labeled settings-btn" href="settings.php" title="Ayarlar" data-i18n-title="settings" aria-label="Ayarlar"><svg class="ico-gear" viewBox="0 0 24 24" width="19" height="19" aria-hidden="true"><path d="M19.4 13.5a7.6 7.6 0 0 0 0-3l2-1.6-2-3.4-2.4 1a7.5 7.5 0 0 0-2.6-1.5L14 2.4h-4l-.4 2.6A7.5 7.5 0 0 0 7 6.5l-2.4-1-2 3.4 2 1.6a7.6 7.6 0 0 0 0 3l-2 1.6 2 3.4 2.4-1a7.5 7.5 0 0 0 2.6 1.5l.4 2.6h4l.4-2.6a7.5 7.5 0 0 0 2.6-1.5l2.4 1 2-3.4z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><circle cx="12" cy="12" r="3" fill="none" stroke="currentColor" stroke-width="1.8"/></svg><span class="tool-label" data-i18n="settings">Ayarlar</span></a>
                <div class="tool-pop settings-pop" role="menu">
                    <b class="pop-title" data-i18n="prefs_title">Tercihler</b>
                    <div class="pop-pref">
                        <span><svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="2"/><path d="M12 3a9 9 0 0 1 0 18z" fill="currentColor"/></svg> <span data-i18n="cb_short">Renk körü</span></span>
                        <button id="colorblindBtn" class="pref-switch" type="button" role="switch" aria-pressed="false" title="Renk körü modu" data-i18n-title="colorblind_mode" aria-label="Renk körü modu"></button>
                    </div>
                    <div class="pop-pref">
                        <span><svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="2"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18" fill="none" stroke="currentColor" stroke-width="1.6"/></svg> <span data-i18n="ui_language">Arayüz dili</span></span>
                        <button id="uiLangBtn" class="btn small lang-btn" type="button" title="Arayüz dili" data-i18n-title="ui_language">TR</button>
                    </div>
                    <b class="pop-title pop-title-sep" data-i18n="settings">Ayarlar</b>
                    <?php if ($user['role'] !== 'admin'): ?><a class="pop-link" href="settings.php#username" role="menuitem" data-i18n="change_username">Kullanıcı adını değiştir</a><?php endif; ?>
                    <a class="pop-link" href="settings.php#password" role="menuitem" data-i18n="change_password">Şifre değiştir</a>
                    <a class="pop-link" href="settings.php#recovery" role="menuitem" data-i18n="recovery_title">Kurtarma kodu</a>
                    <a class="pop-link" href="settings.php#sessions" role="menuitem" data-i18n="sessions_title">Diğer cihazlar</a>
                    <a class="pop-link" href="profile.php" role="menuitem" data-i18n="edit_avatar">Avatarı düzenle</a>
                    <?php if ($user['role'] !== 'admin'): ?><a class="pop-link danger" href="settings.php#delete" role="menuitem" data-i18n="delete_account">Hesabı sil</a><?php endif; ?>
                    <a class="pop-more" href="settings.php" data-i18n="settings_all">Tüm ayarlar</a>
                    <form method="post" action="logout.php" class="pop-logout">
                        <?= csrf_field() ?>
                        <button class="pop-link logout-btn" role="menuitem"><svg class="ico-logout" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path class="door" d="M14 4h4a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-4" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/><g class="arrow"><path d="M3 12h11M10 8l4 4-4 4" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></g></svg> <span data-i18n="logout">Çıkış</span></button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>
</header>
<main class="page">
<h1 class="sr-only" data-i18n="<?= e($titleKey) ?>"><?= e($titleTr) ?></h1>
<div class="migrate-banner" role="status">
    <span class="mb-ico" aria-hidden="true">⚠️</span>
    <div class="mb-text">
        <strong class="mb-title" data-i18n="migrate_title">WordNerd yeni sürüme taşınıyor</strong>
        <p class="mb-body" data-i18n="migrate_body">Hesabın ve 22 Aralık'a kadarki skorların yeni siteye aktarılacak. Bu tarihten sonra oynanan oyunlar, skorlar, meydan okumalar, sohbet mesajları ve açılan yeni hesaplar yeni sürüme TAŞINMAYACAK.</p>
    </div>
</div>
    <?php
    if (isset($_SESSION['flash'])) {
        [$key, $type] = $_SESSION['flash'];
        unset($_SESSION['flash']);
        echo alert_box($key, $type);
    }
    if (isset($_SESSION['new_recovery']) && !empty($_SESSION['username'])) {
        echo recovery_box($_SESSION['new_recovery']);
        unset($_SESSION['new_recovery']);
    }
}

function page_footer(array $scripts = []): void
{
    ?>
</main>
<?php $cwUser = current_user(); if ($cwUser !== null && basename($_SERVER['SCRIPT_NAME']) !== 'sohbet.php') { chat_widget($cwUser); } ?>
<footer class="footer"><a class="footer-link" href="about.php" title="Hakkında" data-i18n-title="nav_about">WordNerd · Made by Emirhan Öz</a></footer>
<?php $u = current_user(); if ($u !== null && $u['role'] === 'admin'): ?>
<nav class="admin-fab" aria-label="Yönetim">
    <div class="admin-fab-menu">
        <a href="admin.php?tab=words" data-i18n="tab_words">Kelimeler</a>
        <a href="admin.php?tab=dict" data-i18n="tab_dict">Sözlük kontrolü</a>
        <a href="admin.php?tab=users" data-i18n="tab_users">Kullanıcılar</a>
        <a href="admin.php?tab=scores" data-i18n="tab_scores">Skorlar</a>
        <a href="admin.php?tab=backup" data-i18n="tab_backup">Yedekleme</a>
    </div>
    <a class="admin-fab-btn" href="admin.php" title="Yönetim paneli" data-i18n-title="admin_title"><span aria-hidden="true">🛠️</span> <span data-i18n="nav_admin">Yönetim</span></a>
</nav>
<?php endif; ?>
<?php foreach (array_unique(array_merge(['assets/js/i18n.js', 'assets/js/common.js', 'assets/js/avatar.js', 'assets/js/suggest.js', 'assets/js/themefx.js'], $scripts, $cwUser !== null ? ['assets/js/sohbet.js'] : [])) as $src): ?>
<script src="<?= e(asset_url($src)) ?>"></script>
<?php endforeach; ?>
</body>
</html>
    <?php
}

function find_user_or_404(string $username): array
{
    $user = find_user($username);
    if ($user !== null) {
        return $user;
    }
    http_response_code(404);
    page_header('nav_profile', 'Profil');
    echo '<section class="card"><div class="alert error" data-i18n="err_user_not_found" data-i18n-params="'
        . e(json_encode(['u' => '@' . $username], JSON_UNESCAPED_UNICODE)) . '">err_user_not_found</div>'
        . '<a class="btn" href="search.php" data-i18n="search_users">Kullanıcı ara</a></section>';
    page_footer();
    exit;
}

function admin_denied_page(): void
{
    $user = current_user();
    $guest = $user !== null && is_guest($user);
    http_response_code(403);
    page_header('denied_title', 'Yetkisiz giriş');
    ?>
<section class="card denied">
    <div class="denied-tiles" aria-hidden="true">
        <span class="absent">H</span><span class="present">O</span><span class="absent">P</span><span class="present">!</span>
    </div>
    <svg class="denied-lock" viewBox="0 0 24 24" width="44" height="44" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2" fill="currentColor"/><path d="M8 11V8a4 4 0 0 1 8 0v3" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg>
    <h2 data-i18n="denied_title">HOP nereye kardeşim, burası admin girişi!</h2>
    <p class="muted" data-i18n="denied_text">Bu sayfayı sadece yöneticiler görebilir. Sen en iyisi kelimene dön.</p>
    <div class="denied-actions">
        <a class="btn primary" href="index.php" data-i18n="denied_back">Oyuna dön</a>
        <?php if ($guest): ?>
            <a class="btn" href="register.php" data-i18n="register_link">Kayıt ol</a>
        <?php endif; ?>
        <form method="post" action="logout.php">
            <?= csrf_field() ?>
            <input type="hidden" name="to" value="admin">
            <button class="btn ghost" data-i18n="denied_switch">Çıkış yap, admin olarak gir</button>
        </form>
    </div>
</section>
    <?php
    page_footer();
    exit;
}

function recovery_box(string $code): string
{
    return '<div class="alert success recovery-box"><span data-i18n="recovery_show">Kurtarma kodun (bir yere not et, tekrar gösterilmeyecek):</span>'
        . '<b class="mono recovery-code">' . e($code) . '</b></div>';
}

function already_logged_in_page(array $user, string $next, string $to): void
{
    page_header('already_title', 'Zaten giriş yapılmış');
    ?>
<section class="card auth">
    <h2 data-i18n="already_title">Zaten giriş yapılmış</h2>
    <p><span data-i18n="already_as">Bu tarayıcıda şu hesapla giriş yapılmış:</span> <b>@<?= e($user['username']) ?></b>
        <?php if ($user['role'] === 'admin'): ?><span class="badge" data-i18n="role_admin">yönetici</span><?php endif; ?></p>
    <p class="muted" data-i18n="already_hint">Bu hesap senin değilse çıkış yap.</p>
    <div class="denied-actions">
        <a class="btn" href="<?= e(landing_page($next)) ?>" data-i18n="already_continue">Bu hesapla devam et</a>
        <form method="post" action="logout.php">
            <?= csrf_field() ?>
            <input type="hidden" name="to" value="<?= e($to) ?>">
            <button class="btn primary" data-i18n="already_logout">Çıkış yap</button>
        </form>
    </div>
</section>
    <?php
    page_footer();
    exit;
}

function guest_box(string $next): string
{
    return '<form method="post" action="guest.php" class="guest-form">' . csrf_field()
        . '<input type="hidden" name="next" value="' . e($next) . '">'
        . '<span class="muted" data-i18n="or">veya</span>'
        . '<button class="btn" data-i18n="guest_continue">Misafir olarak devam et</button>'
        . '<small class="muted" data-i18n="guest_hint">Kayıt olmadan oynarsın, skorların kaydedilmez.</small></form>';
}

function flash(string $key, string $type = 'success'): void
{
    $_SESSION['flash'] = [$key, $type];
}

function alert_box(?string $key, string $type = 'error', array $params = []): string
{
    if ($key === null) {
        return '';
    }
    $attr = $params ? ' data-i18n-params="' . e(json_encode($params, JSON_UNESCAPED_UNICODE)) . '"' : '';
    return '<div class="alert ' . e($type) . '" data-i18n="' . e($key) . '"' . $attr . '>' . e($key) . '</div>';
}
