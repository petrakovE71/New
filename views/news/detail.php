<?php
ob_start();
?>

<div class="row">
    <div class="col-md-8 offset-md-2">
        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="/">Главная</a></li>
                <?php if ($news->category): ?>
                    <li class="breadcrumb-item">
                        <a href="/?category=<?= urlencode($news->category) ?>">
                            <?= htmlspecialchars($news->category) ?>
                        </a>
                    </li>
                <?php endif; ?>
                <li class="breadcrumb-item active" aria-current="page">Новость</li>
            </ol>
        </nav>

        <!-- News detail card -->
        <article class="card news-detail">
            <?php if ($news->hasImage()): ?>
                <img src="<?= htmlspecialchars($news->image_url) ?>"
                     class="card-img-top"
                     alt="<?= htmlspecialchars($news->title) ?>">
            <?php endif; ?>

            <div class="card-body">
                <!-- Category and date -->
                <div class="mb-3">
                    <?php if ($news->category): ?>
                        <span class="badge bg-<?= $news->getCategoryColor() ?> me-2">
                            <?= htmlspecialchars($news->category) ?>
                        </span>
                    <?php endif; ?>

                    <?php if ($news->priority > 0): ?>
                        <span class="badge bg-danger me-2">
                            <i class="bi bi-star-fill"></i> Важно
                        </span>
                    <?php endif; ?>

                    <small class="text-muted">
                        <i class="bi bi-calendar"></i>
                        <?= $news->getFormattedDate('d.m.Y в H:i') ?>
                        (<?= $news->getRelativeTime() ?>)
                    </small>
                </div>

                <!-- Title -->
                <h1 class="card-title mb-4"><?= htmlspecialchars($news->title) ?></h1>

                <!-- Description/Content -->
                <div class="card-text news-content">
                    <?= nl2br(htmlspecialchars($news->description)) ?>
                </div>

                <!-- Actions -->
                <div class="mt-4 pt-3 border-top">
                    <div class="d-flex justify-content-between align-items-center">
                        <a href="<?= htmlspecialchars($news->link) ?>"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="btn btn-primary">
                            <i class="bi bi-box-arrow-up-right"></i> Читать на источнике
                        </a>

                        <div>
                            <button class="btn btn-outline-secondary btn-sm" onclick="shareNews()">
                                <i class="bi bi-share"></i> Поделиться
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card-footer text-muted">
                <small>
                    <i class="bi bi-info-circle"></i>
                    Источник: РИА Новости |
                    ID: <?= $news->guid ?>
                </small>
            </div>
        </article>

        <!-- Back button -->
        <div class="mt-4">
            <a href="javascript:history.back()" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Назад
            </a>
        </div>
    </div>
</div>

<script>
function shareNews() {
    const url = window.location.href;
    const title = <?= json_encode($news->title) ?>;

    if (navigator.share) {
        navigator.share({
            title: title,
            url: url
        }).catch(err => console.log('Error sharing:', err));
    } else {
        // Fallback: copy to clipboard
        navigator.clipboard.writeText(url).then(() => {
            alert('Ссылка скопирована в буфер обмена!');
        });
    }
}
</script>

<?php
$content = ob_get_clean();
$title = htmlspecialchars($news->title) . ' - Новостной агрегатор';
require __DIR__ . '/../layout.php';
?>
