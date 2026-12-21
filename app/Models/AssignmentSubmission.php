<?php

namespace App\Models;

use Database\Factories\AssignmentSubmissionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssignmentSubmission extends Model
{
    /** @use HasFactory<AssignmentSubmissionFactory> */
    use HasFactory;

    /**
     * Mass assignable attributes.
     *
     * @var list<string>
     */
    protected $fillable = [
        'assignment_id',
        'student_id',
        'file_path',
        'original_filename',
        'answer_text',
        'submitted_at',
        'score',
        'feedback',
        'graded_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'graded_at' => 'datetime',
            'score' => 'integer',
        ];
    }

    /**
     * Assignment for which this submission was made.
     */
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    /**
     * Student who made this submission.
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id')->withTrashed();
    }

    /**
     * Determine if submission was received after due date.
     */
    public function isLate(): bool
    {
        return $this->submitted_at->gt($this->assignment->due_at);
    }

    /**
     * Determine if submission has been graded.
     */
    public function isGraded(): bool
    {
        return $this->graded_at !== null;
    }

    /**
     * Determine if a file attachment was submitted.
     */
    public function hasFile(): bool
    {
        return !empty($this->file_path);
    }

    /**
     * Determine whether this submission belongs to the given assignment and course.
     */
    public function belongsToCourseAssignment(Course $course, Assignment $assignment): bool
    {
        return $this->assignment_id === $assignment->id
            && $assignment->belongsToCourse($course);
    }

    /**
     * Record score and feedback and mark the submission as graded.
     */
    public function markAsGraded(int $score, ?string $feedback): void
    {
        $this->forceFill([
            'score' => $score,
            'feedback' => $feedback,
            'graded_at' => now(),
        ])->save();
    }

    /**
     * Clear grading fields so the student can revise and resubmit.
     */
    public function reopen(): void
    {
        $this->forceFill([
            'score' => null,
            'feedback' => null,
            'graded_at' => null,
        ])->save();
    }
}
