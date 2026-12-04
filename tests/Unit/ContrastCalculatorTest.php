<?php

namespace Tests\Unit;

use App\Enums\ContrastLevel;
use App\Services\ContrastCalculator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ContrastCalculatorTest extends TestCase
{
    #[DataProvider('knownColors')]
    public function test_it_matches_known_wcag_values(string $text, string $background, float $ratio, ContrastLevel $level): void
    {
        $this->assertSame(['ratio' => $ratio, 'level' => $level], (new ContrastCalculator)->check($text, $background));
    }

    public static function knownColors(): array
    {
        return [
            'black on white' => ['#000', '#FFFFFF', 21.0, ContrastLevel::AAA],
            'white on black' => ['#FFFFFF', '#000', 21.0, ContrastLevel::AAA],
            'just passes AA' => ['#767676', '#FFF', 4.54, ContrastLevel::AA],
            'just misses AA' => ['#777777', '#FFF', 4.47, ContrastLevel::AALarge],
            'just fails' => ['#959595', '#FFF', 2.99, ContrastLevel::Fail],
            'same color' => ['#FFF', '#FFF', 1.0, ContrastLevel::Fail],
        ];
    }
}
