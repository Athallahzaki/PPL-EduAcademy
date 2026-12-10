<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EventRegistrationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateEventRegistrationStatusRequest;
use App\Models\Event;
use App\Models\EventRegistration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class EventRegistrationController extends Controller
{
    /**
     * Update a participant's RSVP or attendance status.
     */
    public function update(
        UpdateEventRegistrationStatusRequest $request,
        Event $event,
        EventRegistration $registration
    ): RedirectResponse {
        abort_unless($registration->event_id === $event->id, 404);
        Gate::authorize('manageParticipants', $event);

        $newStatus = EventRegistrationStatus::from($request->validated('status'));
        $quotaReached = false;

        DB::transaction(function () use ($event, $registration, $newStatus, &$quotaReached) {
            $lockedEvent = Event::where('id', $event->id)->lockForUpdate()->firstOrFail();

            $becomingActive = in_array($newStatus, [
                EventRegistrationStatus::Registered,
                EventRegistrationStatus::Attended,
            ], true) && ! $registration->isActive();

            if ($becomingActive && $lockedEvent->quota !== null) {
                $activeCount = $lockedEvent->activeRegistrations()->count();

                if ($activeCount >= $lockedEvent->quota) {
                    $quotaReached = true;

                    return;
                }
            }

            $registration->update(['status' => $newStatus]);
        });

        if ($quotaReached) {
            return back()->withErrors(['status' => 'This event has reached full participant capacity.']);
        }

        return redirect()->route('admin.events.show', $event)
            ->with('success', "Participant status updated to {$newStatus->label()}.");
    }

    /**
     * Remove a participant registration from the event.
     */
    public function destroy(Event $event, EventRegistration $registration): RedirectResponse
    {
        abort_unless($registration->event_id === $event->id, 404);
        Gate::authorize('manageParticipants', $event);

        $registration->delete();

        return redirect()->route('admin.events.show', $event)
            ->with('success', 'Participant registration removed.');
    }
}
