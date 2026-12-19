<?php
// Daily-word comments (one thread per language and day) and a general chat room.
const CHAT_FILE      = 'chat.json';
const CHAT_MAX_LEN   = 400;
const CHAT_KEEP      = 300;   // messages kept per thread
const CHAT_KEEP_DAYS = 14;    // daily threads older than this are dropped
const CHAT_COOLDOWN  = 2;     // seconds between two messages of the same user
const CHAT_GIF_HOSTS = ['media.giphy.com', 'i.giphy.com', 'media0.giphy.com', 'media1.giphy.com', 'media2.giphy.com',
                        'media3.giphy.com', 'media4.giphy.com', 'media.tenor.com', 'c.tenor.com'];

function chat_thread_key(string $room, string $lang, string $date = ''): ?string
{
    if ($room === 'general') {
        return 'general';
    }
    if ($room === 'daily' && in_array($lang, LANGS, true)) {
        return 'daily:' . $lang . ':' . ($date !== '' ? $date : date('Y-m-d'));
    }
    return null;
}

/** Turns a Giphy/Tenor link into a direct GIF address, or null if it is not one we accept. */
function chat_gif_url(string $url): ?string
{
    $url = trim($url);
    if ($url === '') {
        return null;
    }
    // giphy.com/gifs/some-name-ID  ->  media.giphy.com/media/ID/giphy.gif
    if (preg_match('#^https?://(?:www\.)?giphy\.com/(?:gifs|stickers)/(?:[\w-]*-)?([A-Za-z0-9]{8,})/?(?:[?\#].*)?$#', $url, $m)) {
        return 'https://media.giphy.com/media/' . $m[1] . '/giphy.gif';
    }
    $parts = parse_url($url);
    if (!$parts || ($parts['scheme'] ?? '') !== 'https' || !in_array(strtolower($parts['host'] ?? ''), CHAT_GIF_HOSTS, true)) {
        return null;
    }
    if (!preg_match('#\.(gif|webp|mp4)$#i', $parts['path'] ?? '')) {
        return null;
    }
    $path = preg_replace('#\.mp4$#i', '.gif', $parts['path']);
    return 'https://' . strtolower($parts['host']) . $path;
}

function chat_read(): array
{
    $data = read_json(CHAT_FILE);
    $data['threads'] = is_array($data['threads'] ?? null) ? $data['threads'] : [];
    return $data;
}

function chat_messages(string $key, int $after = 0): array
{
    $list = chat_read()['threads'][$key] ?? [];
    return array_values(array_filter($list, fn($m) => $m['id'] > $after));
}

function chat_post(array $user, string $key, string $text, string $gif, bool $spoiler, string $lang): array
{
    if (is_guest($user)) {
        return [null, 'err_chat_guest'];
    }
    $text = trim(preg_replace('/[\x00-\x09\x0B-\x1F\x7F]/u', '', $text));
    $text = preg_replace("/\n{3,}/", "\n\n", $text);
    $gifUrl = chat_gif_url($gif);
    if ($gif !== '' && $gifUrl === null) {
        return [null, 'err_chat_gif'];
    }
    if ($text === '' && $gifUrl === null) {
        return [null, 'err_chat_empty'];
    }
    if (mb_strlen($text, 'UTF-8') > CHAT_MAX_LEN) {
        return [null, 'err_chat_long'];
    }
    if (contains_banned($text)) {
        return [null, 'err_chat_banned'];
    }
    $last = $_SESSION['chat_last'] ?? 0;
    if (time() - $last < CHAT_COOLDOWN) {
        return [null, 'err_chat_slow'];
    }
    // in a daily thread, a message that names today's word is always hidden behind a spoiler
    if (strpos($key, 'daily:') === 0 && $text !== '') {
        // fold ı/i so "MIDYE" typed on an English keyboard still matches "midye"
        $fold = fn(string $s) => str_replace('ı', 'i', lower($s, 'tr'));
        if (mb_strpos($fold($text), $fold(daily_word($lang)), 0, 'UTF-8') !== false) {
            $spoiler = true;
        }
    }

    $data = chat_read();
    $id = (int)($data['next'] ?? 1);
    $msg = ['id' => $id, 'u' => $user['username'], 't' => $text, 'gif' => $gifUrl, 'sp' => $spoiler, 'at' => date('c')];
    $data['next'] = $id + 1;
    $data['threads'][$key][] = $msg;
    if (count($data['threads'][$key]) > CHAT_KEEP) {
        $data['threads'][$key] = array_slice($data['threads'][$key], -CHAT_KEEP);
    }
    $cut = date('Y-m-d', strtotime('-' . CHAT_KEEP_DAYS . ' days'));
    foreach (array_keys($data['threads']) as $k) {
        if (strpos($k, 'daily:') === 0 && substr($k, -10) < $cut) {
            unset($data['threads'][$k]);
        }
    }
    write_json(CHAT_FILE, $data);
    $_SESSION['chat_last'] = time();
    return [$msg, null];
}

function chat_delete(array $user, string $key, int $id): bool
{
    $data = chat_read();
    foreach ($data['threads'][$key] ?? [] as $i => $m) {
        if ($m['id'] === $id && ($m['u'] === $user['username'] || $user['role'] === 'admin')) {
            array_splice($data['threads'][$key], $i, 1);
            $data['deleted'][$key][] = $id;
            $data['deleted'][$key] = array_slice($data['deleted'][$key], -100);
            write_json(CHAT_FILE, $data);
            return true;
        }
    }
    return false;
}

function chat_deleted(string $key): array
{
    return chat_read()['deleted'][$key] ?? [];
}

function chat_remove_user(string $username): void
{
    $data = chat_read();
    foreach ($data['threads'] as $k => $list) {
        $data['threads'][$k] = array_values(array_filter($list, fn($m) => $m['u'] !== $username));
    }
    write_json(CHAT_FILE, $data);
}
