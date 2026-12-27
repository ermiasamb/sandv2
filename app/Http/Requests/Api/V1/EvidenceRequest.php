<?php
namespace App\Http\Requests\Api\V1;
use Illuminate\Foundation\Http\FormRequest;
class EvidenceRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()->tokenCan('write') && $this->user()->hasStaffAccess(); }
    public function rules(): array { return ['file' => 'required|file|max:10240|mimes:jpg,jpeg,png,webp,pdf', 'kind' => 'required|in:before,after,signature,document']; }
}
