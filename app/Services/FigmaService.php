<?php

namespace App\Services;

use App\Enums\TokenSource;
use App\Enums\TokenType;
use App\Models\DesignSystem;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

// Reads the color styles of a Figma file and saves them as tokens.
class FigmaService
{
    /** @return array{created: int, updated: int, unchanged: int} */
    public function sync(DesignSystem $system): array
    {
        if (! $system->figma_file_key || ! $system->figma_token) {
            throw ValidationException::withMessages([
                'figma' => 'Set figma_file_key and figma_token on this system first.',
            ]);
        }

        $colors = $this->fetchColors($system);
        $summary = ['created' => 0, 'updated' => 0, 'unchanged' => 0];

        DB::transaction(function () use ($system, $colors, &$summary) {
            foreach ($colors as $name => $color) {
                // Find the token by name, or start a new one (the group is only set on new ones).
                $token = $system->tokens()->firstOrNew(['name' => $name], ['group' => $color['group']]);

                $token->fill([
                    'type' => TokenType::Color,
                    'value' => $color['value'],
                    'source' => TokenSource::Figma,
                ]);

                $result = match (true) {
                    ! $token->exists => 'created',
                    $token->isDirty() => 'updated', // something is different from the database
                    default => 'unchanged',
                };

                $token->save();
                $summary[$result]++;
            }
        });

        return $summary;
    }

    /** @return array<string, array{value: string, group: ?string}> */
    private function fetchColors(DesignSystem $system): array
    {
        // Step 1: the file lists its styles, but without the actual colors.
        $styles = $this->colorStyles($system);

        $colors = [];

        // Step 2: fetch the node of each style to get its color, 100 at a time.
        foreach (array_chunk($styles, 100, preserve_keys: true) as $chunk) {
            $response = $this->get($system, "files/{$system->figma_file_key}/nodes", [
                'ids' => implode(',', array_keys($chunk)),
            ]);

            foreach ($chunk as $id => $style) {
                $fills = $response['nodes'][$id]['document']['fills'] ?? [];
                $fill = collect($fills)->firstWhere('type', 'SOLID'); // gradients and images are skipped

                // "Brand/Primary 500" becomes the token brand-primary-500 in the group "brand".
                $name = Str::slug(str_replace('/', ' ', $style['name']));

                if ($fill && $name !== '') {
                    $colors[$name] = [
                        'value' => $this->toHex($fill['color']),
                        'group' => str_contains($style['name'], '/') ? Str::slug(Str::before($style['name'], '/')) : null,
                    ];
                }
            }
        }

        return $colors;
    }

    // The ids and names of all color styles, like ["1:23" => ["name" => "Brand/Primary 500", ...]].
    private function colorStyles(DesignSystem $system): array
    {
        // We must download the whole file: Figma only lists the styles used by the parts
        // of the file it sends back, so a smaller request (?depth=1) can miss styles.
        $file = $this->get($system, "files/{$system->figma_file_key}");

        // Only the small list of styles leaves this method. The big file is freed
        // from memory here, before the next requests to Figma.
        return array_filter($file['styles'] ?? [], fn ($style) => $style['styleType'] === 'FILL');
    }

    // Sends one request to Figma and turns every problem into a clear error.
    private function get(DesignSystem $system, string $path, array $query = []): array
    {
        try {
            $response = Http::withHeaders(['X-Figma-Token' => $system->figma_token])
                // Trust the same certificates as Windows does (PHP on Windows has none of its own).
                ->withOptions(['curl' => [CURLOPT_SSL_OPTIONS => CURLSSLOPT_NATIVE_CA]])
                ->connectTimeout(5)
                ->timeout(30)
                ->get("https://api.figma.com/v1/$path", $query);
        } catch (ConnectionException) {
            abort(502, 'Could not reach Figma. Please try again later.');
        }

        if (in_array($response->status(), [401, 403])) {
            throw ValidationException::withMessages(['figma_token' => 'Figma rejected the token. Is it correct and not expired?']);
        }

        if ($response->notFound()) {
            throw ValidationException::withMessages(['figma_file_key' => 'Figma could not find this file.']);
        }

        abort_if($response->failed(), 502, 'Figma returned an error. Please try again later.');

        return $response->json() ?? [];
    }

    // Figma gives colors from 0 to 1; hex needs 0 to 255. Transparency is ignored.
    private function toHex(array $color): string
    {
        return sprintf('#%02X%02X%02X', round($color['r'] * 255), round($color['g'] * 255), round($color['b'] * 255));
    }
}
