<?php
/**
 * Кастомный обработчик ошибок.
 * Xdebug на хостинге недоступен, поэтому ошибки и stack trace пишутся в logs/error.log,
 * а пользователь видит только общее сообщение без подробностей.
 */

class ErrorHandler
{
    private static string $logFile = '';

    public static function init(): void
    {
        ini_set('display_errors', '0');
        ini_set('display_startup_errors', '0');
        ini_set('log_errors', '1');
        error_reporting(E_ALL);

        self::$logFile = dirname(__DIR__, 2) . '/logs/error.log';

        set_error_handler([self::class, 'handleError']);
        set_exception_handler([self::class, 'handleException']);
        register_shutdown_function([self::class, 'handleShutdown']);
    }

    public static function log(string $message, ?string $trace = null): void
    {
        $logFile = self::$logFile !== '' ? self::$logFile : dirname(__DIR__, 2) . '/logs/error.log';
        $dir = dirname($logFile);
        if (!is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }

        if ($trace === null) {
            $trace = self::formatTrace(debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS));
        }

        $request = '';
        if (PHP_SAPI !== 'cli') {
            $request = sprintf(
                ' [%s %s, IP: %s]',
                $_SERVER['REQUEST_METHOD'] ?? 'CLI',
                $_SERVER['REQUEST_URI'] ?? '/',
                $_SERVER['REMOTE_ADDR'] ?? 'unknown'
            );
        }

        $entry = sprintf(
            "[%s] %s%s\n%s%s\n",
            date('Y-m-d H:i:s'),
            $message,
            $request,
            $trace !== '' ? $trace . "\n" : '',
            str_repeat('-', 80)
        );
        @file_put_contents($logFile, $entry, FILE_APPEND | LOCK_EX);
        @chmod($logFile, 0664);
    }

    private static function formatTrace(array $trace): string
    {
        $lines = [];
        foreach ($trace as $i => $frame) {
            $lines[] = sprintf(
                '#%d %s(%d): %s%s%s()',
                $i,
                $frame['file'] ?? '[internal]',
                $frame['line'] ?? 0,
                $frame['class'] ?? '',
                $frame['type'] ?? '',
                $frame['function'] ?? 'unknown'
            );
        }
        return implode("\n", $lines);
    }

    public static function handleError(int $errno, string $errstr, string $errfile, int $errline): bool
    {
        if (!(error_reporting() & $errno)) {
            return false;
        }

        $types = [
            E_WARNING => 'WARNING',
            E_NOTICE => 'NOTICE',
            E_USER_ERROR => 'USER_ERROR',
            E_USER_WARNING => 'USER_WARNING',
            E_USER_NOTICE => 'USER_NOTICE',
            E_DEPRECATED => 'DEPRECATED',
            E_USER_DEPRECATED => 'USER_DEPRECATED',
            E_RECOVERABLE_ERROR => 'RECOVERABLE_ERROR',
        ];
        $type = $types[$errno] ?? 'ERROR';

        self::log("$type [$errno]: $errstr in $errfile:$errline");
        return true; // не выводим сообщение на экран
    }

    public static function handleException(Throwable $e): void
    {
        $message = sprintf(
            'EXCEPTION %s: %s in %s:%d',
            get_class($e),
            $e->getMessage(),
            $e->getFile(),
            $e->getLine()
        );
        $prev = $e->getPrevious();
        $trace = $e->getTraceAsString();
        if ($prev !== null) {
            $trace .= "\nCaused by: " . get_class($prev) . ': ' . $prev->getMessage();
        }
        self::log($message, $trace);

        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: text/html; charset=utf-8');
        }
        echo '<!DOCTYPE html><html lang="ru"><head><meta charset="UTF-8"><title>500 — Ошибка сервера</title>'
            . '<link rel="stylesheet" href="/assets/css/style.css"></head><body><main class="container">'
            . '<h1>500 — Внутренняя ошибка сервера</h1>'
            . '<p>Что-то пошло не так. Попробуйте позже.</p>'
            . '<p><a href="/" class="btn">На главную</a></p>'
            . '</main></body></html>';
    }

    public static function handleShutdown(): void
    {
        $error = error_get_last();
        if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
            self::log(sprintf(
                'FATAL [%d]: %s in %s:%d',
                $error['type'],
                $error['message'],
                $error['file'],
                $error['line']
            ));
            if (!headers_sent()) {
                http_response_code(500);
            }
        }
    }
}
