<?php

namespace App\Policies;

use App\Enums\ScholarshipStatus;
use App\Models\Scholarship;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ScholarshipPolicy
{
    /**
     * Determine whether the user can view any scholarships.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can view the scholarship.
     */
    public function view(User $user, Scholarship $scholarship): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can create scholarships.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can update the scholarship.
     */
    public function update(User $user, Scholarship $scholarship): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can delete the scholarship.
     */
    public function delete(User $user, Scholarship $scholarship): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can restore the scholarship.
     */
    public function restore(User $user, Scholarship $scholarship): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can permanently delete the scholarship.
     */
    public function forceDelete(User $user, Scholarship $scholarship): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether a student can browse/view the scholarship details.
     */
    public function browse(User $user, Scholarship $scholarship): Response
    {
        if (! $user->isStudent()) {
            return Response::denyAsNotFound();
        }

        $hasApplied = $scholarship->applications()->where('student_id', $user->id)->exists();

        if ($scholarship->status === ScholarshipStatus::Published || $hasApplied) {
            return Response::allow();
        }

        return Response::denyAsNotFound();
    }

    /**
     * Determine whether a student can apply to the scholarship.
     */
    public function apply(User $user, Scholarship $scholarship): Response
    {
        if (! $user->isStudent()) {
            return Response::deny('Only students can apply for scholarships.');
        }

        if ($scholarship->status !== ScholarshipStatus::Published) {
            return Response::denyAsNotFound();
        }

        if (! $scholarship->isOpen()) {
            return Response::deny('Registration for this scholarship is currently closed.');
        }

        if ($scholarship->applications()->where('student_id', $user->id)->exists()) {
            return Response::deny('You have already submitted an application for this scholarship.');
        }

        return Response::allow();
    }
}
