<?php

declare(strict_types=1);

// Error reporting for development
error_reporting(E_ALL);
ini_set('display_errors', '1');

// Start session
session_start();

// Load Composer autoloader
require __DIR__ . '/../vendor/autoload.php';

use App\Core\Database;
use App\Core\Cache;
use App\Core\Logger;
use App\Core\Router;
use App\Services\NewsService;
use App\Services\RSSParser;
use App\Controllers\NewsController;
use App\Controllers\AdminController;

// Load .env file (simple implementation)
$envFile = __DIR__ . '/../.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) {
            continue;
        }
        if (strpos($line, '=') !== false) {
            list($name, $value) = explode('=', $line, 2);
            $_ENV[trim($name)] = trim($value);
        }
    }
}

// Load configurations
$dbConfig = require __DIR__ . '/../config/database.php';
$cacheConfig = require __DIR__ . '/../config/memcached.php';
$appConfig = require __DIR__ . '/../config/app.php';

// Set timezone
date_default_timezone_set($appConfig['timezone']);

// Initialize core components
try {
    $db = Database::getInstance($dbConfig);
    $cache = Cache::getInstance($cacheConfig);
    $logger = Logger::getInstance(
        $appConfig['logging']['path'],
        $appConfig['logging']['level']
    );

    // Initialize services
    $newsService = new NewsService(
        $db,
        $cache,
        $appConfig['pagination']['items_per_page']
    );

    $rssParser = new RSSParser($appConfig['rss']['url']);

    // Initialize controllers
    $newsController = new NewsController($newsService);
    $adminController = new AdminController($newsService, $rssParser, $logger, $cache);

    // Setup router
    $router = new Router();

    // Public routes
    $router->get('/', [NewsController::class, 'index']);
    $router->get('/news/:id', [NewsController::class, 'show']);
    $router->get('/search', [NewsController::class, 'search']);

    // Admin routes
    $router->get('/admin', [AdminController::class, 'index']);
    $router->post('/admin/fetch', [AdminController::class, 'fetchNews']);
    $router->post('/admin/clear-cache', [AdminController::class, 'clearCache']);
    $router->get('/admin/logs', [AdminController::class, 'logs']);
    $router->get('/admin/rss-info', [AdminController::class, 'rssInfo']);

    // Dispatch request
    $router->dispatch(
        Router::getMethod(),
        Router::getUri()
    );

} catch (Exception $e) {
    // Log error
    if (isset($logger)) {
        $logger->error('Application error: ' . $e->getMessage());
    }

    // Display error page
    http_response_code(500);

    if ($appConfig['debug']) {
        echo '<h1>Application Error</h1>';
        echo '<pre>' . $e->getMessage() . "\n\n" . $e->getTraceAsString() . '</pre>';
    } else {
        echo '<h1>Internal Server Error</h1>';
        echo '<p>An error occurred. Please try again later.</p>';
    }
}
