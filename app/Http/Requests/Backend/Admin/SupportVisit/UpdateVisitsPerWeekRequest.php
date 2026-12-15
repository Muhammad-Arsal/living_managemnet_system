<?php

namespace App\Http\Requests\Backend\Admin\SupportVisit;

use Illuminate\Foundation\Http\FormRequest;

class UpdateVisitsPerWeekRequest extends FormRequest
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
            'visits_per_week' => ['required', 'integer', 'min:0', 'max:7'],
        ];
    }
}
