<?php
namespace App\Http\Resources\Api\V1;
use Illuminate\Http\Resources\Json\JsonResource;
class AreaResource extends JsonResource
{
    public function toArray($request): array { return ['uuid' => $this->uuid, 'name' => $this->name, 'level' => $this->level, 'parent_uuid' => $this->whenLoaded('parent', fn () => $this->parent?->uuid)]; }
}
