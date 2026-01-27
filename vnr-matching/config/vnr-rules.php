<?php

return [
    'haftpflichtkasse-darmstadt' => [
        'allow_leading_zeros' => true,
        'target_length' => 8,
        'allow_dash_after_3_digits' => true,
        'allow_remove_dashes' => true,
    ],

    'wwk' => [
        'optional_prefix' => 'Q',
    ],

    'axa-versicherung' => [
        'optional_suffix' => '-000',
        'optional_prefix' => '99/',
    ],

    'ideal-versicherung' => [
        'allow_dash_after_4_chars' => true,
        'allow_leading_zeros' => true,
        'target_length' => 10,
    ],

    'die-bayerische' => [
        'allow_dash' => true,
        'remove_letter_r' => true,
        'r_insert_position' => 5,
    ],
];
