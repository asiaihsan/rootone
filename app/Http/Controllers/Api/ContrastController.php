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
        $result = $this->calculator->check($foreground->value, $background->value);

        if ($result['level'] === ContrastLevel::Fail) {
            throw ValidationException::withMessages([
                'contrast' => "The contrast is only {$result['ratio']}:1. It must be at least 3:1.",
            ]);
        }

        $pair = $system->contrastPairs()->create([...$request->validated(), ...$result]);

        $warning = $result['level'] === ContrastLevel::AALarge
            ? 'Below 4.5:1. Use this pair for large text only.'
            : null;

        return (new ContrastPairResource($pair))
            ->additional(['warning' => $warning])
            ->response()->setStatusCode(201);
    }

    // A report on all the pairs in a system.
    public function audit(DesignSystem $system): JsonResponse
    {
        $pairs = $system->contrastPairs()->with(['foreground', 'background'])->get();

        $count = fn (ContrastLevel ...$levels) => $pairs
            ->filter(fn ($pair) => in_array($pair->level, $levels, true))
            ->count();

        return response()->json(['data' => [
            'passed' => $count(ContrastLevel::AAA, ContrastLevel::AA),
            'warnings' => $count(ContrastLevel::AALarge),
            'failed' => $count(ContrastLevel::Fail),
            'pairs' => ContrastPairResource::collection($pairs),
        ]]);
    }
}
