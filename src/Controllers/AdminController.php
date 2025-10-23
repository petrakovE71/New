<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\NewsService;
use App\Services\RSSParser;
use App\Core\Logger;
use App\Core\Cache;

/**
 * AdminController - Handle admin panel
 *
 * Features:
 * - Manual RSS parsing trigger
 * - View statistics
 * - View logs
 * - Cache management
 */
class AdminController
{
    private NewsService $newsService;
    private RSSParser $rssParser;
    private Logger $logger;
    private Cache $cache;

    public function __construct(
        NewsService $newsService,
        RSSParser $rssParser,
        Logger $logger,
        Cache $cache
    ) {
        $this->newsService = $newsService;
        $this->rssParser = $rssParser;
        $this->logger = $logger;
        $this->cache = $cache;
    }

    /**
     * Admin dashboard
     */
    public function index(array $params = []): void
    {
        $stats = $this->newsService->getStats();
        $cacheStats = $this->cache->getStats();

        $this->render('admin/dashboard', [
            'stats' => $stats,
            'cacheStats' => $cacheStats,
        ]);
    }

    /**
     * Manually trigger RSS parsing
     */
    public function fetchNews(array $params = []): void
    {
        try {
            $this->logger->info('Manual RSS fetch triggered from admin panel');

            $newsItems = $this->rssParser->parse();
            $result = $this->newsService->saveNewsFromRSS($newsItems);

            $_SESSION['success'] = sprintf(
                'RSS обновлен успешно! Добавлено: %d, Обновлено: %d, Всего: %d',
                $result['added'],
                $result['updated'],
                $result['total']
            );

        } catch (\Exception $e) {
            $this->logger->error('Manual RSS fetch failed: ' . $e->getMessage());
            $_SESSION['error'] = 'Ошибка при обновлении RSS: ' . $e->getMessage();
        }

        header('Location: /admin');
        exit;
    }

    /**
     * View logs
     */
    public function logs(array $params = []): void
    {
        $lines = (int)($_GET['lines'] ?? 100);
        $logs = $this->logger->getRecentLogs($lines);

        $this->render('admin/logs', [
            'logs' => $logs,
            'lines' => $lines,
        ]);
    }

    /**
     * Clear cache
     */
    public function clearCache(array $params = []): void
    {
        try {
            $this->cache->flush();
            $this->logger->info('Cache cleared from admin panel');
            $_SESSION['success'] = 'Кеш успешно очищен';
        } catch (\Exception $e) {
            $this->logger->error('Failed to clear cache: ' . $e->getMessage());
            $_SESSION['error'] = 'Ошибка при очистке кеша: ' . $e->getMessage();
        }

        header('Location: /admin');
        exit;
    }

    /**
     * Get RSS metadata (AJAX endpoint)
     */
    public function rssInfo(array $params = []): void
    {
        header('Content-Type: application/json');

        try {
            $metadata = $this->rssParser->getMetadata();
            echo json_encode([
                'success' => true,
                'data' => $metadata,
            ]);
        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Render view
     */
    private function render(string $view, array $data = []): void
    {
        extract($data);

        $viewPath = __DIR__ . '/../../views/' . $view . '.php';

        if (!file_exists($viewPath)) {
            throw new \RuntimeException("View not found: {$view}");
        }

        require $viewPath;
    }
}
