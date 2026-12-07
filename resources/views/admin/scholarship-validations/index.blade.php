<x-layouts.app title="Scholarship Validation">
    <div class="space-y-6">
        <x-page-header
            title="Scholarship Validation"
            description="Inspect applicant requirement documents and validate scholarship applications as approved or rejected."
        >
            <x-slot:actions>
                <x-button :href="route('admin.scholarships.index')" variant="secondary">
                    Manage Scholarships
                </x-button>
            </x-slot:actions>
        </x-page-header>

        <!-- Status Chips -->
        <div class="flex flex-wrap items-center gap-2.5">
            <x-filter-chip
                :href="route('admin.scholarship-validations.index', array_filter(['q' => request('q'), 'scholarship_id' => request('scholarship_id')]))"
                tone="indigo"
                :active="! request('status')"
                :count="$totalCount"
            >All</x-filter-chip>

            <x-filter-chip
                :href="route('admin.scholarship-validations.index', array_filter(['status' => 'pending', 'q' => request('q'), 'scholarship_id' => request('scholarship_id')]))"
                tone="amber"
                dot
                :active="request('status') === 'pending'"
                :count="$pendingCount"
            >Pending</x-filter-chip>

            <x-filter-chip
                :href="route('admin.scholarship-validations.index', array_filter(['status' => 'approved', 'q' => request('q'), 'scholarship_id' => request('scholarship_id')]))"
                tone="emerald"
                dot
                :active="request('status') === 'approved'"
                :count="$approvedCount"
            >Approved</x-filter-chip>

            <x-filter-chip
                :href="route('admin.scholarship-validations.index', array_filter(['status' => 'rejected', 'q' => request('q'), 'scholarship_id' => request('scholarship_id')]))"
                tone="rose"
                dot
                :active="request('status') === 'rejected'"
                :count="$rejectedCount"
            >Rejected</x-filter-chip>
        </div>

        <!-- Filter Bar -->
        <x-filter-bar
            :action="route('admin.scholarship-validations.index')"
            :active="request()->hasAny(['q', 'status', 'scholarship_id'])"
            cols="lg:grid-cols-4"
        >
            <x-search-field class="lg:col-span-2" label="Search" placeholder="Search by student name, email, or scholarship title..." />

            <div>
                <x-label for="scholarship_id" value="Scholarship Program" />
                <x-select id="scholarship_id" name="scholarship_id">
                    <option value="">All Programs</option>
                    @foreach ($scholarships as $scholarship)
                        <option value="{{ $scholarship->id }}" @selected((string) request('scholarship_id') === (string) $scholarship->id)>
                            {{ $scholarship->title }}
                        </option>
                    @endforeach
                </x-select>
            </div>

            <div>
                <x-label for="status" value="Status" />
                <x-select id="status" name="status">
                    <option value="">All Statuses</option>
                    <option value="pending" @selected(request('status') === 'pending')>Pending</option>
                    <option value="approved" @selected(request('status') === 'approved')>Approved</option>
                    <option value="rejected" @selected(request('status') === 'rejected')>Rejected</option>
                </x-select>
            </div>
        </x-filter-bar>

        <!-- Applications Table -->
        <x-table>
            <x-slot:headers>
                <th scope="col" class="px-6 py-3.5">Applicant</th>
                <th scope="col" class="px-6 py-3.5">Scholarship Program</th>
                <th scope="col" class="px-6 py-3.5">Applied At</th>
                <th scope="col" class="px-6 py-3.5">Document</th>
                <th scope="col" class="px-6 py-3.5">Status</th>
                <th scope="col" class="px-6 py-3.5 text-right">Actions</th>
            </x-slot:headers>

            @forelse ($applications as $application)
                <tr class="hover:bg-gray-50/75 transition-colors">
                    <td class="px-6 py-4">
                        <div class="font-semibold text-gray-900">{{ $application->student?->name ?? 'Unknown Student' }}</div>
                        <div class="text-xs text-gray-500">{{ $application->student?->email }}</div>
                    </td>

                    <td class="px-6 py-4">
                        <div class="font-medium text-gray-900 line-clamp-1 max-w-xs">
                            {{ $application->scholarship?->title ?? 'Deleted Scholarship' }}
                        </div>
                        @if ($application->reviewer)
                            <div class="mt-0.5 text-[11px] text-gray-400">
                                Reviewed by {{ $application->reviewer->name }}
                            </div>
                        @endif
                    </td>

                    <td class="px-6 py-4 whitespace-nowrap text-xs text-gray-600">
                        <div class="font-medium text-gray-900">{{ $application->applied_at->format('M d, Y') }}</div>
                        <div class="text-[11px] text-gray-400">{{ $application->applied_at->format('H:i') }}</div>
                    </td>

                    <td class="px-6 py-4 whitespace-nowrap text-xs">
                        <a
                            href="{{ route('admin.scholarship-validations.document', $application) }}"
                            class="inline-flex items-center gap-1 font-semibold text-indigo-600 hover:text-indigo-800 hover:underline"
                        >
                            Download File
                        </a>
                    </td>

                    <td class="px-6 py-4 whitespace-nowrap">
                        <x-badge :variant="$application->status->badgeColor()">
                            {{ $application->status->label() }}
                        </x-badge>
                    </td>

                    <x-table.actions>
                        <x-row-action :href="route('admin.scholarship-validations.show', $application)" variant="primary">
                            Review
                        </x-row-action>

                        @if ($application->isPending())
                            <x-row-action
                                :action="route('admin.scholarship-validations.update', $application)"
                                method="PATCH"
                                :fields="['status' => 'approved']"
                                variant="success"
                                confirm="Approve this scholarship application?"
                            >Approve</x-row-action>

                            <x-row-action
                                :action="route('admin.scholarship-validations.update', $application)"
                                method="PATCH"
                                :fields="['status' => 'rejected']"
                                variant="danger"
                                confirm="Reject this scholarship application?"
                            >Reject</x-row-action>
                        @endif
                    </x-table.actions>
                </tr>
            @empty
                <x-table.empty colspan="6" message="No scholarship applications found." description="Applications submitted by students will appear here for review." />
            @endforelse
        </x-table>

        <div class="mt-4">
            {{ $applications->links() }}
        </div>
    </div>
</x-layouts.app>
