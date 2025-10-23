<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\NewsService;
use App\Models\News;

/**
 * NewsController - Handle public news pages
 *
 * Features:
 * - List news with filters
 * - View single news
 * - Search functionality
 */
class NewsController
{
    private NewsService $newsService;

    public function __construct(NewsService $newsService)
    {
        $this->newsService = $newsService;
    }

    /**
     * Display news list (home page)
     */
    public function index(array $params = []): void
    {
        $page = (int)($_GET['page'] ?? 1);
        $category = $_GET['category'] ?? null;
        $dateFilter = $_GET['date'] ?? null;
        $sortBy = $_GET['sort'] ?? 'pub_date';
        $sortOrder = $_GET['order'] ?? 'DESC';

        $result = $this->newsService->getNews($page, $category, $dateFilter, $sortBy, $sortOrder);
        $categories = $this->newsService->getCategories();

        $this->render('news/list', [
            'news' => $result['items'],
            'pagination' => $result['pagination'],
            'categories' => $categories,
            'currentCategory' => $category,
            'currentDateFilter' => $dateFilter,
            'currentSort' => $sortBy,
            'currentOrder' => $sortOrder,
        ]);
    }

    /**
     * Display single news detail
     */
    public function show(array $params): void
    {
        $id = (int)($params['id'] ?? 0);

        if ($id <= 0) {
            $this->notFound();
            return;
        }

        $news = $this->newsService->getNewsById($id);

        if (!$news) {
            $this->notFound();
            return;
        }

        $newsModel = News::fromArray($news);

        $this->render('news/detail', [
            'news' => $newsModel,
        ]);
    }

    /**
     * Search news
     */
    public function search(array $params = []): void
    {
        $query = trim($_GET['q'] ?? '');
        $page = (int)($_GET['page'] ?? 1);

        if (empty($query)) {
            header('Location: /');
            exit;
        }

        $result = $this->newsService->search($query, $page);
        $categories = $this->newsService->getCategories();

        $this->render('news/list', [
            'news' => $result['items'],
            'pagination' => $result['pagination'],
            'categories' => $categories,
            'searchQuery' => $query,
            'isSearch' => true,
        ]);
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

    /**
     * Show 404 page
     */
    private function notFound(): void
    {
        http_response_code(404);
        $this->render('errors/404');
    }
}
