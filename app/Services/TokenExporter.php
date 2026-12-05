<?php

namespace App\Services;

use App\Models\DesignSystem;
use App\Support\FontShorthand;
use Illuminate\Support\Facades\Cache;

// Turns a published version into a CSS or JSON file, and remembers the result.
class TokenExporter
{
    private const FORMATS = ['css', 'json'];

    // $number = null means the latest version.
    public function export(DesignSystem $system, string $format, ?int $number = null): string
    {
        // Only runs the function if the result is not in the cache yet (kept for 1 hour).
        return Cache::remember($this->key($system, $format, $number), 3600, function () use ($system, $format, $number) {
            $version = $system->versions()
                ->when($number, fn ($query) => $query->where('number', $number))
                ->latest('number')
                ->first();

            abort_if($version === null, 404, 'This version does not exist. Has anything been published yet?');

            return $format === 'css' ? $this->toCss($version->snapshot) : $this->toJson($version->snapshot);
        });
    }

    // Called after publishing, so nobody gets an old "latest" file.
    public function clearCache(DesignSystem $system, int $number): void
    {
        foreach (self::FORMATS as $format) {
            Cache::forget($this->key($system, $format, null));
            Cache::forget($this->key($system, $format, $number));
        }
    }

    private function key(DesignSystem $system, string $format, ?int $number): string
    {
        return "export:{$system->id}:".($number ?? 'latest').":$format";
    }

    private function toCss(array $tokens): string
    {
        $lines = array_map(function ($token) {
            // An alias points to the other CSS variable, so changing one changes both in the browser.
            $value = isset($token['alias_of']) ? "var(--{$token['alias_of']})" : $token['value'];

            return "  --{$token['name']}: $value;\n";
        }, $tokens);

        return ":root {\n".implode('', $lines)."}\n";
    }

    private function toJson(array $tokens): string
    {
        $values = [];

        foreach ($tokens as $token) {
            // A font shorthand is split into its parts, so apps can use them one by one.
            // Everything else stays a plain value, like "primary-500": "#1E3A5F".
            $font = $token['type'] === 'typography' ? FontShorthand::parse($token['value']) : null;
            $values[$token['name']] = $font ?? $token['value'];
        }

        return json_encode((object) $values, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n";
    }
}
