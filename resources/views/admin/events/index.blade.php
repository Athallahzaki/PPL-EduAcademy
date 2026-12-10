<x-layouts.app title="Events & Webinars">
    <div class="space-y-6">
        <x-page-header title="Events &amp; Webinars" description="Publish public webinars, seminars, and manage participant RSVP registrations.">
            <x-slot:actions>
                <x-button :href="route('admin.events.create')">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    Create Event
                </x-button>
            </x-slot:actions>
        </x-page-header>

        <!-- Status Chips -->
        <div class="flex flex-wrap items-center gap-2.5">
            <x-filter-chip
                :href="route('admin.events.index', array_filter(['q' => request('q')]))"
                tone="indigo"
                :active="! request('status') && ! request()->boolean('trashed')"
                :count="$totalCount"
            >All</x-filter-chip>

            <x-filter-chip
                :href="route('admin.events.index', array_filter(['status' => 'published', 'q' => request('q')]))"
                tone="emerald"
                dot
                :active="request('status') === 'published'"
                :count="$publishedCount"
            >Published</x-filter-chip>

            <x-filter-chip
                :href="route('admin.events.index', array_filter(['status' => 'draft', 'q' => request('q')]))"
                tone="gray"
                dot
                :active="request('status') === 'draft'"
                :count="$draftCount"
            >Draft</x-filter-chip>

            <x-filter-chip
                :href="route('admin.events.index', array_filter(['status' => 'closed', 'q' => request('q')]))"
                tone="rose"
                dot
                :active="request('status') === 'closed'"
                :count="$closedCount"
            >Closed</x-filter-chip>

            <x-filter-chip
                :href="route('admin.events.index', array_filter(['status' => 'cancelled', 'q' => request('q')]))"
                tone="rose"
                dot
                :active="request('status') === 'cancelled'"
                :count="$cancelledCount"
            >Cancelled</x-filter-chip>
        </div>

        <!-- Filter Bar -->
        <x-filter-bar
            :action="route('admin.events.index')"
            :active="request()->hasAny(['q', 'status', 'trashed'])"
            cols="lg:grid-cols-4"
        >
            <x-search-field class="lg:col-span-2" label="Search" placeholder="Search by title, speaker, or location..." />

            <div>
                <x-label for="status" value="Status" />
                <x-select id="status" name="status">
                    <option value="">All Statuses</option>
                    <option value="published" @selected(request('status') === 'published')>Published</option>
                    <option value="draft" @selected(request('status') === 'draft')>Draft</option>
                    <option value="closed" @selected(request('status') === 'closed')>Closed</option>
                    <option value="cancelled" @selected(request('status') === 'cancelled')>Cancelled</option>
                </x-select>
            </div>

            <x-filter-toggle name="trashed" label="Show deleted" :checked="request()->boolean('trashed')" />
        </x-filter-bar>

        <!-- Events Table -->
        <x-table>
            <x-slot:headers>
                <th scope="col" class="px-6 py-3.5">Event / Webinar</th>
                <th scope="col" class="px-6 py-3.5">Schedule</th>
                <th scope="col" class="px-6 py-3.5">Location</th>
                <th scope="col" class="px-6 py-3.5">RSVPs</th>
                <th scope="col" class="px-6 py-3.5">Status</th>
                <th scope="col" class="px-6 py-3.5 text-right">Actions</th>
            </x-slot:headers>

            @forelse ($events as $event)
                <tr class="hover:bg-gray-50/75 transition-colors {{ $event->trashed() ? 'bg-gray-50/50 opacity-75' : '' }}">
                    <td class="px-6 py-4">
                        <div class="min-w-0">
                            <a href="{{ route('admin.events.show', $event) }}" class="font-semibold text-gray-900 hover:text-indigo-600 transition-colors">
                                {{ $event->title }}
                            </a>
                            @if ($event->speaker)
                                <p class="mt-0.5 text-xs text-gray-500">Speaker: {{ $event->speaker }}</p>
                            @endif
                        </div>
                    </td>

                    <td class="px-6 py-4 whitespace-nowrap text-xs text-gray-600">
                        <div class="font-medium text-gray-900">{{ $event->start_time->format('M d, Y') }}</div>
                        <div class="mt-0.5 text-[11px] text-gray-400">
                            {{ $event->start_time->format('H:i') }} &ndash; {{ $event->end_time->format('H:i') }}
                        </div>
                    </td>

                    <td class="px-6 py-4 text-xs text-gray-600 max-w-xs">
                        <div class="truncate">{{ $event->location ?: 'Online Webinar' }}</div>
                    </td>

                    <td class="px-6 py-4 whitespace-nowrap text-xs font-semibold text-gray-900">
                        {{ $event->active_registrations_count }}
                        @if ($event->quota)
                            <span class="font-normal text-gray-500">/ {{ number_format($event->quota) }} seats</span>
                        @else
                            <span class="font-normal text-gray-500">participants</span>
                        @endif
                    </td>

                    <td class="px-6 py-4 whitespace-nowrap">
                        @if ($event->trashed())
                            <x-badge variant="red">Deleted</x-badge>
                        @else
                            <x-badge :variant="$event->status->badgeColor()">
                                {{ $event->status->label() }}
                            </x-badge>
                        @endif
                    </td>

                    <x-table.actions>
                        @if ($event->trashed())
                            <x-row-action :action="route('admin.events.restore', $event->id)" variant="success">Restore</x-row-action>
                        @else
                            <x-row-action :href="route('admin.events.show', $event)" variant="primary">View</x-row-action>
                            <x-row-action :href="route('admin.events.edit', $event)">Edit</x-row-action>
                            <x-row-action
                                :action="route('admin.events.destroy', $event)"
                                method="DELETE"
                                variant="danger"
                                confirm="Delete this event? It can be restored later by showing deleted items."
                            >Delete</x-row-action>
                        @endif
                    </x-table.actions>
                </tr>
            @empty
                <x-table.empty colspan="6" message="No events found." description="Create a public event or adjust your search and filters." />
            @endforelse
        </x-table>

        <div class="mt-4">
            {{ $events->links() }}
        </div>
    </div>
</x-layouts.app>
