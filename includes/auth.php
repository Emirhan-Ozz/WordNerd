<?php
function find_user(string $username): ?array
{
    foreach (read_json('users.json') as $user) {
        if (strcasecmp($user['username'], $username) === 0) {
            return $user;
        }
    }
    return null;
}

function register_user(string $username, string $password, string $password2): ?string
{
    $username = trim($username);

    if ($username === '' || $password === '' || $password2 === '') {
        return 'err_required';
    }
    if (!preg_match('/^[A-Za-z0-9_]{3,20}$/', $username)) {
        return 'err_username_format';
    }
    if (mb_strlen($password) < 6) {
        return 'err_password_short';
    }
    if ($password !== $password2) {
        return 'err_password_match';
    }
    if (find_user($username) !== null) {
        return 'err_username_taken';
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

function is_owner(string $username): bool
{
    return strcasecmp($username, OWNER_USERNAME) === 0;
}

function ensure_owner(): void
{
    $users = read_json('users.json');
    foreach ($users as $i => $u) {
        if (is_owner($u['username'])) {
            if ($u['role'] !== 'admin') {
                $users[$i]['role'] = 'admin';
                write_json('users.json', $users);
            }
            return;
        }
    }
    $users[] = [
        'username'   => OWNER_USERNAME,
        'password'   => OWNER_PASSWORD_HASH,
        'role'       => 'admin',
        'created_at' => date('c'),
    ];
    write_json('users.json', $users);
}

function login_user(string $username, string $password, string $role): ?string
{
    $user = find_user(trim($username));
    if ($user === null || !password_verify($password, $user['password'])) {
        return 'err_login';
    }
    if ($role === 'admin' && $user['role'] !== 'admin') {
        return 'err_not_admin';
    }
    if ($role === 'user' && $user['role'] === 'admin') {
        return 'err_use_admin_login';
    }
    session_regenerate_id(true);
    unset($_SESSION['guest']);
    $_SESSION['username'] = $user['username'];
    return null;
}

function login_guest(): void
{
    session_regenerate_id(true);
    $_SESSION['guest'] = true;
}

function guest_user(): array
{
    return ['username' => '', 'role' => 'guest'];
}

function is_guest(): bool
{
    return current_user() === null && !empty($_SESSION['guest']);
}

function logout_user(): void
{
    $_SESSION = [];
    session_destroy();
}

function current_user(): ?array
{
    if (empty($_SESSION['username'])) {
        return null;
    }
    $user = find_user($_SESSION['username']);
    if ($user === null) {
        unset($_SESSION['username']);
    }
    return $user;
}

function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        header('Location: login.php');
        exit;
    }
    return $user;
}

function require_player(): array
{
    $user = current_user();
    if ($user !== null) {
        return $user;
    }
    if (!empty($_SESSION['guest'])) {
        return guest_user();
    }
    header('Location: login.php');
    exit;
}

function require_admin(): array
{
    $user = require_login();
    if ($user['role'] !== 'admin') {
        http_response_code(403);
        exit('403 - Bu sayfa sadece yöneticiler içindir.');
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
