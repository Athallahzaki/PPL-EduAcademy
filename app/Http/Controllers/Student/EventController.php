<?php

namespace App\Http\Controllers\Student;

use App\Enums\EventRegistrationStatus;
use App\Enums\EventStatus;
use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class EventController extends Controller
{
    /**
     * Display public events/webinars and the student's RSVP list.
     */
    public function index(Request $request): View
    {
        $student = $request->user();
        $tab = $request->string('tab')->toString();

        $myRegistrations = $student->eventRegistrations()
            ->with(['event' => fn ($q) => $q->withTrashed()])
            ->latest('registered_at')
            ->get();

        $registrationsByEvent = $myRegistrations->keyBy('event_id');
        $activeRsvpCount = $myRegistrations->filter(fn ($reg) => $reg->isActive())->count();

        $query = Event::query()
            ->where('status', EventStatus::Published->value)
            ->withCount('activeRegistrations');

        if ($request->filled('q')) {
            $query->search($request->input('q'));
        }

        if ($request->input('availability') === 'upcoming') {
            $query->where('end_time', '>=', now());
        }

        $events = $query->orderBy('start_time')->paginate(9)->withQueryString();

        $publishedCount = Event::where('status', EventStatus::Published->value)->count();
        $upcomingCount = Event::where('status', EventStatus::Published->value)
            ->where('end_time', '>=', now())
            ->count();

        return view('student.events.index', compact(
            'events',
            'myRegistrations',
            'registrationsByEvent',
            'activeRsvpCount',
            'publishedCount',
            'upcomingCount',
            'tab'
        ));
    }

    /**
     * Display event/webinar details and RSVP confirmation controls.
     */
    public function show(Request $request, Event $event): View
    {
        Gate::authorize('browse', $event);

        $event->load('admin:id,name')->loadCount('activeRegistrations');
        $registration = $event->registrationFor($request->user());

        return view('student.events.show', compact('event', 'registration'));
    }
}
