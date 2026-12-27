<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SiteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['uuid' => $this->uuid, 'client_uuid' => $this->client?->uuid, 'area_uuid' => $this->area?->uuid, 'name' => $this->name, 'type' => $this->type, 'city' => $this->city, 'status' => $this->status];
    }
}
