<?php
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

function login_key(string $username): string
{
    return mb_strtolower(trim($username), 'UTF-8');
}

function login_attempts(string $username): array
{
    $all = read_json('login_attempts.json');
    $a = $all[login_key($username)] ?? ['fails' => 0, 'last' => 0, 'locked_until' => 0];
    if ($a['locked_until'] <= time() && $a['last'] < time() - LOGIN_LOCK_SECONDS) {
        $a['fails'] = 0;
    }
    return $a;
}

function save_login_attempts(string $username, ?array $a): void
{
    $all = read_json('login_attempts.json');
    $key = login_key($username);
    if ($a === null) {
        if (!isset($all[$key])) {
            return;
        }
        unset($all[$key]);
    } else {
        $all[$key] = $a;
    }
    foreach ($all as $k => $v) {
        if ($v['locked_until'] <= time() && $v['last'] < time() - LOGIN_LOCK_SECONDS) {
            unset($all[$k]);
        }
    }
    write_json('login_attempts.json', $all);
}

function login_locked_minutes(string $username): int
{
    $left = login_attempts($username)['locked_until'] - time();
    return $left > 0 ? (int)ceil($left / 60) : 0;
}

function login_user(string $username, string $password, bool $adminOnly = false): ?string
{
    if (trim($username) === '') {
        return $adminOnly ? 'err_admin_login' : 'err_login';
    }
    $attempts = login_attempts($username);
    if ($attempts['locked_until'] > time()) {
        return 'err_login_locked';
    }
    $user = find_user(trim($username));
    if ($user === null || !password_verify($password, $user['password'])) {
        $attempts['fails']++;
        $attempts['last'] = time();
        if ($attempts['fails'] >= LOGIN_MAX_FAILS) {
            $attempts['fails'] = 0;
            $attempts['locked_until'] = time() + LOGIN_LOCK_SECONDS;
            save_login_attempts($username, $attempts);
            return 'err_login_locked';
        }
        save_login_attempts($username, $attempts);
        if ($attempts['fails'] === LOGIN_MAX_FAILS - 1) {
            return 'err_login_last_try';
        }
        return $adminOnly ? 'err_admin_login' : 'err_login';
    }
    save_login_attempts($username, null);
    if ($adminOnly && $user['role'] !== 'admin') {
        return 'err_admin_login';
    }
    if (!$adminOnly && $user['role'] === 'admin') {
        return 'err_use_admin_login';
    }
    start_session_as($user['username'], $adminOnly);
    return null;
}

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

function session_key(array $user): string
{
    return hash('sha256', ($user['password'] ?? '') . '|' . ($user['session_salt'] ?? ''));
}

function logout_other_devices(string $username): void
{
    update_user($username, ['session_salt' => bin2hex(random_bytes(16))]);
    refresh_session_key();
}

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
    if (($_SESSION['agent'] ?? '') !== session_agent()) {
        return null;
    }
    $expired = time() - (int)($_SESSION['seen'] ?? 0) > IDLE_TIMEOUT;
    if ($expired && $user !== null) {
        flash('msg_session_timeout', 'error');
    }
    if ($user === null || $expired
        || ($user['role'] === 'admin' && empty($_SESSION['admin_ok']))
        || !hash_equals(session_key($user), (string)($_SESSION['key'] ?? ''))) {
        unset($_SESSION['username'], $_SESSION['admin_ok'], $_SESSION['agent'], $_SESSION['key'], $_SESSION['seen']);
        return null;
    }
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
