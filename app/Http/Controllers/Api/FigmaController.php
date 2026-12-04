<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DesignSystem;
use App\Services\FigmaService;
use Illuminate\Http\JsonResponse;

class FigmaController extends Controller
{
    public function sync(DesignSystem $system, FigmaService $figma): JsonResponse
    {
        return response()->json(['data' => $figma->sync($system)]);
    }
}
