<?php
namespace App\Http\Requests\Api\V1;
use Illuminate\Foundation\Http\FormRequest;
class ScheduleRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()->tokenCan('write') && $this->user()->hasStaffAccess() && $this->user()->can('dispatch work orders'); }
    public function rules(): array { return ['mode' => 'required|in:preview,generate', 'start' => 'required|date', 'end' => 'required|date|after_or_equal:start']; }
}
