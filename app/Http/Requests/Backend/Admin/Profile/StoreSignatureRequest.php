<?php

namespace App\Http\Requests\Backend\Admin\Profile;

use App\Rules\DrawnSignature;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class StoreSignatureRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Auth::guard('admin')->check();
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
