<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Cache;
use App\Core\Logger;
use App\Models\News;

/**
 * NewsService - Business logic for news operations
 *
 * Features:
 * - CRUD operations
 * - Filtering and sorting
 * - Pagination
 * - Full-text search
 * - Cache integration
 */
class NewsService
{
    private Database $db;
    private Cache $cache;
    private int $itemsPerPage;

    public function __construct(Database $db, Cache $cache, int $itemsPerPage = 20)
    {
        $this->db = $db;
        $this->cache = $cache;
        $this->itemsPerPage = $itemsPerPage;
    }

    /**
     * Get paginated news list with filters
     */
    public function getNews(
        int $page = 1,
        ?string $category = null,
        ?string $dateFilter = null,
        string $sortBy = 'pub_date',
        string $sortOrder = 'DESC'
    ): array {
        $cacheKey = "list:{$page}:{$category}:{$dateFilter}:{$sortBy}:{$sortOrder}";
        $cached = $this->cache->get($cacheKey);

        if ($cached !== null) {
            return $cached;
        }

        $offset = ($page - 1) * $this->itemsPerPage;

        // Build WHERE clause
        $where = [];
        $params = [];

        if ($category) {
            $where[] = 'category = :category';
            $params['category'] = $category;
        }

        if ($dateFilter) {
            $dateCondition = match ($dateFilter) {
                'today' => 'DATE(pub_date) = CURDATE()',
                'week' => 'pub_date >= DATE_SUB(NOW(), INTERVAL 1 WEEK)',
                'month' => 'pub_date >= DATE_SUB(NOW(), INTERVAL 1 MONTH)',
                default => null,
            };

            if ($dateCondition) {
                $where[] = $dateCondition;
            }
        }

        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        // Validate sort fields to prevent SQL injection
        $allowedSortFields = ['pub_date', 'created_at', 'priority', 'title'];
        $sortBy = in_array($sortBy, $allowedSortFields) ? $sortBy : 'pub_date';
        $sortOrder = strtoupper($sortOrder) === 'ASC' ? 'ASC' : 'DESC';

        $sql = "SELECT * FROM news
                {$whereClause}
                ORDER BY {$sortBy} {$sortOrder}
                LIMIT :limit OFFSET :offset";

        $params['limit'] = $this->itemsPerPage;
        $params['offset'] = $offset;

        $news = $this->db->fetchAll($sql, $params);

        // Get total count for pagination
        $countSql = "SELECT COUNT(*) as total FROM news {$whereClause}";
        unset($params['limit'], $params['offset']);
        $countResult = $this->db->fetchOne($countSql, $params);
        $total = (int)$countResult['total'];

        $result = [
            'items' => $news,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $this->itemsPerPage,
                'total' => $total,
                'total_pages' => (int)ceil($total / $this->itemsPerPage),
            ],
        ];

        // Cache result
        $this->cache->set($cacheKey, $result, $this->cache->getTTL('list'));

        return $result;
    }

    /**
     * Get single news by ID
     */
    public function getNewsById(int $id): ?array
    {
        $cacheKey = "detail:{$id}";
        $cached = $this->cache->get($cacheKey);

        if ($cached !== null) {
            return $cached;
        }

        $news = $this->db->fetchOne('SELECT * FROM news WHERE id = :id', ['id' => $id]);

        if ($news) {
            $this->cache->set($cacheKey, $news, $this->cache->getTTL('detail'));
        }

        return $news;
    }

    /**
     * Search news by query
     */
    public function search(string $query, int $page = 1): array
    {
        $cacheKey = "search:" . md5($query) . ":{$page}";
        $cached = $this->cache->get($cacheKey);

        if ($cached !== null) {
            return $cached;
        }

        $offset = ($page - 1) * $this->itemsPerPage;

        // Use FULLTEXT search for better performance
        $sql = "SELECT *, MATCH(title, description) AGAINST(:query) AS relevance
                FROM news
                WHERE MATCH(title, description) AGAINST(:query IN NATURAL LANGUAGE MODE)
                ORDER BY relevance DESC, pub_date DESC
                LIMIT :limit OFFSET :offset";

        $params = [
            'query' => $query,
            'limit' => $this->itemsPerPage,
            'offset' => $offset,
        ];

        $news = $this->db->fetchAll($sql, $params);

        // Get total count
        $countSql = "SELECT COUNT(*) as total
                     FROM news
                     WHERE MATCH(title, description) AGAINST(:query IN NATURAL LANGUAGE MODE)";

        $countResult = $this->db->fetchOne($countSql, ['query' => $query]);
        $total = (int)$countResult['total'];

        $result = [
            'items' => $news,
            'query' => $query,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $this->itemsPerPage,
                'total' => $total,
                'total_pages' => (int)ceil($total / $this->itemsPerPage),
            ],
        ];

        $this->cache->set($cacheKey, $result, $this->cache->getTTL('search'));

        return $result;
    }

    /**
     * Get all unique categories
     */
    public function getCategories(): array
    {
        $cacheKey = 'categories';
        $cached = $this->cache->get($cacheKey);

        if ($cached !== null) {
            return $cached;
        }

        $sql = "SELECT DISTINCT category, COUNT(*) as count
                FROM news
                WHERE category IS NOT NULL AND category != ''
                GROUP BY category
                ORDER BY count DESC";

        $categories = $this->db->fetchAll($sql);

        $this->cache->set($cacheKey, $categories, $this->cache->getTTL('categories'));

        return $categories;
    }

    /**
     * Save news from RSS parser (batch insert/update)
     */
    public function saveNewsFromRSS(array $newsItems): array
    {
        $added = 0;
        $updated = 0;
        $skipped = 0;

        $this->db->beginTransaction();

        try {
            foreach ($newsItems as $item) {
                // Check if news already exists
                $existing = $this->db->fetchOne(
                    'SELECT id FROM news WHERE guid = :guid',
                    ['guid' => $item['guid']]
                );

                if ($existing) {
                    // Update existing news
                    $sql = "UPDATE news SET
                            title = :title,
                            link = :link,
                            description = :description,
                            pub_date = :pub_date,
                            category = :category,
                            image_url = :image_url,
                            priority = :priority,
                            type = :type,
                            updated_at = CURRENT_TIMESTAMP
                            WHERE guid = :guid";

                    $this->db->execute($sql, $item);
                    $updated++;
                } else {
                    // Insert new news
                    $sql = "INSERT INTO news (guid, title, link, description, pub_date, category, image_url, priority, type)
                            VALUES (:guid, :title, :link, :description, :pub_date, :category, :image_url, :priority, :type)";

                    $this->db->execute($sql, $item);
                    $added++;
                }
            }

            $this->db->commit();

            // Invalidate cache after successful save
            $this->invalidateCache();

            Logger::getInstance()->info("News saved: {$added} added, {$updated} updated, {$skipped} skipped");

            return [
                'added' => $added,
                'updated' => $updated,
                'skipped' => $skipped,
                'total' => count($newsItems),
            ];

        } catch (\Exception $e) {
            $this->db->rollback();
            Logger::getInstance()->error('Failed to save news: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Get statistics
     */
    public function getStats(): array
    {
        $sql = "SELECT
                COUNT(*) as total_news,
                COUNT(DISTINCT category) as total_categories,
                MAX(pub_date) as latest_news_date,
                MAX(created_at) as last_update
                FROM news";

        return $this->db->fetchOne($sql) ?? [];
    }

    /**
     * Invalidate all news-related cache
     */
    public function invalidateCache(): void
    {
        $this->cache->deletePattern('list:');
        $this->cache->deletePattern('detail:');
        $this->cache->deletePattern('search:');
        $this->cache->delete('categories');

        Logger::getInstance()->info('News cache invalidated');
    }
}
