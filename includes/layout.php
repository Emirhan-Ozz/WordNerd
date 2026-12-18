<?php
function asset_url(string $path): string
{
    $time = @filemtime(__DIR__ . '/../' . $path);
    return $path . ($time ? '?v=' . $time : '');
}

function page_header(string $titleKey, string $titleTr, string $active = ''): void
{
    $user = current_user();
    $guest = $user !== null && is_guest($user);
    $nav = [
        'index.php'      => ['nav_play', 'Oyna'],
        'challenges.php' => ['nav_challenges', 'Meydan oku'],
    ];
    $nav['timed.php'] = ['nav_timed', 'Zamanlı'];
    $nav['about.php'] = ['nav_about', 'Hakkında'];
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
            document.documentElement.dataset.theme = localStorage.getItem('wn_theme') || 'classic';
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
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'><rect width='32' height='32' rx='6' fill='%236aaa64'/><text x='16' y='23' font-size='20' font-family='Arial' font-weight='bold' fill='white' text-anchor='middle'>W</text></svg>">
</head>
<body>
<header class="topbar">
    <a class="brand" href="index.php">Word<span>Nerd</span></a>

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
            <option value="aqua" data-i18n="theme_aqua">Okyanus</option>
            <option value="neon" data-i18n="theme_neon">Neon</option>
            <option value="granite" data-i18n="theme_granite">Granit</option>
            <option value="chill" data-i18n="theme_chill">Toprak</option>
            <option value="ruby" data-i18n="theme_ruby">Yakut</option>
            <option value="forest" data-i18n="theme_forest">Orman</option>
        </select>
        <button id="colorblindBtn" class="btn small" type="button" aria-pressed="false" title="Renk körü modu" data-i18n-title="colorblind_mode" aria-label="Renk körü modu"><svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="2"/><path d="M12 3a9 9 0 0 1 0 18z" fill="currentColor"/></svg><span class="tool-label" data-i18n="cb_short">Renk körü</span></button>
        <button id="uiLangBtn" class="btn small lang-btn" type="button" title="Arayüz dili" data-i18n-title="ui_language">EN</button>
        <?php if ($guest): ?>
            <span class="who guest-who" title="Misafir" data-i18n-title="guest">
                <?= avatar_tag(avatar_of($user), 30) ?>
                <span>@<?= e($user['username']) ?></span>
            </span>
            <a class="btn small primary" href="register.php" data-i18n="register_link">Kayıt ol</a>
            <form method="post" action="logout.php" class="logout-form">
                <?= csrf_field() ?>
                <button class="btn small ghost"><span aria-hidden="true">🚪</span> <span data-i18n="logout">Çıkış</span></button>
            </form>
        <?php elseif ($user !== null): ?>
            <?php $unread = unread_count($user['username']); ?>
            <a class="icon-btn labeled" href="notifications.php" title="Bildirimler" data-i18n-title="notifications" aria-label="Bildirimler">
                <span class="bell"><svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M6 16V11a6 6 0 0 1 12 0v5l2 2H4z M10 20a2 2 0 0 0 4 0" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg>
                <?php if ($unread > 0): ?><span class="badge-dot"><?= $unread > 9 ? '9+' : $unread ?></span><?php endif; ?></span>
                <span class="tool-label" data-i18n="notifications">Bildirimler</span>
            </a>
            <a class="who" href="profile.php" title="Profil" data-i18n-title="nav_profile">
                <?= avatar_tag(avatar_of($user), 30) ?>
                <span>@<?= e($user['username']) ?></span>
            </a>
            <a class="icon-btn emoji-btn labeled" href="settings.php" title="Ayarlar" data-i18n-title="settings" aria-label="Ayarlar"><span aria-hidden="true">⚙️</span><span class="tool-label" data-i18n="settings">Ayarlar</span></a>
            <form method="post" action="logout.php" class="logout-form">
                <?= csrf_field() ?>
                <button class="btn small ghost"><span aria-hidden="true">🚪</span> <span data-i18n="logout">Çıkış</span></button>
            </form>
        <?php endif; ?>
    </div>
</header>
<main class="page">
<h1 class="sr-only" data-i18n="<?= e($titleKey) ?>"><?= e($titleTr) ?></h1>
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
<footer class="footer">WordNerd · Made by Emirhan Öz · <a href="about.php" data-i18n="nav_about">Hakkında</a></footer>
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
<?php foreach (array_merge(['assets/js/i18n.js', 'assets/js/common.js', 'assets/js/avatar.js', 'assets/js/suggest.js'], $scripts) as $src): ?>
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
