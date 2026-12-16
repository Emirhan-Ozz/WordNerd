<?php
function words_file(string $lang): string
{
    return "words/words_{$lang}_" . WORD_LENGTH . '.json';
}

function load_words(string $lang): array
{
    static $cache = [];
    if (!isset($cache[$lang])) {
        $cache[$lang] = read_json(words_file($lang), ['answers' => [], 'valid' => []]);
    }
    return $cache[$lang];
}

function is_valid_word(string $word, string $lang): bool
{
    return in_array(lower($word, $lang), load_words($lang)['valid'], true);
}

function daily_word(string $lang): string
{
    $today = date('Y-m-d');
    $saved = read_json('daily.json');
    if (($saved['date'] ?? '') !== $today) {
        $saved = ['date' => $today, 'words' => []];
    }

    if (!isset($saved['words'][$lang])) {
        $answers = load_words($lang)['answers'];
        $index   = crc32("wordnerd-{$today}-{$lang}") % count($answers);
        $saved['words'][$lang] = $answers[$index];
        write_json('daily.json', $saved);
    }
    return $saved['words'][$lang];
}

function random_word(string $lang): string
{
    $answers = load_words($lang)['answers'];
    return $answers[array_rand($answers)];
}
