<x-layouts.app title="Forum Moderation">
    <div class="space-y-6">
        <!-- Page Header -->
        <x-page-header
            title="Forum Moderation"
            description="Review reported forum topics and comments, inspect policy violations, and take moderation action."
        >
            <x-slot:actions>
                <x-button :href="route('forum.threads.index')" variant="secondary">
                    <x-icon name="chat-alt-2" class="h-4 w-4" />
                    Open Forum
                </x-button>
            </x-slot:actions>
        </x-page-header>

        <!-- Status Chips -->
        <div class="flex flex-wrap items-center gap-2.5">
            <x-filter-chip
                :href="route('admin.moderation.index', array_filter(['q' => request('q'), 'type' => request('type')]))"
                tone="indigo"
                :active="! request('status')"
                :count="$totalCount"
            >All</x-filter-chip>

            <x-filter-chip
                :href="route('admin.moderation.index', array_filter(['status' => 'pending', 'q' => request('q'), 'type' => request('type')]))"
                tone="amber"
                dot
                :active="request('status') === 'pending'"
                :count="$pendingCount"
            >Pending</x-filter-chip>

            <x-filter-chip
                :href="route('admin.moderation.index', array_filter(['status' => 'resolved', 'q' => request('q'), 'type' => request('type')]))"
                tone="emerald"
                dot
                :active="request('status') === 'resolved'"
                :count="$resolvedCount"
            >Resolved</x-filter-chip>

            <x-filter-chip
                :href="route('admin.moderation.index', array_filter(['status' => 'dismissed', 'q' => request('q'), 'type' => request('type')]))"
                tone="gray"
                dot
                :active="request('status') === 'dismissed'"
                :count="$dismissedCount"
            >Dismissed</x-filter-chip>
        </div>

        <!-- Filter Bar -->
        <x-filter-bar
            :action="route('admin.moderation.index')"
            :active="request()->hasAny(['q', 'status', 'type'])"
            cols="lg:grid-cols-4"
        >
            <x-search-field class="lg:col-span-2" label="Search" placeholder="Search reason, reporter, or post content..." />

            <div>
                <x-label for="status" value="Status" />
                <x-select id="status" name="status">
                    <option value="">All Statuses</option>
                    <option value="pending" @selected(request('status') === 'pending')>Pending</option>
                    <option value="resolved" @selected(request('status') === 'resolved')>Resolved</option>
                    <option value="dismissed" @selected(request('status') === 'dismissed')>Dismissed</option>
                </x-select>
            </div>

            <div>
                <x-label for="type" value="Post Type" />
                <x-select id="type" name="type">
                    <option value="">All Types</option>
                    <option value="thread" @selected(request('type') === 'thread')>Topic</option>
                    <option value="comment" @selected(request('type') === 'comment')>Comment</option>
                </x-select>
            </div>
        </x-filter-bar>

        <!-- Reports Queue Table -->
        <x-table>
            <x-slot:headers>
                <th scope="col" class="px-6 py-3.5">Reported Post</th>
                <th scope="col" class="px-6 py-3.5">Category &amp; Type</th>
                <th scope="col" class="px-6 py-3.5">Reporter &amp; Reason</th>
                <th scope="col" class="px-6 py-3.5">Status</th>
                <th scope="col" class="px-6 py-3.5">Reported</th>
                <th scope="col" class="px-6 py-3.5 text-right">Actions</th>
            </x-slot:headers>

            @forelse ($reports as $report)
                @php
                    $isTargetDeleted = $report->targetType() === 'comment'
                        ? ($report->comment === null || $report->comment->trashed())
                        : ($report->thread === null || $report->thread->trashed());
                @endphp
                <tr class="hover:bg-gray-50/75 transition-colors">
                    <!-- Reported Post Snippet -->
                    <td class="px-6 py-4 max-w-xs">
                        <div class="min-w-0">
                            <a href="{{ route('admin.moderation.show', $report) }}" class="font-semibold text-gray-900 hover:text-indigo-600 transition-colors line-clamp-2">
                                {{ $report->targetSnippet(80) }}
                            </a>
                            <div class="mt-1 flex items-center gap-2 text-xs text-gray-500 flex-wrap">
                                <span>Author: <span class="font-medium text-gray-700">{{ $report->targetAuthor()?->name ?? 'Unknown' }}</span></span>
                                @if ($isTargetDeleted)
                                    <x-badge variant="rose" size="sm">Deleted</x-badge>
                                @endif
                            </div>
                        </div>
                    </td>

                    <!-- Category & Type -->
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="flex flex-col items-start gap-1.5">
                            <x-badge variant="indigo" size="sm">
                                {{ $report->thread?->subject?->name ?? 'General' }}
                            </x-badge>
                            <x-badge :variant="$report->targetType() === 'comment' ? 'sky' : 'purple'" size="sm">
                                {{ $report->targetType() === 'comment' ? 'Comment' : 'Topic' }}
                            </x-badge>
                        </div>
                    </td>

                    <!-- Reporter & Reason -->
                    <td class="px-6 py-4 max-w-sm">
                        <div class="text-xs font-semibold text-gray-900">
                            {{ $report->reporter?->name ?? 'Unknown User' }}
                        </div>
                        <p class="mt-1 text-xs text-gray-600 line-clamp-2">
                            {{ $report->reason }}
                        </p>
                    </td>

                    <!-- Status -->
                    <td class="px-6 py-4 whitespace-nowrap">
                        <x-badge :variant="$report->status->badgeColor()">
                            {{ $report->status->label() }}
                        </x-badge>
                        @if ($report->reviewer)
                            <div class="mt-1 text-[11px] text-gray-400">
                                By {{ $report->reviewer->name }}
                            </div>
                        @endif
                    </td>

                    <!-- Timestamp -->
                    <td class="px-6 py-4 whitespace-nowrap text-xs text-gray-500">
                        <div class="font-medium text-gray-700">{{ $report->created_at->format('M d, Y') }}</div>
                        <div class="text-[11px] text-gray-400">{{ $report->created_at->diffForHumans() }}</div>
                    </td>

                    <!-- Actions -->
                    <x-table.actions>
                        <x-row-action :href="route('admin.moderation.show', $report)" variant="primary">
                            Review
                        </x-row-action>

                        @if ($report->isPending())
                            <x-row-action
                                :action="route('admin.moderation.destroy-content', $report)"
                                method="DELETE"
                                variant="danger"
                                confirm="Delete the reported post and mark this report as resolved?"
                            >Delete Post</x-row-action>

                            <x-row-action
                                :action="route('admin.moderation.dismiss', $report)"
                                method="PATCH"
                                variant="muted"
                                confirm="Dismiss this moderation report without removing content?"
                            >Dismiss</x-row-action>
                        @endif
                    </x-table.actions>
                </tr>
            @empty
                <x-table.empty
                    colspan="6"
                    message="No moderation reports found."
                    description="Reported forum topics and comments will appear here for administrator review."
                />
            @endforelse
        </x-table>

        <!-- Pagination -->
        <div>
            {{ $reports->links() }}
        </div>
    </div>
</x-layouts.app>
