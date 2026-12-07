<?php

namespace App\Http\Controllers\Student;

use App\Enums\ScholarshipStatus;
use App\Http\Controllers\Controller;
use App\Models\Scholarship;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ScholarshipController extends Controller
{
    /**
     * Display published scholarships and the student's application tracker.
     */
    public function index(Request $request): View
    {
        $student = $request->user();
        $tab = $request->string('tab')->toString();

        $myApplications = $student->scholarshipApplications()
            ->with(['scholarship' => fn ($q) => $q->withTrashed()])
            ->latest('applied_at')
            ->get();

        $applicationsByScholarship = $myApplications->keyBy('scholarship_id');

        $query = Scholarship::query()
            ->where('status', ScholarshipStatus::Published->value)
            ->withCount('approvedApplications');

        if ($request->filled('q')) {
            $query->search($request->input('q'));
        }

        if ($request->input('availability') === 'open') {
            $query->whereDate('deadline', '>=', today())
                ->where(function ($sub) {
                    $sub->whereNull('start_date')
                        ->orWhereDate('start_date', '<=', today());
                });
        }

        $scholarships = $query->orderBy('deadline')->paginate(9)->withQueryString();

        $publishedCount = Scholarship::where('status', ScholarshipStatus::Published->value)->count();
        $openCount = Scholarship::where('status', ScholarshipStatus::Published->value)
            ->whereDate('deadline', '>=', today())
            ->where(function ($sub) {
                $sub->whereNull('start_date')
                    ->orWhereDate('start_date', '<=', today());
            })
            ->count();

        return view('student.scholarships.index', compact(
            'scholarships',
            'myApplications',
            'applicationsByScholarship',
            'publishedCount',
            'openCount',
            'tab'
        ));
    }

    /**
     * Display scholarship details and the student's application form or status.
     */
    public function show(Request $request, Scholarship $scholarship): View
    {
        Gate::authorize('browse', $scholarship);

        $scholarship->load('admin:id,name')->loadCount('approvedApplications');
        $application = $scholarship->applicationFor($request->user());

        return view('student.scholarships.show', compact('scholarship', 'application'));
    }
}
