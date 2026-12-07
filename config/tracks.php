<?php
return [
    'use_cache' => env('USE_CACHE', false),
    'use_debugbar' => env('USE_DEBUGBAR', false),
    'track' => [
        'import' => [
            'modulo'    => env('TRACK_IMPORT_MODULO', 60),
        ]
    ]
];
