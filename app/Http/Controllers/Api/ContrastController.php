<?php

namespace App\Http\Controllers\Api;

use App\Enums\ContrastLevel;
use App\Http\Controllers\Controller;
use App\Http\Requests\Contrast\CheckContrastRequest;
use App\Http\Requests\Contrast\StoreContrastPairRequest;
use App\Http\Resources\ContrastPairResource;
use App\Models\DesignSystem;
use App\Services\ContrastCalculator;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class ContrastController extends Controller
{
    // Laravel creates the calculator and passes it in (dependency injection).
    public function __construct(private ContrastCalculator $calculator) {}

    // Public: compare any two colors. Nothing is saved.
    public function check(CheckContrastRequest $request): JsonResponse
    {
        $result = $this->calculator->check($request->validated('foreground'), $request->validated('background'));

        return response()->json(['data' => $result]);
    }

    public function store(StoreContrastPairRequest $request, DesignSystem $system): JsonResponse
    {
        $foreground = $system->tokens()->find($request->validated('foreground_token_id'));
        $background = $system->tokens()->find($request->validated('background_token_id'));
        $result = $this->calculator->checkTokens($foreground, $background);

        // The pair must be readable in light mode and, if it is different, in dark mode too.
        foreach (['' => 'light', 'dark_' => 'dark'] as $prefix => $mode) {
            if ($result[$prefix.'level'] === ContrastLevel::Fail) {
                throw ValidationException::withMessages([
                    'contrast' => "In $mode mode the contrast is only {$result[$prefix.'ratio']}:1. It must be at least 3:1.",
                ]);
            }
        }

        $pair = $system->contrastPairs()->create([...$request->validated(), ...$result]);

        $warning = in_array(ContrastLevel::AALarge, [$result['level'], $result['dark_level']], true)
            ? 'Below 4.5:1'.($result['dark_level'] === ContrastLevel::AALarge ? ' in dark mode' : '').'. Use this pair for large text only.'
            : null;

        return (new ContrastPairResource($pair))
            ->additional(['warning' => $warning])
            ->response()->setStatusCode(201);
    }

    // A report on all the pairs in a system.
    public function audit(DesignSystem $system): JsonResponse
    {
        $pairs = $system->contrastPairs()->with(['foreground', 'background'])->get();

        // A pair counts by its worse result: a pair that fails in dark mode is "failed".
        $count = fn (ContrastLevel ...$levels) => $pairs
            ->filter(fn ($pair) => in_array($pair->worstLevel(), $levels, true))
            ->count();

        return response()->json(['data' => [
            'passed' => $count(ContrastLevel::AAA, ContrastLevel::AA),
            'warnings' => $count(ContrastLevel::AALarge),
            'failed' => $count(ContrastLevel::Fail),
            'pairs' => ContrastPairResource::collection($pairs),
        ]]);
    }
}
