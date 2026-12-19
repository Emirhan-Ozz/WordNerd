<?php
require_once __DIR__ . '/config.php';

$current = current_user();
$next = safe_next(post_text('next') ?: get_text('next'));
if ($current !== null && !is_guest($current)) {
    already_logged_in_page($current, $next, 'login');
}

$adminMode = isset($_GET['admin']);
$error = null;
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = post_text('username');
    if (!check_csrf()) {
        $error = 'err_csrf';
    } else {
        $error = login_user($username, post_text('password'), $adminMode);
        if ($error === null) {
            header('Location: ' . ($adminMode && $next === 'index.php' ? 'admin.php' : landing_page($next)));
            exit;
        }
    }
}

page_header('login_title', 'Giriş yap');
?>
<div class="auth-layout">
<section class="card about about-side">
    <?= nerdy_tag('wave', 'about-nerdy') ?>
    <?php about_intro(); ?>
</section>
<section class="card auth">
    <nav class="tabs login-tabs">
        <a href="login.php?next=<?= e(rawurlencode($next)) ?>" class="<?= $adminMode ? '' : 'active' ?>" data-i18n="login_tab_user">Kullanıcı girişi</a>
        <a href="login.php?admin=1&amp;next=<?= e(rawurlencode($next)) ?>" class="<?= $adminMode ? 'active' : '' ?>" data-i18n="login_tab_admin">Admin girişi</a>
    </nav>
    <?php if ($adminMode): ?>
        <h2 data-i18n="login_tab_admin">Admin girişi</h2>
    <?php else: ?>
        <h2 data-i18n="login_title">Giriş yap</h2>
    <?php endif; ?>
    <?= alert_box($error, 'error', $error === 'err_login_locked' ? ['m' => login_locked_minutes($username)] : []) ?>
    <?php if (isset($_GET['deleted'])): ?>
        <?= alert_box('msg_account_deleted', 'success') ?>
    <?php endif; ?>
    <?php if (isset($_GET['registered'])): ?>
        <?= alert_box('msg_registered', 'success') ?>
    <?php endif; ?>

    <form method="post" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="next" value="<?= e($next) ?>">
        <label>
            <span data-i18n="username">Kullanıcı adı</span>
            <input name="username" value="<?= e($username) ?>" required autofocus autocomplete="username">
        </label>
        <label>
            <span data-i18n="password">Şifre</span>
            <input name="password" type="password" required autocomplete="current-password">
        </label>
        <button class="btn primary" data-i18n="login_btn">Giriş yap</button>
    </form>
    <p class="muted small"><a href="forgot.php" data-i18n="forgot_link">Şifremi unuttum</a></p>
    <?php if (!$adminMode): ?>
    <p class="muted"><span data-i18n="no_account">Hesabın yok mu?</span>
        <a href="register.php?next=<?= e(rawurlencode($next)) ?>" data-i18n="register_link">Kayıt ol</a></p>
    <?php if ($current === null): ?>
        <?= guest_box($next) ?>
    <?php endif; ?>
    <?php endif; ?>
</section>
</div>
<?php page_footer(); ?>
