<?php

/**
 * Canonical profiles for Moroccan / MENA artists commonly searched on BMusic.
 * Keys are lowercase lookup aliases.
 */
return [
    'stormy' => [
        'canonical' => 'Stormy',
        'country' => 'Morocco',
        'monthly_listeners' => '2.4M',
        'queries' => [
            'Stormy maroc rap officiel',
            'Stormy PER LA VITA',
            'Stormy Moroccan rapper',
            'Stormy feat 7liwa',
            'Stormy album maroc',
        ],
        'match_artists' => ['stormy', 'ستورمي'],
        'boost_titles' => ['per la vita', 'maroc', 'mocro', 'maghreb', 'rap maroc'],
    ],
    'elgrandetoto' => [
        'canonical' => 'ElGrandeToto',
        'country' => 'Morocco',
        'monthly_listeners' => '3.8M',
        'queries' => [
            'ElGrandeToto maroc rap',
            'El Grande Toto official',
            'ElGrandeToto feat',
        ],
        'match_artists' => ['elgrandetoto', 'el grande toto', 'el grandetoto', 'toto'],
        'boost_titles' => ['maroc', 'mocro', 'salgo', 'love nwantiti'],
    ],
    'el grande toto' => [
        'canonical' => 'ElGrandeToto',
        'country' => 'Morocco',
        'monthly_listeners' => '3.8M',
        'queries' => [
            'ElGrandeToto maroc rap',
            'El Grande Toto official',
        ],
        'match_artists' => ['elgrandetoto', 'el grande toto', 'el grandetoto'],
        'boost_titles' => ['maroc', 'mocro'],
    ],
    'saad lamjarred' => [
        'canonical' => 'Saad Lamjarred',
        'country' => 'Morocco',
        'monthly_listeners' => '12M',
        'queries' => [
            'Saad Lamjarred official',
            'Saad Lamjarred lm3allem',
            'Saad Lamjarred maroc',
        ],
        'match_artists' => ['saad lamjarred', 'saad lamjarred'],
        'boost_titles' => ['lm3allem', 'entiy', 'maroc'],
    ],
    'lferda' => [
        'canonical' => 'Lferda',
        'country' => 'Morocco',
        'monthly_listeners' => '1M',
        'queries' => ['Lferda maroc rap', 'Lferda لفرقة', 'Lferda official'],
        'match_artists' => ['lferda', 'لفرقة'],
        'boost_titles' => ['maroc', 'rap', 'anaconda'],
    ],
    'douzi' => [
        'canonical' => 'Douzi',
        'country' => 'Morocco',
        'monthly_listeners' => '3M',
        'queries' => ['Douzi maroc', 'Douzi official chaabi'],
        'match_artists' => ['douzi'],
        'boost_titles' => ['maroc', 'fahmini', 'chaabi'],
    ],
    'l7or' => [
        'canonical' => 'L7or',
        'country' => 'Morocco',
        'monthly_listeners' => '800K',
        'queries' => ['L7or rap maroc', 'L7or BABYLONE'],
        'match_artists' => ['l7or', 'lhor'],
        'boost_titles' => ['maroc', 'babylone', 'rap'],
    ],
    'zouhair bahaoui' => [
        'canonical' => 'Zouhair Bahaoui',
        'country' => 'Morocco',
        'monthly_listeners' => '4M',
        'queries' => ['Zouhair Bahaoui maroc', 'Zouhair Bahaoui official'],
        'match_artists' => ['zouhair', 'bahaoui'],
        'boost_titles' => ['decapotable', 'capot', 'maroc'],
    ],
    'mounim slimani' => [
        'canonical' => 'Mounim Slimani',
        'country' => 'Morocco',
        'monthly_listeners' => '600K',
        'queries' => ['Mounim Slimani maroc', 'Mounim Slimani machi sahel'],
        'match_artists' => ['mounim', 'slimani'],
        'boost_titles' => ['maroc', 'sahel'],
    ],
];
