<?php

namespace App\Http\Requests\Backend\Admin\Diary;

use App\Models\DiaryEntry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDiaryEntryRequest extends FormRequest
{
    use ValidatesDiaryEntry;

    public function authorize(): bool
    {
        return $this->user()?->can('create', DiaryEntry::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->diaryRules(Rule::exists('event_types', 'id')->where('is_active', true));
    }

    protected function shouldValidateRecurrence(): bool
    {
        return $this->boolean('is_recurring');
    }
}
