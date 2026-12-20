<?php

namespace App\Models;

use App\Enums\EventRegistrationStatus;
use App\Enums\EventStatus;
use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Http\Request;

class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'admin_id',
        'title',
        'description',
        'speaker',
        'location',
        'meeting_url',
        'quota',
        'start_time',
        'end_time',
        'status',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quota' => 'integer',
            'start_time' => 'datetime',
            'end_time' => 'datetime',
            'status' => EventStatus::class,
        ];
    }

    /**
     * The administrator who created the event.
     */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    /**
     * All RSVP registrations for this event.
     */
    public function registrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class);
    }

    /**
     * Active RSVP registrations (confirmed or attended).
     */
    public function activeRegistrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class)
            ->whereIn('status', [
                EventRegistrationStatus::Registered->value,
                EventRegistrationStatus::Attended->value,
            ]);
    }

    /**
     * Scope for published events.
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', EventStatus::Published->value);
    }

    /**
     * Scope for upcoming or ongoing published events.
     */
    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->where('status', EventStatus::Published->value)
            ->where('end_time', '>=', now());
    }

    /**
     * Filter by status.
     */
    public function scopeWithStatus(Builder $query, EventStatus|string|null $status): Builder
    {
        if (empty($status)) {
            return $query;
        }

        $value = $status instanceof EventStatus ? $status->value : $status;

        return $query->where('status', $value);
    }

    /**
     * Search events by title, speaker, location, or description.
     */
    public function scopeSearch(Builder $query, ?string $q): Builder
    {
        if (blank($q)) {
            return $query;
        }

        $term = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim($q));

        return $query->where(function (Builder $sub) use ($term) {
            $sub->where('title', 'like', "%{$term}%")
                ->orWhere('speaker', 'like', "%{$term}%")
                ->orWhere('location', 'like', "%{$term}%")
                ->orWhere('description', 'like', "%{$term}%");
        });
    }

    public function hasEnded(): bool
    {
        return $this->end_time !== null && $this->end_time->isPast();
    }

    public function isOngoing(): bool
    {
        return $this->start_time !== null
            && $this->end_time !== null
            && $this->start_time->isPast()
            && $this->end_time->isFuture();
    }

    public function isUpcoming(): bool
    {
        return $this->start_time !== null && $this->start_time->isFuture();
    }

    public function activeRegistrationCount(): int
    {
        return (int) ($this->active_registrations_count ?? $this->activeRegistrations()->count());
    }

    public function remainingQuota(): ?int
    {
        if ($this->quota === null) {
            return null;
        }

        return max(0, $this->quota - $this->activeRegistrationCount());
    }

    public function hasAvailableQuota(): bool
    {
        $remaining = $this->remainingQuota();

        return $remaining === null || $remaining > 0;
    }

    public function isOpenForRsvp(): bool
    {
        return $this->status === EventStatus::Published
            && ! $this->hasEnded()
            && $this->hasAvailableQuota();
    }

    public function registrationFor(User $user): ?EventRegistration
    {
        return $this->registrations()->where('student_id', $user->id)->first();
    }

    /**
     * Base query for the admin events listing.
     */
    public static function adminListingQuery(): Builder
    {
        $query = static::query()->with('admin:id,name');
        $query->withCount('activeRegistrations');

        return $query->orderByDesc('start_time');
    }

    /**
     * Compute status summary metrics for the admin events listing.
     *
     * @return array{totalCount: int, publishedCount: int, draftCount: int, closedCount: int, cancelledCount: int}
     */
    public static function adminSummaryMetrics(): array
    {
        return [
            'totalCount' => static::count(),
            'publishedCount' => static::where('status', EventStatus::Published->value)->count(),
            'draftCount' => static::where('status', EventStatus::Draft->value)->count(),
            'closedCount' => static::where('status', EventStatus::Closed->value)->count(),
            'cancelledCount' => static::where('status', EventStatus::Cancelled->value)->count(),
        ];
    }

    /**
     * Load admin detail relations and participant status counts.
     */
    public function loadAdminDetailCounts(): static
    {
        return $this->load('admin:id,name,email')->loadCount([
            'registrations',
            'activeRegistrations',
            'registrations as confirmed_count' => fn ($q) => $q->where('status', EventRegistrationStatus::Registered->value),
            'registrations as attended_count' => fn ($q) => $q->where('status', EventRegistrationStatus::Attended->value),
            'registrations as cancelled_count' => fn ($q) => $q->where('status', EventRegistrationStatus::Cancelled->value),
        ]);
    }

    /**
     * Build the filtered participant registrations query for the admin detail view.
     */
    public function filteredRegistrations(Request $request): HasMany
    {
        $query = $this->registrations()
            ->with('student:id,name,email')
            ->latest('registered_at');

        if ($request->filled('rsvp_status')) {
            $query->withStatus($request->input('rsvp_status'));
        }

        if ($request->filled('q')) {
            $query->search($request->input('q'));
        }

        return $query;
    }

    /**
     * Build the filtered published events query for the student catalog.
     */
    public static function studentCatalogQuery(Request $request): Builder
    {
        $query = static::query()
            ->where('status', EventStatus::Published->value)
            ->withCount('activeRegistrations');

        if ($request->filled('q')) {
            $query->search($request->input('q'));
        }

        if ($request->input('availability') === 'upcoming') {
            $query->where('end_time', '>=', now());
        }

        return $query->orderBy('start_time');
    }

    /**
     * Compute published and upcoming event counts for the student catalog.
     *
     * @return array{publishedCount: int, upcomingCount: int}
     */
    public static function studentCatalogMetrics(): array
    {
        return [
            'publishedCount' => static::where('status', EventStatus::Published->value)->count(),
            'upcomingCount' => static::where('status', EventStatus::Published->value)
                ->where('end_time', '>=', now())
                ->count(),
        ];
    }

    /**
     * Return meeting_url only when its scheme is http or https.
     */
    public function safeMeetingUrl(): ?string
    {
        if (blank($this->meeting_url)) {
            return null;
        }

        $scheme = strtolower((string) parse_url($this->meeting_url, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https'], true) ? $this->meeting_url : null;
    }
}
