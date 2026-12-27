<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid, 'name' => $this->name, 'email' => $this->email,
            'organization_uuid' => $this->organization?->uuid, 'client_uuid' => $this->client?->uuid,
            'roles' => $this->getRoleNames(), 'locale' => $this->locale,
        ];
    }
}
