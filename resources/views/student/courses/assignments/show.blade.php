<x-student.course-layout :course="$course" title="{{ $assignment->title }} - {{ $course->title }}">
    <div class="max-w-4xl mx-auto space-y-6">
        @php
            $isArchived = $course->status === \App\Enums\CourseStatus::Archived;
            $hasSubmission = $submission !== null;
            $isGraded = $hasSubmission && $submission->isGraded();
            $status = $assignment->statusFor(auth()->user());
        @endphp

        {{-- Breadcrumb & Back --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-white p-4 rounded-xl border border-gray-200 shadow-xs">
            <nav class="flex items-center gap-2 text-xs text-gray-500 overflow-x-auto py-1">
                <a href="{{ route('student.courses.show', $course) }}" class="hover:underline flex-shrink-0">{{ $course->title }}</a>
                <span>&rsaquo;</span>
                <a href="{{ route('student.courses.assignments.index', $course) }}" class="hover:underline flex-shrink-0">Assignments</a>
                <span>&rsaquo;</span>
                <span class="font-semibold text-gray-900 truncate">{{ $assignment->title }}</span>
            </nav>

            <a href="{{ route('student.courses.assignments.index', $course) }}"
                class="inline-flex items-center gap-1 text-xs font-semibold text-indigo-600 hover:text-indigo-800 self-start sm:self-auto flex-shrink-0">
                &larr; Back to Assignments
            </a>
        </div>

        {{-- Assignment Header & Instructions Card --}}
        <div class="bg-white rounded-xl border border-gray-200 p-6 sm:p-7 shadow-xs space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-gray-100 pb-4">
                <div class="space-y-1">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="text-xs font-semibold text-indigo-700 bg-indigo-50 px-2.5 py-0.5 rounded border border-indigo-200">
                            Module {{ $assignment->module->position }}: {{ $assignment->module->title }}
                        </span>
                        <x-submission-type-badge :type="$assignment->submission_type" />
                        <x-assignment-status-badge :status="$status" />
                    </div>
                    <h1 class="text-xl sm:text-2xl font-bold text-gray-900 pt-1">{{ $assignment->title }}</h1>
                </div>

                <div class="text-right self-start sm:self-auto space-y-1">
                    <span class="text-xs text-gray-500 block">Maximum Score</span>
                    <span class="text-lg font-bold text-gray-900">{{ $assignment->max_score }} pts</span>
                </div>
            </div>

            <div class="flex items-center gap-4 text-xs text-gray-600">
                <div>
                    <span class="font-semibold text-gray-700">Due Date:</span>
                    <x-due-date :due-at="$assignment->due_at" />
                </div>
            </div>

            <div class="space-y-2 pt-2">
                <h3 class="text-xs font-bold text-gray-500 uppercase tracking-wider">Instructions</h3>
                <div class="text-sm text-gray-800 leading-relaxed whitespace-pre-line bg-gray-50 p-4 sm:p-5 rounded-lg border border-gray-200">
                    {{ $assignment->instructions }}
                </div>
            </div>
        </div>

        {{-- Archived Notice --}}
        @if($isArchived)
            <div class="p-4 bg-gray-50 border border-gray-200 rounded-xl text-xs text-gray-700 flex items-center gap-2">
                <svg class="w-4 h-4 text-gray-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <span>This class is archived. New submissions or revisions are closed.</span>
            </div>
        @endif

        {{-- Existing Submission Section (§8.2) --}}
        @if($hasSubmission)
            <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-xs space-y-5">
                <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                    <div class="flex items-center gap-2">
                        <h3 class="text-base font-bold text-gray-900">Your Current Submission</h3>
                        @if($submission->isLate())
                            <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-orange-100 text-orange-800 border border-orange-200">
                                Late
                            </span>
                        @endif
                    </div>

                    <span class="text-xs text-gray-500">
                        Submitted: {{ $submission->submitted_at->format('d M Y, H:i') }} WIB
                    </span>
                </div>

                {{-- Graded Feedback Box --}}
                @if($isGraded)
                    <div class="p-5 bg-emerald-50/75 border border-emerald-200 rounded-xl space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold uppercase tracking-wider text-emerald-800">Instructor Evaluation</span>
                            <span class="text-lg font-bold text-emerald-700">
                                {{ $submission->score }} / {{ $assignment->max_score }}
                            </span>
                        </div>

                        @if($submission->feedback)
                            <div class="text-xs text-emerald-900 pt-2 border-t border-emerald-200 whitespace-pre-line leading-relaxed">
                                <span class="font-semibold block mb-1">Feedback:</span>
                                {{ $submission->feedback }}
                            </div>
                        @endif

                        <p class="text-[11px] text-emerald-700 pt-2 font-medium">
                            Graded &mdash; this submission is locked.
                        </p>
                    </div>
                @endif

                {{-- Submitted File --}}
                @if($submission->hasFile())
                    <div class="p-3.5 bg-gray-50 rounded-lg border border-gray-200 flex items-center justify-between">
                        <div class="flex items-center gap-2 min-w-0">
                            <svg class="w-5 h-5 text-indigo-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            <span class="text-xs font-medium text-gray-900 truncate" title="{{ $submission->original_filename }}">
                                {{ $submission->original_filename }}
                            </span>
                        </div>

                        <a href="{{ route('student.courses.assignments.submission.download', [$course, $assignment]) }}"
                            class="inline-flex items-center gap-1.5 px-3 py-1 bg-white hover:bg-gray-100 text-gray-700 border border-gray-200 text-xs font-semibold rounded-md shadow-xs transition-colors shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                            </svg>
                            <span>Download</span>
                        </a>
                    </div>
                @endif

                {{-- Submitted Text Answer --}}
                @if($submission->answer_text)
                    <div class="space-y-1">
                        <h4 class="text-xs font-bold text-gray-500 uppercase tracking-wider">Your Written Answer</h4>
                        <div class="text-xs text-gray-800 bg-gray-50 p-4 rounded-lg border border-gray-200 whitespace-pre-line leading-relaxed">
                            {{ $submission->answer_text }}
                        </div>
                    </div>
                @endif
            </div>
        @endif

        {{-- Submission Form (shown unless locked by grade or archived) --}}
        @if(!$isGraded && !$isArchived)
            <x-card>
                <x-slot:header>
                    <h3 class="text-base font-bold text-gray-900">
                        {{ $hasSubmission ? 'Resubmit Your Work' : 'Submit Assignment' }}
                    </h3>
                </x-slot:header>

                @if($hasSubmission)
                    <div class="p-3 bg-indigo-50 border border-indigo-200 rounded-lg text-xs text-indigo-900 mb-4">
                        You have already submitted this assignment. Uploading a new file or updating your answer will overwrite your previous submission. Resubmission is allowed until the instructor grades your work.
                    </div>
                @endif

                <form action="{{ route('student.courses.assignments.submission.store', [$course, $assignment]) }}" method="POST" enctype="multipart/form-data" class="space-y-5">
                    @csrf

                    {{-- File Upload Field (if file or both) --}}
                    @if($assignment->submission_type->acceptsFile())
                        <div class="space-y-2">
                            <label for="file" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider">
                                File Attachment
                                @if($assignment->submission_type->value === 'file' && !$hasSubmission)
                                    <span class="text-red-500">*</span>
                                @endif
                            </label>

                            <input type="file" name="file" id="file"
                                accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.txt,.zip,.jpg,.jpeg,.png"
                                class="w-full text-xs text-gray-700 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 border border-gray-300 rounded-lg shadow-xs cursor-pointer">

                            <x-file-requirements />

                            @error('file')
                                <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif

                    {{-- Text Answer Field (if text or both) --}}
                    @if($assignment->submission_type->acceptsText())
                        <div class="space-y-2">
                            <label for="answer_text" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider">
                                Text Answer
                                @if($assignment->submission_type->value === 'text')
                                    <span class="text-red-500">*</span>
                                @endif
                            </label>

                            <textarea name="answer_text" id="answer_text" rows="8" maxlength="20000"
                                class="w-full text-sm border-gray-300 rounded-lg shadow-xs focus:border-indigo-500 focus:ring-indigo-500"
                                placeholder="Type or paste your coursework answer here...">{{ old('answer_text', $submission->answer_text ?? '') }}</textarea>

                            <p class="text-[11px] text-gray-400">Maximum 20,000 characters.</p>

                            @error('answer_text')
                                <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif

                    <div class="pt-4 border-t border-gray-100 flex items-center justify-end">
                        <button type="submit"
                            class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-lg shadow-xs transition-colors">
                            {{ $hasSubmission ? 'Save Resubmission' : 'Submit Assignment' }}
                        </button>
                    </div>
                </form>
            </x-card>
        @endif
    </div>
</x-student.course-layout>
