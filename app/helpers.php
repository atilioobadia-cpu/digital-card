<?php
declare(strict_types=1);

use Aatl\Http;

/** HTML-escape for text nodes and attribute values. */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Render a PHP view and return the HTML. */
function view(string $name, array $data = []): string
{
    $file = __DIR__ . '/views/' . $name . '.php';
    if (!is_file($file)) {
        throw new RuntimeException('View not found: ' . $name);
    }

    extract($data, EXTR_SKIP);
    ob_start();
    require $file;
    return (string) ob_get_clean();
}

/** Absolute URL below the application base. */
function app_url(string $path = ''): string
{
    return Http::basePath() . '/' . ltrim($path, '/');
}

/** Absolute public URL (BASE_URL aware). */
function absolute_url(string $path = ''): string
{
    return Http::absolute($path);
}

/** Asset URL below the application base. */
function asset(string $path): string
{
    return Http::basePath() . '/assets/' . ltrim($path, '/');
}

/** JSON for embedding inside a <script type="application/json"> block. */
function json_for_html(mixed $value): string
{
    return (string) json_encode(
        $value,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    );
}
