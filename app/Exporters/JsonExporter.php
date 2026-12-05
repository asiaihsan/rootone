<?php

namespace App\Exporters;

use App\Support\FontShorthand;

// A simple { "name": value } object. Aliases already hold their final value.
class JsonExporter implements Exporter
{
    public function contentType(): string
    {
        return 'application/json';
    }

    public function export(array $tokens): string
    {
        $values = [];

        foreach ($tokens as $token) {
            $light = $this->value($token, $token['value']);

            // A token with a dark value gets both: {"light": "#FFFFFF", "dark": "#111827"}.
            $values[$token['name']] = isset($token['dark_value'])
                ? ['light' => $light, 'dark' => $this->value($token, $token['dark_value'])]
                : $light;
        }

        return json_encode((object) $values, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n";
    }

    // A font shorthand is split into its parts, so apps can use them one by one.
    // Everything else stays a plain value, like "#1E3A5F".
    private function value(array $token, string $value): string|array
    {
        $font = $token['type'] === 'typography' ? FontShorthand::parse($value) : null;

        return $font ?? $value;
    }
}
