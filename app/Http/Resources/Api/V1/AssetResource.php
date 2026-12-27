<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AssetResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['uuid' => $this->uuid, 'asset_number' => $this->asset_number, 'qr_code' => $this->qr_code, 'name' => $this->name, 'category' => $this->category?->name, 'model' => $this->model?->name, 'site_uuid' => $this->site?->uuid, 'status' => $this->status, 'ownership' => $this->ownership];
    }
}
