<?php

namespace App\Http\Controllers\Student;

use App\Enums\EventRegistrationStatus;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventRegistration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class EventRsvpController extends Controller
{
    /**
     * Confirm student RSVP for an event or webinar.
     */
    public function store(Request $request, Event $event): RedirectResponse
    {
        Gate::authorize('rsvp', $event);

        $quotaReached = false;

        DB::transaction(function () use ($request, $event, &$quotaReached) {
            $lockedEvent = Event::where('id', $event->id)->lockForUpdate()->firstOrFail();

            if ($lockedEvent->quota !== null) {
                $activeCount = $lockedEvent->activeRegistrations()->count();

                if ($activeCount >= $lockedEvent->quota) {
                    $quotaReached = true;

                    return;
                }
            }

            EventRegistration::updateOrCreate(
                [
                    'event_id' => $lockedEvent->id,
                    'student_id' => $request->user()->id,
                ],
                [
                    'status' => EventRegistrationStatus::Registered,
                    'registered_at' => now(),
                ]
            );
        });

        if ($quotaReached) {
            return redirect()->route('student.events.show', $event)
                ->withErrors(['rsvp' => 'This event has reached full participant capacity.']);
        }

        return redirect()->route('student.events.show', $event)
            ->with('success', 'Your RSVP has been confirmed.');
    }

    /**
     * Cancel student's active RSVP for an event or webinar.
     */
    public function destroy(Request $request, Event $event): RedirectResponse
    {
        Gate::authorize('cancelRsvp', $event);

        $registration = $event->registrationFor($request->user());

        if ($registration) {
            $registration->update([
                'status' => EventRegistrationStatus::Cancelled,
            ]);
        }

        return redirect()->route('student.events.show', $event)
            ->with('success', 'Your RSVP has been cancelled.');
    }
}
