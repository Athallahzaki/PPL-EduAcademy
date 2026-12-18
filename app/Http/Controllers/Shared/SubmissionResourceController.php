<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Course;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubmissionResourceController extends Controller
{
    /**
     * Ensure the submission belongs to the specified assignment and course.
     */
    public function ensureValidScope(Course $course, Assignment $assignment, AssignmentSubmission $submission): void
    {
        abort_unless($submission->belongsToCourseAssignment($course, $assignment), 404);
    }

    /**
     * Stream a submission file securely as an attachment from the private local disk.
     */
    public function downloadFile(AssignmentSubmission $submission): StreamedResponse
    {
        if (!$submission->hasFile() || !Storage::disk('local')->exists($submission->file_path)) {
            abort(404, 'File not found on server.');
        }

        return Storage::disk('local')->download($submission->file_path, $submission->original_filename);
    }
}
