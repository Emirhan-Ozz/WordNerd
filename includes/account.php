<?php
// Kullanıcının kendi kaydını değiştirir; $changes içindeki alanlar kayda yazılır.
function update_user(string $username, array $changes): void
{
    $users = read_json('users.json');
    foreach ($users as &$u) {
        if ($u['username'] === $username) {
            $u = array_merge($u, $changes);
        }
    }
    unset($u);
    write_json('users.json', $users);
}

function password_error(string $new, string $repeat): ?string
{
    if (mb_strlen($new) < 6) {
        return 'err_password_short';
    }
    if ($new !== $repeat) {
        return 'err_password_match';
    }
    return null;
}

function change_password(string $username, string $current, string $new, string $repeat): ?string
{
    $user = find_user($username);
    if ($user === null || !password_verify($current, $user['password'])) {
        return 'err_current_password';
    }
    $error = password_error($new, $repeat);
    if ($error !== null) {
        return $error;
    }
    update_user($username, ['password' => password_hash($new, PASSWORD_DEFAULT)]);
    refresh_session_key(); // diğer cihazlardaki oturumlar kapanır, bu cihaz açık kalır
    return null;
}

// Şifremi unuttum için tek kullanımlık kurtarma kodu üretir. Kodun kendisi değil, hashi saklanır.
function new_recovery_code(string $username): string
{
    $code = strtoupper(implode('-', str_split(bin2hex(random_bytes(6)), 4)));
    update_user($username, ['recovery' => password_hash($code, PASSWORD_DEFAULT)]);
    return $code;
}

// Kurtarma koduyla yeni şifre belirler. Kod bir kez kullanılır; yerine yeni kod üretilip döndürülür.
// Hata varsa ['hata_anahtarı', null], başarılıysa [null, yeni_kod].
function reset_password(string $username, string $code, string $new, string $repeat): array
{
    $user = find_user(trim($username));
    $code = strtoupper(trim($code));
    if ($user === null || is_demo_account($user['username']) || empty($user['recovery'])
        || !password_verify($code, $user['recovery'])) {
        return ['err_reset_invalid', null];
    }
    $error = password_error($new, $repeat);
    if ($error !== null) {
        return [$error, null];
    }
    update_user($user['username'], ['password' => password_hash($new, PASSWORD_DEFAULT)]);
    return [null, new_recovery_code($user['username'])];
}

// Kullanıcı adını değiştirir ve bu adın geçtiği bütün kayıtları (takip, skor, defter, bildirim,
// meydan okuma) yeni adla günceller.
function change_username(string $username, string $new, string $password): ?string
{
    $user = find_user($username);
    $new  = trim($new);
    if ($user === null || !password_verify($password, $user['password'])) {
        return 'err_current_password';
    }
    if (is_fixed_account($username)) {
        return 'err_fixed_rename';
    }
    if ($new === $username) {
        return 'err_username_same';
    }
    $error = username_error($new, $username);
    if ($error !== null) {
        return $error;
    }
    rename_everywhere($username, $new);
    $_SESSION['username'] = $new;
    return null;
}

function rename_everywhere(string $old, string $new): void
{
    $swap = fn($name) => $name === $old ? $new : $name;

    $users = read_json('users.json');
    foreach ($users as &$u) {
        $u['username'] = $swap($u['username']);
        if (isset($u['following'])) {
            $u['following'] = array_map($swap, $u['following']);
        }
    }
    unset($u);
    write_json('users.json', $users);

    foreach (['scores.json', 'notebook.json'] as $file) {
        $rows = read_json($file);
        foreach ($rows as &$row) {
            $row['username'] = $swap($row['username']);
        }
        unset($row);
        write_json($file, $rows);
    }

    $notes = [];
    foreach (read_json('notifications.json') as $to => $list) {
        foreach ($list as &$n) {
            $n['actor'] = $swap($n['actor']);
        }
        unset($n);
        $notes[$swap($to)] = $list;
    }
    write_json('notifications.json', $notes);

    $all = read_json('challenges.json');
    foreach ($all as &$c) {
        $c['creator']  = $swap($c['creator']);
        $c['players']  = array_map($swap, $c['players']);
        $c['invited']  = array_map($swap, $c['invited']);
        $c['ended_by'] = $c['ended_by'] === null ? null : $swap($c['ended_by']);
        foreach (['results', 'live'] as $key) {
            if (isset($c[$key][$old])) {
                $c[$key][$new] = $c[$key][$old];
                unset($c[$key][$old]);
            }
        }
    }
    unset($c);
    write_json('challenges.json', $all);
}

function delete_account(string $username): void
{
    write_json('users.json', array_values(array_filter(read_json('users.json'), fn($u) => $u['username'] !== $username)));
    write_json('scores.json', array_values(array_filter(read_json('scores.json'), fn($s) => $s['username'] !== $username)));
    remove_from_all_follows($username);
    remove_notifications_of($username);
    remove_challenges_of($username);
    remove_notes_of($username);
}
