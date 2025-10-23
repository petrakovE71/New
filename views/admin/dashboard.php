<?php
ob_start();
?>

<h1 class="mb-4"><i class="bi bi-speedometer2"></i> Админ-панель</h1>

<div class="row">
    <!-- Statistics -->
    <div class="col-md-3 mb-4">
        <div class="card text-white bg-primary">
            <div class="card-body">
                <h5 class="card-title"><i class="bi bi-newspaper"></i> Всего новостей</h5>
                <h2 class="mb-0"><?= number_format($stats['total_news'] ?? 0) ?></h2>
            </div>
        </div>
    </div>

    <div class="col-md-3 mb-4">
        <div class="card text-white bg-success">
            <div class="card-body">
                <h5 class="card-title"><i class="bi bi-tags"></i> Категорий</h5>
                <h2 class="mb-0"><?= $stats['total_categories'] ?? 0 ?></h2>
            </div>
        </div>
    </div>

    <div class="col-md-3 mb-4">
        <div class="card text-white bg-info">
            <div class="card-body">
                <h5 class="card-title"><i class="bi bi-clock-history"></i> Последнее обновление</h5>
                <p class="mb-0 small">
                    <?php
                    if (!empty($stats['last_update'])) {
                        $date = new DateTime($stats['last_update']);
                        echo $date->format('d.m.Y H:i');
                    } else {
                        echo 'Нет данных';
                    }
                    ?>
                </p>
            </div>
        </div>
    </div>

    <div class="col-md-3 mb-4">
        <div class="card text-white bg-warning">
            <div class="card-body">
                <h5 class="card-title"><i class="bi bi-hdd"></i> Кеш</h5>
                <p class="mb-0">
                    <?= $cacheStats['enabled'] ? 'Включен' : 'Отключен' ?>
                    <?php if ($cacheStats['enabled']): ?>
                        <br><small>Hit rate: <?= $cacheStats['hit_rate'] ?>%</small>
                    <?php endif; ?>
                </p>
            </div>
        </div>
    </div>
</div>

<!-- Actions -->
<div class="row">
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="bi bi-cloud-download"></i> RSS Управление</h5>
            </div>
            <div class="card-body">
                <p>Обновить новости из RSS источника РИА Новости</p>

                <form action="/admin/fetch" method="POST" onsubmit="return confirm('Начать обновление новостей из RSS?');">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-download"></i> Обновить новости
                    </button>
                </form>

                <?php if (!empty($stats['latest_news_date'])): ?>
                    <hr>
                    <small class="text-muted">
                        Последняя новость: <?php
                        $date = new DateTime($stats['latest_news_date']);
                        echo $date->format('d.m.Y H:i');
                        ?>
                    </small>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header bg-danger text-white">
                <h5 class="mb-0"><i class="bi bi-trash"></i> Управление кешем</h5>
            </div>
            <div class="card-body">
                <p>Очистить весь кеш приложения (Memcached)</p>

                <form action="/admin/clear-cache" method="POST" onsubmit="return confirm('Очистить весь кеш?');">
                    <button type="submit" class="btn btn-danger">
                        <i class="bi bi-trash"></i> Очистить кеш
                    </button>
                </form>

                <hr>
                <div class="text-muted small">
                    <p class="mb-1">Статистика кеша:</p>
                    <ul class="mb-0">
                        <li>Попаданий: <?= $cacheStats['hits'] ?></li>
                        <li>Промахов: <?= $cacheStats['misses'] ?></li>
                        <li>Hit rate: <?= $cacheStats['hit_rate'] ?>%</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Logs -->
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header bg-secondary text-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-file-text"></i> Логи</h5>
                <a href="/admin/logs" class="btn btn-sm btn-light">
                    Все логи <i class="bi bi-arrow-right"></i>
                </a>
            </div>
            <div class="card-body">
                <p class="text-muted">Последние записи в логах доступны на отдельной странице</p>
                <a href="/admin/logs" class="btn btn-outline-secondary">
                    <i class="bi bi-eye"></i> Просмотреть логи
                </a>
            </div>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
$title = 'Админ-панель - Новостной агрегатор';
require __DIR__ . '/../layout.php';
?>
