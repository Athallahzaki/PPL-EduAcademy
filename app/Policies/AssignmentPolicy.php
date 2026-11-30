<?php

namespace App\Policies;

use App\Enums\CourseStatus;
use App\Models\Assignment;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class AssignmentPolicy
{
    /**
     * Determine whether the instructor can manage the assignment.
     */
    public function manage(User $user, Assignment $assignment): bool
    {
        $assignment->loadMissing('module.course');

        return $assignment->module?->course !== null && $user->can('manage', $assignment->module->course);
    }

    /**
     * Determine whether the instructor can delete the assignment.
     * Deletion is forbidden if any submissions exist (A-09).
     */
    public function delete(User $user, Assignment $assignment): Response
    {
        if (!$this->manage($user, $assignment)) {
            return Response::deny();
        }

        if ($assignment->hasSubmissions()) {
            return Response::deny('Assignments with submissions cannot be deleted. Move it to draft instead.');
        }

        return Response::allow();
    }

    /**
     * Determine whether the student can view the assignment.
     * Non-enrolled or draft/hidden assignments return 404 (abort) per spec §4.
     */
    public function view(User $user, Assignment $assignment): bool
    {
        $assignment->loadMissing('module.course');

        $course = $assignment->module?->course;
        if (!$course) {
            abort(404);
        }

        // Student must have access to course and assignment + module must be published
        if (!$user->can('access', $course) || !$assignment->isVisibleToStudents()) {
            abort(404);
        }

        return true;
    }

    /**
     * Determine whether the student can submit an answer/file.
     */
    public function submit(User $user, Assignment $assignment): Response
    {
        $assignment->loadMissing('module.course');
        $course = $assignment->module?->course;

        // View authorization (access + visibility)
        if (!$this->view($user, $assignment)) {
            return Response::deny();
        }

        // Archived classes block new submissions (A-11)
        if ($course->status === CourseStatus::Archived) {
            return Response::deny('This class is archived.');
        }

        // Graded submissions are locked (A-05)
        $submission = $assignment->submissions()->where('student_id', $user->id)->first();
        if ($submission && $submission->isGraded()) {
            return Response::deny('This submission has been graded and is locked.');
        }

        return Response::allow();
    }
}
