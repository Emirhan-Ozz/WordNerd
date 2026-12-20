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

/** The chat body: message list, spoiler gate and the write form (used by the chat page and the corner window). */
function chat_ui(): void
{
    ?>
    <div class="chat-wrap">
        <div class="chat-list" data-el="list" aria-live="polite"></div>
        <div class="chat-gate" data-el="gate" hidden>
            <div class="chat-gate-box">
                <b data-i18n="chat_spoiler_title">Spoiler uyarısı</b>
                <p data-i18n="chat_spoiler_text">Bugünkü kelimeyi henüz bitirmedin. Yorumlarda cevap ya da ipuçları olabilir.</p>
                <div class="chat-gate-actions">
                    <a class="btn primary" href="index.php" data-i18n="chat_play_first">Önce oyna</a>
                    <button type="button" class="btn" data-el="reveal" data-i18n="chat_show_anyway">Yine de göster</button>
                </div>
            </div>
        </div>
    </div>

    <form class="chat-form" data-el="form" autocomplete="off">
        <p class="chat-note muted small" data-el="note" hidden></p>
        <div class="chat-gif-preview" data-el="gifPreview" hidden>
            <img alt="GIF" data-el="gifPreviewImg">
            <button type="button" class="btn small ghost" data-el="gifClear" aria-label="GIF'i kaldır">✕</button>
        </div>
        <div class="chat-gif-panel" data-el="gifPanel" hidden>
            <input type="text" data-el="gifInput" placeholder="Giphy / Tenor GIF linki yapıştır" data-i18n-placeholder="chat_gif_placeholder">
            <div class="gif-results" data-el="gifResults"></div>
            <p class="muted small" data-el="gifHelp" data-i18n="chat_gif_help">giphy.com veya tenor.com'da bir GIF'e sağ tıklayıp "Resim adresini kopyala" de, buraya yapıştır.</p>
        </div>
        <div class="chat-row">
            <button type="button" class="btn small chat-gif-btn" data-el="gifBtn" aria-expanded="false">GIF</button>
            <textarea data-el="text" rows="1" maxlength="<?= CHAT_MAX_LEN ?>" placeholder="Mesaj yaz…" data-i18n-placeholder="chat_placeholder"></textarea>
            <label class="chat-spoiler" title="Spoiler olarak gizle" data-i18n-title="chat_spoiler_label">
                <input type="checkbox" data-el="spoiler"> <span data-i18n="chat_spoiler_short">Spoiler</span>
            </label>
            <button class="btn primary" data-el="send" data-i18n="chat_send">Gönder</button>
        </div>
    </form>
    <?php
}

/** Small chat window in the bottom-left corner of every page. */
function chat_widget(array $user): void
{
    $giphy = defined('GIPHY_KEY') ? (string)GIPHY_KEY : '';
    ?>
<aside class="chat-widget" id="chatWidget" aria-label="Sohbet">
    <div class="cw-panel" role="dialog" aria-label="Sohbet">
        <div class="cw-head">
            <select data-el="room" aria-label="Oda" data-i18n-title="chat_room">
                <option value="general" data-i18n="chat_general">Genel sohbet</option>
                <option value="daily:tr" data-i18n="chat_daily_tr">Günün kelimesi (TR)</option>
                <option value="daily:en" data-i18n="chat_daily_en">Günün kelimesi (EN)</option>
            </select>
            <a class="cw-icon cw-expand" href="sohbet.php?room=general" title="Sohbet sayfasında aç" data-i18n-title="chat_open_page" aria-label="Sohbet sayfasında aç">
                <svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path d="M14 4h6v6M20 4l-8 8M10 5H6a2 2 0 0 0-2 2v11a2 2 0 0 0 2 2h11a2 2 0 0 0 2-2v-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </a>
            <button type="button" class="cw-icon cw-close" title="Kapat" data-i18n-title="close" aria-label="Kapat">✕</button>
        </div>
        <div class="chat-ui cw-body" data-room="general" data-lang="tr" data-giphy="<?= e($giphy) ?>">
            <?php chat_ui(); ?>
        </div>
    </div>
    <button type="button" class="cw-launch" aria-expanded="false" title="Sohbet" data-i18n-title="nav_chat">
        <span class="cw-bubble" aria-hidden="true">💬</span><span class="cw-label" data-i18n="nav_chat">Sohbet</span>
    </button>
</aside>
    <?php
}
