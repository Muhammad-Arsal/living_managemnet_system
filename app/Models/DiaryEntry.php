<?php

namespace App\Models;

use App\Enums\DiaryNotificationPreference;
use App\Enums\DiaryRecurrenceFrequency;
use App\Models\Concerns\AuditsModelChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use OwenIt\Auditing\Contracts\Auditable;

class DiaryEntry extends Model implements Auditable
{
    use AuditsModelChanges;

    protected $fillable = [
        'event_type_id',
        'creator_type',
        'creator_id',
        'start_at',
        'end_at',
        'note',
        'is_private',
        'notification',
        'remind_at',
        'reminder_sent_at',
        'is_recurring',
        'recurrence_frequency',
        'repeat_until',
        'series_uuid',
        'is_exception',
    ];

    protected function casts(): array
    {
        return [
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'is_private' => 'boolean',
            'notification' => DiaryNotificationPreference::class,
            'remind_at' => 'datetime',
            'reminder_sent_at' => 'datetime',
            'is_recurring' => 'boolean',
            'recurrence_frequency' => DiaryRecurrenceFrequency::class,
            'repeat_until' => 'date',
            'is_exception' => 'boolean',
        ];
    }

    public function eventType(): BelongsTo
    {
        return $this->belongsTo(EventType::class);
    }

    public function creator(): MorphTo
    {
        return $this->morphTo();
    }

    public function assignedAdmins(): BelongsToMany
    {
        return $this->belongsToMany(Admin::class, 'diary_entry_admin')
            ->withTimestamps();
    }

    public function assignedStaff(): BelongsToMany
    {
        return $this->belongsToMany(Staff::class, 'diary_entry_staff')
            ->withTimestamps();
    }

    public function belongsToSeries(): bool
    {
        return $this->series_uuid !== null && $this->is_recurring && ! $this->is_exception;
    }
}
