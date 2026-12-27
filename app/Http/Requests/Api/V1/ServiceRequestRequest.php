<?php
namespace App\Http\Requests\Api\V1;
use App\Models\Asset;
use App\Models\ServiceType;
use App\Models\Site;
use Illuminate\Foundation\Http\FormRequest;
class ServiceRequestRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()->tokenCan('write') && ($this->user()->hasClientAccess() || $this->user()->can('create service requests')); }
    protected function prepareForValidation(): void
    {
        if ($this->filled('site_uuid')) $this->merge(['site_id' => Site::visibleTo($this->user())->where('uuid', $this->input('site_uuid'))->value('id') ?? 0]);
        if ($this->filled('asset_uuid')) $this->merge(['asset_id' => Asset::visibleTo($this->user())->where('uuid', $this->input('asset_uuid'))->value('id') ?? 0]);
        if ($this->filled('service_type_uuid')) $this->merge(['service_type_id' => ServiceType::visibleTo($this->user())->where('uuid', $this->input('service_type_uuid'))->value('id') ?? 0]);
    }
    public function rules(): array { return ['site_id' => 'required|integer|exists:sites,id', 'site_uuid' => 'sometimes|uuid', 'asset_id' => 'nullable|integer|exists:assets,id', 'asset_uuid' => 'sometimes|uuid', 'service_type_id' => 'nullable|integer|exists:service_types,id', 'service_type_uuid' => 'sometimes|uuid', 'subject' => 'required|string|max:255', 'description' => 'required|string|max:10000', 'priority' => 'sometimes|in:emergency,high,normal,low']; }
}
