<?php

namespace App\Models;

use App\Enums\ScholarshipApplicationStatus;
use App\Enums\ScholarshipStatus;
use Database\Factories\ScholarshipFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Scholarship extends Model
{
    /** @use HasFactory<ScholarshipFactory> */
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
        'requirements',
        'quota',
        'start_date',
        'deadline',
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
            'start_date' => 'date',
            'deadline' => 'date',
            'status' => ScholarshipStatus::class,
        ];
    }

    /**
     * The administrator who published the scholarship.
     */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    /**
     * All student applications submitted to this scholarship.
     */
    public function applications(): HasMany
    {
        return $this->hasMany(ScholarshipApplication::class);
    }

    /**
     * Approved applications for this scholarship.
     */
    public function approvedApplications(): HasMany
    {
        return $this->hasMany(ScholarshipApplication::class)
            ->where('status', ScholarshipApplicationStatus::Approved->value);
    }

    /**
     * Remaining recipient seats after accounting for approved applications.
     */
    public function remainingQuota(): int
    {
        $approvedCount = $this->approved_applications_count ?? $this->approvedApplications()->count();

        return max(0, $this->quota - $approvedCount);
    }

    /**
     * Check whether there are still recipient seats available.
     */
    public function hasAvailableQuota(): bool
    {
        return $this->remainingQuota() > 0;
    }

    /**
     * Retrieve a given student's application for this scholarship, if any.
     */
    public function applicationFor(User $user): ?ScholarshipApplication
    {
        return $this->applications()->where('student_id', $user->id)->first();
    }

    /**
     * Scope for published scholarships.
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', ScholarshipStatus::Published->value);
    }

    /**
     * Scope for active scholarships (published and deadline today or future).
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', ScholarshipStatus::Published->value)
            ->whereDate('deadline', '>=', today());
    }

    /**
     * Filter by status.
     */
    public function scopeWithStatus(Builder $query, ScholarshipStatus|string|null $status): Builder
    {
        if (empty($status)) {
            return $query;
        }

        $value = $status instanceof ScholarshipStatus ? $status->value : $status;

        return $query->where('status', $value);
    }

    /**
     * Search scholarships by title, requirements, or description.
     */
    public function scopeSearch(Builder $query, ?string $q): Builder
    {
        if (blank($q)) {
            return $query;
        }

        $term = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim($q));

        return $query->where(function (Builder $sub) use ($term) {
            $sub->where('title', 'like', "%{$term}%")
                ->orWhere('requirements', 'like', "%{$term}%")
                ->orWhere('description', 'like', "%{$term}%");
        });
    }

    /**
     * Check if the scholarship is currently open for applications.
     */
    public function isOpen(): bool
    {
        if ($this->status !== ScholarshipStatus::Published) {
            return false;
        }

        if ($this->start_date && $this->start_date->isFuture()) {
            return false;
        }

        return $this->deadline === null || $this->deadline->isFuture() || $this->deadline->isToday();
    }

    /**
     * Check if deadline has passed.
     */
    public function isExpired(): bool
    {
        return $this->deadline !== null && $this->deadline->isPast() && ! $this->deadline->isToday();
    }

    /**
     * Base query for the admin scholarship listing.
     */
    public static function adminListingQuery(): Builder
    {
        $query = static::query()->with('admin:id,name');

        return $query->latest('created_at');
    }

    /**
     * Compute status and quota summary metrics for the admin scholarship listing.
     *
     * @return array{totalCount: int, publishedCount: int, totalQuota: int, closedCount: int, draftCount: int}
     */
    public static function adminSummaryMetrics(): array
    {
        return [
            'totalCount' => static::count(),
            'publishedCount' => static::where('status', ScholarshipStatus::Published->value)->count(),
            'totalQuota' => (int) static::where('status', ScholarshipStatus::Published->value)->sum('quota'),
            'closedCount' => static::where('status', ScholarshipStatus::Closed->value)->count(),
            'draftCount' => static::where('status', ScholarshipStatus::Draft->value)->count(),
        ];
    }

    /**
     * Load admin detail relations and application status counts.
     */
    public function loadAdminDetailCounts(): static
    {
        return $this->load('admin:id,name,email')->loadCount([
            'applications',
            'approvedApplications',
            'applications as pending_applications_count' => fn ($q) => $q->where('status', ScholarshipApplicationStatus::Pending->value),
            'applications as rejected_applications_count' => fn ($q) => $q->where('status', ScholarshipApplicationStatus::Rejected->value),
        ]);
    }

    /**
     * Calculate days remaining until deadline.
     */
    public function daysRemaining(): int
    {
        if ($this->isExpired()) {
            return 0;
        }

        return (int) today()->diffInDays($this->deadline, false);
    }
}
