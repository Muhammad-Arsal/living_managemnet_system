<?php

namespace App\Http\Requests\Backend\Admin\Tenant;

use App\Rules\DrawnSignature;
use Illuminate\Foundation\Http\FormRequest;

class StoreTenantSignatureRequest extends FormRequest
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
            'signature' => ['required', 'string', new DrawnSignature],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'signature.required' => 'Sign in the box before saving.',
        ];
    }
}
