<?php

namespace App\Services;

use App\Enums\SubmissionType;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class StudentSubmissionService
{
    /**
     * Persist a student submission (create or update) and manage uploaded file lifecycle safely.
     */
    public function submit(
        Assignment $assignment,
        User $student,
        ?string $answerText,
        bool $hasAnswerField,
        ?UploadedFile $file
    ): AssignmentSubmission {
        [$storedPath, $originalFilename] = $this->storeUploadedFile($file, $assignment);

        try {
            return DB::transaction(function () use (
                $assignment,
                $student,
                $answerText,
                $hasAnswerField,
                $storedPath,
                $originalFilename
            ) {
                $existing = AssignmentSubmission::where('assignment_id', $assignment->id)
                    ->where('student_id', $student->id)
                    ->lockForUpdate()
                    ->first();

                if ($existing?->isGraded()) {
                    throw ValidationException::withMessages([
                        'file' => 'This submission has been graded and is locked.',
                    ]);
                }

                $oldPath = $existing?->file_path;
                $data = $this->buildSubmissionPayload(
                    $assignment,
                    $answerText,
                    $hasAnswerField,
                    $storedPath,
                    $originalFilename
                );

                $record = AssignmentSubmission::updateOrCreate(
                    [
                        'assignment_id' => $assignment->id,
                        'student_id' => $student->id,
                    ],
                    $data
                );

                if ($oldPath && $storedPath !== null && $oldPath !== $storedPath) {
                    $this->deleteLocalFileIfExists($oldPath);
                }

                return $record;
            });
        } catch (\Throwable $e) {
            $this->deleteLocalFileIfExists($storedPath);

            throw $e;
        }
    }

    /**
     * Store uploaded file on private local disk and return [storedPath, sanitizedOriginalFilename].
     *
     * @return array{0: ?string, 1: ?string}
     */
    private function storeUploadedFile(?UploadedFile $file, Assignment $assignment): array
    {
        if ($file === null) {
            return [null, null];
        }

        $storedPath = $file->store("assignment-submissions/{$assignment->id}", 'local');

        $rawName = $file->getClientOriginalName();
        $cleanName = preg_replace('/[^\w\s\.-]/u', '_', basename($rawName));
        $originalFilename = mb_substr($cleanName, 0, 255);

        return [$storedPath, $originalFilename];
    }

    /**
     * Build payload attributes for submission creation or update.
     *
     * @return array<string, mixed>
     */
    private function buildSubmissionPayload(
        Assignment $assignment,
        ?string $answerText,
        bool $hasAnswerField,
        ?string $storedPath,
        ?string $originalFilename
    ): array {
        $data = [
            'submitted_at' => now(),
            'score' => null,
            'feedback' => null,
            'graded_at' => null,
        ];

        if ($hasAnswerField || $assignment->submission_type === SubmissionType::Text) {
            $data['answer_text'] = $answerText;
        }

        if ($storedPath !== null) {
            $data['file_path'] = $storedPath;
            $data['original_filename'] = $originalFilename;
        }

        return $data;
    }

    /**
     * Delete a file from the local private disk if it exists.
     */
    private function deleteLocalFileIfExists(?string $path): void
    {
        if ($path !== null && Storage::disk('local')->exists($path)) {
            Storage::disk('local')->delete($path);
        }
    }
}
