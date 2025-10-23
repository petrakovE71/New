<?php
ob_start();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1><i class="bi bi-file-text"></i> Логи приложения</h1>
    <a href="/admin" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left"></i> Назад к панели
    </a>
</div>

<!-- Log viewer -->
<div class="card">
    <div class="card-header bg-secondary text-white d-flex justify-content-between align-items-center">
        <span>Последние <?= $lines ?> записей</span>
        <div class="btn-group btn-group-sm">
            <a href="?lines=50" class="btn btn-sm <?= $lines === 50 ? 'btn-light' : 'btn-outline-light' ?>">50</a>
            <a href="?lines=100" class="btn btn-sm <?= $lines === 100 ? 'btn-light' : 'btn-outline-light' ?>">100</a>
            <a href="?lines=500" class="btn btn-sm <?= $lines === 500 ? 'btn-light' : 'btn-outline-light' ?>">500</a>
        </div>
    </div>
    <div class="card-body p-0">
        <?php if (empty($logs)): ?>
            <div class="p-4 text-center text-muted">
                <i class="bi bi-inbox"></i> Логи отсутствуют
            </div>
        <?php else: ?>
            <div class="log-viewer">
                <pre class="mb-0 p-3"><code><?php
                foreach ($logs as $log) {
                    $log = htmlspecialchars($log);

                    // Color coding for log levels
                    if (strpos($log, 'ERROR') !== false) {
                        echo '<span class="text-danger">' . $log . '</span>' . PHP_EOL;
                    } elseif (strpos($log, 'WARNING') !== false) {
                        echo '<span class="text-warning">' . $log . '</span>' . PHP_EOL;
                    } elseif (strpos($log, 'INFO') !== false) {
                        echo '<span class="text-info">' . $log . '</span>' . PHP_EOL;
                    } elseif (strpos($log, 'DEBUG') !== false) {
                        echo '<span class="text-muted">' . $log . '</span>' . PHP_EOL;
                    } else {
                        echo $log . PHP_EOL;
                    }
                }
                ?></code></pre>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
.log-viewer {
    max-height: 600px;
    overflow-y: auto;
    background-color: #1e1e1e;
    font-family: 'Courier New', monospace;
    font-size: 13px;
}
.log-viewer pre {
    color: #d4d4d4;
    margin: 0;
}
</style>

<?php
$content = ob_get_clean();
$title = 'Логи - Админ-панель';
require __DIR__ . '/../layout.php';
?>
