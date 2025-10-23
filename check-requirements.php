#!/usr/bin/env php
<?php

/**
 * Check system requirements for News Aggregator
 */

echo "===========================================\n";
echo "News Aggregator - Requirements Check\n";
echo "===========================================\n\n";

$allOk = true;

// Check PHP version
echo "1. Checking PHP version...\n";
$phpVersion = PHP_VERSION;
$phpOk = version_compare($phpVersion, '8.0.0', '>=');

if ($phpOk) {
    echo "   ✓ PHP $phpVersion (OK)\n";
} else {
    echo "   ✗ PHP $phpVersion (FAIL - need 8.0+)\n";
    $allOk = false;
}

// Check required extensions
echo "\n2. Checking PHP extensions...\n";

$requiredExtensions = [
    'pdo' => 'PDO',
    'pdo_mysql' => 'PDO MySQL',
    'simplexml' => 'SimpleXML',
    'json' => 'JSON',
    'mbstring' => 'Multibyte String',
];

foreach ($requiredExtensions as $ext => $name) {
    if (extension_loaded($ext)) {
        echo "   ✓ $name\n";
    } else {
        echo "   ✗ $name (MISSING)\n";
        $allOk = false;
    }
}

// Check optional extensions
echo "\n3. Checking optional extensions...\n";

$optionalExtensions = [
    'memcached' => 'Memcached (for caching)',
    'opcache' => 'Opcache (for performance)',
];

foreach ($optionalExtensions as $ext => $name) {
    if (extension_loaded($ext)) {
        echo "   ✓ $name\n";
    } else {
        echo "   ⚠ $name (recommended but not required)\n";
    }
}

// Check directories
echo "\n4. Checking directories...\n";

$requiredDirs = [
    'config',
    'src/Core',
    'src/Services',
    'src/Models',
    'src/Controllers',
    'views',
    'public',
    'logs',
    'cron',
    'sql',
];

foreach ($requiredDirs as $dir) {
    if (is_dir($dir)) {
        echo "   ✓ $dir/\n";
    } else {
        echo "   ✗ $dir/ (MISSING)\n";
        $allOk = false;
    }
}

// Check writable directories
echo "\n5. Checking writable directories...\n";

$writableDirs = ['logs'];

foreach ($writableDirs as $dir) {
    if (is_writable($dir)) {
        echo "   ✓ $dir/ (writable)\n";
    } else {
        echo "   ✗ $dir/ (NOT writable - run: chmod 775 $dir)\n";
        $allOk = false;
    }
}

// Check files
echo "\n6. Checking required files...\n";

$requiredFiles = [
    'composer.json',
    'config/app.php',
    'config/database.php',
    'config/memcached.php',
    'public/index.php',
    'sql/schema.sql',
];

foreach ($requiredFiles as $file) {
    if (file_exists($file)) {
        echo "   ✓ $file\n";
    } else {
        echo "   ✗ $file (MISSING)\n";
        $allOk = false;
    }
}

// Check .env
echo "\n7. Checking configuration...\n";

if (file_exists('.env')) {
    echo "   ✓ .env file exists\n";
} else {
    echo "   ⚠ .env file missing (copy from .env.example)\n";
}

// Check Composer autoload
echo "\n8. Checking Composer...\n";

if (file_exists('vendor/autoload.php')) {
    echo "   ✓ Composer autoload\n";
} else {
    echo "   ✗ Composer autoload (MISSING - run: composer install)\n";
    $allOk = false;
}

// Summary
echo "\n===========================================\n";

if ($allOk) {
    echo "✓ ALL CHECKS PASSED!\n";
    echo "===========================================\n\n";
    echo "Next steps:\n";
    echo "1. Copy .env.example to .env and configure\n";
    echo "2. Create database: mysql < sql/schema.sql\n";
    echo "3. Run: php cron/fetch_news.php\n";
    echo "4. Configure web server\n";
    echo "5. Visit http://your-domain/\n\n";
    exit(0);
} else {
    echo "✗ SOME CHECKS FAILED\n";
    echo "===========================================\n\n";
    echo "Please fix the issues above before proceeding.\n\n";
    exit(1);
}
