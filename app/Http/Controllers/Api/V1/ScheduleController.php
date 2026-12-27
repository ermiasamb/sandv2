<?php
namespace App\Http\Controllers\Api\V1;
use App\Domain\Scheduling\SchedulingService;
use App\Http\Requests\Api\V1\ScheduleRequest;
use App\Http\Resources\Api\V1\ScheduleBatchResource;
use App\Models\ScheduleBatch;
use Illuminate\Http\Request;
class ScheduleController
{
    public function index(Request $request) { abort_unless($request->user()->hasStaffAccess() && $request->user()->can('dispatch work orders'), 403); return ScheduleBatchResource::collection(ScheduleBatch::visibleTo($request->user())->latest()->paginate(25)); }
    public function show(Request $request, string $batch) { abort_unless($request->user()->hasStaffAccess() && $request->user()->can('dispatch work orders'), 403); return new ScheduleBatchResource(ScheduleBatch::visibleTo($request->user())->where('uuid', $batch)->with(['items.workOrder', 'items.matchedWorkOrder'])->firstOrFail()); }
    public function run(ScheduleRequest $request) { $data = $request->validated(); return (new ScheduleBatchResource(app(SchedulingService::class)->run($request->user()->organization, $request->user(), $data['mode'], $data['start'], $data['end'])))->response()->setStatusCode(201); }
}
