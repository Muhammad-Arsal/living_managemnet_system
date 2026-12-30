<?php

namespace App\Http\Requests\Backend\Staff\Profile;

use App\Rules\DrawnSignature;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class StoreSignatureRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Auth::guard('staff')->check();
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
}
