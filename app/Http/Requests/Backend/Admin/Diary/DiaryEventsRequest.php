<?php

namespace App\Http\Requests\Backend\Admin\Diary;

use App\Enums\DiaryCalendarMode;
use App\Models\DiaryEntry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DiaryEventsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', DiaryEntry::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'start' => ['nullable', 'string', 'date'],
            'end' => ['nullable', 'string', 'date'],
            'mode' => ['nullable', Rule::enum(DiaryCalendarMode::class)],
        ];
    }

    public function mode(): DiaryCalendarMode
    {
        return DiaryCalendarMode::fromInput($this->validated('mode'));
    }
}
