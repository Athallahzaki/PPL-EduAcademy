<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ScholarshipApplicationStatus;
use App\Http\Requests\Admin\ValidateScholarshipApplicationRequest;
use App\Models\Scholarship;
use App\Models\ScholarshipApplication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ScholarshipValidationController extends AdminResourceController
{
    /**
     * Display the scholarship application validation queue.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', ScholarshipApplication::class);

        $applications = $this->paginateWithQuery(
            ScholarshipApplication::adminFiltered($request)
        );

        $scholarships = Scholarship::withTrashed()
            ->orderBy('title')
            ->get(['id', 'title']);

        return view('admin.scholarship-validations.index', [
            'applications' => $applications,
            'scholarships' => $scholarships,
            ...ScholarshipApplication::adminSummaryMetrics(),
        ]);
    }

    /**
     * Display a specific application and its requirement file for validation.
     */
    public function show(ScholarshipApplication $application): View
    {
        Gate::authorize('view', $application);

        $application->loadForAdminReview();

        return view('admin.scholarship-validations.show', compact('application'));
    }

    /**
     * Validate an application (approve or reject).
     */
    public function update(ValidateScholarshipApplicationRequest $request, ScholarshipApplication $application): RedirectResponse
    {
        Gate::authorize('validate', $application);

        $newStatus = ScholarshipApplicationStatus::from($request->validated('status'));

        $validated = $application->validateByAdmin(
            $request->user(),
            $newStatus,
            $request->validated('admin_notes')
        );

        if (! $validated) {
            return back()
                ->withErrors(['status' => 'This scholarship has already reached its recipient quota.'])
                ->withInput();
        }

        return redirect()->route('admin.scholarship-validations.show', $application)
            ->with('success', "Application status updated to {$newStatus->label()}.");
    }

    /**
     * Download an applicant's uploaded requirement document.
     */
    public function downloadDocument(ScholarshipApplication $application): StreamedResponse
    {
        Gate::authorize('downloadDocument', $application);

        return $application->downloadDocumentResponse();
    }
}
