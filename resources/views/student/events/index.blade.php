<x-layouts.app title="Events & Webinars">
    <div class="space-y-6">
        <x-page-header
            title="Events &amp; Webinars"
            description="Discover public webinars and academic events, and confirm your attendance (RSVP) for free."
        />

        <!-- View Chips -->
        <div class="flex flex-wrap items-center gap-2.5">
            <x-filter-chip
                :href="route('student.events.index', array_filter(['q' => request('q')]))"
                tone="indigo"
                :active="$tab !== 'rsvps' && ! request('availability')"
                :count="$publishedCount"
            >All Events</x-filter-chip>

            <x-filter-chip
                :href="route('student.events.index', array_filter(['availability' => 'upcoming', 'q' => request('q')]))"
                tone="emerald"
                dot
                :active="$tab !== 'rsvps' && request('availability') === 'upcoming'"
                :count="$upcomingCount"
            >Upcoming</x-filter-chip>

            <x-filter-chip
                :href="route('student.events.index', ['tab' => 'rsvps'])"
                tone="amber"
                dot
                :active="$tab === 'rsvps'"
                :count="$activeRsvpCount"
            >My RSVPs</x-filter-chip>
        </div>

        @if ($tab === 'rsvps')
            @if ($myRegistrations->isNotEmpty())
                <x-table>
                    <x-slot:headers>
                        <th scope="col" class="px-6 py-3.5">Event / Webinar</th>
                        <th scope="col" class="px-6 py-3.5">Schedule</th>
                        <th scope="col" class="px-6 py-3.5">Venue</th>
                        <th scope="col" class="px-6 py-3.5">RSVP Status</th>
                        <th scope="col" class="px-6 py-3.5 text-right">Actions</th>
                    </x-slot:headers>

                    @foreach ($myRegistrations as $registration)
                        <tr class="hover:bg-gray-50/75 transition-colors">
                            <td class="px-6 py-4">
                                <div class="font-semibold text-gray-900">
                                    @if ($registration->event && ! $registration->event->trashed())
                                        <a href="{{ route('student.events.show', $registration->event) }}" class="hover:text-indigo-600 transition-colors">
                                            {{ $registration->event->title }}
                                        </a>
                                    @else
                                        <span>{{ $registration->event?->title ?? 'Archived Event' }}</span>
                                    @endif
                                </div>
                                @if ($registration->event?->speaker)
                                    <p class="mt-0.5 text-xs text-gray-500">Speaker: {{ $registration->event->speaker }}</p>
                                @endif
                            </td>

                            <td class="px-6 py-4 whitespace-nowrap text-xs text-gray-600">
                                @if ($registration->event)
                                    <div class="font-medium text-gray-900">{{ $registration->event->start_time->format('M d, Y') }}</div>
                                    <div class="text-[11px] text-gray-400">{{ $registration->event->start_time->format('H:i') }} &ndash; {{ $registration->event->end_time->format('H:i') }}</div>
                                @else
                                    <span>-</span>
                                @endif
                            </td>

                            <td class="px-6 py-4 text-xs text-gray-600">
                                {{ $registration->event?->location ?: 'Online Webinar' }}
                            </td>

                            <td class="px-6 py-4 whitespace-nowrap">
                                <x-badge :variant="$registration->status->badgeColor()">
                                    {{ $registration->status->label() }}
                                </x-badge>
                            </td>

                            <x-table.actions>
                                @if ($registration->isActive() && $registration->event?->safeMeetingUrl())
                                    <x-row-action :href="$registration->event->safeMeetingUrl()" target="_blank" rel="noopener noreferrer" variant="success">
                                        Join Link
                                    </x-row-action>
                                @endif
                                @if ($registration->event && ! $registration->event->trashed())
                                    <x-row-action :href="route('student.events.show', $registration->event)" variant="primary">
                                        View
                                    </x-row-action>
                                @endif
                            </x-table.actions>
                        </tr>
                    @endforeach
                </x-table>
            @else
                <x-empty-state
                    title="No event RSVPs yet"
                    description="You have not confirmed attendance for any events or webinars yet. Browse upcoming events to reserve your seat."
                    icon="calendar"
                >
                    <x-button :href="route('student.events.index')" size="sm">
                        Browse Events
                    </x-button>
                </x-empty-state>
            @endif
        @else
            <x-filter-bar
                :action="route('student.events.index')"
                :active="request()->hasAny(['q', 'availability'])"
                cols="lg:grid-cols-3"
            >
                <x-search-field class="lg:col-span-2" label="Search" placeholder="Search by event title, speaker, or venue..." />

                <div>
                    <x-label for="availability" value="Schedule" />
                    <x-select id="availability" name="availability">
                        <option value="">All Published</option>
                        <option value="upcoming" @selected(request('availability') === 'upcoming')>Upcoming &amp; Ongoing</option>
                    </x-select>
                </div>
            </x-filter-bar>

            @if ($events->isNotEmpty())
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach ($events as $event)
                        @php
                            $myReg = $registrationsByEvent->get($event->id);
                        @endphp
                        <div class="group flex flex-col justify-between rounded-2xl border border-gray-200/80 bg-white p-6 shadow-xs hover:border-indigo-200 hover:shadow-md transition-all">
                            <div class="space-y-3">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    @if ($event->hasEnded())
                                        <x-badge variant="gray">Ended</x-badge>
                                    @elseif ($event->isOngoing())
                                        <x-badge variant="emerald">Live Now</x-badge>
                                    @else
                                        <x-badge variant="indigo">Upcoming</x-badge>
                                    @endif

                                    @if ($myReg && $myReg->isActive())
                                        <x-badge :variant="$myReg->status->badgeColor()">
                                            {{ $myReg->status->label() }}
                                        </x-badge>
                                    @endif
                                </div>

                                <h3 class="text-base font-bold text-gray-900 group-hover:text-indigo-600 transition-colors line-clamp-2">
                                    <a href="{{ route('student.events.show', $event) }}">
                                        {{ $event->title }}
                                    </a>
                                </h3>

                                @if ($event->speaker)
                                    <p class="text-xs font-medium text-indigo-600">Speaker: {{ $event->speaker }}</p>
                                @endif

                                @if ($event->description)
                                    <p class="text-xs text-gray-600 line-clamp-3 leading-relaxed">
                                        {{ $event->description }}
                                    </p>
                                @endif
                            </div>

                            <div class="mt-5 pt-4 border-t border-gray-100 space-y-3">
                                <div class="space-y-1 text-xs text-gray-500">
                                    <div class="flex items-center justify-between">
                                        <span>Date:</span>
                                        <strong class="text-gray-900">{{ $event->start_time->format('M d, Y H:i') }}</strong>
                                    </div>
                                    <div class="flex items-center justify-between">
                                        <span>Capacity:</span>
                                        @if ($event->quota)
                                            <strong class="text-gray-900">{{ number_format($event->remainingQuota()) }} / {{ number_format($event->quota) }} seats left</strong>
                                        @else
                                            <strong class="text-gray-900">Open (Free)</strong>
                                        @endif
                                    </div>
                                </div>

                                <x-button
                                    :href="route('student.events.show', $event)"
                                    :variant="($myReg && $myReg->isActive()) ? 'secondary' : 'primary'"
                                    class="w-full"
                                    size="sm"
                                >
                                    {{ ($myReg && $myReg->isActive()) ? 'View RSVP Details' : 'Register Free (RSVP)' }}
                                </x-button>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="mt-6">
                    {{ $events->links() }}
                </div>
            @else
                <x-empty-state
                    title="No events or webinars found"
                    description="No public events match your current filters. Try clearing your search or check back later."
                    icon="calendar"
                >
                    @if (request()->hasAny(['q', 'availability']))
                        <x-button :href="route('student.events.index')" size="sm">
                            Reset all filters
                        </x-button>
                    @endif
                </x-empty-state>
            @endif
        @endif
    </div>
</x-layouts.app>
