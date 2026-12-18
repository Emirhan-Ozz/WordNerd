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

function daily_pick(string $lang, string $date): string
{
    $answers = load_words($lang)['answers'];
    return $answers[crc32("wordnerd-{$date}-{$lang}") % count($answers)];
}

function daily_word(string $lang): string
{
    $today = date('Y-m-d');
    $saved = read_json('daily.json');
    if (($saved['date'] ?? '') !== $today) {
        $previous = isset($saved['date']) ? ['date' => $saved['date'], 'words' => $saved['words'] ?? []] : ($saved['previous'] ?? null);
        $saved = ['date' => $today, 'words' => [], 'previous' => $previous];
    }

    if (!isset($saved['words'][$lang])) {
        $saved['words'][$lang] = daily_pick($lang, $today);
        write_json('daily.json', $saved);
    }
    return $saved['words'][$lang];
}

function yesterday_word(string $lang): string
{
    $yesterday = date('Y-m-d', strtotime('-1 day'));
    $saved = read_json('daily.json');
    if (($saved['date'] ?? '') === $yesterday && isset($saved['words'][$lang])) {
        return $saved['words'][$lang];
    }
    if (($saved['previous']['date'] ?? '') === $yesterday && isset($saved['previous']['words'][$lang])) {
        return $saved['previous']['words'][$lang];
    }
    return daily_pick($lang, $yesterday);
}

function random_word(string $lang): string
{
    $answers = load_words($lang)['answers'];
    return $answers[array_rand($answers)];
}
