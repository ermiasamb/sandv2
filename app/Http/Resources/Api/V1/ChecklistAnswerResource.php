<?php
namespace App\Http\Resources\Api\V1;
use Illuminate\Http\Resources\Json\JsonResource;
class ChecklistAnswerResource extends JsonResource
{
    public function toArray($request): array { return ['uuid' => $this->uuid, 'work_order_asset_uuid' => $this->workOrderAsset?->uuid, 'item_uuid' => $this->item?->uuid, 'checklist_template_uuid' => $this->template?->uuid, 'value' => $this->value, 'answered_at' => $this->answered_at]; }
}
