<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\Api\V1\AssetResource;
use App\Models\Asset;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AssetController
{
    public function index(Request $request): AnonymousResourceCollection
    {
        abort_unless($request->user()->can('viewAny', Asset::class), 403);

        return AssetResource::collection(Asset::query()->visibleTo($request->user())->with(['category', 'model', 'site'])->orderBy('asset_number')->paginate(25));
    }

    public function show(Request $request, Asset $asset): AssetResource
    {
        abort_unless($request->user()->can('view', $asset), 404);

        return new AssetResource($asset->load(['category', 'model', 'site']));
    }
}
