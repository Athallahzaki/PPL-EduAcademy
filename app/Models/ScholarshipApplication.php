<?php

namespace App\Models;

use App\Enums\ScholarshipApplicationStatus;
use Database\Factories\ScholarshipApplicationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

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
     * Build the filtered admin validation queue query.
     */
    public static function adminFiltered(Request $request): Builder
    {
        $query = static::query()
            ->with([
                'scholarship' => fn ($q) => $q->withTrashed(),
                'student:id,name,email',
                'reviewer:id,name',
            ]);

        if ($request->filled('q')) {
            $query->search($request->input('q'));
        }

        if ($request->filled('status')) {
            $query->withStatus($request->input('status'));
        }

        if ($request->filled('scholarship_id')) {
            $query->forScholarship($request->input('scholarship_id'));
        }

        return $query->latest('applied_at');
    }

    /**
     * Compute status summary counts for the admin validation queue.
     *
     * @return array{totalCount: int, pendingCount: int, approvedCount: int, rejectedCount: int}
     */
    public static function adminSummaryMetrics(): array
    {
        return [
            'totalCount' => static::count(),
            'pendingCount' => static::where('status', ScholarshipApplicationStatus::Pending->value)->count(),
            'approvedCount' => static::where('status', ScholarshipApplicationStatus::Approved->value)->count(),
            'rejectedCount' => static::where('status', ScholarshipApplicationStatus::Rejected->value)->count(),
        ];
    }

    /**
     * Load relations needed for the admin review detail page.
     */
    public function loadForAdminReview(): static
    {
        return $this->load([
            'scholarship' => fn ($q) => $q->withTrashed()->withCount('approvedApplications'),
            'student:id,name,email',
            'reviewer:id,name',
        ]);
    }

    /**
     * Validate this application as an admin, enforcing scholarship quota transactionally.
     * Returns false when approving would exceed the scholarship recipient quota.
     */
    public function validateByAdmin(User $admin, ScholarshipApplicationStatus $newStatus, ?string $adminNotes): bool
    {
        return DB::transaction(function () use ($admin, $newStatus, $adminNotes): bool {
            $scholarship = Scholarship::withTrashed()
                ->where('id', $this->scholarship_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($this->wouldExceedQuota($scholarship, $newStatus)) {
                return false;
            }

            $this->update([
                'status' => $newStatus,
                'admin_notes' => $adminNotes,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
            ]);

            return true;
        });
    }

    /**
     * Check whether transitioning to the target status would exceed the scholarship quota.
     */
    private function wouldExceedQuota(Scholarship $scholarship, ScholarshipApplicationStatus $newStatus): bool
    {
        if (
            $newStatus !== ScholarshipApplicationStatus::Approved
            || $this->status === ScholarshipApplicationStatus::Approved
        ) {
            return false;
        }

        $approvedCount = static::where('scholarship_id', $scholarship->id)
            ->where('status', ScholarshipApplicationStatus::Approved->value)
            ->count();

        return $approvedCount >= $scholarship->quota;
    }

    /**
     * Stream the uploaded requirement document from private storage.
     */
    public function downloadDocumentResponse(): StreamedResponse
    {
        $disk = Storage::disk('local');

        abort_unless($this->document_path && $disk->exists($this->document_path), 404);

        $this->loadMissing(['student:id,name', 'scholarship:id,title']);

        return $disk->download($this->document_path, $this->downloadFilename());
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
