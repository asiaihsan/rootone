<?php

namespace App\Support;

// Writes and reads the CSS font shorthand, like: 600 32px/40px "Inter"
// (weight, size, line height, family).
class FontShorthand
{
    private const PATTERN = '/^(\d{1,3}) (\d+(?:\.\d+)?px)(?:\/(\d+(?:\.\d+)?px))? "([^"]+)"$/';

    public static function make(string $family, int|float $weight, int|float $size, int|float|null $lineHeight = null): ?string
    {
        // Remove characters that could break the value or the exported CSS file.
        $family = trim(preg_replace('/[^a-zA-Z0-9 ,.\'%-]/', '', $family));

        if ($family === '') {
            return null;
        }

        $px = fn (int|float $number) => round($number, 2).'px'; // 38.400001 -> 38.4px
        $size = $px($size).($lineHeight ? '/'.$px($lineHeight) : '');

        return round($weight)." $size \"$family\"";
    }

    // The separate parts, or null if the value is not a font shorthand (like "Inter, sans-serif").
    /** @return array{fontFamily: string, fontWeight: int, fontSize: string, lineHeight: ?string}|null */
    public static function parse(string $value): ?array
    {
        if (! preg_match(self::PATTERN, $value, $match)) {
            return null;
        }

        return [
            'fontFamily' => $match[4],
            'fontWeight' => (int) $match[1],
            'fontSize' => $match[2],
            'lineHeight' => $match[3] ?: null,
        ];
    }
}
