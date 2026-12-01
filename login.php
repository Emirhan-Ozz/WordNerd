<?php
require_once __DIR__ . '/config.php';

$loginRole = $loginRole ?? 'user';

if (current_user() !== null) {
    header('Location: ' . (current_user()['role'] === 'admin' && $loginRole === 'admin' ? 'admin.php' : 'index.php'));
    exit;
}

$error = null;
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    if (!check_csrf()) {
        $error = 'err_csrf';
    } elseif (trim($username) === '' || ($_POST['password'] ?? '') === '') {
        $error = 'err_required';
    } else {
        $error = login_user($username, $_POST['password'] ?? '', $loginRole);
        if ($error === null) {
            header('Location: ' . ($loginRole === 'admin' ? 'admin.php' : 'index.php'));
            exit;
        }
    }
}

$titleKey = $loginRole === 'admin' ? 'admin_login_title' : 'login_title';
$titleTr  = $loginRole === 'admin' ? 'Yönetici girişi' : 'Giriş yap';
page_header($titleKey, $titleTr);
?>
<section class="card auth">
    <nav class="tabs login-tabs">
        <a href="login.php" class="<?= $loginRole === 'user' ? 'active' : '' ?>" data-i18n="tab_user_login">Kullanıcı</a>
        <a href="admin_login.php" class="<?= $loginRole === 'admin' ? 'active' : '' ?>" data-i18n="tab_admin_login">Yönetici</a>
    </nav>
    <h2 data-i18n="<?= $titleKey ?>"><?= e($titleTr) ?></h2>
    <?= alert_box($error) ?>
    <?php if (isset($_GET['deleted'])): ?>
        <?= alert_box('msg_account_deleted', 'success') ?>
    <?php endif; ?>
    <?php if (isset($_GET['registered'])): ?>
        <?= alert_box('msg_registered', 'success') ?>
    <?php endif; ?>

    <form method="post" class="form">
        <?= csrf_field() ?>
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

    <?php if ($loginRole === 'user'): ?>
        <p class="muted"><span data-i18n="no_account">Hesabın yok mu?</span>
            <a href="register.php" data-i18n="register_link">Kayıt ol</a></p>
        <form method="post" action="guest.php" class="guest-form">
            <?= csrf_field() ?>
            <button class="btn ghost" data-i18n="guest_continue">Misafir olarak devam et</button>
            <small class="muted" data-i18n="guest_hint">Misafirler oynayabilir ve liderliği görebilir, ama skorları kaydedilmez.</small>
        </form>
    <?php else: ?>
        <p class="muted small" data-i18n="admin_login_hint">Bu giriş sadece yönetici hesapları içindir.</p>
    <?php endif; ?>
</section>
<?php page_footer(); ?>
