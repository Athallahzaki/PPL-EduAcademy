<x-instructor.course-layout :course="$course" title="Create Assignment - {{ $module->title }}">
    <div class="max-w-3xl mx-auto space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-lg font-bold text-gray-900">Add Assignment</h2>
                <p class="text-xs text-gray-500">Module: <strong>{{ $module->title }}</strong></p>
            </div>
            <a href="{{ route('instructor.courses.modules.index', $course) }}" class="text-xs text-gray-600 hover:underline">
                &larr; Back to Modules
            </a>
        </div>

        <x-card>
            <form action="{{ route('instructor.courses.modules.assignments.store', [$course, $module]) }}" method="POST" class="space-y-5">
                @csrf

                {{-- Title --}}
                <div>
                    <label for="title" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">
                        Assignment Title <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="title" id="title" required maxlength="150" value="{{ old('title') }}"
                        class="w-full text-sm border-gray-300 rounded-lg shadow-xs focus:border-indigo-500 focus:ring-indigo-500"
                        placeholder="e.g. Building an Authentication Middleware">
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
                        class="w-full text-sm border-gray-300 rounded-lg shadow-xs focus:border-indigo-500 focus:ring-indigo-500 font-sans"
                        placeholder="Detail the coursework requirements, grading expectations, and guidelines...">{{ old('instructions') }}</textarea>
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
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <label class="flex items-center gap-2.5 p-3 border rounded-lg cursor-pointer hover:border-gray-300 text-xs font-medium text-gray-800">
                            <input type="radio" name="submission_type" value="file" {{ old('submission_type', 'file') === 'file' ? 'checked' : '' }} class="text-indigo-600 focus:ring-indigo-500">
                            <div>
                                <span class="font-bold block">File Upload</span>
                                <span class="text-[11px] text-gray-500">PDF, Office, Zip, etc.</span>
                            </div>
                        </label>
                        <label class="flex items-center gap-2.5 p-3 border rounded-lg cursor-pointer hover:border-gray-300 text-xs font-medium text-gray-800">
                            <input type="radio" name="submission_type" value="text" {{ old('submission_type') === 'text' ? 'checked' : '' }} class="text-indigo-600 focus:ring-indigo-500">
                            <div>
                                <span class="font-bold block">Text Answer</span>
                                <span class="text-[11px] text-gray-500">Direct written answer</span>
                            </div>
                        </label>
                        <label class="flex items-center gap-2.5 p-3 border rounded-lg cursor-pointer hover:border-gray-300 text-xs font-medium text-gray-800">
                            <input type="radio" name="submission_type" value="both" {{ old('submission_type') === 'both' ? 'checked' : '' }} class="text-indigo-600 focus:ring-indigo-500">
                            <div>
                                <span class="font-bold block">File or Text</span>
                                <span class="text-[11px] text-gray-500">Student may provide either</span>
                            </div>
                        </label>
                    </div>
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
                            value="{{ old('due_at', now()->addDays(7)->format('Y-m-d\TH:i')) }}"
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
                        <input type="number" name="max_score" id="max_score" required min="1" max="1000"
                            value="{{ old('max_score', 100) }}"
                            class="w-full text-sm border-gray-300 rounded-lg shadow-xs focus:border-indigo-500 focus:ring-indigo-500">
                        <p class="text-[11px] text-gray-400 mt-1">Maximum points awardable (1 - 1000).</p>
                        @error('max_score')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="pt-4 border-t border-gray-100 flex items-center justify-end gap-3">
                    <a href="{{ route('instructor.courses.modules.index', $course) }}"
                        class="px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-100 rounded-lg transition-colors">
                        Cancel
                    </a>
                    <button type="submit"
                        class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-lg shadow-xs transition-colors">
                        Create Assignment
                    </button>
                </div>
            </form>
        </x-card>
    </div>
</x-instructor.course-layout>
