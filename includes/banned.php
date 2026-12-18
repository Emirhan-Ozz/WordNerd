<?php

const BANNED_WORDS = [
    'tr' => ['yarak', 'sikik', 'amına', 'amcık', 'götün', 'piçin', 'taşak', 'kıçın', 'kıçım', 'bokun', 'boklu',
             'porno', 'penis', 'sperm', 'semen', 'seksi', 'azgın', 'kahpe', 'zenci', 'gavur', 'nonoş', 'fuhuş',
             'seviş', 'vulva', 'büzük', 'godoş', 'avrat', 'haspa', 'yosma', 'oynaş', 'zenne', 'denyo', 'lavuk', 'angut', 'sakso'],
    'en' => ['bitch', 'boobs', 'cocks', 'coons', 'cunts', 'dicks', 'dildo', 'dyked', 'dykes', 'dykey', 'faggy',
             'fagot', 'fucks', 'gooks', 'gooky', 'homos', 'horny', 'kikes', 'kinky', 'nudes', 'nudie', 'penis',
             'porno', 'porns', 'porny', 'pussy', 'raped', 'raper', 'rapes', 'semen', 'sperm', 'shits', 'sluts',
             'spick', 'spics', 'twats', 'whore', 'pimps', 'arses', 'chink', 'squaw', 'honky', 'kraut', 'gypsy',
             'nance', 'massa', 'queer', 'bimbo', 'booby', 'prick', 'pubic', 'hussy', 'wench', 'fatso', 'dicky',
             'fanny', 'randy', 'willy', 'spank', 'ganja', 'narco'],
];

const BANNED_ROOTS = ['yarak', 'yarrak', 'sikik', 'sikiş', 'siktir', 'amına', 'amcık', 'orospu', 'oruspu', 'kahpe',
                      'pezevenk', 'sakso', 'ibne', 'gavat', 'yavşak', 'puşt', 'sürtük', 'kaltak', 'taşak', 'götün',
                      'fuck', 'shit', 'cunt', 'bitch', 'whore', 'slut', 'nigg', 'fagg', 'pussy', 'penis', 'porno',
                      'dildo', 'twat', 'chink', 'squaw'];

function is_banned_word(string $word, string $lang): bool
{
    return in_array(lower($word, $lang), BANNED_WORDS[$lang] ?? [], true);
}

function contains_banned(string $text): bool
{
    $text = lower($text, 'tr') . ' ' . lower($text, 'en');
    foreach (BANNED_ROOTS as $root) {
        if (mb_strpos($text, $root, 0, 'UTF-8') !== false) {
            return true;
        }
    }
    return false;
}
