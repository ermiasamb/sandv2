<?php
namespace App\Http\Resources\Api\V1;
use Illuminate\Http\Resources\Json\JsonResource;
class AttachmentResource extends JsonResource
{
    public function toArray($request): array { return ['uuid' => $this->uuid, 'kind' => $this->kind, 'original_name' => $this->original_name, 'mime' => $this->mime, 'size' => $this->size, 'checksum' => $this->checksum, 'download_url' => route('api.v1.attachments.show', $this->uuid)]; }
}
