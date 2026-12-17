<?php

namespace App\Support;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

/** Inline SVG QR codes for screens (attendance live display). Dark modules only, single connected path. */
final class QrSvg
{
    public static function render(string $data, string $color = '#15133A'): string
    {
        $svg = (new QRCode(new QROptions([
            'outputType' => QROutputInterface::MARKUP_SVG,
            'eccLevel' => EccLevel::M,
            'outputBase64' => false,
            'svgAddXmlHeader' => false,
            'addQuietzone' => true,
            'quietzoneSize' => 1,
            'drawLightModules' => false,
            'connectPaths' => true,
        ])))->render($data);

        return str_replace(['fill="#000"', '<svg '], ['fill="'.$color.'"', '<svg role="img" '], $svg);
    }
}
