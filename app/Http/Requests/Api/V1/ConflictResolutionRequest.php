<?php
namespace App\Http\Requests\Api\V1;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Foundation\Http\FormRequest;
class ConflictResolutionRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()->tokenCan('write') && $this->user()->hasStaffAccess() && $this->user()->can('resolve conflicts'); }
    protected function prepareForValidation(): void
    {
        if ($this->filled('technician_uuid')) $this->merge(['technician_id' => User::where('organization_id', $this->user()->organization_id)->whereNull('client_id')->where('uuid', $this->input('technician_uuid'))->value('id') ?? 0]);
        if ($this->filled('work_order_uuid')) $this->merge(['work_order_id' => WorkOrder::visibleTo($this->user())->where('uuid', $this->input('work_order_uuid'))->value('id') ?? 0]);
    }
    public function rules(): array { return ['action' => 'required|in:cancel_generated,reschedule,reassign,keep_both,dismiss', 'reason' => 'required|string|max:2000', 'due_date' => 'nullable|date', 'scheduled_start' => 'nullable|date', 'scheduled_end' => 'nullable|date', 'technician_id' => 'nullable|integer|exists:users,id', 'technician_uuid' => 'sometimes|uuid', 'work_order_id' => 'nullable|integer|exists:work_orders,id', 'work_order_uuid' => 'sometimes|uuid', 'starts_at' => 'nullable|date', 'ends_at' => 'nullable|date', 'confirmed' => 'sometimes|boolean']; }
}
