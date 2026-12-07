<x-instructor.course-layout :course="$course" title="{{ $assignment->title }} - {{ $course->title }}">
    <div class="space-y-6">
        {{-- Header Card --}}
        <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-xs space-y-4">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="space-y-1">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="text-xs font-semibold text-indigo-600 bg-indigo-50 px-2 py-0.5 rounded border border-indigo-200">
                            Module {{ $assignment->module->position }}: {{ $assignment->module->title }}
                        </span>
                        <x-submission-type-badge :type="$assignment->submission_type" />
                        @if($assignment->is_published)
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Published
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs font-semibold bg-gray-100 text-gray-600 border border-gray-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-gray-400"></span> Draft
                            </span>
                        @endif
                    </div>

                    <h1 class="text-xl font-bold text-gray-900">{{ $assignment->title }}</h1>

                    <div class="flex items-center gap-4 text-xs text-gray-500 flex-wrap pt-1">
                        <x-due-date :due-at="$assignment->due_at" />
                        <span>&middot;</span>
                        <span>Max Score: <strong>{{ $assignment->max_score }}</strong> pts</span>
                    </div>

                    @if(!$assignment->module->is_published)
                        <p class="text-xs text-amber-700 font-medium pt-1">
                            Notice: Hidden from students because parent Module is currently a draft.
                        </p>
                    @endif
                </div>

                {{-- Actions --}}
                <div class="flex items-center gap-2 flex-wrap self-start lg:self-auto">
                    {{-- Publish/Unpublish toggle --}}
                    <x-publish-toggle
                        :is-published="$assignment->is_published"
                        :action="route('instructor.courses.assignments.publish', [$course, $assignment])"
                        label="Assignment"
                    />

                    {{-- Edit --}}
                    <a href="{{ route('instructor.courses.assignments.edit', [$course, $assignment]) }}"
                        class="px-3 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold rounded-lg transition-colors">
                        Edit Assignment
                    </a>

                    {{-- Delete with x-modal confirmation --}}
                    @if(!$assignment->hasSubmissions())
                        <div x-data="{ showDeleteModal: false }">
                            <button type="button" @click="showDeleteModal = true"
                                class="px-3 py-1.5 bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 text-xs font-semibold rounded-lg transition-colors">
                                Delete
                            </button>

                            <div x-show="showDeleteModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
                                <div class="fixed inset-0 bg-gray-900/50 backdrop-blur-xs transition-opacity" @click="showDeleteModal = false"></div>
                                <div class="flex min-h-full items-center justify-center p-4">
                                    <div class="relative bg-white rounded-xl max-w-md w-full p-6 shadow-xl border border-gray-100 space-y-4">
                                        <h3 class="text-base font-bold text-gray-900">Delete Assignment</h3>
                                        <p class="text-sm text-gray-600">
                                            Are you sure you want to delete <strong class="text-gray-900">{{ $assignment->title }}</strong>? This action cannot be undone.
                                        </p>
                                        <div class="flex justify-end gap-2 pt-2">
                                            <button type="button" @click="showDeleteModal = false" class="px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-100 rounded-lg">Cancel</button>
                                            <form action="{{ route('instructor.courses.assignments.destroy', [$course, $assignment]) }}" method="POST">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="px-4 py-2 text-xs font-semibold text-white bg-red-600 hover:bg-red-700 rounded-lg">Delete Assignment</button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @else
                        <button type="button" disabled
                            title="Assignments with submissions cannot be deleted. Move it to draft instead."
                            class="px-3 py-1.5 bg-gray-100 text-gray-400 border border-gray-200 text-xs font-semibold rounded-lg cursor-not-allowed">
                            Delete (Locked)
                        </button>
                    @endif
                </div>
            </div>

            {{-- Instructions (§7.4) --}}
            <div class="border-t border-gray-100 pt-4">
                <h4 class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Instructions</h4>
                <div class="text-sm text-gray-700 leading-relaxed whitespace-pre-line bg-gray-50 p-4 rounded-lg border border-gray-100">
                    {{ $assignment->instructions }}
                </div>
            </div>
        </div>

        {{-- Submission Summary Chips --}}
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('instructor.courses.assignments.show', [$course, $assignment]) }}"
                class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors {{ !request('status') ? 'bg-indigo-600 text-white' : 'bg-white text-gray-700 border border-gray-200 hover:bg-gray-50' }}">
                All Students ({{ $totalCount }})
            </a>
            <a href="{{ route('instructor.courses.assignments.show', [$course, $assignment, 'status' => 'missing', 'q' => request('q')]) }}"
                class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors {{ request('status') === 'missing' ? 'bg-indigo-600 text-white' : 'bg-white text-gray-700 border border-gray-200 hover:bg-gray-50' }}">
                Missing ({{ $missingCount }})
            </a>
            <a href="{{ route('instructor.courses.assignments.show', [$course, $assignment, 'status' => 'submitted', 'q' => request('q')]) }}"
                class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors {{ request('status') === 'submitted' ? 'bg-indigo-600 text-white' : 'bg-white text-gray-700 border border-gray-200 hover:bg-gray-50' }}">
                Submitted · Ungraded ({{ $submittedCount - $gradedCount }})
            </a>
            <a href="{{ route('instructor.courses.assignments.show', [$course, $assignment, 'status' => 'graded', 'q' => request('q')]) }}"
                class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors {{ request('status') === 'graded' ? 'bg-indigo-600 text-white' : 'bg-white text-gray-700 border border-gray-200 hover:bg-gray-50' }}">
                Graded ({{ $gradedCount }})
            </a>
        </div>

        {{-- Student Roster Table --}}
        <div class="bg-white border border-gray-200 rounded-xl shadow-xs overflow-hidden">
            <div class="p-4 bg-gray-50/75 border-b border-gray-200 flex flex-col sm:flex-row items-center justify-between gap-3">
                <h3 class="text-sm font-bold text-gray-900">Enrolled Student Submissions</h3>

                <form action="{{ route('instructor.courses.assignments.show', [$course, $assignment]) }}" method="GET" class="w-full sm:w-64">
                    <input type="hidden" name="status" value="{{ request('status') }}">
                    <div class="relative">
                        <input type="text" name="q" value="{{ request('q') }}" placeholder="Search by name or email..."
                            class="w-full pl-8 text-xs border-gray-300 rounded-lg shadow-xs focus:border-indigo-500 focus:ring-indigo-500">
                        <svg class="w-4 h-4 text-gray-400 absolute left-2.5 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                </form>
            </div>

            @if($students->isEmpty())
                <div class="p-8 text-center text-xs text-gray-500">
                    No enrolled students match the active filter criteria.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-left text-xs">
                        <thead class="bg-gray-50 text-gray-500 font-semibold uppercase tracking-wider">
                            <tr>
                                <th class="py-3 px-4">Student</th>
                                <th class="py-3 px-4">Status</th>
                                <th class="py-3 px-4">Submitted At</th>
                                <th class="py-3 px-4">Score</th>
                                <th class="py-3 px-4 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @foreach($students as $student)
                                @php
                                    $sub = $student->submissions->first();
                                    $hasSub = $sub !== null;
                                @endphp
                                <tr class="hover:bg-gray-50/75 transition-colors">
                                    <td class="py-3.5 px-4">
                                        <div class="font-bold text-gray-900">
                                            <x-user-name :user="$student" />
                                        </div>
                                        <div class="text-[11px] text-gray-400">{{ $student->email }}</div>
                                    </td>
                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        @if(!$hasSub)
                                            @if($assignment->isPastDue())
                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-red-50 text-red-700 border border-red-200">
                                                    Missing
                                                </span>
                                            @else
                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-gray-100 text-gray-600 border border-gray-200">
                                                    Not Submitted
                                                </span>
                                            @endif
                                        @elseif($sub->isGraded())
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                Graded
                                            </span>
                                        @elseif($sub->isLate())
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-orange-50 text-orange-700 border border-orange-200">
                                                Late
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                                Submitted
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 whitespace-nowrap text-gray-600">
                                        @if($hasSub)
                                            <span>{{ $sub->submitted_at->format('d M Y, H:i') }} WIB</span>
                                            @if($sub->isLate())
                                                <span class="text-[10px] text-orange-600 font-bold block">(Late)</span>
                                            @endif
                                        @else
                                            <span class="text-gray-400">&mdash;</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        @if($hasSub && $sub->isGraded())
                                            <span class="font-bold text-emerald-700">{{ $sub->score }}</span>
                                            <span class="text-gray-400">/ {{ $assignment->max_score }}</span>
                                        @else
                                            <span class="text-gray-400">&mdash;</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                        @if($hasSub)
                                            <a href="{{ route('instructor.courses.assignments.submissions.show', [$course, $assignment, $sub]) }}"
                                                class="inline-flex items-center gap-1 px-3 py-1 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-lg shadow-xs transition-colors">
                                                {{ $sub->isGraded() ? 'Review Grade' : 'Grade' }} &rarr;
                                            </a>
                                        @else
                                            <span class="text-xs text-gray-400 italic">No submission</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if($students->hasPages())
                    <div class="p-4 border-t border-gray-100">
                        {{ $students->links() }}
                    </div>
                @endif
            @endif
        </div>
    </div>
</x-instructor.course-layout>
