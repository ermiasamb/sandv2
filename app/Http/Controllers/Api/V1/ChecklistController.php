<?php
namespace App\Http\Controllers\Api\V1;
use App\Domain\Checklists\ChecklistService;
use App\Http\Requests\Api\V1\ChecklistAnswerRequest;
use App\Http\Resources\Api\V1\ChecklistAnswerResource;
use App\Models\WorkOrderAsset;
use Illuminate\Http\Request;
class ChecklistController
{
    public function store(ChecklistAnswerRequest $request, string $workOrderAsset) { $asset = WorkOrderAsset::visibleTo($request->user())->where('uuid', $workOrderAsset)->firstOrFail(); $data = $request->validated(); $answer = app(ChecklistService::class)->answer($request->user(), $asset, (int) $data['item_id'], $data['value']); return (new ChecklistAnswerResource($answer->load(['workOrderAsset', 'item', 'template'])))->response()->setStatusCode(201); }
}
