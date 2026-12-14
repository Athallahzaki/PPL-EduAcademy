<x-layouts.app :title="$event->title">
    <div class="mx-auto max-w-6xl space-y-6">
        <!-- Header & Actions -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-3">
                <a
                    href="{{ route('admin.events.index') }}"
                    class="rounded-xl border border-gray-200 bg-white p-2 text-gray-500 hover:bg-gray-50 hover:text-gray-900 transition-colors shadow-xs"
                    title="Back to events list"
                >
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                    </svg>
                </a>
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-2xl font-bold tracking-tight text-gray-900">{{ $event->title }}</h1>
                        @if ($event->trashed())
                            <x-badge variant="red">Deleted</x-badge>
                        @else
                            <x-badge :variant="$event->status->badgeColor()" size="lg">
                                {{ $event->status->label() }}
                            </x-badge>
                        @endif
                    </div>
                    <p class="mt-1 text-xs text-gray-500">
                        Published by <span class="font-medium text-gray-700">{{ $event->admin?->name ?? 'System Admin' }}</span>
                        &bull; {{ $event->start_time->format('M d, Y H:i') }} &ndash; {{ $event->end_time->format('H:i') }}
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2.5">
                @if (! $event->trashed())
                    <x-button :href="route('admin.events.edit', $event)" variant="secondary">Edit</x-button>

                    <form
                        method="POST"
                        action="{{ route('admin.events.destroy', $event) }}"
                        onsubmit="return confirm('Are you sure you want to delete this event?');"
                    >
                        @csrf
                        @method('DELETE')
                        <x-button type="submit" variant="danger">Delete</x-button>
                    </form>
                @else
                    <form method="POST" action="{{ route('admin.events.restore', $event->id) }}">
                        @csrf
                        <x-button type="submit" variant="success">Restore Event</x-button>
                    </form>
                @endif
            </div>
        </div>

        <x-input-error :messages="$errors->get('status')" />

        <!-- Stat Cards -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <x-stat-card
                title="Active RSVPs"
                :value="$event->active_registrations_count . ($event->quota ? ' / ' . number_format($event->quota) : '')"
                icon="users"
                variant="indigo"
                :description="$event->quota ? ($event->remainingQuota() . ' seats remaining') : 'Unlimited capacity'"
            />
            <x-stat-card
                title="Attended"
                :value="$event->attended_count ?? 0"
                icon="clipboard-check"
                variant="emerald"
                :description="'Confirmed: ' . ($event->confirmed_count ?? 0) . ' • Cancelled: ' . ($event->cancelled_count ?? 0)"
            />
            <x-stat-card
                title="Speaker &amp; Venue"
                :value="$event->speaker ?: 'TBA'"
                icon="calendar"
                variant="sky"
                :description="$event->location ?: 'Online Webinar'"
            />
        </div>

        <!-- Event Details -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <div class="lg:col-span-2">
                <x-card>
                    <x-slot:header>
                        <h2 class="text-sm font-bold uppercase tracking-wider text-gray-900">Event Description</h2>
                    </x-slot:header>
                    <div class="text-sm text-gray-700 leading-relaxed whitespace-pre-line">
                        {{ $event->description ?: 'No description provided for this event.' }}
                    </div>
                </x-card>
            </div>

            <x-card>
                <x-slot:header>
                    <h2 class="text-sm font-bold uppercase tracking-wider text-gray-900">Session Details</h2>
                </x-slot:header>
                <div class="space-y-3 text-xs">
                    <div class="flex items-center justify-between py-1 border-b border-gray-50">
                        <span class="text-gray-500">Starts:</span>
                        <span class="font-medium text-gray-900">{{ $event->start_time->format('M d, Y H:i') }}</span>
                    </div>
                    <div class="flex items-center justify-between py-1 border-b border-gray-50">
                        <span class="text-gray-500">Ends:</span>
                        <span class="font-medium text-gray-900">{{ $event->end_time->format('M d, Y H:i') }}</span>
                    </div>
                    <div class="flex items-center justify-between py-1 border-b border-gray-50">
                        <span class="text-gray-500">Location:</span>
                        <span class="font-medium text-gray-900">{{ $event->location ?: 'Online' }}</span>
                    </div>
                    @if ($event->safeMeetingUrl())
                        <div class="pt-2">
                            <a
                                href="{{ $event->safeMeetingUrl() }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex w-full items-center justify-center rounded-xl bg-indigo-50 px-3 py-2 text-xs font-semibold text-indigo-700 hover:bg-indigo-100 transition-colors"
                            >
                                Open Meeting Link &nearr;
                            </a>
                        </div>
                    @endif
                </div>
            </x-card>
        </div>

        <!-- Participant RSVP Management -->
        <div class="space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 class="text-lg font-bold text-gray-900">Participant Management (RSVP)</h2>
                    <p class="text-xs text-gray-500">Review registered students, mark attendance, or cancel registrations.</p>
                </div>
            </div>

            <x-filter-bar
                :action="route('admin.events.show', $event)"
                :active="request()->hasAny(['q', 'rsvp_status'])"
                cols="lg:grid-cols-3"
            >
                <x-search-field class="lg:col-span-2" label="Search Participants" placeholder="Search by student name or email..." />

                <div>
                    <x-label for="rsvp_status" value="RSVP Status" />
                    <x-select id="rsvp_status" name="rsvp_status">
                        <option value="">All Statuses</option>
                        <option value="registered" @selected(request('rsvp_status') === 'registered')>Confirmed</option>
                        <option value="attended" @selected(request('rsvp_status') === 'attended')>Attended</option>
                        <option value="cancelled" @selected(request('rsvp_status') === 'cancelled')>Cancelled</option>
                    </x-select>
                </div>
            </x-filter-bar>

            <x-table>
                <x-slot:headers>
                    <th scope="col" class="px-6 py-3.5">Participant</th>
                    <th scope="col" class="px-6 py-3.5">Registered At</th>
                    <th scope="col" class="px-6 py-3.5">Status</th>
                    <th scope="col" class="px-6 py-3.5 text-right">Actions</th>
                </x-slot:headers>

                @forelse ($registrations as $registration)
                    <tr class="hover:bg-gray-50/75 transition-colors">
                        <td class="px-6 py-4">
                            <div class="font-semibold text-gray-900">{{ $registration->student?->name ?? 'Unknown Student' }}</div>
                            <div class="text-xs text-gray-500">{{ $registration->student?->email }}</div>
                        </td>

                        <td class="px-6 py-4 whitespace-nowrap text-xs text-gray-600">
                            {{ $registration->registered_at->format('M d, Y H:i') }}
                        </td>

                        <td class="px-6 py-4 whitespace-nowrap">
                            <x-badge :variant="$registration->status->badgeColor()">
                                {{ $registration->status->label() }}
                            </x-badge>
                        </td>

                        <x-table.actions>
                            @if ($registration->status !== \App\Enums\EventRegistrationStatus::Attended)
                                <x-row-action
                                    :action="route('admin.events.registrations.update', [$event, $registration])"
                                    method="PATCH"
                                    :fields="['status' => 'attended']"
                                    variant="primary"
                                >Mark Attended</x-row-action>
                            @endif

                            @if ($registration->status !== \App\Enums\EventRegistrationStatus::Registered)
                                <x-row-action
                                    :action="route('admin.events.registrations.update', [$event, $registration])"
                                    method="PATCH"
                                    :fields="['status' => 'registered']"
                                    variant="success"
                                >Confirm</x-row-action>
                            @endif

                            @if ($registration->status !== \App\Enums\EventRegistrationStatus::Cancelled)
                                <x-row-action
                                    :action="route('admin.events.registrations.update', [$event, $registration])"
                                    method="PATCH"
                                    :fields="['status' => 'cancelled']"
                                    variant="muted"
                                >Cancel</x-row-action>
                            @endif

                            <x-row-action
                                :action="route('admin.events.registrations.destroy', [$event, $registration])"
                                method="DELETE"
                                variant="danger"
                                confirm="Remove this participant registration permanently?"
                            >Remove</x-row-action>
                        </x-table.actions>
                    </tr>
                @empty
                    <x-table.empty colspan="4" message="No participants registered yet." description="Students who confirm their RSVP will appear here." />
                @endforelse
            </x-table>

            <div class="mt-4">
                {{ $registrations->links() }}
            </div>
        </div>
    </div>
</x-layouts.app>
