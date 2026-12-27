<?php
namespace App\Http\Resources\Api\V1;
use Illuminate\Http\Resources\Json\JsonResource;
class InvoiceResource extends JsonResource
{
    public function toArray($request): array { return ['uuid' => $this->uuid, 'number' => $this->number, 'subtotal' => $this->subtotal, 'tax' => $this->tax, 'total' => $this->total, 'currency' => $this->currency, 'status' => $this->status, 'issued_at' => $this->issued_at, 'closed_at' => $this->closed_at]; }
}
