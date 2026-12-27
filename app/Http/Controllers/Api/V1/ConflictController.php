<?php
namespace App\Http\Controllers\Api\V1;
use App\Domain\Service\WorkOrders\ConflictService;
use App\Http\Requests\Api\V1\ConflictResolutionRequest;
use App\Http\Resources\Api\V1\ConflictResource;
use App\Models\WorkOrderConflict;
use Illuminate\Http\Request;
class ConflictController
{
    public function index(Request $request) { abort_unless($request->user()->hasStaffAccess() && $request->user()->can('view work orders'), 403); return ConflictResource::collection(WorkOrderConflict::visibleTo($request->user())->with(['primary', 'secondary'])->latest()->paginate(25)); }
    public function show(Request $request, string $conflict) { abort_unless($request->user()->hasStaffAccess() && $request->user()->can('view work orders'), 403); return new ConflictResource(WorkOrderConflict::visibleTo($request->user())->where('uuid', $conflict)->with(['primary', 'secondary'])->firstOrFail()); }
    public function resolve(ConflictResolutionRequest $request, string $conflict) { $conflict = WorkOrderConflict::visibleTo($request->user())->where('uuid', $conflict)->firstOrFail(); abort_unless($request->user()->can('resolve', $conflict), 403); $data = $request->validated(); return new ConflictResource(app(ConflictService::class)->resolve($request->user(), $conflict, $data['action'], $data['reason'], $data)); }
}
