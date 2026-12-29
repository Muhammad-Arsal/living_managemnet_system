<?php

namespace App\Http\Requests\Backend\Admin\Tenant;

use App\Enums\TenantStatus;
use App\Http\Requests\Concerns\ValidatesDocuments;
use App\Rules\DrawnSignature;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTenantRequest extends FormRequest
{
    use ValidatesDocuments;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->filled('status')) {
            $this->merge([
                'status' => TenantStatus::Looking->value,
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return array_merge([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'mobile_number' => ['required', 'string', 'max:32'],
            'email' => ['required', 'email', 'max:255', Rule::unique('tenants', 'email')],
            'status' => ['required', Rule::enum(TenantStatus::class)],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'national_insurance_number' => ['nullable', 'string', 'max:15', 'regex:/^[A-Za-z]{2}\s?\d{2}\s?\d{2}\s?\d{2}\s?[A-Da-d]$/'],
            'signature' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'drawn_signature' => ['nullable', 'string', new DrawnSignature],
        ], $this->documentRules());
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
        return array_merge($this->documentAttributes(), [
            'first_name' => 'first name',
            'last_name' => 'last name',
            'mobile_number' => 'mobile number',
            'date_of_birth' => 'date of birth',
            'national_insurance_number' => 'National Insurance number',
        ]);
    }
}
