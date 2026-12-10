<x-instructor.course-layout :course="$course" title="Edit Assignment - {{ $assignment->title }}">
    <div class="max-w-3xl mx-auto space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-lg font-bold text-gray-900">Edit Assignment</h2>
                <p class="text-xs text-gray-500">Module: <strong>{{ $assignment->module->title }}</strong></p>
            </div>
            <a href="{{ route('instructor.courses.assignments.show', [$course, $assignment]) }}" class="text-xs text-gray-600 hover:underline">
                &larr; Back to Assignment
            </a>
        </div>

        @if($hasSubmissions)
            <div class="p-4 bg-amber-50 border border-amber-200 rounded-xl flex items-start gap-3 text-xs text-amber-800">
                <svg class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <div>
                    <span class="font-bold">Submissions have been received for this assignment.</span>
                    <p class="mt-0.5">
                        The submission type is locked to protect student work. The maximum score cannot be set lower than the highest score already awarded ({{ $highestScore }}).
                    </p>
                </div>
            </div>
        @endif

        <x-card>
            <form action="{{ route('instructor.courses.assignments.update', [$course, $assignment]) }}" method="POST" class="space-y-5">
                @csrf
                @method('PUT')

                {{-- Title --}}
                <div>
                    <label for="title" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">
                        Assignment Title <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="title" id="title" required maxlength="150"
                        value="{{ old('title', $assignment->title) }}"
                        class="w-full text-sm border-gray-300 rounded-lg shadow-xs focus:border-indigo-500 focus:ring-indigo-500">
                    @error('title')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Instructions --}}
                <div>
                    <label for="instructions" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">
                        Instructions <span class="text-red-500">*</span>
                    </label>
                    <textarea name="instructions" id="instructions" rows="6" required minlength="10" maxlength="5000"
                        class="w-full text-sm border-gray-300 rounded-lg shadow-xs focus:border-indigo-500 focus:ring-indigo-500 font-sans">{{ old('instructions', $assignment->instructions) }}</textarea>
                    <p class="text-[11px] text-gray-400 mt-1">Plain text formatted instructions, between 10 and 5000 characters.</p>
                    @error('instructions')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Submission Type --}}
                <div>
                    <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-2">
                        Accepted Submission Type <span class="text-red-500">*</span>
                    </label>
                    @if($hasSubmissions)
                        <input type="hidden" name="submission_type" value="{{ $assignment->submission_type->value }}">
                        <div class="p-3 bg-gray-50 border border-gray-200 rounded-lg flex items-center justify-between">
                            <x-submission-type-badge :type="$assignment->submission_type" />
                            <span class="text-xs text-gray-400 italic">Locked (submissions exist)</span>
                        </div>
                    @else
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <label class="flex items-center gap-2.5 p-3 border rounded-lg cursor-pointer hover:border-gray-300 text-xs font-medium text-gray-800">
                                <input type="radio" name="submission_type" value="file" {{ old('submission_type', $assignment->submission_type->value) === 'file' ? 'checked' : '' }} class="text-indigo-600 focus:ring-indigo-500">
                                <div>
                                    <span class="font-bold block">File Upload</span>
                                    <span class="text-[11px] text-gray-500">PDF, Office, Zip, etc.</span>
                                </div>
                            </label>
                            <label class="flex items-center gap-2.5 p-3 border rounded-lg cursor-pointer hover:border-gray-300 text-xs font-medium text-gray-800">
                                <input type="radio" name="submission_type" value="text" {{ old('submission_type', $assignment->submission_type->value) === 'text' ? 'checked' : '' }} class="text-indigo-600 focus:ring-indigo-500">
                                <div>
                                    <span class="font-bold block">Text Answer</span>
                                    <span class="text-[11px] text-gray-500">Direct written answer</span>
                                </div>
                            </label>
                            <label class="flex items-center gap-2.5 p-3 border rounded-lg cursor-pointer hover:border-gray-300 text-xs font-medium text-gray-800">
                                <input type="radio" name="submission_type" value="both" {{ old('submission_type', $assignment->submission_type->value) === 'both' ? 'checked' : '' }} class="text-indigo-600 focus:ring-indigo-500">
                                <div>
                                    <span class="font-bold block">File or Text</span>
                                    <span class="text-[11px] text-gray-500">Student may provide either</span>
                                </div>
                            </label>
                        </div>
                    @endif
                    @error('submission_type')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Due Date & Max Score --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="due_at" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">
                            Due Date & Time (WIB) <span class="text-red-500">*</span>
                        </label>
                        <input type="datetime-local" name="due_at" id="due_at" required
                            value="{{ old('due_at', $assignment->due_at->format('Y-m-d\TH:i')) }}"
                            class="w-full text-sm border-gray-300 rounded-lg shadow-xs focus:border-indigo-500 focus:ring-indigo-500">
                        <p class="text-[11px] text-gray-400 mt-1">Interpreted in Asia/Jakarta (WIB) timezone.</p>
                        @error('due_at')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="max_score" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">
                            Maximum Score <span class="text-red-500">*</span>
                        </label>
                        <input type="number" name="max_score" id="max_score" required min="{{ max(1, $highestScore) }}" max="1000"
                            value="{{ old('max_score', $assignment->max_score) }}"
                            class="w-full text-sm border-gray-300 rounded-lg shadow-xs focus:border-indigo-500 focus:ring-indigo-500">
                        @if($highestScore > 0)
                            <p class="text-[11px] text-amber-600 mt-1">Must be at least {{ $highestScore }} (highest score awarded).</p>
                        @else
                            <p class="text-[11px] text-gray-400 mt-1">Maximum points awardable (1 - 1000).</p>
                        @endif
                        @error('max_score')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="pt-4 border-t border-gray-100 flex items-center justify-end gap-3">
                    <a href="{{ route('instructor.courses.assignments.show', [$course, $assignment]) }}"
                        class="px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-100 rounded-lg transition-colors">
                        Cancel
                    </a>
                    <button type="submit"
                        class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-lg shadow-xs transition-colors">
                        Save Changes
                    </button>
                </div>
            </form>
        </x-card>
    </div>
</x-instructor.course-layout>
