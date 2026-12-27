<?php
namespace App\Http\Resources\Api\V1;
use Illuminate\Http\Resources\Json\JsonResource;
class ServiceTypeResource extends JsonResource { public function toArray($request): array { return ['uuid' => $this->uuid, 'code' => $this->code, 'name' => $this->name, 'matching_group' => $this->matching_group, 'is_active' => $this->is_active]; } }
