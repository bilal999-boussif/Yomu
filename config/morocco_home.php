<?php

/**
 * Moroccan home "Suggested for you" — curated search rows + anti–Indian-catalog filters.
 */
return [
    /*
    | Substrings in title/artist/uploader blob (lowercased) to drop.
    */
    'blocked_uploader_substrings' => [
        't-series', 'zee music', 'sony music india', 'yrf', 'tips official', 'speed records',
        'lahari music', 'saregama', 'eros now', 'vyrl original', 'white hill', 'jio studios',
        'mystic om', 'spiritual mantra', 'mantra official', 'bhakti', 'devotional songs',
        'bollywood', 'tollywood', 'kollywood', 'sandalwood', 'hindi film', 'tamil film',
    ],

    'blocked_keywords' => [
        'bollywood', 'bhajan', 'devotional hindi', 'indipop', 'desi hip hop',
    ],

    /*
    | Regex on lowercased title+artist blob.
    */
    'blocked_regex' => [
        '/\bnamah\b/ui',
        '/\bmantra\b/ui',
        '/\bshri(e|m)?\b/ui',
        '/\bshree\b/ui',
        '/\b(o|a)dhya\b/ui',
        '/\bshakti\b/ui',
        '/brahm[âa]/ui',
        '/\bhram\b/ui',
        '/\bhrim\b/ui',
        '/\bmystic\s+om\b/ui',
        '/\bjay\s+aadhya\b/ui',
        '/adh[-\s]?dhama/ui',
    ],

    /*
    | Each row: API search string + optional hints to pick the right hit from results.
    */
    'curated' => [
        ['search' => 'ElGrandeToto Gelbi T3ab maroc', 'expect_artist' => 'toto', 'expect_title' => 'gelbi'],
        ['search' => 'Stormy Africain maroc', 'expect_artist' => 'stormy', 'expect_title' => 'africain'],
        ['search' => 'Lferda Anaconda maroc', 'expect_artist' => 'lferda', 'expect_title' => 'anaconda'],
        ['search' => 'Saad Lamjarred Lm3allem official', 'expect_artist' => 'lamjarred', 'expect_title' => 'allem'],
        ['search' => 'Zouhair Bahaoui decapotable maroc', 'expect_artist' => 'bahaoui', 'expect_title' => 'capot'],
        ['search' => 'Mounim Slimani machi sahel', 'expect_artist' => 'slimani'],
        ['search' => 'Douzi Fahmini maroc', 'expect_artist' => 'douzi', 'expect_title' => 'fahmini'],
        ['search' => 'L7or BABYLONE maroc rap', 'expect_artist' => 'l7or', 'expect_title' => 'babylone'],
        ['search' => 'gnawa music morocco', 'expect_title' => 'gnawa'],
        ['search' => 'chaabi maroc live', 'expect_title' => 'chaabi'],
        ['search' => 'rai maroc maghreb', 'expect_title' => 'rai'],
        ['search' => 'ElGrandeToto MAGHRIBI maroc', 'expect_artist' => 'toto', 'expect_title' => 'maghrib'],
        ['search' => 'Stormy Maroki', 'expect_artist' => 'stormy', 'expect_title' => 'maroki'],
        ['search' => 'Lferda لفرقة', 'expect_artist' => 'lferda'],
    ],
];
