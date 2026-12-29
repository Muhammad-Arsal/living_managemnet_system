<?php

namespace App\Http\Requests\Backend\Admin\Tenant;

use App\Enums\SignatureSource;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTenantSignatureRequest extends FormRequest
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
            'source' => ['required', Rule::enum(SignatureSource::class)],
        ];
    }
}
