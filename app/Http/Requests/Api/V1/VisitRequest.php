<?php
namespace App\Http\Requests\Api\V1;
use App\Domain\Identity\Roles;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
class VisitRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()->tokenCan('write') && $this->user()->hasStaffAccess(); }
    protected function prepareForValidation(): void
    {
        if ($this->filled('technician_uuids') && is_array($this->input('technician_uuids'))) { $ids = User::where('organization_id', $this->user()->organization_id)->whereNull('client_id')->role(Roles::TECHNICIAN)->whereIn('uuid', $this->input('technician_uuids'))->pluck('id')->all(); if (count($ids) !== count(array_unique($this->input('technician_uuids')))) $ids[] = 0; $this->merge(['technician_ids' => $ids]); }
    }
    public function rules(): array { return ['notes' => 'nullable|string|max:10000', 'technician_ids' => 'sometimes|array', 'technician_ids.*' => 'integer|exists:users,id', 'technician_uuids' => 'sometimes|array', 'technician_uuids.*' => 'uuid', 'outcome' => 'nullable|string|max:255', 'signer_name' => 'nullable|string|max:255', 'latitude' => 'nullable|numeric|between:-90,90', 'longitude' => 'nullable|numeric|between:-180,180']; }
}
