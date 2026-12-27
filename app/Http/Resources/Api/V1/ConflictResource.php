<?php
namespace App\Http\Resources\Api\V1;
use Illuminate\Http\Resources\Json\JsonResource;
class ConflictResource extends JsonResource
{
    public function toArray($request): array { return ['uuid' => $this->uuid, 'type' => $this->type, 'status' => $this->status, 'primary' => $this->primary?->number, 'secondary' => $this->secondary?->number, 'details' => $this->details, 'resolution' => $this->resolution, 'reason' => $this->reason, 'detected_at' => $this->detected_at, 'resolved_at' => $this->resolved_at]; }
}
