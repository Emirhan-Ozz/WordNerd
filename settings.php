<?php
require_once __DIR__ . '/config.php';
$me = require_member();

$isAdmin = $me['role'] === 'admin';
$isDemo  = is_demo_account($me['username']);
$message = null;
$newCode = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post_text('action');
    if (!check_csrf()) {
        $message = ['err_csrf', 'error'];
    } elseif ($isDemo) {
        $message = ['err_demo_fixed', 'error'];
    } elseif ($action === 'password') {
        $err = change_password($me['username'], post_text('current'), post_text('new'), post_text('repeat'));
        $message = $err === null ? ['msg_password_changed', 'success'] : [$err, 'error'];
    } elseif ($action === 'username') {
        $err = change_username($me['username'], post_text('new_username'), post_text('password'));
        if ($err === null) {
            flash('msg_username_changed');
            header('Location: settings.php');
            exit;
        }
        $message = [$err, 'error'];
    } elseif ($action === 'recovery') {
        if (password_verify(post_text('password'), $me['password'])) {
            $newCode = new_recovery_code($me['username']);
        } else {
            $message = ['err_current_password', 'error'];
        }
    } elseif ($action === 'sessions') {
        logout_other_devices($me['username']);
        $message = ['msg_sessions_closed', 'success'];
    } elseif ($action === 'delete' && !$isAdmin) {
        if (!password_verify(post_text('password'), $me['password'])) {
            $message = ['err_current_password', 'error'];
        } else {
            delete_account($me['username']);
            logout_user();
            header('Location: login.php?deleted=1');
            exit;
        }
    } else {
        $message = ['err_bad_request', 'error'];
    }
    $me = find_user($me['username']) ?? $me;
}

page_header('settings', 'Ayarlar', '');
?>
<?= $message ? alert_box($message[0], $message[1]) : '' ?>
<?= $newCode !== null ? recovery_box($newCode) : '' ?>

<?php if ($isDemo): ?>
<section class="card auth">
    <h2 data-i18n="settings">Ayarlar</h2>
    <p class="muted" data-i18n="err_demo_fixed">Demo hesabı sabittir; şifresi değiştirilemez ve hesap silinemez.</p>
</section>
<?php else: ?>

<?php if (!$isAdmin): ?>
<section class="card auth">
    <h2 data-i18n="change_username">Kullanıcı adını değiştir</h2>
    <p class="muted small"><span data-i18n="current_username">Şu anki kullanıcı adın</span>: <b>@<?= e($me['username']) ?></b></p>
    <form method="post" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="username">
        <label><span data-i18n="new_username">Yeni kullanıcı adı</span>
            <input name="new_username" data-username required pattern="[A-Za-z0-9_]{3,20}" maxlength="20" autocomplete="username">
            <small class="muted" data-i18n="username_hint">3-20 karakter: İngilizce harf, rakam, alt çizgi (_). Boşluk ve Türkçe karakter (ç, ğ, ı, ö, ş, ü) kullanılamaz.</small></label>
        <label><span data-i18n="current_password">Mevcut şifre</span>
            <input type="password" name="password" required autocomplete="current-password"></label>
        <button class="btn primary" data-i18n="save">Kaydet</button>
    </form>
</section>
<?php endif; ?>

<section class="card auth">
    <h2 data-i18n="change_password">Şifre değiştir</h2>
    <form method="post" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="password">
        <label><span data-i18n="current_password">Mevcut şifre</span>
            <input type="password" name="current" required autocomplete="current-password"></label>
        <label><span data-i18n="new_password">Yeni şifre</span>
            <input type="password" name="new" required minlength="6" autocomplete="new-password"></label>
        <label><span data-i18n="password_again">Şifre (tekrar)</span>
            <input type="password" name="repeat" required minlength="6" autocomplete="new-password"></label>
        <button class="btn primary" data-i18n="save">Kaydet</button>
    </form>
</section>

<section class="card auth">
    <h2 data-i18n="recovery_title">Kurtarma kodu</h2>
    <p class="muted" data-i18n="recovery_hint">Şifreni unutursan "Şifremi unuttum" sayfasında bu kodla yeni şifre belirlersin. Yeni kod oluşturunca eski kod geçersiz olur.</p>
    <form method="post" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="recovery">
        <label><span data-i18n="current_password">Mevcut şifre</span>
            <input type="password" name="password" required autocomplete="current-password"></label>
        <button class="btn" data-i18n="recovery_new_btn">Yeni kurtarma kodu oluştur</button>
    </form>
</section>

<section class="card auth">
    <h2 data-i18n="sessions_title">Diğer cihazlar</h2>
    <p class="muted" data-i18n="sessions_hint">Hesabın başka bir telefonda veya bilgisayarda açık kaldıysa oradan çıkış yaptırır. Bu cihazda girişin açık kalır. Şifreni değiştirdiğinde de diğer cihazlardan otomatik çıkış yapılır.</p>
    <form method="post" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="sessions">
        <button class="btn" data-i18n="sessions_btn">Diğer cihazlardan çıkış yap</button>
    </form>
</section>

<?php if ($isAdmin): ?>
<section class="card auth">
    <p class="muted" data-i18n="admin_settings_hint">Yönetici hesabının adı değiştirilemez ve hesap silinemez. Şifresini buradan değiştirebilirsin.</p>
</section>
<?php else: ?>
<section class="card auth danger-zone">
    <h2 data-i18n="delete_account">Hesabı sil</h2>
    <p class="muted" data-i18n="delete_account_hint">Hesabın, skorların, takiplerin, bildirimlerin ve meydan okumaların kalıcı olarak silinir.</p>
    <form method="post" class="form" onsubmit="return confirm(WN.t('confirm_delete_account'))">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="delete">
        <label><span data-i18n="current_password">Mevcut şifre</span>
            <input type="password" name="password" required autocomplete="current-password"></label>
        <button class="btn danger" data-i18n="delete_account">Hesabı sil</button>
    </form>
</section>
<?php endif; ?>
<?php endif; ?>
<?php page_footer(); ?>
