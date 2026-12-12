<?php
declare(strict_types=1);

namespace Aatl;

final class VCard
{
    public static function build(array $staff): string
    {
        $name = (string) $staff['name'];
        $company = (string) Config::get('COMPANY_NAME', 'Alpha Associates Tanzania Limited');

        $lines = ['BEGIN:VCARD', 'VERSION:3.0'];
        $lines[] = 'N:' . self::nameParts($name);
        $lines[] = 'FN:' . self::escape($name);
        $lines[] = 'ORG:' . self::escape($company);

        if (trim((string) $staff['title']) !== '') {
            $lines[] = 'TITLE:' . self::escape((string) $staff['title']);
        }

        if (trim((string) $staff['phone']) !== '') {
            $lines[] = 'TEL;TYPE=CELL:' . self::escape((string) $staff['phone']);
        }

        if (trim((string) $staff['email']) !== '') {
            $lines[] = 'EMAIL;TYPE=WORK:' . self::escape((string) $staff['email']);
        }

        $website = trim((string) $staff['website']);
        if ($website === '') {
            $website = Config::companyWebsite();
        }
        if ($website !== '') {
            $lines[] = 'URL:' . self::escape($website);
        }

        $address = trim((string) $staff['address']);
        if ($address !== '') {
            $branch = trim((string) $staff['branch']);
            $lines[] = 'ADR;TYPE=WORK:;;' . self::escape($address) . ';' . self::escape($branch) . ';;;Tanzania';
        }

        $photoLine = self::photoLine((string) ($staff['photo'] ?? ''));
        if ($photoLine !== null) {
            $lines[] = $photoLine;
        }

        $lines[] = 'END:VCARD';

        return implode("\r\n", array_map([self::class, 'fold'], $lines)) . "\r\n";
    }

    private static function nameParts(string $name): string
    {
        $parts = preg_split('/\s+/u', trim($name)) ?: [];
        if ($parts === []) {
            return ';;;;';
        }
        if (count($parts) === 1) {
            return self::escape($parts[0]) . ';;;;';
        }
        $family = array_pop($parts);
        $given = implode(' ', $parts);
        return self::escape($family) . ';' . self::escape($given) . ';;;';
    }

    private static function photoLine(string $filename): ?string
    {
        if ($filename === '' || !preg_match('/^[a-f0-9]{32}\.(jpg|jpeg|png|webp)$/', $filename)) {
            return null;
        }

        $path = (string) Config::get('PHOTO_DIR', '') . DIRECTORY_SEPARATOR . $filename;
        if (!is_file($path) || !is_readable($path)) {
            return null;
        }

        $data = file_get_contents($path);
        if ($data === false) {
            return null;
        }

        $type = strtoupper(pathinfo($filename, PATHINFO_EXTENSION));
        if ($type === 'JPG') {
            $type = 'JPEG';
        }

        return 'PHOTO;ENCODING=b;TYPE=' . $type . ':' . base64_encode($data);
    }

    private static function escape(string $value): string
    {
        $value = str_replace(
            ["\\", "\r\n", "\n", "\r", ';', ','],
            ["\\\\", '\\n', '\\n', '\\n', '\\;', '\\,'],
            $value
        );
        return $value;
    }

    private static function fold(string $line): string
    {
        if (strlen($line) <= 75) {
            return $line;
        }

        $chunks = str_split($line, 75);
        $result = array_shift($chunks);
        foreach ($chunks as $chunk) {
            $result .= "\r\n " . $chunk;
        }
        return $result;
    }
}
