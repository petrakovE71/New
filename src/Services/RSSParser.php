<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Logger;
use SimpleXMLElement;

/**
 * RSSParser - Parse RSS feed from RIA Novosti
 *
 * Features:
 * - Parse RSS 2.0 format
 * - Extract all relevant fields
 * - Error handling
 * - Timeout support
 */
class RSSParser
{
    private string $rssUrl;
    private int $timeout;

    public function __construct(string $rssUrl, int $timeout = 30)
    {
        $this->rssUrl = $rssUrl;
        $this->timeout = $timeout;
    }

    /**
     * Fetch and parse RSS feed
     *
     * @return array Array of news items
     */
    public function parse(): array
    {
        Logger::getInstance()->info('Starting RSS parsing from: ' . $this->rssUrl);

        try {
            $xmlContent = $this->fetchRSS();
            $xml = new SimpleXMLElement($xmlContent);

            // Register namespaces
            $xml->registerXPathNamespace('rian', 'http://ria.ru/docs/rian_ns.xsd');

            $items = [];
            $channel = $xml->channel;

            if (!isset($channel->item)) {
                Logger::getInstance()->warning('No items found in RSS feed');
                return [];
            }

            foreach ($channel->item as $item) {
                $newsItem = $this->parseItem($item);
                if ($newsItem) {
                    $items[] = $newsItem;
                }
            }

            Logger::getInstance()->info('RSS parsing completed. Items found: ' . count($items));

            return $items;

        } catch (\Exception $e) {
            Logger::getInstance()->error('RSS parsing failed: ' . $e->getMessage());
            throw new \RuntimeException('Failed to parse RSS feed: ' . $e->getMessage());
        }
    }

    /**
     * Fetch RSS content from URL
     */
    private function fetchRSS(): string
    {
        $context = stream_context_create([
            'http' => [
                'timeout' => $this->timeout,
                'user_agent' => 'NewsAggregator/1.0',
            ],
        ]);

        $content = @file_get_contents($this->rssUrl, false, $context);

        if ($content === false) {
            $error = error_get_last();
            throw new \RuntimeException('Failed to fetch RSS: ' . ($error['message'] ?? 'Unknown error'));
        }

        return $content;
    }

    /**
     * Parse single RSS item
     */
    private function parseItem(SimpleXMLElement $item): ?array
    {
        try {
            // Register namespace for xpath
            $item->registerXPathNamespace('rian', 'http://ria.ru/docs/rian_ns.xsd');

            $guid = (string)$item->guid;
            if (empty($guid)) {
                Logger::getInstance()->warning('Skipping item without guid');
                return null;
            }

            // Get enclosure (image/video)
            $imageUrl = null;
            if (isset($item->enclosure)) {
                $imageUrl = (string)$item->enclosure['url'];
            }

            // Get rian:priority using xpath
            $priority = 0;
            $priorityNodes = $item->xpath('rian:priority');
            if (!empty($priorityNodes)) {
                $priority = (int)$priorityNodes[0];
            }

            // Get rian:type using xpath
            $type = 'article';
            $typeNodes = $item->xpath('rian:type');
            if (!empty($typeNodes)) {
                $type = (string)$typeNodes[0];
            }

            return [
                'guid' => $guid,
                'title' => (string)$item->title,
                'link' => (string)$item->link,
                'description' => (string)$item->description,
                'pub_date' => $this->parseDate((string)$item->pubDate),
                'category' => (string)($item->category ?? ''),
                'image_url' => $imageUrl,
                'priority' => $priority,
                'type' => $type,
            ];

        } catch (\Exception $e) {
            Logger::getInstance()->warning('Failed to parse item: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Parse RSS date to MySQL datetime format
     */
    private function parseDate(string $dateString): string
    {
        try {
            $date = new \DateTime($dateString);
            return $date->format('Y-m-d H:i:s');
        } catch (\Exception $e) {
            Logger::getInstance()->warning('Failed to parse date: ' . $dateString);
            return date('Y-m-d H:i:s');
        }
    }

    /**
     * Get RSS feed metadata
     */
    public function getMetadata(): ?array
    {
        try {
            $xmlContent = $this->fetchRSS();
            $xml = new SimpleXMLElement($xmlContent);
            $channel = $xml->channel;

            return [
                'title' => (string)$channel->title,
                'link' => (string)$channel->link,
                'description' => (string)($channel->description ?? ''),
                'language' => (string)($channel->language ?? ''),
                'total_items' => count($channel->item),
            ];

        } catch (\Exception $e) {
            Logger::getInstance()->error('Failed to get RSS metadata: ' . $e->getMessage());
            return null;
        }
    }
}
