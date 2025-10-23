<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Logger class - PSR-3 compatible logging
 *
 * Features:
 * - Multiple log levels (debug, info, warning, error)
 * - File rotation support
 * - Context data support
 * - Singleton pattern
 */
class Logger
{
    private static ?Logger $instance = null;
    private string $logPath;
    private string $logLevel;

    private const LEVELS = [
        'debug' => 0,
        'info' => 1,
        'warning' => 2,
        'error' => 3,
    ];

    /**
     * Private constructor
     */
    private function __construct(string $logPath, string $logLevel = 'info')
    {
        $this->logPath = $logPath;
        $this->logLevel = strtolower($logLevel);

        // Create logs directory if not exists
        $logDir = dirname($this->logPath);
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
    }

    /**
     * Get singleton instance
     */
    public static function getInstance(?string $logPath = null, ?string $logLevel = null): Logger
    {
        if (self::$instance === null) {
            $logPath = $logPath ?? __DIR__ . '/../../logs/app.log';
            $logLevel = $logLevel ?? 'info';
            self::$instance = new self($logPath, $logLevel);
        }

        return self::$instance;
    }

    /**
     * Log debug message
     */
    public function debug(string $message, array $context = []): void
    {
        $this->log('debug', $message, $context);
    }

    /**
     * Log info message
     */
    public function info(string $message, array $context = []): void
    {
        $this->log('info', $message, $context);
    }

    /**
     * Log warning message
     */
    public function warning(string $message, array $context = []): void
    {
        $this->log('warning', $message, $context);
    }

    /**
     * Log error message
     */
    public function error(string $message, array $context = []): void
    {
        $this->log('error', $message, $context);
    }

    /**
     * Core logging method
     */
    private function log(string $level, string $message, array $context = []): void
    {
        // Check if this level should be logged
        if (self::LEVELS[$level] < self::LEVELS[$this->logLevel]) {
            return;
        }

        $timestamp = date('Y-m-d H:i:s');
        $levelUpper = strtoupper($level);

        // Build log message
        $logMessage = "[{$timestamp}] {$levelUpper}: {$message}";

        // Add context if provided
        if (!empty($context)) {
            $logMessage .= ' | Context: ' . json_encode($context, JSON_UNESCAPED_UNICODE);
        }

        $logMessage .= PHP_EOL;

        // Write to file
        $this->write($logMessage);
    }

    /**
     * Write log message to file
     */
    private function write(string $message): void
    {
        // Rotate log file if too large (> 10MB)
        if (file_exists($this->logPath) && filesize($this->logPath) > 10 * 1024 * 1024) {
            $this->rotate();
        }

        file_put_contents($this->logPath, $message, FILE_APPEND | LOCK_EX);
    }

    /**
     * Rotate log file
     */
    private function rotate(): void
    {
        $timestamp = date('Y-m-d_His');
        $newPath = $this->logPath . '.' . $timestamp;

        rename($this->logPath, $newPath);

        // Keep only last 5 rotated files
        $this->cleanOldLogs();
    }

    /**
     * Clean old rotated log files
     */
    private function cleanOldLogs(): void
    {
        $logDir = dirname($this->logPath);
        $logBasename = basename($this->logPath);

        $files = glob($logDir . '/' . $logBasename . '.*');

        if (count($files) > 5) {
            // Sort by modification time
            usort($files, fn($a, $b) => filemtime($a) <=> filemtime($b));

            // Remove oldest files
            $filesToRemove = array_slice($files, 0, count($files) - 5);
            foreach ($filesToRemove as $file) {
                unlink($file);
            }
        }
    }

    /**
     * Get recent log entries
     */
    public function getRecentLogs(int $lines = 100): array
    {
        if (!file_exists($this->logPath)) {
            return [];
        }

        $file = new \SplFileObject($this->logPath);
        $file->seek(PHP_INT_MAX);
        $totalLines = $file->key();

        $startLine = max(0, $totalLines - $lines);

        $logs = [];
        $file->seek($startLine);

        while (!$file->eof()) {
            $line = trim($file->current());
            if ($line) {
                $logs[] = $line;
            }
            $file->next();
        }

        return $logs;
    }

    /**
     * Clear log file
     */
    public function clear(): void
    {
        if (file_exists($this->logPath)) {
            file_put_contents($this->logPath, '');
        }
    }

    /**
     * Prevent cloning
     */
    private function __clone(): void {}

    /**
     * Prevent unserialization
     */
    public function __wakeup(): void
    {
        throw new \Exception("Cannot unserialize singleton");
    }
}
