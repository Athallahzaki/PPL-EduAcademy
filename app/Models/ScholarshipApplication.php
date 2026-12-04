<?php

namespace App\Models;

use App\Enums\ScholarshipApplicationStatus;
use Database\Factories\ScholarshipApplicationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ScholarshipApplication extends Model
{
    /** @use HasFactory<ScholarshipApplicationFactory> */
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'scholarship_id',
        'student_id',
        'document_path',
        'notes',
        'status',
        'admin_notes',
        'reviewed_by',
        'applied_at',
        'reviewed_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ScholarshipApplicationStatus::class,
            'applied_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * The scholarship program applied for.
     */
    public function scholarship(): BelongsTo
    {
        return $this->belongsTo(Scholarship::class);
    }

    /**
     * The student who submitted the application.
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    /**
     * The admin who validated the application.
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * Filter by application status.
     */
    public function scopeWithStatus(Builder $query, ScholarshipApplicationStatus|string|null $status): Builder
    {
        if (empty($status)) {
            return $query;
        }

        $value = $status instanceof ScholarshipApplicationStatus ? $status->value : $status;

        return $query->where('status', $value);
    }

    /**
     * Filter by scholarship ID.
     */
    public function scopeForScholarship(Builder $query, int|string|null $scholarshipId): Builder
    {
        if (empty($scholarshipId)) {
            return $query;
        }

        return $query->where('scholarship_id', $scholarshipId);
    }

    /**
     * Search by student name, student email, or scholarship title.
     */
    public function scopeSearch(Builder $query, ?string $q): Builder
    {
        if (blank($q)) {
            return $query;
        }

        $term = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim($q));

        return $query->where(function (Builder $sub) use ($term) {
            $sub->whereHas('student', function (Builder $studentQuery) use ($term) {
                $studentQuery->where('name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%");
            })->orWhereHas('scholarship', function (Builder $scholarshipQuery) use ($term) {
                $scholarshipQuery->where('title', 'like', "%{$term}%");
            });
        });
    }

    public function isPending(): bool
    {
        return $this->status === ScholarshipApplicationStatus::Pending;
    }

    public function isApproved(): bool
    {
        return $this->status === ScholarshipApplicationStatus::Approved;
    }

    public function isRejected(): bool
    {
        return $this->status === ScholarshipApplicationStatus::Rejected;
    }

    /**
     * Check if the student can still edit or withdraw this application.
     */
    public function canBeModifiedByStudent(): bool
    {
        return $this->isPending() && ($this->scholarship?->isOpen() ?? false);
    }

    /**
     * Generate a clean download filename for the requirement document.
     */
    public function downloadFilename(): string
    {
        $ext = pathinfo($this->document_path, PATHINFO_EXTENSION) ?: 'pdf';
        $studentSlug = Str::slug($this->student?->name ?? 'applicant');
        $scholarshipSlug = Str::slug($this->scholarship?->title ?? 'scholarship');

        return "scholarship-{$scholarshipSlug}-{$studentSlug}.{$ext}";
    }
}
