<?php

namespace App\Http\Requests\Backend\Admin\Document;

use Illuminate\Foundation\Http\FormRequest;

class UpdateDocumentNameRequest extends FormRequest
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
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'document name',
        ];
    }
}
