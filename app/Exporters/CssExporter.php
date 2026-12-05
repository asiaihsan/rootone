<?php

namespace App\Exporters;

// CSS variables, with extra blocks for dark mode.
class CssExporter implements Exporter
{
    public function contentType(): string
    {
        return 'text/css';
    }

    public function export(array $tokens): string
    {
        // An alias points to the other CSS variable, so changing one changes both in the browser.
        $light = array_map(fn ($token) => [$token['name'], isset($token['alias_of']) ? "var(--{$token['alias_of']})" : $token['value']], $tokens);

        // Dark mode only repeats the tokens that change. Aliases are left out: their var()
        // already follows the dark value of the token they refer to.
        $dark = array_map(
            fn ($token) => [$token['name'], $token['dark_value']],
            array_filter($tokens, fn ($token) => isset($token['dark_value']) && ! isset($token['alias_of'])),
        );

        $css = $this->block(':root', $light);

        if ($dark) {
            // 1. Follows the setting of the device, unless the site forces light mode.
            // 2. The site can force dark mode with <html data-theme="dark">.
            $css .= "\n@media (prefers-color-scheme: dark) {\n"
                .$this->block(':root:not([data-theme="light"])', $dark, '  ')
                ."}\n\n"
                .$this->block('[data-theme="dark"]', $dark);
        }

        return $css;
    }

    // One CSS rule, like ":root {\n  --white: #FFFFFF;\n}\n"
    private function block(string $selector, array $variables, string $indent = ''): string
    {
        $lines = array_map(fn ($variable) => "$indent  --$variable[0]: $variable[1];\n", $variables);

        return "$indent$selector {\n".implode('', $lines)."$indent}\n";
    }
}
