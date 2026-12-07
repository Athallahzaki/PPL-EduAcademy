<x-layouts.app title="Assignments & Quizzes">
    <div class="space-y-6">
        {{-- Header Bar --}}
        <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-bold text-gray-900">Assignments & Quizzes</h1>
                <p class="text-xs text-gray-500 mt-0.5">
                    View upcoming deadlines, track your coursework, and check instructor feedback across all enrolled classes.
                </p>
            </div>
            <div>
                <a href="{{ route('student.courses.index') }}"
                    class="inline-flex items-center gap-1.5 px-4 py-2 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-semibold rounded-lg border border-indigo-200 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                    </svg>
                    My Enrolled Classes
                </a>
            </div>
        </div>

        {{-- Filter Chips (§8.4) --}}
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('student.assignments.index', ['filter' => 'all']) }}"
                class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-colors {{ $filter === 'all' ? 'bg-indigo-600 text-white' : 'bg-white text-gray-700 border border-gray-200 hover:bg-gray-50' }}">
                All Assignments
            </a>
            <a href="{{ route('student.assignments.index', ['filter' => 'todo']) }}"
                class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-colors {{ $filter === 'todo' ? 'bg-indigo-600 text-white' : 'bg-white text-gray-700 border border-gray-200 hover:bg-gray-50' }}">
                To Do
            </a>
            <a href="{{ route('student.assignments.index', ['filter' => 'overdue']) }}"
                class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-colors {{ $filter === 'overdue' ? 'bg-indigo-600 text-white' : 'bg-white text-gray-700 border border-gray-200 hover:bg-gray-50' }}">
                Overdue
            </a>
            <a href="{{ route('student.assignments.index', ['filter' => 'submitted']) }}"
                class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-colors {{ $filter === 'submitted' ? 'bg-indigo-600 text-white' : 'bg-white text-gray-700 border border-gray-200 hover:bg-gray-50' }}">
                Submitted
            </a>
            <a href="{{ route('student.assignments.index', ['filter' => 'graded']) }}"
                class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-colors {{ $filter === 'graded' ? 'bg-indigo-600 text-white' : 'bg-white text-gray-700 border border-gray-200 hover:bg-gray-50' }}">
                Graded
            </a>
        </div>

        {{-- Assignments Table / Cards --}}
        @if($assignments->isEmpty())
            <x-empty-state
                title="No assignments found"
                description="There are no assignments matching your current filter. Check back later or view your enrolled classes."
                icon="clipboard-list"
            />
        @else
            <div class="bg-white border border-gray-200 rounded-xl shadow-xs overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-left text-xs">
                        <thead class="bg-gray-50 text-gray-500 font-semibold uppercase tracking-wider">
                            <tr>
                                <th class="py-3 px-4">Assignment & Class</th>
                                <th class="py-3 px-4">Due Date</th>
                                <th class="py-3 px-4">Submission Type</th>
                                <th class="py-3 px-4">Status</th>
                                <th class="py-3 px-4">Score</th>
                                <th class="py-3 px-4 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @foreach($assignments as $assignment)
                                @php
                                    $course = $assignment->module->course;
                                    $status = $assignment->statusFor(auth()->user());
                                @endphp
                                <tr class="hover:bg-gray-50/75 transition-colors">
                                    <td class="py-3.5 px-4">
                                        <a href="{{ route('student.courses.assignments.show', [$course, $assignment]) }}"
                                            class="font-bold text-gray-900 hover:text-indigo-600 text-sm">
                                            {{ $assignment->title }}
                                        </a>
                                        <div class="flex items-center gap-2 text-[11px] text-gray-500 mt-0.5">
                                            <span class="font-medium text-indigo-700">{{ $course->title }}</span>
                                            <span>&middot;</span>
                                            <span>Module {{ $assignment->module->position }}: {{ $assignment->module->title }}</span>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        <x-due-date :due-at="$assignment->due_at" />
                                    </td>
                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        <x-submission-type-badge :type="$assignment->submission_type" />
                                    </td>
                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        <x-assignment-status-badge :status="$status" />
                                    </td>
                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        @if($status->submission && $status->submission->isGraded())
                                            <span class="font-bold text-emerald-700">{{ $status->submission->score }}</span>
                                            <span class="text-gray-400">/ {{ $assignment->max_score }}</span>
                                        @else
                                            <span class="text-gray-400">&mdash;</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                        <a href="{{ route('student.courses.assignments.show', [$course, $assignment]) }}"
                                            class="inline-flex items-center gap-1 px-3 py-1 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-lg shadow-xs transition-colors">
                                            <span>{{ $status->isSubmitted() ? 'View Work' : 'Submit' }}</span>
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                            </svg>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if($assignments->hasPages())
                    <div class="p-4 border-t border-gray-100">
                        {{ $assignments->links() }}
                    </div>
                @endif
            </div>
        @endif
    </div>
</x-layouts.app>
