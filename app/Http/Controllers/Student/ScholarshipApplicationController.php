<?php

namespace App\Http\Controllers\Student;

use App\Enums\ScholarshipApplicationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Student\StoreScholarshipApplicationRequest;
use App\Http\Requests\Student\UpdateScholarshipApplicationRequest;
use App\Models\Scholarship;
use App\Models\ScholarshipApplication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Database\UniqueConstraintViolationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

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

        if ($request->hasFile('document')) {
            if ($application->document_path && Storage::disk('local')->exists($application->document_path)) {
                Storage::disk('local')->delete($application->document_path);
            }

            $data['document_path'] = $request->file('document')->store('scholarship-documents', 'local');
        }

        $application->update($data);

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
