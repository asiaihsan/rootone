<?php

namespace App\Exporters;

// Every export format (css, json, tailwind, ios, android) has its own class with these two methods.
// The tokens come from a version snapshot: name, type, value, group, description,
// and only when used: dark_value and alias_of (the name of the token it refers to).
interface Exporter
{
    public function export(array $tokens): string;

    // Sent as the Content-Type header, like "text/css".
    public function contentType(): string;
}
