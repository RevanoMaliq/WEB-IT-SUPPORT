<?php

namespace App\Services;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/**
 * Membuat QR code dalam format SVG (tanpa ekstensi GD/Imagick, tajam saat dicetak).
 */
class QrCode
{
    public static function svg(string $text, int $size = 200, int $margin = 2): string
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle($size, $margin), new SvgImageBackEnd));
        // ISO-8859-1 (URL hanya ASCII): tanpa penanda ECI, yang tidak didukung sebagian aplikasi scanner HP
        $svg = $writer->writeString($text, 'ISO-8859-1', ErrorCorrectionLevel::M());

        // buang deklarasi XML agar bisa disisipkan langsung di HTML, dan buat ukurannya mengikuti CSS
        $svg = preg_replace('/^<\?xml[^>]*\?>\s*/', '', $svg);

        return preg_replace('/<svg([^>]*?) width="\d+" height="\d+"/', '<svg$1 width="100%" height="100%" role="img" aria-label="QR code"', $svg, 1);
    }
}
