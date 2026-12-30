<?php

namespace App\Http\Requests\Backend\Admin\Tenant;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveOnboardingStepRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check() || auth('staff')->check();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'intent' => ['required', 'string', Rule::in(['save', 'exit', 'continue', 'previous', 'complete', 'update'])],
            'lock_version' => ['nullable', 'integer', 'min:1'],
            'redirect_step' => ['nullable', 'integer', 'min:1', 'max:12'],
            'rh10_concerns' => ['nullable', Rule::in(['yes', 'no'])],
            'rh6_no_benefit_month' => ['nullable', Rule::in(['yes', 'no'])],
            'documents' => ['nullable', 'array'],
            'attachments' => ['nullable', 'array'],
            'attachments.RH22' => ['nullable', 'array'],
            'attachments.RH22.*' => ['nullable', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png,webp'],
            'attachments.RH5' => ['nullable', 'array'],
            'attachments.RH5.resident_photo' => ['nullable', 'file', 'max:10240', 'mimes:jpg,jpeg,png,webp'],
        ];
    }
}
