<?php
namespace App\Http\Controllers\Api\V1;
use App\Domain\Service\WorkOrders\WorkOrderService;
use App\Http\Requests\Api\V1\StatusRequest;
use App\Http\Requests\Api\V1\WorkOrderRequest;
use App\Http\Resources\Api\V1\WorkOrderResource;
use App\Models\WorkOrder;
use Illuminate\Http\Request;
class WorkOrderController
{
    private function relations(Request $request): array { return $request->user()->hasStaffAccess() ? ['serviceType', 'site', 'assets', 'workOrderAssets.asset', 'workOrderAssets.checklistTemplate.items'] : ['serviceType', 'site', 'assets']; }
    public function index(Request $request) { return WorkOrderResource::collection(WorkOrder::visibleTo($request->user())->with($this->relations($request))->latest()->paginate(25)); }
    public function show(Request $request, string $workOrder) { $order = WorkOrder::visibleTo($request->user())->where('uuid', $workOrder)->with($this->relations($request))->firstOrFail(); abort_unless($request->user()->can('view', $order), 403); return new WorkOrderResource($order); }
    public function store(WorkOrderRequest $request) { $result = app(WorkOrderService::class)->create($request->user(), $request->validated(), 'manual', 'api'); return response()->json(['data' => new WorkOrderResource($result['work_order']->load($this->relations($request))), 'warnings' => $result['warnings']], 201); }
    public function status(StatusRequest $request, string $workOrder) { $order = WorkOrder::visibleTo($request->user())->where('uuid', $workOrder)->firstOrFail(); $data = $request->validated(); return new WorkOrderResource(app(WorkOrderService::class)->transition($request->user(), $order, $data['status'], $data['reason'] ?? null, 'api', $data['expected_status'] ?? null)->load($this->relations($request))); }
}
