<?php

namespace App\Http\Requests\Backend\Admin\Diary;

use App\Enums\DiaryEditScope;
use App\Models\DiaryEntry;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateDiaryEntryRequest extends FormRequest
{
    use ValidatesDiaryEntry;

    public function authorize(): Response
    {
        return Gate::forUser($this->user())->inspect('update', $this->diaryEntry());
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $currentTypeId = $this->diaryEntry()->event_type_id;

        return [
            ...$this->diaryRules(
                Rule::exists('event_types', 'id')->where(function ($query) use ($currentTypeId) {
                    $query->where(function ($inner) use ($currentTypeId) {
                        $inner->where('is_active', true)->orWhere('id', $currentTypeId);
                    });
                })
            ),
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

    protected function shouldValidateRecurrence(): bool
    {
        if (! $this->boolean('is_recurring')) {
            return false;
        }

        $inSeries = $this->diaryEntry()->series_uuid !== null;

        return ! $inSeries || $this->editScope() === DiaryEditScope::Series;
    }
}
