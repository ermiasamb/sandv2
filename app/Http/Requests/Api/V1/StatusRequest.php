<?php
namespace App\Http\Requests\Api\V1;
use Illuminate\Foundation\Http\FormRequest;
class StatusRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()->tokenCan('write') && $this->user()->hasStaffAccess(); }
    public function rules(): array { return ['status' => 'required|string|in:new,scheduled,assigned,in_progress,on_hold,completed,verified,billed,cancelled', 'reason' => 'nullable|string|max:2000', 'expected_status' => 'nullable|string']; }
}
