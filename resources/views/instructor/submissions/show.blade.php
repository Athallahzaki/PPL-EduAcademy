@php
    $student = $submission->student;
    $studentName = $student?->name ?? 'Deleted Student';
    $studentInitial = strtoupper(mb_substr($student?->name ?? '?', 0, 1));
@endphp

<x-instructor.course-layout :course="$course" :title="'Grade: ' . $studentName . ' - ' . $assignment->title">
    <div class="max-w-4xl mx-auto space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <nav class="flex items-center gap-2 text-xs text-gray-500 mb-1">
                    <a href="{{ route('instructor.courses.assignments.index', $course) }}" class="hover:underline">Assignments</a>
                    <span>&rsaquo;</span>
                    <a href="{{ route('instructor.courses.assignments.show', [$course, $assignment]) }}" class="hover:underline">{{ $assignment->title }}</a>
                    <span>&rsaquo;</span>
                    <span class="text-gray-900 font-semibold">{{ $studentName }}</span>
                </nav>
                <h2 class="text-xl font-bold text-gray-900">Submission Review</h2>
            </div>
            <a href="{{ route('instructor.courses.assignments.show', [$course, $assignment]) }}" class="text-xs text-gray-600 hover:underline">
                &larr; Back to Roster
            </a>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Left 2 cols: Student Work --}}
            <div class="lg:col-span-2 space-y-6">
                {{-- Meta details --}}
                <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-xs space-y-3">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <span class="w-10 h-10 rounded-full bg-indigo-100 text-indigo-700 font-bold text-sm flex items-center justify-center">
                                {{ $studentInitial }}
                            </span>
                            <div>
                                <h3 class="text-sm font-bold text-gray-900">
                                    @if($student)
                                        <x-user-name :user="$student" />
                                    @else
                                        <span>Deleted Student</span>
                                    @endif
                                </h3>
                                <p class="text-xs text-gray-500">{{ $student?->email ?? 'Account no longer available' }}</p>
                            </div>
                        </div>

                        <div class="text-right">
                            <span class="text-xs text-gray-500 block">Submitted At</span>
                            <span class="text-xs font-semibold text-gray-900">{{ $submission->submitted_at?->format('d M Y, H:i') ?? 'N/A' }} WIB</span>
                            @if($submission->isLate())
                                <span class="inline-flex px-2 py-0.5 rounded text-[11px] font-bold bg-orange-100 text-orange-800 border border-orange-200 mt-1">
                                    Late Submission
                                </span>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Attached File --}}
                @if($submission->hasFile())
                    <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-xs space-y-3">
                        <h4 class="text-xs font-bold text-gray-500 uppercase tracking-wider">Submitted File</h4>
                        <div class="flex items-center justify-between p-3.5 bg-gray-50 rounded-lg border border-gray-200">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <svg class="w-6 h-6 text-indigo-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 0 01-2 2z"/>
                                </svg>
                                <span class="text-sm font-medium text-gray-900 truncate" title="{{ $submission->original_filename }}">
                                    {{ $submission->original_filename }}
                                </span>
                            </div>

                            <a href="{{ route('instructor.courses.assignments.submissions.download', [$course, $assignment, $submission]) }}"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-lg shadow-xs transition-colors shrink-0">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                                </svg>
                                <span>Download File</span>
                            </a>
                        </div>
                    </div>
                @endif

                {{-- Text Answer --}}
                @if($submission->answer_text)
                    <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-xs space-y-3">
                        <h4 class="text-xs font-bold text-gray-500 uppercase tracking-wider">Written Answer</h4>
                        <div class="text-sm text-gray-800 leading-relaxed whitespace-pre-line bg-gray-50 p-4 rounded-lg border border-gray-200">
                            {{ $submission->answer_text }}
                        </div>
                    </div>
                @endif
            </div>

            {{-- Right 1 col: Grading Card --}}
            <div class="space-y-6">
                <x-card>
                    <x-slot:header>
                        <h3 class="text-base font-bold text-gray-900">
                            {{ $submission->isGraded() ? 'Update Grade' : 'Grade Submission' }}
                        </h3>
                    </x-slot:header>

                    <form action="{{ route('instructor.courses.assignments.submissions.grade', [$course, $assignment, $submission]) }}" method="POST" class="space-y-4">
                        @csrf
                        @method('PUT')

                        <div>
                            <label for="score" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">
                                Awarded Score <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <input type="number" name="score" id="score" required min="0" max="{{ $assignment->max_score }}"
                                    value="{{ old('score', $submission->score) }}"
                                    class="w-full text-sm border-gray-300 rounded-lg shadow-xs focus:border-indigo-500 focus:ring-indigo-500 pr-16"
                                    placeholder="0 - {{ $assignment->max_score }}">
                                <span class="absolute right-3 top-2.5 text-xs text-gray-400 font-semibold">/ {{ $assignment->max_score }}</span>
                            </div>
                            @error('score')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="feedback" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">
                                Instructor Feedback (Optional)
                            </label>
                            <textarea name="feedback" id="feedback" rows="4" maxlength="2000"
                                class="w-full text-sm border-gray-300 rounded-lg shadow-xs focus:border-indigo-500 focus:ring-indigo-500"
                                placeholder="Constructive feedback for the student...">{{ old('feedback', $submission->feedback) }}</textarea>
                            <p class="text-[11px] text-gray-400 mt-1">Maximum 2000 characters.</p>
                            @error('feedback')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="pt-2">
                            <button type="submit"
                                class="w-full py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-lg shadow-xs transition-colors">
                                {{ $submission->isGraded() ? 'Save Updated Grade' : 'Submit Grade' }}
                            </button>
                        </div>
                    </form>

                    @if($submission->isGraded())
                        <div class="pt-4 border-t border-gray-100" x-data="{ showReopenModal: false }">
                            <button type="button" @click="showReopenModal = true"
                                class="w-full py-2 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-xs font-semibold rounded-lg transition-colors">
                                Reopen Submission
                            </button>

                            <div x-show="showReopenModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
                                <div class="fixed inset-0 bg-gray-900/50 backdrop-blur-xs transition-opacity" @click="showReopenModal = false"></div>
                                <div class="flex min-h-full items-center justify-center p-4">
                                    <div class="relative bg-white rounded-xl max-w-sm w-full p-5 shadow-xl border border-gray-100 space-y-3">
                                        <h4 class="text-sm font-bold text-gray-900">Reopen Submission?</h4>
                                        <p class="text-xs text-gray-600">
                                            Reopening clears the grade and feedback, allowing the student to revise and resubmit their coursework.
                                        </p>
                                        <div class="flex justify-end gap-2 pt-2">
                                            <button type="button" @click="showReopenModal = false" class="px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-100 rounded-lg">Cancel</button>
                                            <form action="{{ route('instructor.courses.assignments.submissions.reopen', [$course, $assignment, $submission]) }}" method="POST">
                                                @csrf
                                                <button type="submit" class="px-3 py-1.5 text-xs font-semibold text-white bg-amber-600 hover:bg-amber-700 rounded-lg">Reopen</button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                </x-card>
            </div>
        </div>
    </div>
</x-instructor.course-layout>
