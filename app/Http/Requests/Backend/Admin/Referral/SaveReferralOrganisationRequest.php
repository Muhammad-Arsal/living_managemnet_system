<?php

namespace App\Http\Requests\Backend\Admin\Referral;

use App\Enums\ReferralOrganisationStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveReferralOrganisationRequest extends FormRequest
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
            'name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('referral_organisations', 'name')->ignore($this->route('referralOrganisation')),
            ],
            'status' => ['required', Rule::enum(ReferralOrganisationStatus::class)],
            'client_base' => ['nullable', 'string', 'max:500'],
            'note' => ['nullable', 'string', 'max:5000'],
            'contacts' => ['nullable', 'array', 'max:30'],
            'contacts.*.id' => ['nullable', 'integer'],
            'contacts.*.name' => ['nullable', 'string', 'max:120'],
            'contacts.*.phone' => ['nullable', 'string', 'max:50'],
            'contacts.*.email' => ['nullable', 'email', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'contacts.*.name' => 'name of contact :position',
            'contacts.*.phone' => 'phone of contact :position',
            'contacts.*.email' => 'email of contact :position',
        ];
    }
}
