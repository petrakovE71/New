#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * Cron job for fetching news from RSS feed
 *
 * Usage:
 * Add to crontab for automatic execution:
 */

// Change to project root directory
chdir(__DIR__ . '/..');

// Load Composer autoloader
require __DIR__ . '/../vendor/autoload.php';

use App\Core\Database;
use App\Core\Cache;
use App\Core\Logger;
use App\Services\NewsService;
use App\Services\RSSParser;

// Start time for performance tracking
$startTime = microtime(true);
$startMemory = memory_get_usage();

echo sprintf("[%s] Starting RSS news fetch...\n", date('Y-m-d H:i:s'));

try {
    // Load .env file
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

    // Initialize components
    $db = Database::getInstance($dbConfig);
    $cache = Cache::getInstance($cacheConfig);
    $logger = Logger::getInstance(
        $appConfig['logging']['path'],
        $appConfig['logging']['level']
    );

    $logger->info('=== CRON: Starting RSS fetch ===');

    // Initialize services
    $newsService = new NewsService(
        $db,
        $cache,
        $appConfig['pagination']['items_per_page']
    );

    $rssParser = new RSSParser($appConfig['rss']['url']);

    // Parse RSS feed
    echo "Fetching RSS from: {$appConfig['rss']['url']}\n";
    $newsItems = $rssParser->parse();
    echo sprintf("Fetched %d news items from RSS\n", count($newsItems));

    // Save to database
    echo "Saving to database...\n";
    $result = $newsService->saveNewsFromRSS($newsItems);

    // Log results
    $message = sprintf(
        'CRON: RSS fetch completed - Total: %d, Added: %d, Updated: %d',
        $result['total'],
        $result['added'],
        $result['updated']
    );

    $logger->info($message);
    echo $message . "\n";

    // Performance metrics
    $endTime = microtime(true);
    $endMemory = memory_get_usage();
    $executionTime = round($endTime - $startTime, 2);
    $memoryUsed = round(($endMemory - $startMemory) / 1024 / 1024, 2);

    $perfMessage = sprintf(
        'Performance: Time: %s sec, Memory: %s MB',
        $executionTime,
        $memoryUsed
    );

    $logger->info($perfMessage);
    echo $perfMessage . "\n";

    // Insert log to database (optional)
    $logSql = "INSERT INTO parse_log (started_at, finished_at, news_fetched, news_added, news_updated, status)
               VALUES (NOW() - INTERVAL {$executionTime} SECOND, NOW(), :fetched, :added, :updated, 'success')";

    try {
        $db->execute($logSql, [
            'fetched' => $result['total'],
            'added' => $result['added'],
            'updated' => $result['updated'],
        ]);
    } catch (Exception $e) {
        // Ignore if parse_log table doesn't exist
        $logger->warning('Could not save to parse_log: ' . $e->getMessage());
    }

    echo sprintf("[%s] RSS fetch completed successfully!\n", date('Y-m-d H:i:s'));
    $logger->info('=== CRON: RSS fetch finished successfully ===');

    exit(0);

} catch (Exception $e) {
    $errorMessage = 'CRON ERROR: ' . $e->getMessage();

    if (isset($logger)) {
        $logger->error($errorMessage);
        $logger->error('Stack trace: ' . $e->getTraceAsString());
    }

    echo sprintf("[%s] ERROR: %s\n", date('Y-m-d H:i:s'), $e->getMessage());
    echo $e->getTraceAsString() . "\n";

    // Insert error log to database
    if (isset($db)) {
        try {
            $logSql = "INSERT INTO parse_log (started_at, finished_at, status, error_message)
                       VALUES (NOW(), NOW(), 'error', :error)";

            $db->execute($logSql, ['error' => $e->getMessage()]);
        } catch (Exception $dbError) {
            // Ignore
        }
    }

    exit(1);
}
