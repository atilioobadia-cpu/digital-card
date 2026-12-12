<?php
declare(strict_types=1);

namespace Aatl;

use Throwable;

final class ErrorHandler
{
    public static function register(): void
    {
        set_exception_handler([self::class, 'handleException']);
        register_shutdown_function([self::class, 'handleShutdown']);
    }

    public static function handleException(Throwable $exception): void
    {
        self::log($exception);

        if (headers_sent()) {
            return;
        }

        $path = Http::path();
        $isApi = str_starts_with($path, '/api/');

        if ($isApi) {
            Http::json([
                'error' => 'server_error',
                'message' => 'Something went wrong. Please try again.',
            ], 500);
            return;
        }

        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
        $message = Config::isProduction()
            ? 'Something went wrong. Please try again later.'
            : 'Application error: ' . $exception->getMessage();
        echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex"><title>Error | AATL</title></head><body style="font-family:system-ui,sans-serif;background:#F4F7F5;color:#1B2A24;padding:32px"><h1>Error</h1><p>'
            . e($message)
            . '</p></body></html>';
    }

    public static function handleShutdown(): void
    {
        $error = error_get_last();
        if ($error === null) {
            return;
        }
        $fatal = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR];
        if (!in_array($error['type'], $fatal, true)) {
            return;
        }

        self::log(new \RuntimeException($error['message'] . ' in ' . $error['file'] . ':' . $error['line']));

        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: text/plain; charset=utf-8');
            echo 'Something went wrong.';
        }
    }

    public static function log(Throwable $exception): void
    {
        $dir = (string) Config::get('LOG_DIR', '');
        if ($dir === '') {
            return;
        }
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $line = sprintf(
            "[%s] %s: %s in %s:%d\n%s\n\n",
            date('c'),
            $exception::class,
            $exception->getMessage(),
            $exception->getFile(),
            $exception->getLine(),
            $exception->getTraceAsString()
        );

        @file_put_contents($dir . '/app.log', $line, FILE_APPEND | LOCK_EX);
    }
}
