<?php
namespace App\Http\Requests\Api\V1;
use App\Models\ChecklistItem;
use Illuminate\Foundation\Http\FormRequest;
class ChecklistAnswerRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()->tokenCan('write') && $this->user()->hasStaffAccess(); }
    protected function prepareForValidation(): void { if ($this->filled('item_uuid')) $this->merge(['item_id' => ChecklistItem::visibleTo($this->user())->where('uuid', $this->input('item_uuid'))->value('id') ?? 0]); }
    public function rules(): array { return ['item_id' => 'required|integer|exists:checklist_items,id', 'item_uuid' => 'sometimes|uuid', 'value' => 'present']; }
}
