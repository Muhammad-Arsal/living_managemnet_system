<?php

namespace App\Http\Requests\Backend\Admin\Property;

use Illuminate\Foundation\Http\FormRequest;

class AssignTenancyRequest extends FormRequest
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
            'tenant_id' => ['required', 'integer', 'exists:tenants,id'],
            'started_on' => ['required', 'date'],
            'visits_per_week' => ['nullable', 'integer', 'min:0', 'max:7'],
            'housing_checks_per_week' => ['nullable', 'integer', 'min:0', 'max:7'],
            'support_staff_id' => ['required', 'integer', 'exists:staff,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'tenant_id' => 'tenant',
            'started_on' => 'move-in date',
            'visits_per_week' => 'support sessions per week',
            'housing_checks_per_week' => 'housing management checks per week',
            'support_staff_id' => 'support worker',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tenant_id.required' => 'Tenant is required.',
            'started_on.required' => 'Move-in date is required.',
            'support_staff_id.required' => 'Choose a support worker.',
            'started_on.date' => 'Enter a valid move-in date.',
        ];
    }
}
