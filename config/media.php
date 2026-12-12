<?php

return [
    'watermark' => [
        'enabled' => true,
        'position' => 'bottom-right',
        'opacity' => 70,
        'padding' => 30,
        'path' => config('assets.watermark.local_path', 'assets/watermarks/default.png'),
    ],
];
