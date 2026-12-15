<?php
// config.php'deki sabit hesaplar: yöneticiler (ADMINS) ve demo hesapları (DEMO_USERS).
// Sonuç: kullanıcı adı => [şifre hashi, rol]
function fixed_accounts(): array
{
    $list = [];
    foreach (DEMO_USERS as $name => $hash) {
        $list[$name] = [$hash, 'user'];
    }
    foreach (ADMINS as $name => $hash) {
        $list[$name] = [$hash, 'admin'];
    }
    return $list;
}

function is_fixed_account(string $username): bool
{
    foreach (array_keys(fixed_accounts()) as $name) {
        if (strcasecmp($name, $username) === 0) {
            return true;
        }
    }
    return false;
}

function is_demo_account(string $username): bool
{
    foreach (array_keys(DEMO_USERS) as $name) {
        if (strcasecmp($name, $username) === 0) {
            return true;
        }
    }
    return false;
}

// users.json'u sabit hesaplarla eşitler: eksik hesabı ekler, rolünü düzeltir, ADMINS listesinde olmayanı oyuncu yapar.
// Demo hesabının şifresi her zaman config.php'deki şifredir. Yönetici şifresi ise sadece config.php'deki hash
// değiştiğinde ona döner (fixed_hash); böylece yönetici şifresini ayarlardan da değiştirebilir. Fark yoksa dosyaya yazmaz.
function sync_accounts(): void
{
    $users   = read_json('users.json');
    $missing = fixed_accounts();
    $synced  = [];

    foreach ($users as $u) {
        $u['role'] = 'user';
        foreach ($missing as $name => [$hash, $role]) {
            if (strcasecmp($u['username'], $name) === 0) {
                $u['role'] = $role;
                if ($role !== 'admin' || ($u['fixed_hash'] ?? '') !== $hash) {
                    $u['password']   = $hash;
                    $u['fixed_hash'] = $hash;
                }
                unset($missing[$name]);
            }
        }
        $synced[] = $u;
    }
    foreach ($missing as $name => [$hash, $role]) {
        $synced[] = ['username' => $name, 'password' => $hash, 'fixed_hash' => $hash, 'role' => $role, 'created_at' => date('c')];
    }

    if ($synced != $users) {
        write_json('users.json', $synced);
    }
}

function find_user(string $username): ?array
{
    foreach (read_json('users.json') as $user) {
        if (strcasecmp($user['username'], $username) === 0) {
            return $user;
        }
    }
    return null;
}

// Yeni kullanıcı adı için hata anahtarı döndürür, uygunsa null. $current: adını değiştiren kullanıcı.
function username_error(string $username, string $current = ''): ?string
{
    if (!preg_match('/^[A-Za-z0-9_]{3,20}$/', $username)) {
        return 'err_username_format';
    }
    if (contains_banned($username)) {
        return 'err_username_banned';
    }
    if (is_guest_name($username) || is_fixed_account($username)) {
        return 'err_username_reserved';
    }
    $other = find_user($username);
    if ($other !== null && $other['username'] !== $current) {
        return 'err_username_taken';
    }
    return null;
}

function register_user(string $username, string $password, string $password2): ?string
{
    $username = trim($username);

    $error = username_error($username);
    if ($error !== null) {
        return $error;
    }
    if (mb_strlen($password) < 6) {
        return 'err_password_short';
    }
    if ($password !== $password2) {
        return 'err_password_match';
    }

    $users = read_json('users.json');
    $users[] = [
        'username'   => $username,
        'password'   => password_hash($password, PASSWORD_DEFAULT),
        'role'       => 'user',
        'created_at' => date('c'),
    ];
    write_json('users.json', $users);
    return null;
}

// Giriş: başarılıysa null, değilse hata anahtarı döner.
// Yönetici hesapları SADECE "Admin girişi" sekmesinden girebilir; normal giriş formu onları reddeder.
// $adminOnly true ise (admin girişi) yönetici olmayan hesaplar kabul edilmez.
function login_user(string $username, string $password, bool $adminOnly = false): ?string
{
    $user = find_user(trim($username));
    if ($user === null || !password_verify($password, $user['password'])) {
        return $adminOnly ? 'err_admin_login' : 'err_login';
    }
    if ($adminOnly && $user['role'] !== 'admin') {
        return 'err_admin_login';
    }
    if (!$adminOnly && $user['role'] === 'admin') {
        return 'err_use_admin_login';
    }
    start_session_as($user['username'], $adminOnly);
    return null;
}

// Oturumu verilen kullanıcıyla başlatır (yeni oturum kimliğiyle; eski misafir/oyun bilgisi silinir).
// Oturum, açıldığı tarayıcıya bağlanır: kimlik bir şekilde başka bir cihaza geçerse orada geçersiz sayılır.
// Oturum ayrıca hesabın "oturum anahtarına" bağlanır (session_key): şifre değişince ya da
// "Diğer cihazlardan çıkış yap" denince anahtar değişir ve o hesabın başka cihazlardaki bütün oturumları kapanır.
function start_session_as(string $username, bool $admin = false): void
{
    session_regenerate_id(true);
    unset($_SESSION['guest'], $_SESSION['games']);
    $_SESSION['username'] = $username;
    $_SESSION['admin_ok'] = $admin;
    $_SESSION['agent']    = session_agent();
    $_SESSION['key']      = session_key(find_user($username) ?? []);
    $_SESSION['seen']     = time();
}

// Hesabın oturum anahtarı: şifre hashinden ve hesaba özel rastgele bir değerden (session_salt) türetilir.
function session_key(array $user): string
{
    return hash('sha256', ($user['password'] ?? '') . '|' . ($user['session_salt'] ?? ''));
}

// Bu hesabın diğer bütün cihazlardaki oturumlarını kapatır; bu cihazdaki oturum açık kalır.
function logout_other_devices(string $username): void
{
    update_user($username, ['session_salt' => bin2hex(random_bytes(16))]);
    refresh_session_key();
}

// Şifre değişikliğinden sonra bu cihazdaki oturumun açık kalması için anahtarı yeniler.
function refresh_session_key(): void
{
    $user = find_user($_SESSION['username'] ?? '');
    if ($user !== null) {
        $_SESSION['key'] = session_key($user);
    }
}

function session_agent(): string
{
    return hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? '');
}

function is_guest_name(string $name): bool
{
    return stripos($name, 'guest') === 0;
}

function is_guest(array $user): bool
{
    return !empty($user['guest']);
}

function start_guest(): void
{
    $taken = challenge_player_names();
    do {
        $name = 'Guest' . str_pad((string)random_int(0, 9999), 4, '0', STR_PAD_LEFT);
    } while (in_array($name, $taken, true));

    session_regenerate_id(true);
    unset($_SESSION['username'], $_SESSION['games']);
    $_SESSION['guest'] = $name;
}

function safe_next(string $next): string
{
    return preg_match('/^[a-z_]+\.php(\?[A-Za-z0-9_=&%.\-]*)?$/', $next) ? $next : 'index.php';
}

// Girişten sonra gidilecek sayfa. Yönetici olmayanı admin sayfasına değil ana sayfaya yollar;
// HOP sayfası sadece admin.php adresi elle açıldığında çıkar.
function landing_page(string $next): string
{
    $user = current_user();
    if (strpos($next, 'admin.php') === 0 && ($user === null || $user['role'] !== 'admin')) {
        return 'index.php';
    }
    return $next;
}

function current_page(): string
{
    $query = $_SERVER['QUERY_STRING'] ?? '';
    return basename($_SERVER['SCRIPT_NAME'] ?? 'index.php') . ($query !== '' ? '?' . $query : '');
}

function logout_user(): void
{
    $_SESSION = [];
    session_destroy();
}

function current_user(): ?array
{
    if (!empty($_SESSION['guest'])) {
        return ['username' => $_SESSION['guest'], 'role' => 'guest', 'guest' => true];
    }
    if (empty($_SESSION['username'])) {
        return null;
    }
    $user = find_user($_SESSION['username']);
    // Oturum başka bir tarayıcıdan kullanılıyorsa, ya da yönetici hesabı admin girişi yapılmadan açılmışsa
    // oturum kapatılır. Böylece yönetici paneline sadece admin girişinden geçen kişi ulaşabilir.
    if (($_SESSION['agent'] ?? '') !== session_agent()) {
        return null; // başka cihaz: bu istek için giriş yok sayılır, asıl sahibinin oturumu bozulmaz
    }
    // Hesap silinmişse, yönetici admin girişi yapmadan gelmişse, şifre değişmiş ya da "diğer cihazlardan çıkış"
    // yapılmışsa (anahtar tutmuyor) veya oturum 30 dakika boyunca hiç kullanılmamışsa (zaman aşımı) oturum kapanır.
    $expired = time() - (int)($_SESSION['seen'] ?? 0) > IDLE_TIMEOUT;
    if ($expired && $user !== null) {
        flash('msg_session_timeout', 'error'); // giriş sayfasında "oturum zaman aşımına uğradı" yazar
    }
    if ($user === null || $expired
        || ($user['role'] === 'admin' && empty($_SESSION['admin_ok']))
        || !hash_equals(session_key($user), (string)($_SESSION['key'] ?? ''))) {
        unset($_SESSION['username'], $_SESSION['admin_ok'], $_SESSION['agent'], $_SESSION['key'], $_SESSION['seen']);
        return null;
    }
    // Arka planda kendiliğinden yapılan istekler (meydan okuma durumunu yoklama) işlem sayılmaz;
    // böylece açık bırakılan sekme oturumu sonsuza kadar açık tutamaz.
    if (!defined('WN_BACKGROUND')) {
        $_SESSION['seen'] = time();
    }
    return $user;
}

function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        header('Location: login.php?next=' . rawurlencode(current_page()));
        exit;
    }
    return $user;
}

function require_member(): array
{
    $user = require_login();
    if (is_guest($user)) {
        header('Location: register.php?guest=1');
        exit;
    }
    return $user;
}

// Giriş yapmamış kişiyi girişe yollar; giriş yapmış ama yönetici olmayana temalı 403 sayfası gösterir.
function require_admin(): array
{
    $user = require_login();
    if ($user['role'] !== 'admin') {
        admin_denied_page();
    }
    return $user;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function check_csrf(): bool
{
    $sent = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF'] ?? '');
    return is_string($sent) && hash_equals(csrf_token(), $sent);
}
