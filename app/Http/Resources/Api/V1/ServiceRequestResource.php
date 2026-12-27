<?php
namespace App\Http\Resources\Api\V1;
use Illuminate\Http\Resources\Json\JsonResource;
class ServiceRequestResource extends JsonResource
{
    public function toArray($request): array { return ['uuid' => $this->uuid, 'number' => $this->request_number, 'subject' => $this->subject, 'description' => $this->description, 'priority' => $this->priority, 'status' => $this->status, 'source_channel' => $this->source_channel, 'site_uuid' => $this->site?->uuid, 'asset_uuid' => $this->asset?->uuid, 'service_type_uuid' => $this->whenLoaded('serviceType', fn () => $this->serviceType?->uuid), 'created_at' => $this->created_at, 'updated_at' => $this->updated_at]; }
}
