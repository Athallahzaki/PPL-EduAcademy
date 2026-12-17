<?php

namespace App\Models;

use App\Enums\EventRegistrationStatus;
use Database\Factories\EventRegistrationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventRegistration extends Model
{
    /** @use HasFactory<EventRegistrationFactory> */
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'event_id',
        'student_id',
        'status',
        'registered_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => EventRegistrationStatus::class,
            'registered_at' => 'datetime',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function scopeWithStatus(Builder $query, EventRegistrationStatus|string|null $status): Builder
    {
        if (empty($status)) {
            return $query;
        }

        $value = $status instanceof EventRegistrationStatus ? $status->value : $status;

        return $query->where('status', $value);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', [
            EventRegistrationStatus::Registered->value,
            EventRegistrationStatus::Attended->value,
        ]);
    }

    public function scopeSearch(Builder $query, ?string $q): Builder
    {
        if (blank($q)) {
            return $query;
        }

        $term = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim($q));

        return $query->whereHas('student', function (Builder $studentQuery) use ($term) {
            $studentQuery->where('name', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%");
        });
    }

    /**
     * Retrieve all RSVP registrations for a given student, newest first.
     *
     * @return Collection<int, static>
     */
    public static function forStudent(User $student): Collection
    {
        $query = static::query()
            ->where('student_id', $student->id)
            ->with(['event' => fn ($q) => $q->withTrashed()]);

        return $query->latest('registered_at')->get();
    }

    public function isActive(): bool
    {
        return in_array($this->status, [
            EventRegistrationStatus::Registered,
            EventRegistrationStatus::Attended,
        ], true);
    }

    public function isCancelled(): bool
    {
        return $this->status === EventRegistrationStatus::Cancelled;
    }

    public function isAttended(): bool
    {
        return $this->status === EventRegistrationStatus::Attended;
    }
}
