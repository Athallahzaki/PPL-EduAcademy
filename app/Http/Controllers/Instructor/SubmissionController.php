<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Controller;
use App\Http\Requests\Instructor\GradeSubmissionRequest;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Course;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubmissionController extends Controller
{
    /**
     * Review student submission.
     */
    public function show(Course $course, Assignment $assignment, AssignmentSubmission $submission): View
    {
        Gate::authorize('grade', $submission);
        abort_unless($submission->belongsToCourseAssignment($course, $assignment), 404);

        $submission->loadMissing(['student', 'assignment.module']);

        return view('instructor.submissions.show', compact('course', 'assignment', 'submission'));
    }

    /**
     * Grade student submission with score and feedback.
     */
    public function grade(GradeSubmissionRequest $request, Course $course, Assignment $assignment, AssignmentSubmission $submission): RedirectResponse
    {
        Gate::authorize('grade', $submission);
        abort_unless($submission->belongsToCourseAssignment($course, $assignment), 404);

        $submission->markAsGraded((int) $request->input('score'), $request->input('feedback'));

        return redirect()->route('instructor.courses.assignments.show', [$course, $assignment])
            ->with('success', 'Submission graded successfully.');
    }

    /**
     * Reopen submission by clearing grade fields.
     */
    public function reopen(Course $course, Assignment $assignment, AssignmentSubmission $submission): RedirectResponse
    {
        Gate::authorize('reopen', $submission);
        abort_unless($submission->belongsToCourseAssignment($course, $assignment), 404);

        $submission->reopen();

        return redirect()->back()
            ->with('success', 'Submission reopened. The student can now edit and resubmit their work.');
    }

    /**
     * Download submission file securely as attachment.
     */
    public function download(Course $course, Assignment $assignment, AssignmentSubmission $submission): StreamedResponse
    {
        Gate::authorize('download', $submission);
        abort_unless($submission->belongsToCourseAssignment($course, $assignment), 404);

        if (!$submission->hasFile() || !Storage::disk('local')->exists($submission->file_path)) {
            abort(404, 'File not found on server.');
        }

        return Storage::disk('local')->download($submission->file_path, $submission->original_filename);
    }
}
