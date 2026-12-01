<x-instructor.course-layout :course="$course" title="Assignments - {{ $course->title }}">
    <div class="space-y-6">
        {{-- Header Bar --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white p-5 rounded-xl border border-gray-200 shadow-xs">
            <div>
                <h2 class="text-lg font-bold text-gray-900">Course Assignments</h2>
                <p class="text-xs text-gray-500 mt-0.5">
                    Track coursework, review student submissions, and grade assignments across modules.
                </p>
            </div>
            <div>
                <a href="{{ route('instructor.courses.modules.index', $course) }}"
                    class="inline-flex items-center gap-1.5 px-4 py-2 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-semibold rounded-lg border border-indigo-200 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    Add Assignment via Modules
                </a>
            </div>
        </div>

        {{-- Filter Bar --}}
        <div class="bg-white p-4 rounded-xl border border-gray-200 shadow-xs flex flex-col md:flex-row items-center justify-between gap-4">
            <form action="{{ route('instructor.courses.assignments.index', $course) }}" method="GET" class="flex flex-wrap items-center gap-3 w-full md:w-auto">
                {{-- Module Filter --}}
                <div class="w-full sm:w-56">
                    <select name="module" onchange="this.form.submit()" class="w-full text-xs border-gray-300 rounded-lg shadow-xs focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">All Modules</option>
                        @foreach($modules as $mod)
                            <option value="{{ $mod->id }}" {{ request('module') == $mod->id ? 'selected' : '' }}>
                                Module {{ $mod->position }}: {{ \Illuminate\Support\Str::limit($mod->title, 25) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Search by Title --}}
                <div class="relative w-full sm:w-64">
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Search assignments..."
                        class="w-full pl-8 text-xs border-gray-300 rounded-lg shadow-xs focus:border-indigo-500 focus:ring-indigo-500">
                    <svg class="w-4 h-4 text-gray-400 absolute left-2.5 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>

                <button type="submit" class="px-3 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold rounded-lg transition-colors">
                    Filter
                </button>

                @if(request()->hasAny(['module', 'q']))
                    <a href="{{ route('instructor.courses.assignments.index', $course) }}" class="text-xs text-gray-500 hover:text-indigo-600 underline">
                        Reset filters
                    </a>
                @endif
            </form>
        </div>

        {{-- Assignments Table --}}
        @if($assignments->isEmpty())
            <x-empty-state
                title="No assignments found"
                description="No assignments have been created yet, or none match the active filters. You can create an assignment directly inside any module."
                icon="collection">
                <div class="mt-4">
                    <a href="{{ route('instructor.courses.modules.index', $course) }}"
                        class="inline-flex items-center gap-1.5 px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-lg shadow-xs transition-colors">
                        Go to Modules &rarr;
                    </a>
                </div>
            </x-empty-state>
        @else
            <div class="bg-white border border-gray-200 rounded-xl shadow-xs overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-left text-xs">
                        <thead class="bg-gray-50 text-gray-500 font-semibold uppercase tracking-wider">
                            <tr>
                                <th class="py-3 px-4">Assignment</th>
                                <th class="py-3 px-4">Module</th>
                                <th class="py-3 px-4">Due Date</th>
                                <th class="py-3 px-4">Submission Type</th>
                                <th class="py-3 px-4">Status</th>
                                <th class="py-3 px-4">Submissions</th>
                                <th class="py-3 px-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @foreach($assignments as $assignment)
                                <tr class="hover:bg-gray-50/75 transition-colors">
                                    <td class="py-3.5 px-4">
                                        <a href="{{ route('instructor.courses.assignments.show', [$course, $assignment]) }}"
                                            class="font-bold text-gray-900 hover:text-indigo-600">
                                            {{ $assignment->title }}
                                        </a>
                                        <span class="block text-[11px] text-gray-400 mt-0.5">Max Score: {{ $assignment->max_score }}</span>
                                    </td>
                                    <td class="py-3.5 px-4 text-gray-600 whitespace-nowrap">
                                        <span class="font-medium text-gray-900">Module {{ $assignment->module->position }}</span>
                                        <span class="block text-[11px] text-gray-400 truncate max-w-xs">{{ $assignment->module->title }}</span>
                                    </td>
                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        <x-due-date :due-at="$assignment->due_at" />
                                    </td>
                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        <x-submission-type-badge :type="$assignment->submission_type" />
                                    </td>
                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        @if($assignment->is_published)
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Published
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs font-semibold bg-gray-100 text-gray-600 border border-gray-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-gray-400"></span> Draft
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        <span class="font-semibold text-gray-900">
                                            {{ $assignment->total_submissions_count }} / {{ $enrolledStudentsCount }}
                                        </span>
                                        @if($assignment->ungraded_submissions_count > 0)
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800 ml-1">
                                                {{ $assignment->ungraded_submissions_count }} ungraded
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 text-right whitespace-nowrap space-x-2">
                                        <a href="{{ route('instructor.courses.assignments.show', [$course, $assignment]) }}"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 rounded border border-indigo-200 transition-colors">
                                            Open Roster &rarr;
                                        </a>
                                        <a href="{{ route('instructor.courses.assignments.edit', [$course, $assignment]) }}"
                                            class="p-1 text-gray-500 hover:text-gray-900 rounded transition-colors"
                                            title="Edit Assignment">
                                            <svg class="w-4 h-4 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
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
</x-instructor.course-layout>
