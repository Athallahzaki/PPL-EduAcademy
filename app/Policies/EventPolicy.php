<?php

namespace App\Policies;

use App\Enums\EventRegistrationStatus;
use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class EventPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, Event $event): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Event $event): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Event $event): bool
    {
        return $user->isAdmin();
    }

    public function restore(User $user, Event $event): bool
    {
        return $user->isAdmin();
    }

    public function forceDelete(User $user, Event $event): bool
    {
        return $user->isAdmin();
    }

    public function manageParticipants(User $user, Event $event): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether a student can browse/view the public event details.
     */
    public function browse(User $user, Event $event): Response
    {
        if (! $user->isStudent()) {
            return Response::denyAsNotFound();
        }

        $hasRegistered = $event->registrations()
            ->where('student_id', $user->id)
            ->exists();

        if ($event->status === EventStatus::Published || $hasRegistered) {
            return Response::allow();
        }

        return Response::denyAsNotFound();
    }

    /**
     * Determine whether a student can confirm RSVP for this event.
     */
    public function rsvp(User $user, Event $event): Response
    {
        if (! $user->isStudent()) {
            return Response::deny('Only students can register for events.');
        }

        if ($event->status !== EventStatus::Published) {
            return Response::denyAsNotFound();
        }

        if ($event->hasEnded()) {
            return Response::deny('Registration for this event has already ended.');
        }

        $existing = $event->registrationFor($user);

        if ($existing && $existing->isActive()) {
            return Response::deny('You have already confirmed your RSVP for this event.');
        }

        if (! $event->hasAvailableQuota()) {
            return Response::deny('This event has reached full participant capacity.');
        }

        return Response::allow();
    }

    /**
     * Determine whether a student can cancel their active RSVP.
     */
    public function cancelRsvp(User $user, Event $event): Response
    {
        if (! $user->isStudent()) {
            return Response::deny('Only students can cancel event registrations.');
        }

        if ($event->hasEnded()) {
            return Response::deny('Cannot cancel RSVP after the event has ended.');
        }

        $existing = $event->registrationFor($user);

        if (! $existing || $existing->status !== EventRegistrationStatus::Registered) {
            return Response::deny('You do not have an active RSVP to cancel.');
        }

        return Response::allow();
    }
}
