<x-layouts.app title="Scholarships">
    <div class="space-y-6">
        <x-page-header
            title="Scholarships"
            description="Explore available scholarship programs, review eligibility requirements, and track your application status."
        />

        <!-- View Chips -->
        <div class="flex flex-wrap items-center gap-2.5">
            <x-filter-chip
                :href="route('student.scholarships.index', array_filter(['q' => request('q')]))"
                tone="indigo"
                :active="$tab !== 'applications' && ! request('availability')"
                :count="$publishedCount"
            >All Programs</x-filter-chip>

            <x-filter-chip
                :href="route('student.scholarships.index', array_filter(['availability' => 'open', 'q' => request('q')]))"
                tone="emerald"
                dot
                :active="$tab !== 'applications' && request('availability') === 'open'"
                :count="$openCount"
            >Open Now</x-filter-chip>

            <x-filter-chip
                :href="route('student.scholarships.index', ['tab' => 'applications'])"
                tone="amber"
                dot
                :active="$tab === 'applications'"
                :count="$myApplications->count()"
            >My Applications</x-filter-chip>
        </div>

        @if ($tab === 'applications')
            <!-- Student Application History & Status Tracker -->
            @if ($myApplications->isNotEmpty())
                <x-table>
                    <x-slot:headers>
                        <th scope="col" class="px-6 py-3.5">Scholarship Program</th>
                        <th scope="col" class="px-6 py-3.5">Applied At</th>
                        <th scope="col" class="px-6 py-3.5">Status</th>
                        <th scope="col" class="px-6 py-3.5">Validation Notes</th>
                        <th scope="col" class="px-6 py-3.5 text-right">Actions</th>
                    </x-slot:headers>

                    @foreach ($myApplications as $application)
                        <tr class="hover:bg-gray-50/75 transition-colors">
                            <td class="px-6 py-4">
                                <div class="font-semibold text-gray-900">
                                    @if ($application->scholarship && ! $application->scholarship->trashed())
                                        <a href="{{ route('student.scholarships.show', $application->scholarship) }}" class="hover:text-indigo-600 transition-colors">
                                            {{ $application->scholarship->title }}
                                        </a>
                                    @else
                                        <span>{{ $application->scholarship?->title ?? 'Archived Scholarship' }}</span>
                                    @endif
                                </div>
                                @if ($application->notes)
                                    <p class="mt-0.5 line-clamp-1 max-w-md text-xs text-gray-500">{{ $application->notes }}</p>
                                @endif
                            </td>

                            <td class="px-6 py-4 whitespace-nowrap text-xs text-gray-600">
                                <div class="font-medium text-gray-900">{{ $application->applied_at->format('M d, Y') }}</div>
                                <div class="text-[11px] text-gray-400">{{ $application->applied_at->format('H:i') }}</div>
                            </td>

                            <td class="px-6 py-4 whitespace-nowrap">
                                <x-badge :variant="$application->status->badgeColor()">
                                    {{ $application->status->label() }}
                                </x-badge>
                            </td>

                            <td class="px-6 py-4 text-xs text-gray-600 max-w-xs">
                                @if ($application->admin_notes)
                                    <p class="line-clamp-2">{{ $application->admin_notes }}</p>
                                @elseif ($application->isPending())
                                    <span class="text-gray-400">Awaiting admin review</span>
                                @else
                                    <span class="text-gray-400">-</span>
                                @endif
                            </td>

                            <x-table.actions>
                                <x-row-action :href="route('student.scholarships.applications.document', $application)">
                                    Download File
                                </x-row-action>
                                @if ($application->scholarship && ! $application->scholarship->trashed())
                                    <x-row-action :href="route('student.scholarships.show', $application->scholarship)" variant="primary">
                                        View
                                    </x-row-action>
                                @endif
                            </x-table.actions>
                        </tr>
                    @endforeach
                </x-table>
            @else
                <x-empty-state
                    title="No scholarship applications yet"
                    description="You have not applied to any scholarship programs yet. Browse open scholarships and upload your requirements to apply."
                    icon="academic-cap"
                >
                    <x-button :href="route('student.scholarships.index')" size="sm">
                        Browse Scholarships
                    </x-button>
                </x-empty-state>
            @endif
        @else
            <!-- Filter Bar -->
            <x-filter-bar
                :action="route('student.scholarships.index')"
                :active="request()->hasAny(['q', 'availability'])"
                cols="lg:grid-cols-3"
            >
                <x-search-field class="lg:col-span-2" label="Search" placeholder="Search by scholarship title or requirements..." />

                <div>
                    <x-label for="availability" value="Availability" />
                    <x-select id="availability" name="availability">
                        <option value="">All Published</option>
                        <option value="open" @selected(request('availability') === 'open')>Open for Registration</option>
                    </x-select>
                </div>
            </x-filter-bar>

            <!-- Compact Application Summary Banner if Student Has Applications -->
            @if ($myApplications->isNotEmpty())
                <div class="rounded-2xl border border-indigo-100 bg-indigo-50/60 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-600 text-white">
                            <x-icon name="clipboard-check" class="h-5 w-5" />
                        </span>
                        <div>
                            <p class="text-sm font-bold text-gray-900">
                                You have {{ $myApplications->count() }} {{ \Illuminate\Support\Str::plural('application', $myApplications->count()) }} submitted
                            </p>
                            <p class="text-xs text-gray-600">
                                Pending: {{ $myApplications->where('status', \App\Enums\ScholarshipApplicationStatus::Pending)->count() }}
                                &bull; Approved: {{ $myApplications->where('status', \App\Enums\ScholarshipApplicationStatus::Approved)->count() }}
                                &bull; Rejected: {{ $myApplications->where('status', \App\Enums\ScholarshipApplicationStatus::Rejected)->count() }}
                            </p>
                        </div>
                    </div>
                    <x-button :href="route('student.scholarships.index', ['tab' => 'applications'])" variant="secondary" size="sm">
                        Track My Applications &rarr;
                    </x-button>
                </div>
            @endif

            <!-- Scholarship Cards Grid -->
            @if ($scholarships->isNotEmpty())
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach ($scholarships as $scholarship)
                        @php
                            $myApp = $applicationsByScholarship->get($scholarship->id);
                        @endphp
                        <div class="group flex flex-col justify-between rounded-2xl border border-gray-200/80 bg-white p-6 shadow-xs hover:border-indigo-200 hover:shadow-md transition-all">
                            <div class="space-y-3">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    @if ($scholarship->isOpen())
                                        <x-badge variant="green">Open ({{ $scholarship->daysRemaining() }}d left)</x-badge>
                                    @elseif ($scholarship->isExpired())
                                        <x-badge variant="rose">Deadline Passed</x-badge>
                                    @else
                                        <x-badge variant="amber">Upcoming</x-badge>
                                    @endif

                                    @if ($myApp)
                                        <x-badge :variant="$myApp->status->badgeColor()">
                                            Applied: {{ $myApp->status->label() }}
                                        </x-badge>
                                    @endif
                                </div>

                                <h3 class="text-base font-bold text-gray-900 group-hover:text-indigo-600 transition-colors line-clamp-2">
                                    <a href="{{ route('student.scholarships.show', $scholarship) }}">
                                        {{ $scholarship->title }}
                                    </a>
                                </h3>

                                @if ($scholarship->description)
                                    <p class="text-xs text-gray-600 line-clamp-3 leading-relaxed">
                                        {{ $scholarship->description }}
                                    </p>
                                @endif
                            </div>

                            <div class="mt-5 pt-4 border-t border-gray-100 space-y-3">
                                <div class="flex items-center justify-between text-xs text-gray-500">
                                    <span>Quota: <strong class="text-gray-900">{{ number_format($scholarship->remainingQuota()) }} / {{ number_format($scholarship->quota) }}</strong> seats</span>
                                    <span>Due: <strong class="text-gray-900">{{ $scholarship->deadline->format('M d, Y') }}</strong></span>
                                </div>

                                <x-button
                                    :href="route('student.scholarships.show', $scholarship)"
                                    :variant="$myApp ? 'secondary' : 'primary'"
                                    class="w-full"
                                    size="sm"
                                >
                                    {{ $myApp ? 'View Application Status' : 'View Details & Apply' }}
                                </x-button>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="mt-6">
                    {{ $scholarships->links() }}
                </div>
            @else
                <x-empty-state
                    title="No scholarships available"
                    description="No scholarship programs match your current filters. Try clearing your search or check back soon."
                    icon="academic-cap"
                >
                    @if (request()->hasAny(['q', 'availability']))
                        <x-button :href="route('student.scholarships.index')" size="sm">
                            Reset all filters
                        </x-button>
                    @endif
                </x-empty-state>
            @endif
        @endif
    </div>
</x-layouts.app>
