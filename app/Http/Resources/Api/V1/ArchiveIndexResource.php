<?php
namespace App\Http\Resources\Api\V1;
use Illuminate\Http\Resources\Json\JsonResource;
class ArchiveIndexResource extends JsonResource
{
    public function toArray($request): array { return ['work_order_uuid' => $this->work_order_uuid, 'number' => $this->work_order_number, 'service_date' => $this->service_date?->toDateString(), 'archived_at' => $this->archived_at, 'read_only' => true]; }
}
