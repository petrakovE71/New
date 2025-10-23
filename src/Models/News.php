<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use DateTime;

/**
 * News Model - Represents a news article
 *
 * Features:
 * - PHP8 typed properties
 * - Constructor property promotion
 * - Data validation
 * - Helper methods
 */
class News
{
    public function __construct(
        public ?int $id = null,
        public ?string $guid = null,
        public ?string $title = null,
        public ?string $link = null,
        public ?string $description = null,
        public ?string $pub_date = null,
        public ?string $category = null,
        public ?string $image_url = null,
        public int $priority = 0,
        public string $type = 'article',
        public ?string $created_at = null,
        public ?string $updated_at = null,
    ) {}

    /**
     * Create News instance from array
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'] ?? null,
            guid: $data['guid'] ?? null,
            title: $data['title'] ?? null,
            link: $data['link'] ?? null,
            description: $data['description'] ?? null,
            pub_date: $data['pub_date'] ?? null,
            category: $data['category'] ?? null,
            image_url: $data['image_url'] ?? null,
            priority: (int)($data['priority'] ?? 0),
            type: $data['type'] ?? 'article',
            created_at: $data['created_at'] ?? null,
            updated_at: $data['updated_at'] ?? null,
        );
    }

    /**
     * Convert to array
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'guid' => $this->guid,
            'title' => $this->title,
            'link' => $this->link,
            'description' => $this->description,
            'pub_date' => $this->pub_date,
            'category' => $this->category,
            'image_url' => $this->image_url,
            'priority' => $this->priority,
            'type' => $this->type,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }

    /**
     * Get formatted publication date
     */
    public function getFormattedDate(string $format = 'd.m.Y H:i'): string
    {
        if (!$this->pub_date) {
            return '';
        }

        try {
            $date = new DateTime($this->pub_date);
            return $date->format($format);
        } catch (\Exception $e) {
            return $this->pub_date;
        }
    }

    /**
     * Get relative time (e.g., "2 hours ago")
     */
    public function getRelativeTime(): string
    {
        if (!$this->pub_date) {
            return '';
        }

        try {
            $date = new DateTime($this->pub_date);
            $now = new DateTime();
            $diff = $now->diff($date);

            return match (true) {
                $diff->y > 0 => $diff->y . ' ' . $this->plural($diff->y, 'год', 'года', 'лет') . ' назад',
                $diff->m > 0 => $diff->m . ' ' . $this->plural($diff->m, 'месяц', 'месяца', 'месяцев') . ' назад',
                $diff->d > 0 => $diff->d . ' ' . $this->plural($diff->d, 'день', 'дня', 'дней') . ' назад',
                $diff->h > 0 => $diff->h . ' ' . $this->plural($diff->h, 'час', 'часа', 'часов') . ' назад',
                $diff->i > 0 => $diff->i . ' ' . $this->plural($diff->i, 'минута', 'минуты', 'минут') . ' назад',
                default => 'только что',
            };
        } catch (\Exception $e) {
            return '';
        }
    }

    /**
     * Get truncated description
     */
    public function getExcerpt(int $length = 200): string
    {
        if (!$this->description) {
            return '';
        }

        if (mb_strlen($this->description) <= $length) {
            return $this->description;
        }

        return mb_substr($this->description, 0, $length) . '...';
    }

    /**
     * Check if news has image
     */
    public function hasImage(): bool
    {
        return !empty($this->image_url);
    }

    /**
     * Get category badge color
     */
    public function getCategoryColor(): string
    {
        return match ($this->category) {
            'Политика' => 'primary',
            'Экономика' => 'success',
            'Спорт' => 'danger',
            'Культура' => 'warning',
            'Наука' => 'info',
            'Технологии' => 'dark',
            default => 'secondary',
        };
    }

    /**
     * Russian plural helper
     */
    private function plural(int $n, string $form1, string $form2, string $form5): string
    {
        $n = abs($n) % 100;
        $n1 = $n % 10;

        return match (true) {
            $n > 10 && $n < 20 => $form5,
            $n1 > 1 && $n1 < 5 => $form2,
            $n1 === 1 => $form1,
            default => $form5,
        };
    }

    /**
     * Validate news data
     */
    public function validate(): array
    {
        $errors = [];

        if (empty($this->guid)) {
            $errors[] = 'GUID is required';
        }

        if (empty($this->title)) {
            $errors[] = 'Title is required';
        }

        if (empty($this->link)) {
            $errors[] = 'Link is required';
        } elseif (!filter_var($this->link, FILTER_VALIDATE_URL)) {
            $errors[] = 'Link must be a valid URL';
        }

        if ($this->image_url && !filter_var($this->image_url, FILTER_VALIDATE_URL)) {
            $errors[] = 'Image URL must be a valid URL';
        }

        return $errors;
    }

    /**
     * Check if news is valid
     */
    public function isValid(): bool
    {
        return empty($this->validate());
    }
}
