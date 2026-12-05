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
        // An alias points to the other CSS variable, so changing one changes both in the browser.
        $light = array_map(fn ($token) => [$token['name'], isset($token['alias_of']) ? "var(--{$token['alias_of']})" : $token['value']], $tokens);

        // Dark mode only repeats the tokens that change. Aliases are left out: their var()
        // already follows the dark value of the token they refer to.
        $dark = array_map(
            fn ($token) => [$token['name'], $token['dark_value']],
            array_filter($tokens, fn ($token) => isset($token['dark_value']) && ! isset($token['alias_of'])),
        );

        $css = $this->cssBlock(':root', $light);

        if ($dark) {
            // 1. Follows the setting of the device, unless the site forces light mode.
            // 2. The site can force dark mode with <html data-theme="dark">.
            $css .= "\n@media (prefers-color-scheme: dark) {\n"
                .$this->cssBlock(':root:not([data-theme="light"])', $dark, '  ')
                ."}\n\n"
                .$this->cssBlock('[data-theme="dark"]', $dark);
        }

        return $css;
    }

    // One CSS rule, like ":root {\n  --white: #FFFFFF;\n}\n"
    private function cssBlock(string $selector, array $variables, string $indent = ''): string
    {
        $lines = array_map(fn ($variable) => "$indent  --$variable[0]: $variable[1];\n", $variables);

        return "$indent$selector {\n".implode('', $lines)."$indent}\n";
    }

    private function toJson(array $tokens): string
    {
        $values = [];

        foreach ($tokens as $token) {
            $light = $this->jsonValue($token, $token['value']);

            // A token with a dark value gets both: {"light": "#FFFFFF", "dark": "#111827"}.
            $values[$token['name']] = isset($token['dark_value'])
                ? ['light' => $light, 'dark' => $this->jsonValue($token, $token['dark_value'])]
                : $light;
        }

        return json_encode((object) $values, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n";
    }

    // A font shorthand is split into its parts, so apps can use them one by one.
    // Everything else stays a plain value, like "#1E3A5F".
    private function jsonValue(array $token, string $value): string|array
    {
        $font = $token['type'] === 'typography' ? FontShorthand::parse($value) : null;

        return $font ?? $value;
    }
}
