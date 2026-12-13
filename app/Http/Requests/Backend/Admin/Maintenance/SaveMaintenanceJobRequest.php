<?php

namespace App\Http\Requests\Backend\Admin\Maintenance;

use App\Enums\MaintenanceJobType;
use App\Enums\MaintenancePriority;
use App\Models\Admin;
use App\Models\Property;
use App\Models\Staff;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveMaintenanceJobRequest extends FormRequest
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
        /** @var Property $property */
        $property = $this->route('property');

        return [
            'description' => ['required', 'string', 'max:5000'],
            'type' => ['required', Rule::enum(MaintenanceJobType::class)],
            'priority' => ['required', Rule::enum(MaintenancePriority::class)],
            'reported_by_tenant_id' => [
                'nullable',
                'integer',
                Rule::exists('tenancies', 'tenant_id')->where(fn ($query) => $query->where('property_id', $property->id)),
            ],
            'reported_at' => ['nullable', 'date'],
            'office_notes' => ['nullable', 'string', 'max:5000'],
            'job_on' => ['nullable', 'date'],
            'contractor' => ['nullable', 'string', 'max:150'],
            'estimated_cost' => ['nullable', 'regex:/^\d{1,8}(\.\d{1,2})?$/'],
            'access_details' => ['nullable', 'string', 'max:5000'],
            'assignee' => ['nullable', 'string', 'max:32', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! is_string($value) || $value === '') {
                    return;
                }

                if (! preg_match('/^(staff|admin):(\d+)$/', $value, $matches)) {
                    $fail('Choose a staff member or an admin.');

                    return;
                }

                $query = $matches[1] === 'staff' ? Staff::query() : Admin::query();

                if (! $query->whereKey((int) $matches[2])->where('is_active', true)->exists()) {
                    $fail('Choose an active staff member or admin.');
                }
            }],
            'follow_up_on' => ['nullable', 'date'],
            'completed' => ['nullable', 'boolean'],
            'photos' => ['nullable', 'array', 'max:10'],
            'photos.*' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'quote' => ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png,webp', 'max:10240'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('estimated_cost'))) {
            $this->merge([
                'estimated_cost' => trim($this->input('estimated_cost')),
            ]);
        }
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'estimated_cost.regex' => 'Enter the estimated cost in pounds, for example 180 or 180.50.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'reported_by_tenant_id' => 'reported by',
            'reported_at' => 'when reported',
            'job_on' => 'job date',
            'follow_up_on' => 'follow-up date',
            'photos.*' => 'photo',
            'quote' => 'quote',
        ];
    }
}
