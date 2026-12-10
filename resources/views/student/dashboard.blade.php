<x-layouts.app title="Student Dashboard">
    <div class="space-y-6">
        <!-- PBI-08: Announcements Banner -->
        <x-announcement-banner :announcements="$announcements" />

        <!-- Welcome Banner -->
        <div class="bg-gradient-to-r from-indigo-700 to-indigo-900 rounded-2xl p-6 sm:p-8 text-white shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-6">
            <div>
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">Welcome, {{ auth()->user()->name }}!</h1>
                <p class="mt-2 text-indigo-100 max-w-xl text-sm leading-relaxed">
                    Track your learning progress, access your enrolled classes, and explore new educational courses in the catalog.
                </p>
            </div>

            <div class="shrink-0 flex items-center gap-3">
                <a
                    href="{{ route('student.catalog.index') }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-semibold text-indigo-700 shadow-sm hover:bg-indigo-50 transition-colors"
                >
                    <x-icon name="book-open" class="h-4 w-4 text-indigo-600" />
                    Browse Catalog
                </a>
                <a
                    href="{{ route('student.courses.index') }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-indigo-600/80 hover:bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white border border-indigo-400/40 transition-colors"
                >
                    My Classes
                </a>
            </div>
        </div>

        <!-- PBI-13: Upcoming Deadlines Card (§8.5) -->
        <div class="space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-bold text-gray-900 flex items-center gap-2">
                        <svg class="h-5 w-5 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Upcoming Deadlines</span>
                    </h2>
                    <p class="text-xs text-gray-500">Pending coursework across your enrolled classes.</p>
                </div>

                <a href="{{ route('student.assignments.index', ['filter' => 'todo']) }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700">
                    View all assignments &rarr;
                </a>
            </div>

            @if(isset($upcomingAssignments) && $upcomingAssignments->isNotEmpty())
                <div class="bg-white border border-gray-200 rounded-xl shadow-xs overflow-hidden divide-y divide-gray-100">
                    @foreach($upcomingAssignments as $assign)
                        <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-gray-50/75 transition-colors">
                            <div class="space-y-1 min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="text-xs font-semibold text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded border border-indigo-200">
                                        {{ $assign->module->course->title }}
                                    </span>
                                    <h3 class="text-sm font-bold text-gray-900 truncate">{{ $assign->title }}</h3>
                                    <x-submission-type-badge :type="$assign->submission_type" />
                                </div>
                                <div class="text-[11px] text-gray-500">
                                    <x-due-date :due-at="$assign->due_at" />
                                </div>
                            </div>

                            <div>
                                <a href="{{ route('student.courses.assignments.show', [$assign->module->course, $assign]) }}"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-lg shadow-xs transition-colors shrink-0">
                                    <span>Submit</span>
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                    </svg>
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <x-empty-state
                    title="No upcoming deadlines"
                    description="You have no pending assignments due soon."
                    icon="clipboard-list"
                />
            @endif
        </div>

        <!-- Continue Learning Section (§9) -->
        <div class="space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-bold text-gray-900">Continue Learning</h2>
                    <p class="text-xs text-gray-500">Pick up right where you left off in your enrolled courses.</p>
                </div>

                @if($recentCourses->isNotEmpty())
                    <a href="{{ route('student.courses.index') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700">
                        View all classes ({{ auth()->user()->enrolledCourses()->count() }}) &rarr;
                    </a>
                @endif
            </div>

            @if($recentCourses->isNotEmpty())
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach ($recentCourses as $course)
                        <x-course-card
                            :course="$course"
                            :href="route('student.courses.show', $course)"
                            :isEnrolled="true"
                        />
                    @endforeach
                </div>
            @else
                <x-empty-state
                    title="No active courses yet"
                    description="You are not enrolled in any classes. Browse the catalog to find subjects that interest you!"
                    icon="academic-cap"
                >
                    <x-button :href="route('student.catalog.index')" size="sm">
Browse Course Catalog
</x-button>
                </x-empty-state>
            @endif
        </div>

        <!-- PBI-02: Scholarship Tracker & Open Programs -->
        <div class="space-y-4 pt-4 border-t border-gray-200/80">
            <div class="flex items-center justify-between flex-wrap gap-2">
                <div>
                    <h2 class="text-lg font-bold text-gray-900 flex items-center gap-2">
                        <x-icon name="academic-cap" class="h-5 w-5 text-indigo-600" />
                        <span>Scholarships &amp; Application Status</span>
                    </h2>
                    <p class="text-xs text-gray-500">Track your submitted applications or apply to open scholarship programs.</p>
                </div>

                <div class="flex items-center gap-2">
                    <x-button :href="route('student.scholarships.index', ['tab' => 'applications'])" variant="secondary" size="sm">
                        My Applications
                    </x-button>
                    <x-button :href="route('student.scholarships.index')" size="sm">
                        Explore Scholarships &rarr;
                    </x-button>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <x-card>
                    <x-slot:header>
                        <h3 class="text-sm font-semibold text-gray-900">Your Scholarship Applications</h3>
                    </x-slot:header>

                    @if ($scholarshipApplications->isNotEmpty())
                        <div class="divide-y divide-gray-100 text-xs">
                            @foreach ($scholarshipApplications as $application)
                                <div class="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                                    <div class="min-w-0">
                                        <p class="font-semibold text-gray-900 truncate">
                                            {{ $application->scholarship?->title ?? 'Scholarship Program' }}
                                        </p>
                                        <p class="mt-0.5 text-gray-500">
                                            Applied {{ $application->applied_at->format('M d, Y') }}
                                        </p>
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <x-badge :variant="$application->status->badgeColor()">
                                            {{ $application->status->label() }}
                                        </x-badge>
                                        @if ($application->scholarship)
                                            <a href="{{ route('student.scholarships.show', $application->scholarship) }}" class="font-semibold text-indigo-600 hover:underline">
                                                Details
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-xs text-gray-500">You have not submitted any scholarship applications yet.</p>
                    @endif
                </x-card>

                <x-card>
                    <x-slot:header>
                        <h3 class="text-sm font-semibold text-gray-900">Recommended Open Scholarships</h3>
                    </x-slot:header>

                    @if ($openScholarships->isNotEmpty())
                        <div class="divide-y divide-gray-100 text-xs">
                            @foreach ($openScholarships as $scholarship)
                                <div class="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                                    <div class="min-w-0">
                                        <p class="font-semibold text-gray-900 truncate">{{ $scholarship->title }}</p>
                                        <p class="mt-0.5 text-gray-500">
                                            Quota: {{ number_format($scholarship->remainingQuota()) }} seats left &bull; Due {{ $scholarship->deadline->format('M d, Y') }}
                                        </p>
                                    </div>
                                    <x-button :href="route('student.scholarships.show', $scholarship)" size="sm" variant="secondary">
                                        Apply
                                    </x-button>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-xs text-gray-500">No open scholarships available at the moment.</p>
                    @endif
                </x-card>
            </div>
        </div>

        <!-- PBI-03: Upcoming Public Events & Webinars -->
        <div class="space-y-4 pt-4 border-t border-gray-200/80">
            <div class="flex items-center justify-between flex-wrap gap-2">
                <div>
                    <h2 class="text-lg font-bold text-gray-900 flex items-center gap-2">
                        <x-icon name="calendar" class="h-5 w-5 text-indigo-600" />
                        <span>Upcoming Events &amp; Webinars</span>
                    </h2>
                    <p class="text-xs text-gray-500">Join public seminars and workshops or manage your confirmed RSVPs.</p>
                </div>

                <div class="flex items-center gap-2">
                    <x-button :href="route('student.events.index', ['tab' => 'rsvps'])" variant="secondary" size="sm">
                        My RSVPs
                    </x-button>
                    <x-button :href="route('student.events.index')" size="sm">
                        Explore Events &rarr;
                    </x-button>
                </div>
            </div>

            @if ($upcomingEvents->isNotEmpty())
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    @foreach ($upcomingEvents as $event)
                        @php
                            $isRegistered = in_array($event->id, $myEventRsvpIds, true);
                        @endphp
                        <div class="bg-white rounded-xl border border-gray-200/80 p-4 shadow-2xs hover:border-indigo-200 hover:shadow-xs transition-all flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between text-[11px] mb-2">
                                    <span class="font-medium text-gray-500">{{ $event->start_time->format('M d, Y H:i') }}</span>
                                    @if ($isRegistered)
                                        <x-badge variant="green" size="sm">Confirmed</x-badge>
                                    @else
                                        <x-badge variant="indigo" size="sm">Free RSVP</x-badge>
                                    @endif
                                </div>
                                <h4 class="font-bold text-sm text-gray-900 hover:text-indigo-600 line-clamp-2">
                                    <a href="{{ route('student.events.show', $event) }}">{{ $event->title }}</a>
                                </h4>
                                <p class="mt-1 text-xs text-gray-500">
                                    {{ $event->speaker ? 'Speaker: ' . $event->speaker : ($event->location ?: 'Online Webinar') }}
                                </p>
                            </div>

                            <div class="mt-4 pt-3 border-t border-gray-100 flex items-center justify-between text-xs">
                                <span class="text-gray-500">
                                    {{ $event->quota ? number_format($event->remainingQuota()) . ' seats left' : 'Open seats' }}
                                </span>
                                <a href="{{ route('student.events.show', $event) }}" class="font-semibold text-indigo-600 hover:text-indigo-800">
                                    {{ $isRegistered ? 'View Details' : 'Register Free' }} &rarr;
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="rounded-xl border border-dashed border-gray-200 bg-white p-6 text-center text-xs text-gray-500">
                    No upcoming public events or webinars scheduled right now.
                </div>
            @endif
        </div>

        <!-- PBI-14: Diskusi Forum Populer (Mockup Bab 5.3 No 10) -->
        <div class="space-y-4 pt-4 border-t border-gray-200/80">
            <div class="flex items-center justify-between flex-wrap gap-2">
                <div>
                    <h2 class="text-lg font-bold text-gray-900 flex items-center gap-2">
                        <x-icon name="chat-alt-2" class="h-5 w-5 text-indigo-600" />
                        <span>Community Forum Discussions</span>
                    </h2>
                    <p class="text-xs text-gray-500">Latest topics from fellow students and instructors.</p>
                </div>

                <div class="flex items-center gap-2">
                    <x-button :href="route('forum.threads.create')" variant="secondary" size="sm">
Start a Discussion
</x-button>
                    <x-button :href="route('forum.threads.index')" size="sm">
Open Forum &rarr;
</x-button>
                </div>
            </div>

            @if ($recentThreads->isNotEmpty())
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    @foreach ($recentThreads as $thread)
                        <div class="bg-white rounded-xl border border-gray-200/80 p-4 shadow-2xs hover:border-indigo-200 hover:shadow-xs transition-all flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between text-[11px] text-gray-500 mb-2">
                                    <x-badge variant="indigo" size="sm">
                                        {{ $thread->subject?->name ?? 'General' }}
                                    </x-badge>
                                    <span>{{ $thread->created_at->diffForHumans() }}</span>
                                </div>
                                <h4 class="font-bold text-sm text-gray-900 hover:text-indigo-600 line-clamp-2">
                                    <a href="{{ route('forum.threads.show', $thread) }}">
                                        {{ $thread->title }}
                                    </a>
                                </h4>
                                <p class="text-xs text-gray-500 line-clamp-2 mt-1">
                                    {{ Str::limit(strip_tags($thread->content), 100) }}
                                </p>
                            </div>

                            <div class="mt-4 pt-3 border-t border-gray-100 flex items-center justify-between text-[11px] text-gray-500">
                                <span class="font-medium text-gray-700 truncate max-w-[120px]">
                                    {{ $thread->user?->name }}
                                </span>
                                <div class="flex items-center gap-3">
                                    <span class="inline-flex items-center gap-1 font-semibold text-indigo-600">
                                        <svg class="h-3.5 w-3.5 text-indigo-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 01.865-.501 48.172 48.172 0 003.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018z" />
                                        </svg>
                                        {{ $thread->comments_count ?? 0 }}
                                    </span>
                                    <a href="{{ route('forum.threads.show', $thread) }}" class="font-semibold text-indigo-600 hover:text-indigo-800 transition-colors">
                                        Read &rarr;
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="rounded-xl border border-dashed border-gray-200 bg-white p-6 text-center text-xs text-gray-500">
                    No recent discussion topics yet. Start the first one now!
                </div>
            @endif
        </div>
    </div>
</x-layouts.app>
