<?php

declare(strict_types=1);

return [
    'env' => $_ENV['APP_ENV'] ?? 'production',
    'debug' => filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOLEAN),
    'timezone' => $_ENV['APP_TIMEZONE'] ?? 'UTC',
    'url' => $_ENV['APP_URL'] ?? 'http://localhost',

    'rss' => [
        'url' => $_ENV['RSS_URL'] ?? 'https://ria.ru/export/rss2/archive/index.xml',
        'cache_ttl' => (int)($_ENV['RSS_CACHE_TTL'] ?? 300),
    ],

    'pagination' => [
        'items_per_page' => (int)($_ENV['ITEMS_PER_PAGE'] ?? 20),
    ],

    'logging' => [
        'level' => $_ENV['LOG_LEVEL'] ?? 'info',
        'path' => $_ENV['LOG_PATH'] ?? 'logs/app.log',
    ],
];
