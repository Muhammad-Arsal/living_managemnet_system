<?php

namespace App\Http\Requests\Backend\Admin\Diary;

use App\Enums\DiaryNotificationPreference;
use App\Enums\DiaryRecurrenceFrequency;
use App\Services\Diary\DiaryRecurrenceService;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

trait ValidatesDiaryEntry
{
    abstract protected function shouldValidateRecurrence(): bool;

    /**
     * @return array<string, mixed>
     */
    protected function diaryRules(mixed $eventTypeRule): array
    {
        return [
            'event_type_id' => ['required', 'integer', $eventTypeRule],
            'start_at' => ['required', 'date'],
            'end_at' => ['required', 'date', 'after_or_equal:start_at'],
            'note' => ['nullable', 'string', 'max:5000'],
            'assigned_admin_ids' => ['nullable', 'array'],
            'assigned_admin_ids.*' => ['integer', 'distinct', Rule::exists('admins', 'id')->where('is_active', true)],
            'assigned_staff_ids' => ['nullable', 'array'],
            'assigned_staff_ids.*' => ['integer', 'distinct', Rule::exists('staff', 'id')->where('is_active', true)],
            'is_private' => ['boolean'],
            'notification' => ['nullable', Rule::enum(DiaryNotificationPreference::class)],
            'is_recurring' => ['boolean'],
            'recurrence_frequency' => ['nullable', 'required_if_accepted:is_recurring', Rule::enum(DiaryRecurrenceFrequency::class)],
            'repeat_until' => ['nullable', 'required_if_accepted:is_recurring', 'date'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_private' => $this->boolean('is_private'),
            'is_recurring' => $this->boolean('is_recurring'),
        ]);
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (! $this->shouldValidateRecurrence()
                    || $validator->errors()->hasAny(['start_at', 'recurrence_frequency', 'repeat_until'])) {
                    return;
                }

                $frequency = DiaryRecurrenceFrequency::tryFrom((string) $this->input('recurrence_frequency'));

                if ($frequency === null) {
                    return;
                }

                $error = app(DiaryRecurrenceService::class)->repeatUntilError(
                    Carbon::parse((string) $this->input('start_at')),
                    $frequency,
                    $this->filled('repeat_until') ? Carbon::parse((string) $this->input('repeat_until')) : null,
                );

                if ($error !== null) {
                    $validator->errors()->add('repeat_until', $error);
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'event_type_id' => 'event type',
            'start_at' => 'start',
            'end_at' => 'end',
            'assigned_admin_ids' => 'assigned admins',
            'assigned_admin_ids.*' => 'assigned admin',
            'assigned_staff_ids' => 'assigned staff',
            'assigned_staff_ids.*' => 'assigned staff member',
            'recurrence_frequency' => 'frequency',
            'repeat_until' => 'repeat until',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'end_at.after_or_equal' => 'The end must be the same as or after the start.',
            'recurrence_frequency.required_if_accepted' => 'Choose how often the event repeats.',
            'repeat_until.required_if_accepted' => 'Choose a repeat-until date for recurring events.',
        ];
    }
}
