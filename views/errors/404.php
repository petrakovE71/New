<?php
ob_start();
?>

<div class="text-center py-5">
    <div class="error-page">
        <h1 class="display-1 text-primary">404</h1>
        <h2 class="mb-4">Страница не найдена</h2>
        <p class="lead text-muted mb-4">
            К сожалению, запрашиваемая страница не существует или была удалена.
        </p>
        <a href="/" class="btn btn-primary btn-lg">
            <i class="bi bi-house"></i> Вернуться на главную
        </a>
    </div>
</div>

<style>
.error-page {
    padding: 50px 0;
}
.error-page h1 {
    font-size: 120px;
    font-weight: bold;
    margin-bottom: 20px;
}
</style>

<?php
$content = ob_get_clean();
$title = '404 - Страница не найдена';
require __DIR__ . '/../layout.php';
?>
