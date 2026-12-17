<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventRegistration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class EventController extends Controller
{
    public function index(Request $request): View
    {
        $myRegistrations = EventRegistration::forStudent($request->user());
        $events = Event::studentCatalogQuery($request)->paginate(9);

        return view('student.events.index', [
            'events' => $events->withQueryString(),
            'myRegistrations' => $myRegistrations,
            'registrationsByEvent' => $myRegistrations->keyBy('event_id'),
            'activeRsvpCount' => $myRegistrations->filter(fn ($reg) => $reg->isActive())->count(),
            'tab' => $request->string('tab')->toString(),
            ...Event::studentCatalogMetrics(),
        ]);
    }

    public function show(Request $request, Event $event): View
    {
        Gate::authorize('browse', $event);

        $event->load('admin:id,name');
        $event->loadCount('activeRegistrations');
        $registration = $event->registrationFor($request->user());

        return view('student.events.show', compact('event', 'registration'));
    }
}
