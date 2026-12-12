<?php
declare(strict_types=1);

use Aatl\Config;
use Aatl\ErrorHandler;
use Aatl\Http;

$root = dirname(__DIR__);

require $root . '/vendor/autoload.php';
require __DIR__ . '/helpers.php';

spl_autoload_register(static function (string $class): void {
    $prefix = 'Aatl\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = __DIR__ . '/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

try {
    Config::load($root);
} catch (Throwable $exception) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, 'Configuration error: ' . $exception->getMessage() . PHP_EOL);
    } else {
        echo 'Configuration error. Check the .env file.';
    }
    exit(1);
}

date_default_timezone_set('Africa/Dar_es_Salaam');
ini_set('display_errors', '0');
ini_set('log_errors', '0');

foreach (['DATA_DIR', 'PHOTO_DIR', 'LOG_DIR', 'SESSION_DIR'] as $directoryKey) {
    $directory = (string) Config::get($directoryKey, '');
    if ($directory !== '' && !is_dir($directory)) {
        @mkdir($directory, 0775, true);
    }
}

$dataHtaccess = (string) Config::get('DATA_DIR', '') . '/.htaccess';
if (is_dir((string) Config::get('DATA_DIR', '')) && !is_file($dataHtaccess)) {
    @file_put_contents($dataHtaccess, "Require all denied\nDeny from all\n");
}

Http::securityHeaders();
ErrorHandler::register();
