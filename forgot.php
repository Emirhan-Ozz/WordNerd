<?php
require_once __DIR__ . '/config.php';

$current = current_user();
if ($current !== null && !is_guest($current)) {
    header('Location: settings.php');
    exit;
}

$error    = null;
$newCode  = null;
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = post_text('username');
    // Kod tahmin edilmesin diye bir oturumda 15 dakikada en fazla 5 deneme yapılabilir.
    $tries = array_filter($_SESSION['reset_tries'] ?? [], fn($t) => $t > time() - 900);
    if (!check_csrf()) {
        $error = 'err_csrf';
    } elseif (count($tries) >= 5) {
        $error = 'err_reset_limit';
    } else {
        [$error, $newCode] = reset_password($username, post_text('code'), post_text('new'), post_text('repeat'));
        if ($error === 'err_reset_invalid') {
            $tries[] = time();
        }
    }
    $_SESSION['reset_tries'] = array_values($tries);
}

page_header('forgot_title', 'Şifremi unuttum');
?>
<section class="card auth">
    <h2 data-i18n="forgot_title">Şifremi unuttum</h2>
    <?php if ($newCode !== null): ?>
        <?= alert_box('msg_password_reset', 'success') ?>
        <?= recovery_box($newCode) ?>
        <a class="btn primary" href="login.php" data-i18n="login_btn">Giriş yap</a>
    <?php else: ?>
        <p class="muted" data-i18n="forgot_hint">Kayıt olurken veya ayarlardan aldığın kurtarma koduyla yeni şifre belirle.</p>
        <?= alert_box($error) ?>
        <form method="post" class="form">
            <?= csrf_field() ?>
            <label><span data-i18n="username">Kullanıcı adı</span>
                <input name="username" value="<?= e($username) ?>" required autocomplete="username"></label>
            <label><span data-i18n="recovery_code">Kurtarma kodu</span>
                <input name="code" required placeholder="XXXX-XXXX-XXXX" autocomplete="off" class="mono"></label>
            <label><span data-i18n="new_password">Yeni şifre</span>
                <input type="password" name="new" required minlength="6" autocomplete="new-password"></label>
            <label><span data-i18n="password_again">Şifre (tekrar)</span>
                <input type="password" name="repeat" required minlength="6" autocomplete="new-password"></label>
            <button class="btn primary" data-i18n="forgot_btn">Şifreyi yenile</button>
        </form>
        <p class="muted small" data-i18n="forgot_no_code">Kodun yoksa yöneticiden yardım iste.</p>
    <?php endif; ?>
    <p class="muted"><a href="login.php" data-i18n="login_link">Giriş yap</a></p>
</section>
<?php page_footer(); ?>
