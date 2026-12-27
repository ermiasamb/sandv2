<?php
namespace App\Http\Resources\Api\V1;
use Illuminate\Http\Resources\Json\JsonResource;
class VisitResource extends JsonResource
{
    public function toArray($request): array { return ['uuid' => $this->uuid, 'work_order_uuid' => $this->workOrder?->uuid, 'checked_in_at' => $this->checked_in_at, 'checked_out_at' => $this->checked_out_at, 'outcome' => $this->outcome, 'signer_name' => $this->signer_name, 'notes' => $this->notes, 'created_at' => $this->created_at]; }
}
