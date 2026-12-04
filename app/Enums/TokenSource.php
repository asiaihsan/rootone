<?php

namespace App\Enums;

enum TokenSource: string
{
    case Manual = 'manual';
    case Figma = 'figma';
}
