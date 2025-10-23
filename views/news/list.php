<?php
ob_start();
use App\Models\News;
?>

<div class="row">
    <!-- Sidebar with filters -->
    <div class="col-md-3">
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="bi bi-filter"></i> Фильтры</h5>
            </div>
            <div class="card-body">
                <!-- Category filter -->
                <h6>Категория</h6>
                <div class="list-group mb-3">
                    <a href="/" class="list-group-item list-group-item-action <?= empty($currentCategory) ? 'active' : '' ?>">
                        Все категории
                    </a>
                    <?php foreach ($categories as $cat): ?>
                        <a href="/?category=<?= urlencode($cat['category']) ?>"
                           class="list-group-item list-group-item-action <?= ($currentCategory ?? '') === $cat['category'] ? 'active' : '' ?>">
                            <?= htmlspecialchars($cat['category']) ?>
                            <span class="badge bg-secondary float-end"><?= $cat['count'] ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>

                <!-- Date filter -->
                <h6>Период</h6>
                <div class="list-group mb-3">
                    <a href="/" class="list-group-item list-group-item-action <?= empty($currentDateFilter) ? 'active' : '' ?>">
                        Все время
                    </a>
                    <a href="/?date=today" class="list-group-item list-group-item-action <?= ($currentDateFilter ?? '') === 'today' ? 'active' : '' ?>">
                        Сегодня
                    </a>
                    <a href="/?date=week" class="list-group-item list-group-item-action <?= ($currentDateFilter ?? '') === 'week' ? 'active' : '' ?>">
                        Эта неделя
                    </a>
                    <a href="/?date=month" class="list-group-item list-group-item-action <?= ($currentDateFilter ?? '') === 'month' ? 'active' : '' ?>">
                        Этот месяц
                    </a>
                </div>

                <!-- Sort -->
                <h6>Сортировка</h6>
                <select class="form-select" id="sortSelect">
                    <option value="pub_date-DESC" <?= ($currentSort ?? '') === 'pub_date' && ($currentOrder ?? '') === 'DESC' ? 'selected' : '' ?>>
                        По дате (новые)
                    </option>
                    <option value="pub_date-ASC" <?= ($currentSort ?? '') === 'pub_date' && ($currentOrder ?? '') === 'ASC' ? 'selected' : '' ?>>
                        По дате (старые)
                    </option>
                    <option value="priority-DESC" <?= ($currentSort ?? '') === 'priority' && ($currentOrder ?? '') === 'DESC' ? 'selected' : '' ?>>
                        По приоритету
                    </option>
                </select>
            </div>
        </div>
    </div>

    <!-- News list -->
    <div class="col-md-9">
        <?php if (isset($isSearch) && $isSearch): ?>
            <div class="alert alert-info">
                <i class="bi bi-search"></i> Результаты поиска: <strong><?= htmlspecialchars($searchQuery) ?></strong>
                (найдено: <?= $pagination['total'] ?>)
            </div>
        <?php endif; ?>

        <?php if (empty($news)): ?>
            <div class="alert alert-warning">
                <i class="bi bi-exclamation-triangle"></i> Новостей не найдено.
            </div>
        <?php else: ?>
            <?php foreach ($news as $item): ?>
                <?php $newsModel = News::fromArray($item); ?>
                <div class="card mb-3 news-card">
                    <div class="row g-0">
                        <?php if ($newsModel->hasImage()): ?>
                            <div class="col-md-3">
                                <img src="<?= htmlspecialchars($newsModel->image_url) ?>"
                                     class="img-fluid rounded-start news-image"
                                     alt="<?= htmlspecialchars($newsModel->title) ?>"
                                     loading="lazy">
                            </div>
                            <div class="col-md-9">
                        <?php else: ?>
                            <div class="col-md-12">
                        <?php endif; ?>
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <h5 class="card-title">
                                            <a href="/news/<?= $newsModel->id ?>" class="text-decoration-none">
                                                <?= htmlspecialchars($newsModel->title) ?>
                                            </a>
                                        </h5>
                                    </div>

                                    <p class="card-text"><?= htmlspecialchars($newsModel->getExcerpt(250)) ?></p>

                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <?php if ($newsModel->category): ?>
                                                <span class="badge bg-<?= $newsModel->getCategoryColor() ?> me-2">
                                                    <?= htmlspecialchars($newsModel->category) ?>
                                                </span>
                                            <?php endif; ?>
                                            <small class="text-muted">
                                                <i class="bi bi-clock"></i>
                                                <?= $newsModel->getRelativeTime() ?>
                                            </small>
                                        </div>
                                        <a href="/news/<?= $newsModel->id ?>" class="btn btn-sm btn-outline-primary">
                                            Читать далее <i class="bi bi-arrow-right"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                    </div>
                </div>
            <?php endforeach; ?>

            <!-- Pagination -->
            <?php if ($pagination['total_pages'] > 1): ?>
                <nav aria-label="Page navigation">
                    <ul class="pagination justify-content-center">
                        <?php
                        $currentPage = $pagination['current_page'];
                        $totalPages = $pagination['total_pages'];
                        $queryParams = $_GET;
                        unset($queryParams['page']);
                        $queryString = !empty($queryParams) ? '&' . http_build_query($queryParams) : '';
                        ?>

                        <li class="page-item <?= $currentPage <= 1 ? 'disabled' : '' ?>">
                            <a class="page-link" href="?page=<?= $currentPage - 1 ?><?= $queryString ?>">Предыдущая</a>
                        </li>

                        <?php for ($i = max(1, $currentPage - 2); $i <= min($totalPages, $currentPage + 2); $i++): ?>
                            <li class="page-item <?= $i === $currentPage ? 'active' : '' ?>">
                                <a class="page-link" href="?page=<?= $i ?><?= $queryString ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>

                        <li class="page-item <?= $currentPage >= $totalPages ? 'disabled' : '' ?>">
                            <a class="page-link" href="?page=<?= $currentPage + 1 ?><?= $queryString ?>">Следующая</a>
                        </li>
                    </ul>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php
$content = ob_get_clean();
$title = isset($isSearch) ? 'Поиск: ' . htmlspecialchars($searchQuery) : 'Новости';
require __DIR__ . '/../layout.php';
?>
