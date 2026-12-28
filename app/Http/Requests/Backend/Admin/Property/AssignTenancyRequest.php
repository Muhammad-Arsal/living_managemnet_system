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
            'visits_per_week' => 'support visits per week',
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
            'started_on.date' => 'Enter a valid move-in date.',
        ];
    }
}
