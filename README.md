# Новостной агрегатор

Новостной агрегатор на native **PHP 8** + **MySQL** + **Memcached** с автоматическим парсингом RSS-ленты РИА Новости.

## Особенности

- ✅ **Native PHP 8** (без фреймворков) с современными возможностями языка
- ✅ **MVC-архитектура** с четким разделением слоев
- ✅ **MySQL** с оптимизированными индексами и полнотекстовым поиском
- ✅ **Memcached** для кеширования с умной инвалидацией
- ✅ **RSS парсинг** из https://ria.ru/export/rss2/archive/index.xml
- ✅ **Автоматический сбор** новостей через Cron
- ✅ **Адаптивный UI** на Bootstrap 5
- ✅ **Полнотекстовый поиск** по новостям
- ✅ **Фильтрация** по категориям и дате
- ✅ **Админ-панель** для управления
- ✅ **Логирование** всех операций с ротацией файлов

## Требования

- PHP >= 8.0 (с расширениями: PDO, MySQL, Memcached, SimpleXML)
- MySQL >= 5.7 или MariaDB >= 10.2
- Memcached >= 1.4
- Composer
- Веб-сервер (Apache/Nginx)

## Структура проекта

```
/News
├── config/               # Конфигурация
│   ├── app.php
│   ├── database.php
│   └── memcached.php
├── src/
│   ├── Core/             # Ядро системы
│   │   ├── Database.php  # PDO wrapper с Singleton
│   │   ├── Cache.php     # Memcached wrapper
│   │   ├── Logger.php    # PSR-3 логирование
│   │   └── Router.php    # Простой роутер
│   ├── Services/         # Бизнес-логика
│   │   ├── RSSParser.php
│   │   └── NewsService.php
│   ├── Models/
│   │   └── News.php      # Модель новости (PHP8 typed properties)
│   └── Controllers/
│       ├── NewsController.php
│       └── AdminController.php
├── views/                # HTML шаблоны
├── public/               # Public root
│   ├── index.php         # Entry point
│   └── assets/           # CSS/JS
├── cron/
│   └── fetch_news.php    # Cron задача
├── logs/                 # Логи приложения
└── sql/
    └── schema.sql        # DDL скрипт
```

## Установка

### 1. Клонирование репозитория

```bash
git clone <repository-url> news-aggregator
cd news-aggregator
```

### 2. Установка зависимостей

```bash
composer install
```

### 3. Настройка окружения

Скопируйте файл `.env.example` в `.env` и настройте параметры:

```bash
cp .env.example .env
nano .env
```

Основные параметры:
```env
# Database
DB_HOST=localhost
DB_NAME=news_aggregator
DB_USER=root
DB_PASS=your_password

# Memcached
MEMCACHED_HOST=localhost
MEMCACHED_PORT=11211
```

### 4. Создание базы данных

Импортируйте SQL схему:

```bash
mysql -u root -p < sql/schema.sql
```

Или вручную:
```bash
mysql -u root -p
> CREATE DATABASE news_aggregator CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
> USE news_aggregator;
> SOURCE sql/schema.sql;
> EXIT;
```

### 5. Настройка веб-сервера

#### Apache

Добавьте в `.htaccess` (или конфиг виртуального хоста):

```apache
<VirtualHost *:80>
    ServerName news.local
    DocumentRoot /path/to/News/public

    <Directory /path/to/News/public>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted

        # Rewrite rules
        RewriteEngine On
        RewriteCond %{REQUEST_FILENAME} !-f
        RewriteCond %{REQUEST_FILENAME} !-d
        RewriteRule ^ index.php [QSA,L]
    </Directory>

    ErrorLog /var/log/apache2/news_error.log
    CustomLog /var/log/apache2/news_access.log combined
</VirtualHost>
```

#### Nginx

```nginx
server {
    listen 80;
    server_name news.local;
    root /path/to/News/public;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.0-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

Перезапустите веб-сервер:
```bash
sudo systemctl restart apache2  # или nginx
```

### 6. Права доступа

Установите правильные права:

```bash
chmod -R 755 .
chmod -R 775 logs
chown -R www-data:www-data .  # для Apache/Nginx
```

### 7. Первый запуск парсера

Запустите парсинг новостей вручную:

```bash
php cron/fetch_news.php
```

### 8. Настройка Cron (автоматическое обновление)

Добавьте в crontab для автоматического обновления каждые 15 минут:

```bash
crontab -e
```

Добавьте строку:
```cron
*/15 * * * * /usr/bin/php /path/to/News/cron/fetch_news.php >> /path/to/News/logs/cron.log 2>&1
```

## Использование

### Публичная часть

- **Главная страница**: `/` - список новостей с фильтрами
- **Детальная страница**: `/news/{id}` - полная новость
- **Поиск**: `/search?q=запрос` - полнотекстовый поиск

### Админ-панель

- **Дашборд**: `/admin` - статистика и управление
- **Обновить RSS**: `/admin/fetch` - ручной запуск парсинга
- **Логи**: `/admin/logs` - просмотр логов
- **Очистка кеша**: `/admin/clear-cache`

## Архитектура

### Кеширование

Реализована многоуровневая стратегия кеширования:

| Тип кеша | Ключ | TTL |
|----------|------|-----|
| Список новостей | `news:list:{page}:{category}:{date}:{sort}` | 5 мин |
| Детали новости | `news:detail:{id}` | 15 мин |
| Результаты поиска | `news:search:{query}:{page}` | 10 мин |
| Категории | `news:categories` | 30 мин |

### Индексы БД

```sql
-- Уникальный индекс для предотвращения дублей
UNIQUE KEY idx_guid (guid)

-- Индексы для фильтрации и сортировки
INDEX idx_pub_date (pub_date DESC)
INDEX idx_category (category)
INDEX idx_priority (priority)

-- Составные индексы для сложных запросов
INDEX idx_category_date (category, pub_date DESC)

-- Полнотекстовый поиск
FULLTEXT INDEX idx_search (title, description)
```

### PHP8 возможности

- ✅ Typed properties
- ✅ Constructor property promotion
- ✅ Named arguments
- ✅ Match expressions
- ✅ Nullsafe operator (?->)
- ✅ Union types
- ✅ Attributes
- ✅ Strict types

## Производительность

### Оптимизации:

1. **Database**:
   - Persistent connections (PDO)
   - Prepared statements
   - Optimized indexes
   - FULLTEXT search

2. **Caching**:
   - Memcached для всех списков
   - Smart invalidation
   - TTL стратегия

3. **Frontend**:
   - Lazy loading изображений
   - Bootstrap CDN
   - Минимальный JS
   - Gzip compression

4. **PHP**:
   - Opcache
   - Autoloader optimization
   - Singleton для DB/Cache

## Логирование

Все операции логируются в `logs/app.log`:

```
[2025-10-23 19:30:00] INFO: CRON: Starting RSS fetch
[2025-10-23 19:30:02] INFO: RSS parsing completed. Items found: 150
[2025-10-23 19:30:03] INFO: News saved: 5 added, 145 updated, 0 skipped
[2025-10-23 19:30:03] INFO: News cache invalidated
```

Уровни логирования:
- **DEBUG**: Подробная информация (cache hit/miss)
- **INFO**: Общая информация (cron, operations)
- **WARNING**: Предупреждения (cache disabled)
- **ERROR**: Ошибки (DB, RSS parsing)

## Тестирование

### Проверка работоспособности:

```bash
# 1. Проверка подключения к БД
php -r "require 'vendor/autoload.php'; \$db = App\Core\Database::getInstance(require 'config/database.php'); echo 'DB OK';"

# 2. Проверка Memcached
php -r "require 'vendor/autoload.php'; \$cache = App\Core\Cache::getInstance(require 'config/memcached.php'); echo 'Cache: ' . (\$cache->isEnabled() ? 'ON' : 'OFF');"

# 3. Тестовый парсинг RSS
php cron/fetch_news.php

# 4. Просмотр логов
tail -f logs/app.log
```

## Проблемы и решения

### Memcached не подключается

```bash
# Установка
sudo apt-get install memcached php-memcached

# Запуск
sudo systemctl start memcached
sudo systemctl enable memcached

# Проверка
telnet localhost 11211
```

### Ошибка при парсинге RSS

Проверьте доступность URL:
```bash
curl -I https://ria.ru/export/rss2/archive/index.xml
```

### Проблемы с правами доступа

```bash
sudo chown -R www-data:www-data /path/to/News
sudo chmod -R 775 logs
```

## Лицензия

MIT License

## Автор

Новостной агрегатор - тестовое задание

---

**Требования к окружению:**
- PHP >= 8.0
- MySQL >= 5.7
- Memcached >= 1.4
- Composer

**Поддержка:** Для вопросов и предложений создавайте issue в репозитории.
