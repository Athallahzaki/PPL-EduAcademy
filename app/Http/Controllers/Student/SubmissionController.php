<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\Student\SubmitAssignmentRequest;
use App\Models\Assignment;
use App\Models\Course;
use App\Services\StudentSubmissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubmissionController extends Controller
{
    public function __construct(private readonly StudentSubmissionService $submissionService)
    {
    }

    /**
     * Store or update student submission for an assignment.
     */
    public function store(SubmitAssignmentRequest $request, Course $course, Assignment $assignment): RedirectResponse
    {
        Gate::authorize('submit', $assignment);
        abort_unless($assignment->belongsToCourse($course), 404);

        $submission = $this->submissionService->submit(
            assignment: $assignment,
            student: $request->user(),
            answerText: $request->input('answer_text'),
            hasAnswerField: $request->filled('answer_text'),
            file: $request->file('file'),
        );

        $message = 'Your submission has been saved.';
        if ($submission->isLate()) {
            $message .= ' Note: this submission is late.';
        }

        return redirect()->route('student.courses.assignments.show', [$course, $assignment])
            ->with('success', $message);
    }

    /**
     * Download student's own submission file.
     */
    public function download(Course $course, Assignment $assignment): StreamedResponse
    {
        abort_unless($assignment->belongsToCourse($course), 404);

        $submission = $assignment->submissions()
            ->where('student_id', auth()->id())
            ->firstOrFail();

        Gate::authorize('download', $submission);

        if (!$submission->hasFile() || !Storage::disk('local')->exists($submission->file_path)) {
            abort(404, 'File not found on server.');
        }

        return Storage::disk('local')->download($submission->file_path, $submission->original_filename);
    }
}
