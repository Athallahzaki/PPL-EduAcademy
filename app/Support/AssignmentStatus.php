<?php

namespace App\Support;

use App\Models\AssignmentSubmission;

class AssignmentStatus
{
    public function __construct(
        public readonly string $key, // 'todo', 'overdue', 'submitted', 'late', 'graded'
        public readonly string $label,
        public readonly string $badgeColor,
        public readonly ?AssignmentSubmission $submission = null,
    ) {}

    public function isGraded(): bool
    {
        return $this->key === 'graded';
    }

    public function isLate(): bool
    {
        return $this->key === 'late';
    }

    public function isOverdue(): bool
    {
        return $this->key === 'overdue';
    }

    public function isSubmitted(): bool
    {
        return in_array($this->key, ['submitted', 'late', 'graded'], true);
    }
}
