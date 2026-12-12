<?php
const NOTE_WORD_MAX    = 50;
const NOTE_MEANING_MAX = 200;
const NOTE_TEXT_MAX    = 300;

// Formdan gelen alanları temizler. Metin olmayan değerler boş sayılır. Dil seçilmediyse Türkçe kabul edilir.
function note_input(array $post): array
{
    $fields = [];
    foreach (['word', 'meaning', 'note', 'lang'] as $key) {
        $value = $post[$key] ?? '';
        $fields[$key] = is_string($value) && mb_check_encoding($value, 'UTF-8') ? trim($value) : '';
    }
    if ($fields['lang'] === '') {
        $fields['lang'] = 'tr';
    }
    return $fields;
}

// Hata varsa mesaj anahtarını, yoksa null döndürür.
function validate_note(array $fields): ?string
{
    if ($fields['word'] === '') {
        return 'err_note_word_empty';
    }
    if (mb_strlen($fields['word'], 'UTF-8') > NOTE_WORD_MAX) {
        return 'err_note_word_long';
    }
    if (!preg_match("/^[\p{L}\p{M}][\p{L}\p{M} '’\-]*$/u", $fields['word'])) {
        return 'err_note_word_format';
    }
    if (contains_banned($fields['word'] . ' ' . $fields['meaning'] . ' ' . $fields['note'])) {
        return 'err_note_banned';
    }
    if (!in_array($fields['lang'], LANGS, true)) {
        return 'err_note_lang';
    }
    if ($fields['meaning'] === '') {
        return 'err_note_meaning_empty';
    }
    if (mb_strlen($fields['meaning'], 'UTF-8') > NOTE_MEANING_MAX) {
        return 'err_note_meaning_long';
    }
    if (mb_strlen($fields['note'], 'UTF-8') > NOTE_TEXT_MAX) {
        return 'err_note_text_long';
    }
    return null;
}

// Kullanıcının kendi kayıtları, en yeni en üstte.
function notes_of(string $username): array
{
    $mine = array_filter(read_json('notebook.json'), fn($n) => $n['username'] === $username);
    return array_reverse(array_values($mine));
}

// Kelime büyük harfle saklanır; Türkçede i → İ, ı → I olur. Böylece "kalem" ile "KALEM" aynı kelimedir.
function note_word(array $note): string
{
    return upper($note['word'], $note['lang'] ?? '');
}

// Aynı dilde aynı kelime defterde var mı? (Oyundaki "Deftere ekle" düğmesi için)
function note_exists(string $username, string $word, string $lang): bool
{
    foreach (notes_of($username) as $n) {
        if (($n['lang'] ?? 'tr') === $lang && note_word($n) === upper($word, $lang)) {
            return true;
        }
    }
    return false;
}

// Kelime, anlam ve notta büyük/küçük harf ayırmadan arar.
function search_notes(array $notes, string $q): array
{
    return array_values(array_filter($notes, function ($n) use ($q) {
        $lang = $n['lang'] ?? 'tr';
        $text = upper($n['word'] . ' ' . $n['meaning'] . ' ' . $n['note'], $lang);
        return mb_strpos($text, upper($q, $lang), 0, 'UTF-8') !== false;
    }));
}

// Kaydı kimliğiyle bulur. Başkasının kaydı bulunamadı sayılır.
function find_note(string $id, string $username): ?array
{
    foreach (notes_of($username) as $n) {
        if ($n['id'] === $id) {
            return $n;
        }
    }
    return null;
}

function add_note(string $username, array $fields): bool
{
    $notes = read_json('notebook.json');
    $notes[] = [
        'id'         => bin2hex(random_bytes(6)),
        'username'   => $username,
        'lang'       => $fields['lang'],
        'word'       => upper($fields['word'], $fields['lang']),
        'meaning'    => $fields['meaning'],
        'note'       => $fields['note'],
        'created_at' => date('c'),
        'updated_at' => null,
    ];
    return write_json('notebook.json', $notes);
}

function update_note(string $id, string $username, array $fields): bool
{
    $notes = read_json('notebook.json');
    foreach ($notes as $i => $n) {
        if ($n['id'] === $id && $n['username'] === $username) {
            $notes[$i]['lang']       = $fields['lang'];
            $notes[$i]['word']       = upper($fields['word'], $fields['lang']);
            $notes[$i]['meaning']    = $fields['meaning'];
            $notes[$i]['note']       = $fields['note'];
            $notes[$i]['updated_at'] = date('c');
            return write_json('notebook.json', $notes);
        }
    }
    return false;
}

function delete_note(string $id, string $username): bool
{
    $notes = read_json('notebook.json');
    foreach ($notes as $i => $n) {
        if ($n['id'] === $id && $n['username'] === $username) {
            unset($notes[$i]);
            return write_json('notebook.json', array_values($notes));
        }
    }
    return false;
}

// Hesap silinince kullanıcının defteri de silinir.
function remove_notes_of(string $username): void
{
    $notes = read_json('notebook.json');
    $left  = array_values(array_filter($notes, fn($n) => $n['username'] !== $username));
    if (count($left) !== count($notes)) {
        write_json('notebook.json', $left);
    }
}
