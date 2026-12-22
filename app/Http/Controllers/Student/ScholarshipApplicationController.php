<?php

namespace App\Http\Controllers\Student;

use App\Enums\ScholarshipApplicationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Student\StoreScholarshipApplicationRequest;
use App\Http\Requests\Student\UpdateScholarshipApplicationRequest;
use App\Models\Scholarship;
use App\Models\ScholarshipApplication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Database\UniqueConstraintViolationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ScholarshipApplicationController extends Controller
{
    /**
     * Store a newly submitted scholarship application with requirement document.
     */
    public function store(StoreScholarshipApplicationRequest $request, Scholarship $scholarship): RedirectResponse
    {
        Gate::authorize('apply', $scholarship);

        $path = $request->file('document')->store('scholarship-documents', 'local');

        try {
            ScholarshipApplication::create([
                'scholarship_id' => $scholarship->id,
                'student_id' => $request->user()->id,
                'document_path' => $path,
                'notes' => $request->validated('notes'),
                'status' => ScholarshipApplicationStatus::Pending,
                'applied_at' => now(),
            ]);
        } catch (UniqueConstraintViolationException) {
            Storage::disk('local')->delete($path);

            return redirect()->route('student.scholarships.show', $scholarship)
                ->with('error', 'You have already applied for this scholarship.');
        }


        return redirect()->route('student.scholarships.show', $scholarship)
            ->with('success', 'Scholarship application submitted successfully.');
    }

    /**
     * Update a pending scholarship application (replace document or notes).
     */
    public function update(UpdateScholarshipApplicationRequest $request, ScholarshipApplication $application): RedirectResponse
    {
        $application->loadMissing('scholarship');
        Gate::authorize('update', $application);

        $data = [
            'notes' => $request->validated('notes'),
        ];

        $disk = Storage::disk('local');
        $oldPath = $application->document_path;
        $newPath = null;

        if ($request->hasFile('document')) {
            $newPath = $request->file('document')->store('scholarship-documents', 'local');

            if (! $newPath) {
                return back()
                    ->withInput()
                    ->withErrors(['document' => 'Failed to upload the new document.']);
            }

            $data['document_path'] = $newPath;
        }

        try {
            DB::transaction(function () use ($application, $data): void {
                $application->update($data);
            });
        } catch (Throwable $e) {
            // Roll back the newly stored file if the DB update fails
            if ($newPath && $disk->exists($newPath)) {
                $disk->delete($newPath);
            }

            throw $e;
        }

        // Delete the previous file only after the new file is saved and DB is updated
        if ($newPath && $oldPath && $oldPath !== $newPath) {
            try {
                if ($disk->exists($oldPath)) {
                    $disk->delete($oldPath);
                }
            } catch (Throwable $e) {
                // Log orphan cleanup failure rather than failing an already-committed update
                Log::warning('Failed to delete previous scholarship document.', [
                    'application_id' => $application->id,
                    'old_path' => $oldPath,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return redirect()->route('student.scholarships.show', $application->scholarship_id)
            ->with('success', 'Scholarship application updated successfully.');
    }

    /**
     * Withdraw a pending scholarship application.
     */
    public function destroy(ScholarshipApplication $application): RedirectResponse
    {
        Gate::authorize('delete', $application);

        $scholarshipId = $application->scholarship_id;

        if ($application->document_path && Storage::disk('local')->exists($application->document_path)) {
            Storage::disk('local')->delete($application->document_path);
        }

        $application->delete();

        return redirect()->route('student.scholarships.show', $scholarshipId)
            ->with('success', 'Scholarship application withdrawn successfully.');
    }

    /**
     * Download the student's uploaded requirement document.
     */
    public function downloadDocument(ScholarshipApplication $application): StreamedResponse
    {
        Gate::authorize('downloadDocument', $application);

        return $application->downloadDocumentResponse();
    }
}
