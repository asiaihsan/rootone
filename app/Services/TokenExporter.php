<?php

namespace App\Services;

use App\Exporters\AndroidExporter;
use App\Exporters\CssExporter;
use App\Exporters\Exporter;
use App\Exporters\IosExporter;
use App\Exporters\JsonExporter;
use App\Exporters\TailwindExporter;
use App\Models\DesignSystem;
use Illuminate\Support\Facades\Cache;

// Turns a published version into a file, and remembers the result.
// Each format has its own class in app/Exporters; this class picks the right one.
class TokenExporter
{
    public const FORMATS = [
        'css' => CssExporter::class,
        'json' => JsonExporter::class,
        'tailwind' => TailwindExporter::class,
        'ios' => IosExporter::class,
        'android' => AndroidExporter::class,
    ];

    public function formatter(string $format): Exporter
    {
        return app(self::FORMATS[$format]);
    }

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

            return $this->formatter($format)->export($version->snapshot);
        });
    }

    // Called after publishing, so nobody gets an old "latest" file.
    public function clearCache(DesignSystem $system, int $number): void
    {
        foreach (array_keys(self::FORMATS) as $format) {
            Cache::forget($this->key($system, $format, null));
            Cache::forget($this->key($system, $format, $number));
        }
    }

    private function key(DesignSystem $system, string $format, ?int $number): string
    {
        return "export:{$system->id}:".($number ?? 'latest').":$format";
    }
}
