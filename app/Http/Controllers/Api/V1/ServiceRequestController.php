<?php
namespace App\Http\Controllers\Api\V1;
use App\Domain\Service\Requests\ServiceRequestService;
use App\Http\Requests\Api\V1\ServiceRequestRequest;
use App\Http\Resources\Api\V1\ServiceRequestResource;
use App\Models\ServiceRequest;
use Illuminate\Http\Request;
class ServiceRequestController
{
    public function index(Request $request) { return ServiceRequestResource::collection(ServiceRequest::visibleTo($request->user())->with(['site', 'asset', 'serviceType'])->latest()->paginate(25)); }
    public function show(Request $request, string $requestId) { $model = ServiceRequest::visibleTo($request->user())->where('uuid', $requestId)->with(['site', 'asset', 'serviceType'])->firstOrFail(); abort_unless($request->user()->can('view', $model), 403); return new ServiceRequestResource($model); }
    public function store(ServiceRequestRequest $request) { return (new ServiceRequestResource(app(ServiceRequestService::class)->create($request->user(), $request->validated(), 'api')->load(['site', 'asset', 'serviceType'])))->response()->setStatusCode(201); }
}
