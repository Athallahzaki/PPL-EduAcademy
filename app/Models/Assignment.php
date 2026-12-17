<?php

namespace App\Models;

use App\Enums\SubmissionType;
use App\Support\AssignmentStatus;
use Database\Factories\AssignmentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Assignment extends Model
{
    /** @use HasFactory<AssignmentFactory> */
    use HasFactory;

    /**
     * Mass assignable attributes.
     * Note: module_id and is_published MUST NOT be mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'instructions',
        'submission_type',
        'due_at',
        'max_score',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'submission_type' => SubmissionType::class,
            'due_at' => 'datetime',
            'max_score' => 'integer',
            'is_published' => 'boolean',
        ];
    }

    /**
     * Module that owns the assignment.
     */
    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }

    /**
     * Submissions made for this assignment.
     */
    public function submissions(): HasMany
    {
        return $this->hasMany(AssignmentSubmission::class);
    }

    /**
     * Scope for published assignments.
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    /**
     * Scope for assignments visible inside a specific course (published module & assignment).
     */
    public function scopeVisibleInCourse(Builder $query): Builder
    {
        return $query->where('assignments.is_published', true)
            ->whereHas('module', fn (Builder $q) => $q->where('modules.is_published', true));
    }

    /**
     * Scope for assignments filtered by student completion status.
     */
    public function scopeFilterForStudent(Builder $query, User $student, string $filter): Builder
    {
        $forStudent = fn (Builder $q) => $q->where('student_id', $student->id);

        return match ($filter) {
            'todo' => $query->whereDoesntHave('submissions', $forStudent)->where('due_at', '>=', now()),
            'overdue' => $query->whereDoesntHave('submissions', $forStudent)->where('due_at', '<', now()),
            'submitted' => $query->whereHas('submissions', fn (Builder $q) => $forStudent($q)->whereNull('graded_at')),
            'graded' => $query->whereHas('submissions', fn (Builder $q) => $forStudent($q)->whereNotNull('graded_at')),
            default => $query,
        };
    }

    /**
     * Scope for assignments visible to a specific student.
     * Assignment published, parent module published, and course enrolled.
     */
    public function scopeVisibleToStudent(Builder $query, User $student): Builder
    {
        return $query->where('assignments.is_published', true)
            ->whereHas('module', function ($q) use ($student) {
                $q->where('modules.is_published', true)
                    ->whereHas('course', function ($cq) use ($student) {
                        $cq->whereNull('deleted_at')
                            ->whereHas('enrollments', function ($eq) use ($student) {
                                $eq->where('student_id', $student->id);
                            });
                    });
            });
    }

    /**
     * Determine whether this assignment belongs to the given course.
     */
    public function belongsToCourse(Course $course): bool
    {
        return $this->module?->course_id === $course->id;
    }

    /**
     * Update assignment publication state.
     */
    public function setPublished(bool $published): void
    {
        $this->is_published = $published;
        $this->save();
    }

    /**
     * Determine if due date has passed.
     */
    public function isPastDue(): bool
    {
        return $this->due_at->isPast();
    }

    /**
     * Determine if this assignment has received any submissions.
     */
    public function hasSubmissions(): bool
    {
        return $this->submissions()->exists();
    }

    /**
     * Determine if assignment is visible to students.
     */
    public function isVisibleToStudents(): bool
    {
        return $this->is_published && ($this->module?->is_published ?? false);
    }

    /**
     * Compute the submission status for a student.
     */
    public function statusFor(User $student): AssignmentStatus
    {
        $submission = $this->relationLoaded('submissions')
            ? $this->submissions->firstWhere('student_id', $student->id)
            : $this->submissions()->where('student_id', $student->id)->first();

        if ($submission === null) {
            if ($this->isPastDue()) {
                return new AssignmentStatus('overdue', 'Overdue', 'rose');
            }

            return new AssignmentStatus('todo', 'To do', 'amber');
        }

        if ($submission->isGraded()) {
            return new AssignmentStatus('graded', "Graded ({$submission->score}/{$this->max_score})", 'emerald', $submission);
        }

        if ($submission->isLate()) {
            return new AssignmentStatus('late', 'Submitted late', 'orange', $submission);
        }

        return new AssignmentStatus('submitted', 'Submitted', 'indigo', $submission);
    }
}
