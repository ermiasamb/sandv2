<?php
namespace App\Http\Controllers\Api\V1;
use App\Domain\Service\Visits\AttachmentService;
use App\Domain\Service\Visits\VisitService;
use App\Http\Requests\Api\V1\EvidenceRequest;
use App\Http\Requests\Api\V1\VisitRequest;
use App\Http\Resources\Api\V1\AttachmentResource;
use App\Http\Resources\Api\V1\VisitResource;
use App\Models\Visit;
use App\Models\WorkOrder;
use Illuminate\Http\Request;
class VisitController
{
    public function index(Request $request) { abort_unless($request->user()->hasStaffAccess(), 403); return VisitResource::collection(Visit::visibleTo($request->user())->with('workOrder')->latest()->paginate(25)); }
    public function store(VisitRequest $request, string $workOrder) { $order = WorkOrder::visibleTo($request->user())->where('uuid', $workOrder)->firstOrFail(); return (new VisitResource(app(VisitService::class)->create($request->user(), $order, $request->validated())))->response()->setStatusCode(201); }
    public function checkIn(VisitRequest $request, string $visit) { $visit = Visit::visibleTo($request->user())->where('uuid', $visit)->firstOrFail(); return new VisitResource(app(VisitService::class)->checkIn($request->user(), $visit, $request->validated())); }
    public function checkOut(VisitRequest $request, string $visit) { $visit = Visit::visibleTo($request->user())->where('uuid', $visit)->firstOrFail(); return new VisitResource(app(VisitService::class)->checkOut($request->user(), $visit, $request->validated())); }
    public function evidence(EvidenceRequest $request, string $visit) { $visit = Visit::visibleTo($request->user())->where('uuid', $visit)->firstOrFail(); return (new AttachmentResource(app(AttachmentService::class)->store($request->user(), $visit, $request->file('file'), $request->validated('kind'))))->response()->setStatusCode(201); }
}
