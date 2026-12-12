<?php
// Küfür, hakaret ve cinsel içerikli kelimeler. Bunlar oyunda tahmin olarak, kelime defterinde,
// kullanıcı adında ve admin kelime listesinde kabul edilmez.

// Tam kelime olarak yasak olan 5 harfli kelimeler (tahmin ve kelime listeleri için).
const BANNED_WORDS = [
    'tr' => ['yarak', 'sikik', 'amına', 'amcık', 'götün', 'piçin', 'taşak', 'kıçın', 'kıçım', 'bokun', 'boklu',
             'porno', 'penis', 'sperm', 'semen', 'seksi', 'azgın', 'kahpe', 'zenci', 'gavur', 'nonoş', 'fuhuş',
             'seviş', 'vulva', 'büzük', 'godoş', 'avrat', 'haspa', 'yosma', 'oynaş', 'zenne', 'denyo', 'lavuk', 'angut'],
    'en' => ['bitch', 'boobs', 'cocks', 'coons', 'cunts', 'dicks', 'dildo', 'dyked', 'dykes', 'dykey', 'faggy',
             'fagot', 'fucks', 'gooks', 'gooky', 'homos', 'horny', 'kikes', 'kinky', 'nudes', 'nudie', 'penis',
             'porno', 'porns', 'porny', 'pussy', 'raped', 'raper', 'rapes', 'semen', 'sperm', 'shits', 'sluts',
             'spick', 'spics', 'twats', 'whore', 'pimps', 'arses', 'chink', 'squaw', 'honky', 'kraut', 'gypsy',
             'nance', 'massa', 'queer', 'bimbo', 'booby', 'prick', 'pubic', 'hussy', 'wench', 'fatso', 'dicky',
             'fanny', 'randy', 'willy', 'spank', 'ganja', 'narco'],
];

// Serbest metinde (kullanıcı adı, kelime defteri) aranacak kökler. Başka kelimelerin içinde
// geçmeyecek kadar uzun ve belirgin olanlar seçildi.
const BANNED_ROOTS = ['yarak', 'yarrak', 'sikik', 'sikiş', 'siktir', 'amına', 'amcık', 'orospu', 'oruspu', 'kahpe',
                      'pezevenk', 'ibne', 'gavat', 'yavşak', 'puşt', 'sürtük', 'kaltak', 'taşak', 'götün',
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
