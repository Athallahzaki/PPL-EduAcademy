<x-layouts.app :title="'Review Report #' . $report->id">
    @php
        $isCommentReport = $report->targetType() === 'comment';
        $targetAuthor = $report->targetAuthor();
        $isTargetDeleted = $isCommentReport
            ? ($report->comment === null || $report->comment->trashed())
            : ($report->thread === null || $report->thread->trashed());
        $canViewOriginalThread = $report->thread && ! $report->thread->trashed();
    @endphp

    <div class="max-w-4xl mx-auto space-y-6">
        <!-- Breadcrumb -->
        <nav class="flex items-center text-xs text-gray-500 gap-2">
            <a href="{{ route('admin.moderation.index') }}" class="hover:text-indigo-600 transition-colors">Forum Moderation</a>
            <span>&rsaquo;</span>
            <span class="text-gray-900 font-medium">Report #{{ $report->id }}</span>
        </nav>

        <!-- Page Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2.5 flex-wrap">
                    <h1 class="text-2xl font-extrabold text-gray-900 tracking-tight">
                        Moderation Report #{{ $report->id }}
                    </h1>
                    <x-badge :variant="$report->status->badgeColor()">
                        {{ $report->status->label() }}
                    </x-badge>
                    <x-badge :variant="$isCommentReport ? 'sky' : 'purple'">
                        {{ $isCommentReport ? 'Comment Report' : 'Topic Report' }}
                    </x-badge>
                    @if ($relatedReportsCount > 1)
                        <x-badge variant="amber">
                            {{ $relatedReportsCount }} total reports on this post
                        </x-badge>
                    @endif
                </div>
                <p class="mt-1 text-xs text-gray-500">
                    Submitted {{ $report->created_at->format('M d, Y H:i') }} ({{ $report->created_at->diffForHumans() }})
                </p>
            </div>

            <x-button :href="route('admin.moderation.index')" variant="secondary" size="sm">
                Back to Queue
            </x-button>
        </div>

        <!-- Reporter & Reason Details -->
        <x-card class="p-6 space-y-4">
            <div class="flex items-center justify-between gap-4 flex-wrap border-b border-gray-100 pb-4">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-full bg-amber-100 text-amber-700 font-bold text-sm uppercase">
                        {{ strtoupper(substr($report->reporter?->name ?? 'U', 0, 1)) }}
                    </span>
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-sm font-bold text-gray-900">
                                <x-user-name :user="$report->reporter" />
                            </span>
                            @if ($report->reporter?->role)
                                <x-badge :variant="$report->reporter->role->badgeColor()" size="sm">
                                    {{ $report->reporter->role->label() }}
                                </x-badge>
                            @endif
                        </div>
                        <p class="text-xs text-gray-500">Submitted this report</p>
                    </div>
                </div>
            </div>

            <div>
                <h2 class="text-xs font-semibold uppercase tracking-wider text-gray-500">Reported Reason</h2>
                <div class="mt-2 rounded-xl border border-amber-200 bg-amber-50/70 p-4 text-sm text-amber-950 whitespace-pre-line">
                    {{ $report->reason }}
                </div>
            </div>

            @if (! $report->isPending())
                <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 space-y-2">
                    <div class="flex items-center justify-between gap-2 flex-wrap">
                        <span class="text-xs font-semibold uppercase tracking-wider text-gray-600">Review Outcome</span>
                        <span class="text-xs text-gray-500">
                            Reviewed by <strong class="text-gray-800">{{ $report->reviewer?->name ?? 'Administrator' }}</strong>
                            @if ($report->reviewed_at)
                                &bull; {{ $report->reviewed_at->format('M d, Y H:i') }}
                            @endif
                        </span>
                    </div>
                    <p class="text-sm text-gray-700">
                        {{ $report->resolution_note ?: 'No additional resolution note recorded.' }}
                    </p>
                </div>
            @endif
        </x-card>

        <!-- Reported Content Preview -->
        <x-card class="p-6 space-y-4">
            <div class="flex items-center justify-between gap-4 flex-wrap border-b border-gray-100 pb-4">
                <div>
                    <h2 class="text-sm font-bold text-gray-900">
                        {{ $isCommentReport ? 'Reported Comment Content' : 'Reported Discussion Topic' }}
                    </h2>
                    <div class="mt-1 flex items-center gap-2 flex-wrap text-xs text-gray-500">
                        <x-badge variant="indigo" size="sm">
                            {{ $report->thread?->subject?->name ?? 'General' }}
                        </x-badge>
                        <span>&bull;</span>
                        <span>Author: <strong class="text-gray-800">{{ $targetAuthor?->name ?? 'Unknown' }}</strong></span>
                        @if ($isTargetDeleted)
                            <x-badge variant="rose" size="sm">Content Deleted</x-badge>
                        @else
                            <x-badge variant="emerald" size="sm">Currently Visible</x-badge>
                        @endif
                    </div>
                </div>

                @if ($canViewOriginalThread)
                    <x-button
                        :href="route('forum.threads.show', $report->thread) . ($isCommentReport ? '#comment-' . $report->comment_id : '')"
                        variant="secondary"
                        size="sm"
                    >
                        View Original Post
                    </x-button>
                @endif
            </div>

            @if ($report->thread)
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-400">Discussion Topic Title</p>
                    <p class="mt-1 text-base font-bold text-gray-900">{{ $report->thread->title }}</p>
                </div>
            @endif

            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-gray-400">
                    {{ $isCommentReport ? 'Comment Body' : 'Topic Body' }}
                </p>
                <div class="mt-2 rounded-xl border border-gray-200 bg-slate-50 p-4 text-sm text-gray-800 leading-relaxed whitespace-pre-line">
                    {{ $report->targetContent() }}
                </div>
            </div>
        </x-card>

        <!-- Moderation Decision Actions -->
        @if ($report->isPending())
            <x-card class="p-6">
                <div class="space-y-5" x-data="{ note: @js(old('resolution_note', '')) }">
                <div>
                    <h2 class="text-base font-bold text-gray-900">Take Moderation Action</h2>
                    <p class="mt-1 text-xs text-gray-500">
                        Add an optional resolution note for audit history, then choose how to resolve this report.
                    </p>
                </div>

                <div>
                    <x-label for="resolution_note" value="Resolution Note (Optional)" />
                    <x-textarea
                        id="resolution_note"
                        rows="3"
                        x-model="note"
                        class="mt-1 w-full text-sm"
                        placeholder="Document the moderation decision or policy reference..."
                    />
                    <x-input-error :messages="$errors->get('resolution_note')" class="mt-1" />
                </div>

                <div class="flex flex-wrap items-center justify-end gap-3 pt-2 border-t border-gray-100">
                    <!-- Dismiss Report -->
                    <form
                        method="POST"
                        action="{{ route('admin.moderation.dismiss', $report) }}"
                        onsubmit="return confirm('Dismiss this report without removing the post?');"
                    >
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="resolution_note" :value="note">
                        <x-button type="submit" variant="secondary">
                            Dismiss Report
                        </x-button>
                    </form>

                    <!-- Resolve Only -->
                    <form
                        method="POST"
                        action="{{ route('admin.moderation.resolve', $report) }}"
                        onsubmit="return confirm('Mark this report as resolved while keeping the post visible?');"
                    >
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="resolution_note" :value="note">
                        <x-button type="submit" variant="primary">
                            Mark Resolved (Keep Post)
                        </x-button>
                    </form>

                    <!-- Delete Reported Content & Resolve -->
                    <form
                        method="POST"
                        action="{{ route('admin.moderation.destroy-content', $report) }}"
                        onsubmit="return confirm('Remove the reported post from the forum and resolve all pending reports for it?');"
                    >
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="resolution_note" :value="note">
                        <x-button type="submit" variant="danger">
                            Delete Post &amp; Resolve
                        </x-button>
                    </form>
                </div>
                </div>
            </x-card>
        @endif
    </div>
</x-layouts.app>
