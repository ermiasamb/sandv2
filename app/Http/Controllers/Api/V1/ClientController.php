<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\Api\V1\ClientResource;
use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ClientController
{
    public function index(Request $request): AnonymousResourceCollection
    {
        abort_unless($request->user()->can('viewAny', Client::class), 403);

        return ClientResource::collection(Client::query()->visibleTo($request->user())->orderBy('name')->paginate(25));
    }
}
