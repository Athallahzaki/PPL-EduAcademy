<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EventRegistrationStatus;
use App\Enums\EventStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreEventRequest;
use App\Http\Requests\Admin\UpdateEventRequest;
use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class EventController extends Controller
{
    /**
     * Display a listing of public events and webinars.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Event::class);

        $query = Event::query()
            ->with('admin:id,name')
            ->withCount('activeRegistrations');

        if ($request->boolean('trashed')) {
            $query->onlyTrashed();
        }

        if ($request->filled('q')) {
            $query->search($request->input('q'));
        }

        if ($request->filled('status')) {
            $query->withStatus($request->input('status'));
        }

        $events = $query->orderByDesc('start_time')->paginate(10)->withQueryString();

        $totalCount = Event::count();
        $publishedCount = Event::where('status', EventStatus::Published->value)->count();
        $draftCount = Event::where('status', EventStatus::Draft->value)->count();
        $closedCount = Event::where('status', EventStatus::Closed->value)->count();
        $cancelledCount = Event::where('status', EventStatus::Cancelled->value)->count();

        return view('admin.events.index', compact(
            'events',
            'totalCount',
            'publishedCount',
            'draftCount',
            'closedCount',
            'cancelledCount'
        ));
    }

    /**
     * Show the form for creating a new event.
     */
    public function create(): View
    {
        Gate::authorize('create', Event::class);

        return view('admin.events.create');
    }

    /**
     * Store a newly created event in storage.
     */
    public function store(StoreEventRequest $request): RedirectResponse
    {
        Gate::authorize('create', Event::class);

        $event = Event::create([
            ...$request->validated(),
            'admin_id' => $request->user()->id,
        ]);

        return redirect()->route('admin.events.show', $event)
            ->with('success', 'Event created successfully.');
    }

    /**
     * Display the specified event and manage its RSVP participants.
     */
    public function show(Request $request, Event $event): View
    {
        Gate::authorize('view', $event);

        $event->load('admin:id,name,email')->loadCount([
            'registrations',
            'activeRegistrations',
            'registrations as confirmed_count' => fn ($q) => $q->where('status', EventRegistrationStatus::Registered->value),
            'registrations as attended_count' => fn ($q) => $q->where('status', EventRegistrationStatus::Attended->value),
            'registrations as cancelled_count' => fn ($q) => $q->where('status', EventRegistrationStatus::Cancelled->value),
        ]);

        $registrationsQuery = $event->registrations()
            ->with('student:id,name,email')
            ->latest('registered_at');

        if ($request->filled('rsvp_status')) {
            $registrationsQuery->withStatus($request->input('rsvp_status'));
        }

        if ($request->filled('q')) {
            $registrationsQuery->search($request->input('q'));
        }

        $registrations = $registrationsQuery->paginate(15)->withQueryString();

        return view('admin.events.show', compact('event', 'registrations'));
    }

    /**
     * Show the form for editing the specified event.
     */
    public function edit(Event $event): View
    {
        Gate::authorize('update', $event);

        return view('admin.events.edit', compact('event'));
    }

    /**
     * Update the specified event in storage.
     */
    public function update(UpdateEventRequest $request, Event $event): RedirectResponse
    {
        Gate::authorize('update', $event);

        $event->update($request->validated());

        return redirect()->route('admin.events.show', $event)
            ->with('success', 'Event updated successfully.');
    }

    /**
     * Soft delete the specified event.
     */
    public function destroy(Event $event): RedirectResponse
    {
        Gate::authorize('delete', $event);

        $event->delete();

        return redirect()->route('admin.events.index')
            ->with('success', 'Event deleted successfully.');
    }

    /**
     * Restore a soft-deleted event.
     */
    public function restore(int|string $id): RedirectResponse
    {
        $event = Event::onlyTrashed()->findOrFail($id);

        Gate::authorize('restore', $event);

        $event->restore();

        return redirect()->route('admin.events.index')
            ->with('success', 'Event restored successfully.');
    }
}
