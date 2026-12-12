<?php
declare(strict_types=1);

namespace Aatl;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;

final class QrCode
{
    /**
     * @return list<list<bool>>
     */
    public static function matrix(string $text): array
    {
        $qr = Encoder::encode($text, ErrorCorrectionLevel::M());
        $matrix = $qr->getMatrix();
        $width = $matrix->getWidth();
        $height = $matrix->getHeight();

        $result = [];
        for ($y = 0; $y < $height; $y++) {
            $row = [];
            for ($x = 0; $x < $width; $x++) {
                $row[] = $matrix->get($x, $y) === 1;
            }
            $result[] = $row;
        }
        return $result;
    }

    public static function png(string $text, int $size = 1024): string
    {
        return PngWriter::qr(self::matrix($text), $size);
    }
}
