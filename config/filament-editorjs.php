<?php

return [
    'profiles' => [
        'editorial' => [
            'header' => ['levels' => [2, 3], 'defaultLevel' => 2],
            'image',
            'list' => ['defaultStyle' => 'unordered', 'maxLevel' => 3],
            'quote',
            'delimiter',
        ],
    ],
    'default_profile' => 'editorial',
    'image_mime_types' => ['image/jpeg', 'image/png', 'image/webp'],
];
