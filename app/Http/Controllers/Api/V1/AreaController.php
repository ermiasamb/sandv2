<?php
namespace App\Http\Controllers\Api\V1;
use App\Http\Resources\Api\V1\AreaResource;
use App\Models\ClientArea;
use Illuminate\Http\Request;
class AreaController
{
    public function index(Request $request) { return AreaResource::collection(ClientArea::visibleTo($request->user())->with('parent')->paginate(25)); }
}
