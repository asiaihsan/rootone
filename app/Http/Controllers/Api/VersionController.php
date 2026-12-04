<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Version\DiffVersionRequest;
use App\Http\Requests\Version\ExportRequest;
use App\Http\Requests\Version\StoreVersionRequest;
use App\Http\Resources\VersionResource;
use App\Models\DesignSystem;
use App\Models\Version;
use App\Services\TokenExporter;
use App\Services\VersionPublisher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class VersionController extends Controller
{
    public function index(DesignSystem $system): AnonymousResourceCollection
    {
        $versions = $system->versions()
            ->select(['number', 'notes', 'published_by', 'created_at']) // skip the big snapshot
            ->with('publisher')
            ->latest('number')
            ->paginate(15);

        return VersionResource::collection($versions);
    }

    public function store(StoreVersionRequest $request, DesignSystem $system, VersionPublisher $publisher): JsonResponse
    {
        $version = $publisher->publish($system, $request->user(), $request->validated('notes'));

        return (new VersionResource($version))->response()->setStatusCode(201);
    }

    public function show(DesignSystem $system, Version $version): VersionResource
    {
        return new VersionResource($version);
    }

    // Example: /versions/2/diff?from=1 shows what changed from 1 to 2.
    public function diff(DiffVersionRequest $request, DesignSystem $system, Version $version): JsonResponse
    {
        $older = $system->versions()->where('number', $request->validated('from'))->firstOrFail();

        return response()->json(['data' => $version->changesSince($older)]);
    }

    // Example: /export?format=css&version=2
    public function export(ExportRequest $request, DesignSystem $system, TokenExporter $exporter): Response
    {
        $format = $request->validated('format') ?? 'css';
        $number = $request->validated('version');

        return response($exporter->export($system, $format, $number))
            ->header('Content-Type', $format === 'css' ? 'text/css' : 'application/json');
    }
}
