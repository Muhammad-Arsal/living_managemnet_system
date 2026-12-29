<?php

namespace App\Http\Requests\Backend\Admin\Tenant;

use App\Enums\TenantStatus;
use App\Models\Tenant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTenantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        /** @var Tenant|null $tenant */
        $tenant = $this->route('tenant');

        if ($tenant?->isCurrent()) {
            $this->merge([
                'status' => TenantStatus::Current->value,
            ]);

            return;
        }

        if (! $this->filled('status') && $tenant !== null) {
            $this->merge([
                'status' => $tenant->occupancyStatus()->value,
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Tenant $tenant */
        $tenant = $this->route('tenant');

        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'mobile_number' => ['required', 'string', 'max:32'],
            'email' => ['required', 'email', 'max:255', Rule::unique('tenants', 'email')->ignore($tenant)],
            'status' => ['required', Rule::enum(TenantStatus::class)],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'national_insurance_number' => ['nullable', 'string', 'max:15', 'regex:/^[A-Za-z]{2}\s?\d{2}\s?\d{2}\s?\d{2}\s?[A-Da-d]$/'],
            'signature' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_signature' => ['nullable', 'boolean'],
            'remove_drawn_signature' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'national_insurance_number.regex' => 'Enter a valid National Insurance number (e.g. QQ 12 34 56 C).',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'first_name' => 'first name',
            'last_name' => 'last name',
            'mobile_number' => 'mobile number',
            'date_of_birth' => 'date of birth',
            'national_insurance_number' => 'National Insurance number',
        ];
    }
}
