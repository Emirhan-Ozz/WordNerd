<?php
function is_valid_mode(string $lang, int $length): bool
{
    return in_array($lang, LANGS, true) && in_array($length, LENGTHS, true);
}

function load_words(string $lang, int $length): array
{
    static $cache = [];
    $key = "{$lang}_{$length}";

    if (!isset($cache[$key])) {
        $cache[$key] = read_json("words/words_{$key}.json", ['answers' => [], 'valid' => []]);
    }
    return $cache[$key];
}

function is_valid_word(string $word, string $lang, int $length): bool
{
    $words = load_words($lang, $length);
    $word  = lower($word, $lang);

    return mb_strlen($word, 'UTF-8') === $length
        && in_array($word, $words['valid'], true);
}

// Günün kelimesi tarihten hesaplanır ve ilk seçildiğinde daily.json'a yazılır.
// Böylece admin gün içinde kelime eklese veya silse de o günün kelimesi değişmez.
function daily_word(string $lang, int $length): string
{
    $today = date('Y-m-d');
    $key   = "{$lang}_{$length}";
    $saved = read_json('daily.json');
    if (($saved['date'] ?? '') !== $today) {
        $saved = ['date' => $today, 'words' => []];
    }

    if (!isset($saved['words'][$key])) {
        $answers = load_words($lang, $length)['answers'];
        $index   = crc32("wordnerd-{$today}-{$lang}-{$length}") % count($answers);
        $saved['words'][$key] = $answers[$index];
        write_json('daily.json', $saved);
    }
    return $saved['words'][$key];
}

function random_word(string $lang, int $length): string
{
    $answers = load_words($lang, $length)['answers'];
    return $answers[array_rand($answers)];
}
