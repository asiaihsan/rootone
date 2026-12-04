<?php

namespace App\Enums;

// The WCAG accessibility levels.
enum ContrastLevel: string
{
    case AAA = 'AAA';            // 7:1 or more: excellent
    case AA = 'AA';              // 4.5:1 or more: good for all text
    case AALarge = 'AA-large';   // 3:1 or more: only good for large text
    case Fail = 'fail';          // less than 3:1: too hard to read

    public static function fromRatio(float $ratio): self
    {
        return match (true) {
            $ratio >= 7 => self::AAA,
            $ratio >= 4.5 => self::AA,
            $ratio >= 3 => self::AALarge,
            default => self::Fail,
        };
    }
}
