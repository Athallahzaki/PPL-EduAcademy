<?php

namespace App\Policies;

use App\Models\AssignmentSubmission;
use App\Models\User;

class AssignmentSubmissionPolicy
{
    /**
     * Determine whether the user can download the submission file.
     * Allowed only for owning student or owning instructor. Admin forbidden.
     */
    public function download(User $user, AssignmentSubmission $submission): bool
    {
        $submission->loadMissing('assignment.module.course');
        $course = $submission->assignment?->module?->course;

        if (!$course) {
            return false;
        }

        // Owning student
        if ($user->id === $submission->student_id && $user->can('access', $course)) {
            return true;
        }

        // Owning instructor
        if ($user->can('manage', $course)) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the instructor can grade this submission.
     */
    public function grade(User $user, AssignmentSubmission $submission): bool
    {
        $submission->loadMissing('assignment.module.course');
        $course = $submission->assignment?->module?->course;

        return $course !== null && $user->can('manage', $course);
    }

    /**
     * Determine whether the instructor can reopen this submission.
     */
    public function reopen(User $user, AssignmentSubmission $submission): bool
    {
        return $this->grade($user, $submission);
    }
}
