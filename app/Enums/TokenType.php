<?php

namespace App\Enums;

enum TokenType: string
{
    case Color = 'color';
    case Spacing = 'spacing';
    case Typography = 'typography';
    case Radius = 'radius';

    // The pattern (regex) a value of this type must match.
    public function pattern(): string
    {
        return match ($this) {
            self::Color => '/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/',
            self::Spacing, self::Radius => '/^\d+(\.\d+)?(px|rem)$/',
            // Also accepts the font shorthand from Figma, like: 600 32px/40px "Inter".
            // No ; { } here, because they would break the exported CSS file.
            self::Typography => '/^[a-zA-Z0-9 ,.\'"%\/-]+$/',
        };
    }

    // Shown in the error message.
    public function example(): string
    {
        return match ($this) {
            self::Color => '#FFF or #1E3A5F',
            self::Spacing, self::Radius => '16px or 1rem',
            self::Typography => 'Inter, sans-serif or 600 32px/40px "Inter"',
        };
    }
}
