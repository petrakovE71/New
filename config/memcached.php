<?php

declare(strict_types=1);

return [
    'host' => $_ENV['MEMCACHED_HOST'] ?? 'localhost',
    'port' => (int)($_ENV['MEMCACHED_PORT'] ?? 11211),
    'prefix' => 'news_',
    'ttl' => [
        'list' => (int)($_ENV['CACHE_TTL_LIST'] ?? 300),
        'detail' => (int)($_ENV['CACHE_TTL_DETAIL'] ?? 900),
        'search' => (int)($_ENV['CACHE_TTL_SEARCH'] ?? 600),
        'categories' => (int)($_ENV['CACHE_TTL_CATEGORIES'] ?? 1800),
    ],
];
