<?php
declare(strict_types=1);

namespace Aatl;

use RuntimeException;

final class PhotoService
{
    private const MAX_BYTES = 2 * 1024 * 1024;
    private const ALLOWED = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * @param array<string,mixed>|null $file $_FILES entry
     * @return array{filename:?string,error:?string}
     */
    public static function store(?array $file): array
    {
        if ($file === null || !isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
            return ['filename' => null, 'error' => null];
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['filename' => null, 'error' => 'Photo upload failed. Please choose the file again.'];
        }

        if (($file['size'] ?? 0) > self::MAX_BYTES) {
            return ['filename' => null, 'error' => 'Photo must be 2 MB or smaller.'];
        }

        $tmp = (string) ($file['tmp_name'] ?? '');
        if ($tmp === '' || !is_uploaded_file($tmp)) {
            return ['filename' => null, 'error' => 'Photo upload could not be verified.'];
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($tmp);
        if (!isset(self::ALLOWED[$mime])) {
            return ['filename' => null, 'error' => 'Photo must be a JPG, PNG or WebP image.'];
        }

        $info = @getimagesize($tmp);
        if ($info === false || ($info[0] ?? 0) < 1 || ($info[1] ?? 0) < 1) {
            return ['filename' => null, 'error' => 'That file is not a readable image.'];
        }

        $dir = (string) Config::get('PHOTO_DIR', '');
        if ($dir === '' || (!is_dir($dir) && !mkdir($dir, 0775, true))) {
            return ['filename' => null, 'error' => 'Photo storage is not available.'];
        }

        $filename = bin2hex(random_bytes(16)) . '.' . self::ALLOWED[$mime];
        $target = $dir . DIRECTORY_SEPARATOR . $filename;
        if (!move_uploaded_file($tmp, $target)) {
            return ['filename' => null, 'error' => 'Could not save the photo. Check folder permissions.'];
        }
        @chmod($target, 0644);

        return ['filename' => $filename, 'error' => null];
    }

    public static function delete(?string $filename): void
    {
        if ($filename === null || $filename === '') {
            return;
        }
        if (!preg_match('/^[a-f0-9]{32}\.(jpg|jpeg|png|webp)$/', $filename)) {
            return;
        }
        $path = (string) Config::get('PHOTO_DIR', '') . DIRECTORY_SEPARATOR . $filename;
        if (is_file($path)) {
            @unlink($path);
        }
    }

    public static function serve(string $filename): void
    {
        if (!preg_match('/^[a-f0-9]{32}\.(jpg|jpeg|png|webp)$/', $filename)) {
            Http::json(['error' => 'not_found'], 404);
            return;
        }

        $dir = realpath((string) Config::get('PHOTO_DIR', ''));
        if ($dir === false) {
            Http::json(['error' => 'not_found'], 404);
            return;
        }

        $path = realpath($dir . DIRECTORY_SEPARATOR . $filename);
        if ($path === false || !str_starts_with($path, $dir . DIRECTORY_SEPARATOR) || !is_file($path)) {
            Http::json(['error' => 'not_found'], 404);
            return;
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mime = match ($extension) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => 'application/octet-stream',
        };

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . (string) filesize($path));
        header('Content-Disposition: inline; filename="' . $filename . '"');
        header('Cache-Control: public, max-age=86400');
        header('X-Content-Type-Options: nosniff');
        readfile($path);
    }
}
