<?php

namespace App\Http\Requests\Backend\Admin\Diary;

use App\Enums\DiaryEditScope;
use App\Models\DiaryEntry;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class DestroyDiaryEntryRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::forUser($this->user())->inspect('delete', $this->diaryEntry());
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'scope' => ['nullable', Rule::enum(DiaryEditScope::class)],
        ];
    }

    public function diaryEntry(): DiaryEntry
    {
        return $this->route('diaryEntry');
    }

    public function editScope(): DiaryEditScope
    {
        return DiaryEditScope::tryFrom((string) $this->input('scope')) ?? DiaryEditScope::Occurrence;
    }
}
