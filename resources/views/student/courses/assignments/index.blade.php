<x-student.course-layout :course="$course" title="Assignments - {{ $course->title }}">
    <div class="space-y-6">
        {{-- Header Bar --}}
        <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h2 class="text-lg font-bold text-gray-900">Course Assignments</h2>
                <p class="text-xs text-gray-500 mt-0.5">
                    Complete your coursework, submit files or answers, and view grading feedback.
                </p>
            </div>
        </div>

        {{-- Assignments Table --}}
        @if($assignments->isEmpty())
            <x-empty-state
                title="No assignments available yet"
                description="Your instructor has not published any assignments for this course yet. Check back soon!"
                icon="clipboard-list"
            />
        @else
            <div class="bg-white border border-gray-200 rounded-xl shadow-xs overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-left text-xs">
                        <thead class="bg-gray-50 text-gray-500 font-semibold uppercase tracking-wider">
                            <tr>
                                <th class="py-3 px-4">Assignment</th>
                                <th class="py-3 px-4">Module</th>
                                <th class="py-3 px-4">Due Date</th>
                                <th class="py-3 px-4">Type</th>
                                <th class="py-3 px-4">Status</th>
                                <th class="py-3 px-4">Score</th>
                                <th class="py-3 px-4 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @foreach($assignments as $assignment)
                                @php
                                    $status = $assignment->statusFor(auth()->user());
                                @endphp
                                <tr class="hover:bg-gray-50/75 transition-colors">
                                    <td class="py-3.5 px-4">
                                        <a href="{{ route('student.courses.assignments.show', [$course, $assignment]) }}"
                                            class="font-bold text-gray-900 hover:text-indigo-600 text-sm">
                                            {{ $assignment->title }}
                                        </a>
                                    </td>
                                    <td class="py-3.5 px-4 whitespace-nowrap text-gray-600">
                                        Module {{ $assignment->module->position }}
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
</x-student.course-layout>
