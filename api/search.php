<?php
// Arama kutularındaki canlı öneriler: harf yazıldıkça eşleşen kullanıcıları veya kelimeleri döndürür.
require_once __DIR__ . '/../config.php';

$user = current_user();
if ($user === null) {
    json_response(['ok' => false, 'error' => 'err_auth'], 401);
}

$q = trim(get_text('q'));
if ($q === '' || mb_strlen($q, 'UTF-8') > 30) {
    json_response(['ok' => true, 'items' => []]);
}

if (get_text('type') === 'words') {
    // Kelime önerileri sadece yönetim panelinde, yöneticiye.
    $lang = get_text('lang');
    if ($user['role'] !== 'admin' || !in_array($lang, LANGS, true)) {
        json_response(['ok' => false, 'error' => 'err_forbidden'], 403);
    }
    $needle = lower($q, $lang);
    $starts = $contains = [];
    foreach (load_words($lang)['answers'] as $w) {
        $pos = mb_strpos($w, $needle, 0, 'UTF-8');
        if ($pos === 0) {
            $starts[] = $w;
        } elseif ($pos !== false) {
            $contains[] = $w;
        }
    }
    sort($starts);
    sort($contains);
    $items = array_map(fn($w) => ['value' => $w, 'label' => upper($w, $lang)], array_slice(array_merge($starts, $contains), 0, 10));
    json_response(['ok' => true, 'items' => $items]);
}

$items = [];
foreach (array_slice(search_users($q), 0, 8) as $u) {
    $items[] = ['value' => $u['username'], 'label' => '@' . $u['username'], 'avatar' => avatar_of($u)];
}
json_response(['ok' => true, 'items' => $items]);
