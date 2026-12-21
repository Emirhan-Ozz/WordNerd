<?php
require_once __DIR__ . '/config.php';

$current = current_user();
$next = safe_next(post_text('next') ?: get_text('next'));
if ($current !== null && !is_guest($current)) {
    already_logged_in_page($current, $next, 'register');
}

$error = null;
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = post_text('username');
    if (!check_csrf()) {
        $error = 'err_csrf';
    } else {
        $error = register_user($username, post_text('password'), post_text('password2'));
        if ($error === null) {
            $code = new_recovery_code(trim($username));
            start_session_as(trim($username));
            $_SESSION['new_recovery'] = $code;
            flash('msg_registered');
            header('Location: ' . landing_page($next));
            exit;
        }
    }
}

page_header('register_title', 'Kayıt ol');
?>
<div class="auth-layout">
<section class="card about about-side">
    <?php about_intro(nerdy_tag('flick', 'about-nerdy')); ?>
</section>
<section class="card auth">
    <h2 data-i18n="register_title">Kayıt ol</h2>
    <p class="migrate-note" data-i18n="migrate_register">Şu an açılan yeni hesaplar yeni sürüme taşınmayacak. Yeni site açılınca orada tekrar kayıt olman gerekecek.</p>
    <?= alert_box($error) ?>
    <?php if (isset($_GET['guest'])): ?>
        <?= alert_box('msg_guest_only', 'success') ?>
    <?php endif; ?>

    <form method="post" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="next" value="<?= e($next) ?>">
        <label>
            <span data-i18n="username">Kullanıcı adı</span>
            <input name="username" value="<?= e($username) ?>" data-username required pattern="[A-Za-z0-9_]{3,20}"
                   maxlength="20" autofocus autocomplete="username">
            <small class="muted" data-i18n="username_hint">3-20 karakter: İngilizce harf, rakam, alt çizgi (_). Boşluk ve Türkçe karakter (ç, ğ, ı, ö, ş, ü) kullanılamaz.</small>
        </label>
        <label>
            <span data-i18n="password">Şifre</span>
            <input name="password" type="password" required minlength="6" autocomplete="new-password">
        </label>
        <label>
            <span data-i18n="password_again">Şifre (tekrar)</span>
            <input name="password2" type="password" required minlength="6" autocomplete="new-password">
        </label>
        <button class="btn primary" data-i18n="register_btn">Kayıt ol</button>
    </form>
    <p class="muted"><span data-i18n="have_account">Zaten hesabın var mı?</span>
        <a href="login.php?next=<?= e(rawurlencode($next)) ?>" data-i18n="login_link">Giriş yap</a></p>
    <?php if ($current === null): ?>
        <?= guest_box($next) ?>
    <?php endif; ?>
</section>
</div>
<?php page_footer(); ?>
