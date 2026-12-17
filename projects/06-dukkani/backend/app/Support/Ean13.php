<?php

namespace App\Support;

/** EAN-13 barcodes: check digit, validation and a dependency-free SVG renderer for shelf labels. */
final class Ean13
{
    private const L = ['0001101', '0011001', '0010011', '0111101', '0100011', '0110001', '0101111', '0111011', '0110111', '0001011'];

    private const G = ['0100111', '0110011', '0011011', '0100001', '0011101', '0111001', '0000101', '0010001', '0001001', '0010111'];

    private const R = ['1110010', '1100110', '1101100', '1000010', '1011100', '1001110', '1010000', '1000100', '1001000', '1110100'];

    private const PARITY = ['LLLLLL', 'LLGLGG', 'LLGGLG', 'LLGGGL', 'LGLLGG', 'LGGLLG', 'LGGGLL', 'LGLGLG', 'LGLGGL', 'LGGLGL'];

    public static function checkDigit(string $twelve): int
    {
        if (! preg_match('/^\d{12}$/', $twelve)) {
            throw new \InvalidArgumentException('EAN-13 needs 12 digits before the check digit.');
        }
        $sum = 0;
        for ($i = 0; $i < 12; $i++) {
            $sum += (int) $twelve[$i] * ($i % 2 === 0 ? 1 : 3);
        }

        return (10 - $sum % 10) % 10;
    }

    public static function make(string $twelve): string
    {
        return $twelve.self::checkDigit($twelve);
    }

    public static function isValid(?string $code): bool
    {
        return $code !== null && (bool) preg_match('/^\d{13}$/', $code)
            && self::checkDigit(substr($code, 0, 12)) === (int) $code[12];
    }

    /** Module pattern (95 modules): 1 = bar. */
    public static function pattern(string $code): string
    {
        if (! self::isValid($code)) {
            throw new \InvalidArgumentException("Invalid EAN-13 [$code]");
        }
        $parity = self::PARITY[(int) $code[0]];
        $bits = '101';
        for ($i = 1; $i <= 6; $i++) {
            $d = (int) $code[$i];
            $bits .= $parity[$i - 1] === 'L' ? self::L[$d] : self::G[$d];
        }
        $bits .= '01010';
        for ($i = 7; $i <= 12; $i++) {
            $bits .= self::R[(int) $code[$i]];
        }

        return $bits.'101';
    }

    public static function svg(string $code, int $module = 2, int $height = 60): string
    {
        $bits = self::pattern($code);
        $quiet = 9 * $module;
        $w = strlen($bits) * $module + 2 * $quiet;
        $rects = '';
        foreach (str_split($bits) as $i => $b) {
            if ($b === '1') {
                $guard = $i < 3 || ($i >= 45 && $i < 50) || $i >= 92;
                $h = $guard ? $height + 8 : $height;
                $rects .= '<rect x="'.($quiet + $i * $module).'" y="0" width="'.$module.'" height="'.$h.'"/>';
            }
        }
        $th = $height + 20;

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 '.$w.' '.$th.'" width="'.$w.'" height="'.$th.'" role="img" aria-label="'.$code.'">'
            .'<g fill="#000">'.$rects.'</g>'
            .'<text x="'.($w / 2).'" y="'.($th - 2).'" font-family="monospace" font-size="'.(6 * $module + 2).'" text-anchor="middle" letter-spacing="'.$module.'">'.$code.'</text></svg>';
    }
}
