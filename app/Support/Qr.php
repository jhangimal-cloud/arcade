<?php

namespace App\Support;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/** QR como SVG en línea, sin servicios externos: en el evento puede no haber buena señal. */
class Qr
{
    public static function svg(string $contenido, int $tamano = 240): string
    {
        $renderer = new ImageRenderer(new RendererStyle($tamano, 1), new SvgImageBackEnd());
        $svg = (new Writer($renderer))->writeString($contenido);

        // Sin la cabecera XML, para poder incrustarlo directamente en el HTML.
        return preg_replace('/^<\?xml[^>]*\?>\s*/', '', $svg);
    }
}
