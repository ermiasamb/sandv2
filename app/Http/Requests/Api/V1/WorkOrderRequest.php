<?php
namespace App\Http\Requests\Api\V1;
use App\Models\Asset;
use App\Models\ServiceRequest;
use App\Models\ServiceType;
use App\Models\Site;
use Illuminate\Foundation\Http\FormRequest;
class WorkOrderRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()->tokenCan('write') && $this->user()->hasStaffAccess() && $this->user()->can('create work orders'); }
    protected function prepareForValidation(): void
    {
        if ($this->filled('site_uuid')) $this->merge(['site_id' => Site::visibleTo($this->user())->where('uuid', $this->input('site_uuid'))->value('id') ?? 0]);
        if ($this->filled('service_type_uuid')) $this->merge(['service_type_id' => ServiceType::visibleTo($this->user())->where('uuid', $this->input('service_type_uuid'))->value('id') ?? 0]);
        if ($this->filled('service_request_uuid')) $this->merge(['service_request_id' => ServiceRequest::visibleTo($this->user())->where('uuid', $this->input('service_request_uuid'))->value('id') ?? 0]);
        if ($this->filled('asset_uuids') && is_array($this->input('asset_uuids'))) { $ids = Asset::visibleTo($this->user())->whereIn('uuid', $this->input('asset_uuids'))->pluck('id')->all(); if (count($ids) !== count(array_unique($this->input('asset_uuids')))) $ids[] = 0; $this->merge(['asset_ids' => $ids]); }
    }
    public function rules(): array { return ['site_id' => 'required|integer|exists:sites,id', 'site_uuid' => 'sometimes|uuid', 'service_type_id' => 'required|integer|exists:service_types,id', 'service_type_uuid' => 'sometimes|uuid', 'service_request_id' => 'nullable|integer|exists:service_requests,id', 'service_request_uuid' => 'sometimes|uuid', 'asset_ids' => 'sometimes|array', 'asset_ids.*' => 'integer|exists:assets,id', 'asset_uuids' => 'sometimes|array', 'asset_uuids.*' => 'uuid', 'priority' => 'sometimes|in:emergency,high,normal,low', 'due_date' => 'sometimes|date', 'description' => 'nullable|string|max:10000', 'internal_notes' => 'nullable|string|max:10000']; }
}
