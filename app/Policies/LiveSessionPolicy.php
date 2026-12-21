<?php

namespace App\Policies;

use App\Models\Course;
use App\Models\LiveSession;
use App\Models\User;

class LiveSessionPolicy
{
    public function viewAny(User $user, Course $course): bool
    {
        if ($user->isAdmin() || $course->instructor_id === $user->id) {
            return true;
        }

        return $course->enrollments()->where('student_id', $user->id)->exists();
    }

    public function create(User $user, Course $course): bool
    {
        return $course->instructor_id === $user->id;
    }

    public function update(User $user, LiveSession $liveSession): bool
    {
        return $liveSession->course->instructor_id === $user->id;
    }

    public function delete(User $user, LiveSession $liveSession): bool
    {
        return $liveSession->course->instructor_id === $user->id;
    }
}