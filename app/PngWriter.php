<?php
declare(strict_types=1);

namespace Aatl;

final class PngWriter
{
    /**
     * Build an 8-bit RGB PNG from scanlines that already include the leading
     * filter byte for each row.
     */
    public static function rgb(int $width, int $height, string $rawScanlines): string
    {
        $ihdr = pack('NNCCCCC', $width, $height, 8, 2, 0, 0, 0);

        return "\x89PNG\r\n\x1a\n"
            . self::chunk('IHDR', $ihdr)
            . self::chunk('IDAT', gzcompress($rawScanlines, 9))
            . self::chunk('IEND', '');
    }

    private static function chunk(string $type, string $data): string
    {
        $body = $type . $data;
        return pack('N', strlen($data)) . $body . pack('N', crc32($body));
    }

    /**
     * Render a QR matrix as a square PNG with a four-module quiet zone.
     *
     * @param list<list<bool>> $matrix
     */
    public static function qr(array $matrix, int $size = 1024, string $dark = "\x0F\x3D\x2E"): string
    {
        $modules = count($matrix);
        $quiet = 4;
        $total = $modules + ($quiet * 2);
        $scale = max(1, intdiv($size, $total));
        $actual = $total * $scale;
        $pad = max(0, intdiv($size - $actual, 2));

        $white = "\xFF\xFF\xFF";
        $whiteRow = str_repeat($white, $size);
        $leftPad = str_repeat($white, $pad);
        $rightPad = str_repeat($white, max(0, $size - $actual - $pad));

        $rows = array_fill(0, $size, "\x00" . $whiteRow);

        for ($r = 0; $r < $total; $r++) {
            $moduleRow = $r - $quiet;
            $line = '';
            for ($c = 0; $c < $total; $c++) {
                $moduleCol = $c - $quiet;
                $isDark = $moduleRow >= 0 && $moduleRow < $modules
                    && $moduleCol >= 0 && $moduleCol < $modules
                    && $matrix[$moduleRow][$moduleCol] === true;
                $line .= str_repeat($isDark ? $dark : $white, $scale);
            }

            $scanline = "\x00" . $leftPad . $line . $rightPad;
            for ($y = 0; $y < $scale; $y++) {
                $target = $pad + ($r * $scale) + $y;
                if ($target < $size) {
                    $rows[$target] = $scanline;
                }
            }
        }

        return self::rgb($size, $size, implode('', $rows));
    }
}
