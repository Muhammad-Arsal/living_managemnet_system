<?php

namespace App\Http\Requests\Backend\Admin\Referral;

use App\Enums\ReferralAccommodation;
use App\Enums\ReferralGender;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveReferralPersonRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'current_address' => ['nullable', 'string', 'max:255'],
            'situation' => ['nullable', 'string', 'max:5000'],
            'move_in_by' => ['nullable', 'date'],
            'accommodation' => ['required', Rule::enum(ReferralAccommodation::class)],
            'gender' => ['required', Rule::enum(ReferralGender::class)],
            'referral_organisation_id' => ['nullable', 'integer', Rule::exists('referral_organisations', 'id')],
        ];
    }
}
