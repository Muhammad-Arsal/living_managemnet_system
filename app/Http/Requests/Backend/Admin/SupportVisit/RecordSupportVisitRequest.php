<?php

namespace App\Http\Requests\Backend\Admin\SupportVisit;

use Illuminate\Foundation\Http\FormRequest;

class RecordSupportVisitRequest extends FormRequest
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
            'visited_on' => ['nullable', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
