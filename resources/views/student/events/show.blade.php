<x-layouts.app :title="$event->title">
    <div class="mx-auto max-w-5xl space-y-6">
        <!-- Back Navigation -->
        <div class="flex items-center justify-between">
            <a
                href="{{ route('student.events.index') }}"
                class="inline-flex items-center gap-1.5 text-xs font-semibold text-gray-500 hover:text-gray-900 transition-colors"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                </svg>
                Back to Events &amp; Webinars
            </a>

            <a
                href="{{ route('student.events.index', ['tab' => 'rsvps']) }}"
                class="text-xs font-semibold text-indigo-600 hover:text-indigo-700"
            >
                View My RSVPs &rarr;
            </a>
        </div>

        <!-- Event Header -->
        <div class="rounded-2xl border border-gray-200/80 bg-white p-6 sm:p-8 shadow-xs">
            <div class="flex flex-wrap items-center gap-2.5 mb-3">
                @if ($event->status !== \App\Enums\EventStatus::Published)
                    <x-badge :variant="$event->status->badgeColor()">{{ $event->status->label() }}</x-badge>
                @elseif ($event->hasEnded())
                    <x-badge variant="gray">Ended</x-badge>
                @elseif ($event->isOngoing())
                    <x-badge variant="emerald">Live Now</x-badge>
                @else
                    <x-badge variant="indigo">Upcoming Event</x-badge>
                @endif

                @if ($registration)
                    <x-badge :variant="$registration->status->badgeColor()">
                        RSVP: {{ $registration->status->label() }}
                    </x-badge>
                @endif
            </div>

            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-gray-900">
                {{ $event->title }}
            </h1>

            <div class="mt-4 flex flex-wrap items-center gap-x-6 gap-y-2 text-xs text-gray-500">
                @if ($event->speaker)
                    <span>Speaker: <strong class="text-gray-900">{{ $event->speaker }}</strong></span>
                @endif
                <span>Starts: <strong class="text-gray-900">{{ $event->start_time->format('M d, Y H:i') }}</strong></span>
                <span>Ends: <strong class="text-gray-900">{{ $event->end_time->format('M d, Y H:i') }}</strong></span>
                <span>Venue: <strong class="text-gray-900">{{ $event->location ?: 'Online Webinar' }}</strong></span>
            </div>
        </div>

        <x-input-error :messages="$errors->get('rsvp')" />

        <!-- Details & RSVP Grid -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <x-card>
                    <x-slot:header>
                        <h2 class="text-sm font-bold uppercase tracking-wider text-gray-900">About This Event</h2>
                    </x-slot:header>
                    <div class="text-sm text-gray-700 leading-relaxed whitespace-pre-line">
                        {{ $event->description ?: 'Join this public session to learn from experienced practitioners and connect with the EduAcademy community.' }}
                    </div>
                </x-card>

                @if ($registration && $registration->isActive() && $event->safeMeetingUrl())
                    <x-card>
                        <x-slot:header>
                            <h2 class="text-sm font-bold uppercase tracking-wider text-gray-900">Webinar Access Link</h2>
                        </x-slot:header>
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 rounded-xl border border-emerald-200 bg-emerald-50/70 p-4">
                            <div>
                                <p class="text-sm font-bold text-emerald-900">Your seat is confirmed</p>
                                <p class="mt-0.5 text-xs text-emerald-700">Use the embedded meeting link below when the session begins.</p>
                            </div>
                            <a
                                href="{{ $event->safeMeetingUrl() }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex shrink-0 items-center justify-center rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-semibold text-white shadow-xs hover:bg-emerald-700 transition-colors"
                            >
                                Join Meeting &nearr;
                            </a>
                        </div>
                    </x-card>
                @endif
            </div>

            <!-- Right Column: RSVP Card -->
            <div class="space-y-6">
                <x-card>
                    <x-slot:header>
                        <h2 class="text-base font-bold text-gray-900">Event RSVP</h2>
                    </x-slot:header>

                    <div class="space-y-4 text-xs">
                        <div class="flex items-center justify-between pb-3 border-b border-gray-100">
                            <span class="text-gray-500">Registration Fee</span>
                            <span class="font-extrabold text-emerald-600 text-sm">Free</span>
                        </div>

                        <div class="flex items-center justify-between pb-3 border-b border-gray-100">
                            <span class="text-gray-500">Participants Confirmed</span>
                            <span class="font-bold text-gray-900">{{ number_format($event->active_registrations_count) }}</span>
                        </div>

                        <div class="flex items-center justify-between pb-3 border-b border-gray-100">
                            <span class="text-gray-500">Available Seats</span>
                            @if ($event->quota)
                                <span class="font-bold text-gray-900">{{ number_format($event->remainingQuota()) }} / {{ number_format($event->quota) }}</span>
                            @else
                                <span class="font-semibold text-gray-900">Unlimited</span>
                            @endif
                        </div>

                        @if ($registration && $registration->isActive())
                            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-emerald-800 leading-relaxed">
                                @if ($registration->isAttended())
                                    Attendance recorded on {{ $event->start_time->format('M d, Y') }}.
                                @else
                                    You have confirmed your RSVP on {{ $registration->registered_at->format('M d, Y H:i') }}.
                                @endif
                            </div>

                            @if ($registration->status === \App\Enums\EventRegistrationStatus::Registered && ! $event->hasEnded())
                                <form
                                    method="POST"
                                    action="{{ route('student.events.rsvp.destroy', $event) }}"
                                    onsubmit="return confirm('Cancel your RSVP for this event?');"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <x-button type="submit" variant="danger" size="sm" class="w-full">
                                        Cancel RSVP
                                    </x-button>
                                </form>
                            @endif
                        @elseif ($event->isOpenForRsvp())
                            <form method="POST" action="{{ route('student.events.rsvp.store', $event) }}">
                                @csrf
                                <x-button type="submit" size="lg" class="w-full">
                                    Confirm RSVP (Free)
                                </x-button>
                            </form>
                            <p class="text-center text-[11px] text-gray-400">
                                Reserve your spot immediately. You can cancel before the event ends.
                            </p>
                        @else
                            <div class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-amber-800 leading-relaxed">
                                @if ($event->status !== \App\Enums\EventStatus::Published)
                                    This event is no longer open for registration.
                                @elseif ($event->hasEnded())
                                    This event has already ended.
                                @else
                                    All seats for this event have been filled.
                                @endif
                            </div>
                        @endif
                    </div>
                </x-card>
            </div>
        </div>
    </div>
</x-layouts.app>
