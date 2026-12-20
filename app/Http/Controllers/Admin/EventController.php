<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\StoreEventRequest;
use App\Http\Requests\Admin\UpdateEventRequest;
use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class EventController extends AdminResourceController
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Event::class);

        $filteredQuery = $this->applySoftDeletableFilters(Event::adminListingQuery(), $request);

        return view('admin.events.index', [
            'events' => $this->paginateWithQuery($filteredQuery),
            ...Event::adminSummaryMetrics(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Event::class);

        return view('admin.events.create');
    }

    public function store(StoreEventRequest $request): RedirectResponse
    {
        return $this->storeResource(
            Event::class,
            $request->validated(),
            $request,
            'admin.events.show',
            'Event created successfully.'
        );
    }

    public function show(Request $request, Event $event): View
    {
        Gate::authorize('view', $event);

        $event->loadAdminDetailCounts();
        $registrationsQuery = $event->filteredRegistrations($request);

        return view('admin.events.show', [
            'event' => $event,
            'registrations' => $this->paginateWithQuery($registrationsQuery, 15),
        ]);
    }

    public function edit(Event $event): View
    {
        Gate::authorize('update', $event);

        return view('admin.events.edit', compact('event'));
    }

    public function update(UpdateEventRequest $request, Event $event): RedirectResponse
    {
        return $this->updateResource(
            $event,
            $request->validated(),
            'admin.events.show',
            'Event updated successfully.'
        );
    }

    public function destroy(Event $event): RedirectResponse
    {
        return $this->deleteResource($event, 'admin.events.index', 'Event deleted successfully.');
    }

    public function restore(int|string $id): RedirectResponse
    {
        return $this->restoreResource(Event::class, $id, 'admin.events.index', 'Event restored successfully.');
    }
}
