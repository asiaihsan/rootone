<?php

namespace App\Services;

use App\Enums\ContrastLevel;

// Measures how readable one color is on top of another, using the WCAG formula.
class ContrastCalculator
{
    /** @return array{ratio: float, level: ContrastLevel} */
    public function check(string $foreground, string $background): array
    {
        $a = $this->luminance($foreground);
        $b = $this->luminance($background);

        // From 1 (same color) to 21 (black on white). The lighter color goes on top.
        $ratio = (max($a, $b) + 0.05) / (min($a, $b) + 0.05);

        // Round down, so 4.499 is never shown as a passing 4.5.
        $ratio = floor($ratio * 100) / 100;

        return ['ratio' => $ratio, 'level' => ContrastLevel::fromRatio($ratio)];
    }

    // How bright a color looks to the human eye: 0 is black, 1 is white.
    private function luminance(string $hex): float
    {
        $hex = ltrim($hex, '#');

        // Short form: "1AF" means "11AAFF"
        if (strlen($hex) === 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }

        // Split into red, green and blue, and apply the WCAG correction to each.
        [$red, $green, $blue] = array_map(function (string $part) {
            $value = hexdec($part) / 255;

            return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, str_split($hex, 2));

        // Our eyes see green as the brightest and blue as the darkest.
        return 0.2126 * $red + 0.7152 * $green + 0.0722 * $blue;
    }
}
