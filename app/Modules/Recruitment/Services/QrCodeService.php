<?php

namespace App\Modules\Recruitment\Services;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class QrCodeService
{
    public function makeSvg(string $content, int $size = 160): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle($size, 1),
            new SvgImageBackEnd
        );

        $writer = new Writer($renderer);
        $svg = $writer->writeString($content);

        // Hapus deklarasi XML agar dapat ditanam langsung sebagai inline SVG di HTML/Blade
        return (string) preg_replace('/<\?xml.*?\?>\s*/', '', $svg);
    }
}
