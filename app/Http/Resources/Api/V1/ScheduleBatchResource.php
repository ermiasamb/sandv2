<?php
namespace App\Http\Resources\Api\V1;
use Illuminate\Http\Resources\Json\JsonResource;
class ScheduleBatchResource extends JsonResource
{
    public function toArray($request): array { return ['uuid' => $this->uuid, 'number' => $this->batch_number, 'mode' => $this->mode, 'status' => $this->status, 'window_start' => $this->window_start?->toDateString(), 'window_end' => $this->window_end?->toDateString(), 'counts' => $this->counts, 'summary' => $this->summary, 'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($item) => ['generation_key' => $item->generation_key, 'result' => $item->result, 'work_order' => $item->workOrder?->number, 'matched_work_order' => $item->matchedWorkOrder?->number, 'diagnostics' => $item->diagnostics]))]; }
}
