<?php

namespace App\Policies;

use App\Models\ScholarshipApplication;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ScholarshipApplicationPolicy
{
    /**
     * Determine whether the user can view the admin validation queue.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can view the scholarship application.
     */
    public function view(User $user, ScholarshipApplication $application): bool
    {
        return $user->isAdmin()
            || ($user->isStudent() && $application->student_id === $user->id);
    }

    /**
     * Determine whether the student can update/replace their pending application.
     */
    public function update(User $user, ScholarshipApplication $application): Response
    {
        if (! $user->isStudent() || $application->student_id !== $user->id) {
            return Response::deny();
        }

        if (! $application->isPending()) {
            return Response::deny('Validated applications can no longer be edited.');
        }

        if (! ($application->scholarship?->isOpen() ?? false)) {
            return Response::deny('The application deadline for this scholarship has passed.');
        }

        return Response::allow();
    }

    /**
     * Determine whether the student can withdraw their pending application.
     */
    public function delete(User $user, ScholarshipApplication $application): Response
    {
        if (! $user->isStudent() || $application->student_id !== $user->id) {
            return Response::deny();
        }

        if (! $application->isPending()) {
            return Response::deny('Validated applications cannot be withdrawn.');
        }

        return Response::allow();
    }

    /**
     * Determine whether the user can validate (approve/reject) an application.
     */
    public function validate(User $user, ScholarshipApplication $application): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can download the application requirement document.
     */
    public function downloadDocument(User $user, ScholarshipApplication $application): bool
    {
        return $user->isAdmin()
            || ($user->isStudent() && $application->student_id === $user->id);
    }
}
