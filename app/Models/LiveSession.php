<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LiveSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'course_id',
        'instructor_id',
        'title',
        'description',
        'platform',
        'meeting_url',
        'meeting_id',
        'passcode',
        'scheduled_at',
        'duration_minutes',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'duration_minutes' => 'integer',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function instructor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    public function getPlatformLabelAttribute(): string
    {
        return match ($this->platform) {
            'zoom' => 'Zoom Meeting',
            'google_meet' => 'Google Meet',
            'teams' => 'Microsoft Teams',
            default => 'Online Meeting',
        };
    }

    public function getEndsAtAttribute()
    {
        return $this->scheduled_at?->copy()->addMinutes($this->duration_minutes);
    }
}