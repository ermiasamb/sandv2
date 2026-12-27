<?php

return [
    'default' => env('FILESYSTEM_DISK', 'local'),
    'disks' => [
        'local' => ['driver' => 'local', 'root' => storage_path('app/private'), 'serve' => true, 'throw' => false, 'report' => false],
        'evidence' => ['driver' => 'local', 'root' => storage_path('app/evidence'), 'visibility' => 'private', 'throw' => true],
        'archive' => ['driver' => 'local', 'root' => storage_path('app/archive'), 'visibility' => 'private', 'throw' => true],
        'public' => ['driver' => 'local', 'root' => storage_path('app/public'), 'url' => env('APP_URL').'/storage', 'visibility' => 'public', 'throw' => false],
    ],
    'links' => [public_path('storage') => storage_path('app/public')],
];
