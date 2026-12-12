<?php
declare(strict_types=1);

namespace Aatl;

final class Http
{
    /** Path prefix when the app lives in a subdirectory, otherwise ''. */
    public static function basePath(): string
    {
        $scriptName = (string) ($_SERVER['SCRIPT_NAME'] ?? '');
        $dir = '';

        // Normal PHP entry points expose the real script (for example
        // /subdir/index.php). PHP's built-in router can instead expose the
        // requested URI (for example /api/qr/card.png), which would produce a
        // wrong prefix, so derive the prefix from the router file there.
        if (str_ends_with(strtolower($scriptName), '.php')) {
            $dir = str_replace('\\', '/', dirname($scriptName));
        } else {
            $filename = realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? ''));
            $docroot = realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''));

            if ($filename !== false && $docroot !== false) {
                $docroot = rtrim($docroot, '\\/');
                if (str_starts_with($filename, $docroot . DIRECTORY_SEPARATOR)) {
                    $relative = str_replace('\\', '/', substr($filename, strlen($docroot)));
                    $dir = str_replace('\\', '/', dirname($relative));
                }
            }
        }

        if ($dir === '/' || $dir === '.' || $dir === '') {
            return '';
        }
        return rtrim($dir, '/');
    }

    public static function isHttps(): bool
    {
        if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
            return true;
        }
        return ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    }

    public static function baseUrl(): string
    {
        $configured = trim((string) Config::get('BASE_URL', ''));
        if ($configured !== '') {
            return rtrim($configured, '/');
        }

        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        return (self::isHttps() ? 'https' : 'http') . '://' . $host . self::basePath();
    }

    public static function absolute(string $path = ''): string
    {
        return rtrim(self::baseUrl(), '/') . '/' . ltrim($path, '/');
    }

    public static function cardUrl(string $slug): string
    {
        return self::absolute('/c/' . $slug);
    }

    public static function securityHeaders(): void
    {
        if (headers_sent()) {
            return;
        }

        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
        header('X-Robots-Tag: noindex, nofollow');
        header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob:; style-src 'self'; font-src 'self'; script-src 'self'; connect-src 'self'; manifest-src 'self'; worker-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");

        if (self::isHttps()) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
    }

    public static function noStore(): void
    {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
    }

    public static function method(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    /** Request path with the application base path removed. */
    public static function path(): string
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $path = parse_url($uri, PHP_URL_PATH);
        if (!is_string($path) || $path === '') {
            $path = '/';
        }

        $base = self::basePath();
        if ($base !== '' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base));
        }

        $path = '/' . ltrim($path, '/');
        return $path === '/' ? '/' : rtrim($path, '/');
    }

    public static function json(mixed $data, int $status = 200, array $headers = []): void
    {
        if (!headers_sent()) {
            http_response_code($status);
            header('Content-Type: application/json; charset=utf-8');
            self::noStore();
            foreach ($headers as $name => $value) {
                header($name . ': ' . $value);
            }
        }
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public static function html(string $html, int $status = 200): void
    {
        if (!headers_sent()) {
            http_response_code($status);
            header('Content-Type: text/html; charset=utf-8');
        }
        echo $html;
    }

    public static function redirect(string $location, int $status = 302): void
    {
        if (!headers_sent()) {
            http_response_code($status);
            header('Location: ' . $location);
        }
    }

    public static function requestBody(): array
    {
        $contentType = strtolower($_SERVER['CONTENT_TYPE'] ?? '');
        if (str_starts_with($contentType, 'application/json')) {
            $raw = file_get_contents('php://input', false, null, 0, 131072);
            if ($raw === false || $raw === '') {
                return [];
            }
            $decoded = json_decode($raw, true);
            return is_array($decoded) ? $decoded : [];
        }

        return $_POST;
    }

    public static function wantsJson(): bool
    {
        $accept = strtolower($_SERVER['HTTP_ACCEPT'] ?? '');
        $requestedWith = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '');
        return str_contains($accept, 'application/json') || $requestedWith === 'xmlhttprequest';
    }
}
