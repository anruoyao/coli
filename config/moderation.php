<?php

return [
    'forbidden_words' => [
        // Keep moderation snapshots shared across web, queue and scheduler workers.
        'cache_store' => env('FORBIDDEN_WORD_CACHE_STORE', 'redis'),
    ],
];
