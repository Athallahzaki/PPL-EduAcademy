<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ScholarshipApplicationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ValidateScholarshipApplicationRequest;
use App\Models\Scholarship;
use App\Models\ScholarshipApplication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ScholarshipValidationController extends Controller
{
    /**
     * Display the scholarship application validation queue.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', ScholarshipApplication::class);

        $query = ScholarshipApplication::query()
            ->with([
                'scholarship' => fn ($q) => $q->withTrashed(),
                'student:id,name,email',
                'reviewer:id,name',
            ]);

        if ($request->filled('q')) {
            $query->search($request->input('q'));
        }

        if ($request->filled('status')) {
            $query->withStatus($request->input('status'));
        }

        if ($request->filled('scholarship_id')) {
            $query->forScholarship($request->input('scholarship_id'));
        }

        $applications = $query->latest('applied_at')->paginate(10)->withQueryString();

        $totalCount = ScholarshipApplication::count();
        $pendingCount = ScholarshipApplication::where('status', ScholarshipApplicationStatus::Pending->value)->count();
        $approvedCount = ScholarshipApplication::where('status', ScholarshipApplicationStatus::Approved->value)->count();
        $rejectedCount = ScholarshipApplication::where('status', ScholarshipApplicationStatus::Rejected->value)->count();

        $scholarships = Scholarship::withTrashed()
            ->orderBy('title')
            ->get(['id', 'title']);

        return view('admin.scholarship-validations.index', compact(
            'applications',
            'totalCount',
            'pendingCount',
            'approvedCount',
            'rejectedCount',
            'scholarships'
        ));
    }

    /**
     * Display a specific application and its requirement file for validation.
     */
    public function show(ScholarshipApplication $application): View
    {
        Gate::authorize('view', $application);

        $application->load([
            'scholarship' => fn ($q) => $q->withTrashed()->withCount('approvedApplications'),
            'student:id,name,email',
            'reviewer:id,name',
        ]);

        return view('admin.scholarship-validations.show', compact('application'));
    }

    /**
     * Validate an application (approve or reject).
     */
    public function update(ValidateScholarshipApplicationRequest $request, ScholarshipApplication $application): RedirectResponse
    {
        Gate::authorize('validate', $application);

        $newStatus = ScholarshipApplicationStatus::from($request->validated('status'));
        $adminNotes = $request->validated('admin_notes');

        $quotaReached = false;

        DB::transaction(function () use ($application, $newStatus, $adminNotes, $request, &$quotaReached) {
            $scholarship = Scholarship::withTrashed()
                ->where('id', $application->scholarship_id)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $newStatus === ScholarshipApplicationStatus::Approved
                && $application->status !== ScholarshipApplicationStatus::Approved
            ) {
                $approvedCount = ScholarshipApplication::where('scholarship_id', $scholarship->id)
                    ->where('status', ScholarshipApplicationStatus::Approved->value)
                    ->count();

                if ($approvedCount >= $scholarship->quota) {
                    $quotaReached = true;

                    return;
                }
            }

            $application->update([
                'status' => $newStatus,
                'admin_notes' => $adminNotes,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);
        });

        if ($quotaReached) {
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

        abort_unless(
            $application->document_path && Storage::disk('local')->exists($application->document_path),
            404
        );

        $application->loadMissing(['student:id,name', 'scholarship:id,title']);

        return Storage::disk('local')->download(
            $application->document_path,
            $application->downloadFilename()
        );
    }
}
