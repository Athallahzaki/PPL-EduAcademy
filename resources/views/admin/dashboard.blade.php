<x-layouts.app title="Admin Dashboard">
    <div class="space-y-6">
        <!-- Welcome Hero -->
        <div class="bg-gradient-to-r from-indigo-700 to-indigo-900 rounded-2xl p-6 sm:p-8 text-white shadow-sm">
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">Welcome back, {{ auth()->user()->name }}!</h1>
            <p class="mt-2 text-indigo-100 max-w-2xl text-sm leading-relaxed">
                EduAcademy administrative control center. Manage users, oversee platform accounts, monitor role lifecycles, and configure academy services.
            </p>
            <div class="mt-6 flex flex-wrap gap-3">
                <a
                    href="{{ route('admin.users.index') }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-semibold text-indigo-700 shadow-sm hover:bg-indigo-50 transition-colors"
                >
                    <x-icon name="users" class="h-4 w-4 text-indigo-600" />
                    Manage Accounts & Roles
                </a>
                <a
                    href="{{ route('admin.scholarships.index') }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-white/10 hover:bg-white/20 px-4 py-2.5 text-sm font-semibold text-white border border-white/20 transition-colors"
                >
                    <x-icon name="academic-cap" class="h-4 w-4 text-white" />
                    Scholarship Info ({{ $publishedScholarships }})
                </a>
                <a
                    href="{{ route('admin.scholarship-validations.index', ['status' => 'pending']) }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-white/10 hover:bg-white/20 px-4 py-2.5 text-sm font-semibold text-white border border-white/20 transition-colors"
                >
                    <x-icon name="clipboard-check" class="h-4 w-4 text-white" />
                    Scholarship Validation ({{ $pendingScholarshipApplications }})
                </a>
                <a
                    href="{{ route('admin.events.index') }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-white/10 hover:bg-white/20 px-4 py-2.5 text-sm font-semibold text-white border border-white/20 transition-colors"
                >
                    <x-icon name="calendar" class="h-4 w-4 text-white" />
                    Events &amp; Webinars ({{ $publishedEvents }})
                </a>
                <a
                    href="{{ route('forum.threads.index') }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-white/10 hover:bg-white/20 px-4 py-2.5 text-sm font-semibold text-white border border-white/20 transition-colors"
                >
                    <x-icon name="chat-alt-2" class="h-4 w-4 text-white" />
                    Community Forum
                </a>
                <a
                    href="{{ route('admin.moderation.index') }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-white/10 hover:bg-white/20 px-4 py-2.5 text-sm font-semibold text-white border border-white/20 transition-colors"
                >
                    <x-icon name="flag" class="h-4 w-4 text-white" />
                    Forum Moderation ({{ $pendingModerationReports }})
                </a>
            </div>
        </div>

        <!-- Metric Stat Cards -->
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
            <!-- Total Users -->
            <div class="bg-white rounded-xl border border-gray-200/80 p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Total Users</p>
                    <span class="rounded-lg bg-indigo-50 p-2 text-indigo-600">
                        <x-icon name="users" class="h-5 w-5" />
                    </span>
                </div>
                <p class="mt-3 text-3xl font-bold tracking-tight text-gray-900">{{ $totalUsers }}</p>
                <div class="mt-2 text-xs text-gray-500">All registered system accounts</div>
            </div>

            <!-- Pending Instructors -->
            <div class="bg-white rounded-xl border {{ $pendingInstructors > 0 ? 'border-amber-300 ring-1 ring-amber-300' : 'border-gray-200/80' }} p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-semibold {{ $pendingInstructors > 0 ? 'text-amber-700' : 'text-gray-500' }} uppercase tracking-wider">
                        Pending Approvals
                    </p>
                    <span class="rounded-lg bg-amber-50 p-2 text-amber-600">
                        <x-icon name="clipboard-check" class="h-5 w-5" />
                    </span>
                </div>
                <p class="mt-3 text-3xl font-bold tracking-tight {{ $pendingInstructors > 0 ? 'text-amber-600' : 'text-gray-900' }}">
                    {{ $pendingInstructors }}
                </p>
                <div class="mt-2 text-xs">
                    @if ($pendingInstructors > 0)
                        <a href="{{ route('admin.users.index', ['role' => 'instructor', 'status' => 'pending']) }}" class="font-medium text-amber-700 hover:underline">
                            Review pending instructors &rarr;
                        </a>
                    @else
                        <span class="text-gray-500">No instructors awaiting approval</span>
                    @endif
                </div>
            </div>

            <!-- Active Students -->
            <div class="bg-white rounded-xl border border-gray-200/80 p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Active Students</p>
                    <span class="rounded-lg bg-emerald-50 p-2 text-emerald-600">
                        <x-icon name="academic-cap" class="h-5 w-5" />
                    </span>
                </div>
                <p class="mt-3 text-3xl font-bold tracking-tight text-gray-900">{{ $activeStudents }}</p>
                <div class="mt-2 text-xs text-gray-500">Students enrolled & verified</div>
            </div>

            <!-- Active Instructors -->
            <div class="bg-white rounded-xl border border-gray-200/80 p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Active Instructors</p>
                    <span class="rounded-lg bg-sky-50 p-2 text-sky-600">
                        <x-icon name="book-open" class="h-5 w-5" />
                    </span>
                </div>
                <p class="mt-3 text-3xl font-bold tracking-tight text-gray-900">{{ $activeInstructors }}</p>
                <div class="mt-2 text-xs text-gray-500">Teaching faculty members</div>
            </div>

            <!-- Published Classes -->
            <div class="bg-white rounded-xl border border-gray-200/80 p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Active Classes</p>
                    <span class="rounded-lg bg-violet-50 p-2 text-violet-600">
                        <x-icon name="collection" class="h-5 w-5" />
                    </span>
                </div>
                <p class="mt-3 text-3xl font-bold tracking-tight text-gray-900">{{ $publishedCourses }}</p>
                <div class="mt-2 text-xs text-gray-500">Published classes in the catalog</div>
            </div>

            <!-- Pending Forum Reports (PBI-16) -->
            <div class="bg-white rounded-xl border {{ $pendingModerationReports > 0 ? 'border-rose-300 ring-1 ring-rose-300' : 'border-gray-200/80' }} p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-semibold {{ $pendingModerationReports > 0 ? 'text-rose-700' : 'text-gray-500' }} uppercase tracking-wider">
                        Forum Reports
                    </p>
                    <span class="rounded-lg bg-rose-50 p-2 text-rose-600">
                        <x-icon name="flag" class="h-5 w-5" />
                    </span>
                </div>
                <p class="mt-3 text-3xl font-bold tracking-tight {{ $pendingModerationReports > 0 ? 'text-rose-600' : 'text-gray-900' }}">
                    {{ $pendingModerationReports }}
                </p>
                <div class="mt-2 text-xs">
                    @if ($pendingModerationReports > 0)
                        <a href="{{ route('admin.moderation.index', ['status' => 'pending']) }}" class="font-medium text-rose-700 hover:underline">
                            Review reported posts &rarr;
                        </a>
                    @else
                        <span class="text-gray-500">No pending forum reports</span>
                    @endif
                </div>
            </div>
        </div>

        <!-- Overview Content Cards -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <x-card>
                <x-slot:header>
                    <h3 class="text-sm font-semibold text-gray-900">Sprint 1 Foundation Status</h3>
                </x-slot:header>
                <div class="space-y-3 text-sm text-gray-600">
                    <div class="flex items-center justify-between py-1 border-b border-gray-100">
                        <span>Authentication & Sessions</span>
                        <x-badge variant="active">Active (Database Sessions)</x-badge>
                    </div>
                    <div class="flex items-center justify-between py-1 border-b border-gray-100">
                        <span>Role-Based Access Control</span>
                        <x-badge variant="active">Admin / Instructor / Student</x-badge>
                    </div>
                    <div class="flex items-center justify-between py-1 border-b border-gray-100">
                        <span>Instructor Onboarding & Approvals</span>
                        <x-badge variant="active">Operational</x-badge>
                    </div>
                    <div class="flex items-center justify-between py-1">
                        <span>Security & Forced Password Change</span>
                        <x-badge variant="active">Enforced</x-badge>
                    </div>
                </div>
            </x-card>

            <x-card>
                <x-slot:header>
                    <h3 class="text-sm font-semibold text-gray-900">Sprint Features Progress</h3>
                </x-slot:header>
                <div class="space-y-2 text-xs text-gray-600">
                    <div class="flex items-center justify-between py-1 border-b border-gray-100">
                        <span><strong>PBI-01:</strong> Scholarship Info Listing</span>
                        <x-badge variant="active">Operational</x-badge>
                    </div>
                    <div class="flex items-center justify-between py-1 border-b border-gray-100">
                        <span><strong>PBI-04:</strong> Instructor Profile & Specialization</span>
                        <x-badge variant="active">Operational</x-badge>
                    </div>
                    <div class="flex items-center justify-between py-1 border-b border-gray-100">
                        <span><strong>PBI-07:</strong> User & Role Management</span>
                        <x-badge variant="active">Operational</x-badge>
                    </div>
                    <div class="flex items-center justify-between py-1 border-b border-gray-100">
                        <span><strong>PBI-08:</strong> System Announcements</span>
                        <x-badge variant="active">Operational</x-badge>
                    </div>
                    <div class="flex items-center justify-between py-1 border-b border-gray-100">
                        <span><strong>PBI-11:</strong> Master Classes / Courses</span>
                        <x-badge variant="active">Operational</x-badge>
                    </div>
                    <div class="flex items-center justify-between py-1 border-b border-gray-100">
                        <span><strong>PBI-14:</strong> Discussion Threads</span>
                        <x-badge variant="active">Operational</x-badge>
                    </div>
                    <div class="flex items-center justify-between py-1 border-b border-gray-100">
                        <span><strong>PBI-15:</strong> Threaded Comments & Replies</span>
                        <x-badge variant="active">Operational</x-badge>
                    </div>
                    <div class="flex items-center justify-between py-1 border-b border-gray-100">
                        <span><strong>PBI-16:</strong> Forum Moderation & Reports</span>
                        <x-badge variant="active">Operational</x-badge>
                    </div>
                    <div class="flex items-center justify-between py-1 border-b border-gray-100">
                        <span><strong>PBI-02:</strong> Scholarship Registration &amp; Selection</span>
                        <x-badge variant="active">Operational</x-badge>
                    </div>
                    <div class="flex items-center justify-between py-1">
                        <span><strong>PBI-03:</strong> Public Events &amp; Webinars ({{ $totalEventParticipants }} RSVPs)</span>
                        <x-badge variant="active">Operational</x-badge>
                    </div>
                </div>
            </x-card>
        </div>

        <!-- Pending Scholarship Applications Queue -->
        <x-card>
            <x-slot:header>
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-semibold text-gray-900">Scholarship Applications Pending Validation</h3>
                        <p class="text-xs text-gray-500">Total applications: {{ $totalScholarshipApplications }} ({{ $pendingScholarshipApplications }} awaiting review)</p>
                    </div>
                    <x-button :href="route('admin.scholarship-validations.index')" variant="secondary" size="sm">
                        Open Validation Queue &rarr;
                    </x-button>
                </div>
            </x-slot:header>

            @if ($recentPendingApplications->isNotEmpty())
                <div class="divide-y divide-gray-100 text-xs">
                    @foreach ($recentPendingApplications as $application)
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                            <div class="min-w-0">
                                <p class="font-semibold text-gray-900">
                                    {{ $application->student?->name }}
                                    <span class="font-normal text-gray-500">({{ $application->student?->email }})</span>
                                </p>
                                <p class="mt-0.5 text-gray-600 truncate">
                                    {{ $application->scholarship?->title }} &bull; Applied {{ $application->applied_at->diffForHumans() }}
                                </p>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <x-badge variant="pending">Pending</x-badge>
                                <x-button :href="route('admin.scholarship-validations.show', $application)" size="sm" variant="secondary">
                                    Review
                                </x-button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-xs text-gray-500">No scholarship applications are currently waiting for validation.</p>
            @endif
        </x-card>
    </div>
</x-layouts.app>

