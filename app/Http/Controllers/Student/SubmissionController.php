<?php

namespace App\Http\Controllers\Student;

use App\Enums\SubmissionType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Student\SubmitAssignmentRequest;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Course;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubmissionController extends Controller
{
    /**
     * Store or update student submission for an assignment.
     */
    public function store(SubmitAssignmentRequest $request, Course $course, Assignment $assignment): RedirectResponse
    {
        Gate::authorize('submit', $assignment);

        if ($assignment->module->course_id !== $course->id) {
            abort(404);
        }

        $student = $request->user();
        $storedPath = null;
        $originalFilename = null;

        // If file is provided, store it first on private disk (A-08 / §6)
        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $storedPath = $file->store("assignment-submissions/{$assignment->id}", 'local');

            $rawName = $file->getClientOriginalName();
            $cleanName = preg_replace('/[^\w\s\.-]/u', '_', basename($rawName));
            $originalFilename = mb_substr($cleanName, 0, 255);
        }

        try {
            $submission = DB::transaction(function () use ($assignment, $student, $request, $storedPath, $originalFilename) {
                $existing = AssignmentSubmission::where('assignment_id', $assignment->id)
                    ->where('student_id', $student->id)
                    ->lockForUpdate()
                    ->first();

                $oldPath = $existing?->file_path;

                $data = [
                    'submitted_at' => now(),
                    'score' => null,
                    'feedback' => null,
                    'graded_at' => null,
                ];

                if ($request->filled('answer_text') || $assignment->submission_type === SubmissionType::Text) {
                    $data['answer_text'] = $request->input('answer_text');
                }

                if ($storedPath !== null) {
                    $data['file_path'] = $storedPath;
                    $data['original_filename'] = $originalFilename;
                }

                $record = AssignmentSubmission::updateOrCreate(
                    [
                        'assignment_id' => $assignment->id,
                        'student_id' => $student->id,
                    ],
                    $data
                );

                // If a new file replaced an existing file, clean up old file (no orphans)
                if ($oldPath && $storedPath !== null && $oldPath !== $storedPath && Storage::disk('local')->exists($oldPath)) {
                    Storage::disk('local')->delete($oldPath);
                }

                return $record;
            });
        } catch (\Throwable $e) {
            // Delete newly uploaded file if DB transaction failed
            if ($storedPath !== null && Storage::disk('local')->exists($storedPath)) {
                Storage::disk('local')->delete($storedPath);
            }

            throw $e;
        }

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
        if ($assignment->module->course_id !== $course->id) {
            abort(404);
        }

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
