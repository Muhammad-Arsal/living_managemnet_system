<?php

namespace App\Http\Requests\Backend\Admin\SupportVisit;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSupportSetupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'visits_per_week' => ['required', 'integer', 'min:0', 'max:7'],
            'housing_checks_per_week' => ['required', 'integer', 'min:0', 'max:7'],
            'support_staff_id' => ['nullable', 'integer', 'exists:staff,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'visits_per_week' => 'support sessions per week',
            'housing_checks_per_week' => 'housing management checks per week',
            'support_staff_id' => 'support worker',
        ];
    }
}
