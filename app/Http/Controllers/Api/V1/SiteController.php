<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\Api\V1\SiteResource;
use App\Models\Site;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SiteController
{
    public function index(Request $request): AnonymousResourceCollection
    {
        abort_unless($request->user()->can('viewAny', Site::class), 403);

        return SiteResource::collection(Site::query()->visibleTo($request->user())->with(['client', 'area'])->orderBy('name')->paginate(25));
    }

    public function show(Request $request, Site $site): SiteResource
    {
        abort_unless($request->user()->can('view', $site), 404);

        return new SiteResource($site->load(['client', 'area']));
    }
}
