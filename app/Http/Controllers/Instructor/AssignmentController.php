<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Controller;
use App\Http\Requests\Instructor\StoreAssignmentRequest;
use App\Http\Requests\Instructor\UpdateAssignmentRequest;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Module;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AssignmentController extends Controller
{
    /**
     * Display a listing of course assignments in the Assignments hub tab.
     */
    public function index(Request $request, Course $course): View
    {
        Gate::authorize('manage', $course);

        $query = $course->assignments()
            ->with(['module'])
            ->withCount([
                'submissions as total_submissions_count',
                'submissions as ungraded_submissions_count' => fn ($q) => $q->whereNull('graded_at'),
            ]);

        if ($request->filled('module')) {
            $query->where('assignments.module_id', $request->input('module'));
        }

        if ($request->filled('q')) {
            $query->where('assignments.title', 'like', '%' . $request->input('q') . '%');
        }

        $assignments = $query->orderBy('due_at')->paginate(15)->withQueryString();
        $modules = $course->modules()->orderBy('position')->get();
        $enrolledStudentsCount = $course->enrollments()->count();

        return view('instructor.assignments.index', compact(
            'course',
            'assignments',
            'modules',
            'enrolledStudentsCount'
        ));
    }

    /**
     * Show form for creating a new assignment under a module.
     */
    public function create(Course $course, Module $module): View
    {
        Gate::authorize('manage', $course);

        if ($module->course_id !== $course->id) {
            abort(404);
        }

        return view('instructor.modules.assignments.create', compact('course', 'module'));
    }

    /**
     * Store a newly created assignment under a module.
     */
    public function store(StoreAssignmentRequest $request, Course $course, Module $module): RedirectResponse
    {
        Gate::authorize('manage', $course);

        if ($module->course_id !== $course->id) {
            abort(404);
        }

        $assignment = $module->assignments()->create($request->validated());

        return redirect()->route('instructor.courses.assignments.show', [$course, $assignment])
            ->with('success', 'Assignment created successfully as draft.');
    }

    /**
     * Display assignment detail and student submission roster.
     */
    public function show(Request $request, Course $course, Assignment $assignment): View
    {
        Gate::authorize('manage', $course);

        if ($assignment->module->course_id !== $course->id) {
            abort(404);
        }

        $assignment->loadMissing('module');

        // Query roster of enrolled students
        $baseStudentQuery = $course->students();
        $totalCount = (clone $baseStudentQuery)->count();

        $query = (clone $baseStudentQuery)
            ->with(['submissions' => fn ($q) => $q->where('assignment_id', $assignment->id)])
            ->orderBy('users.name');

        if ($request->filled('q')) {
            $search = $request->input('q');
            $query->where(function ($q) use ($search) {
                $q->where('users.name', 'like', "%{$search}%")
                    ->orWhere('users.email', 'like', "%{$search}%");
            });
        }

        // Status counts for summary chips
        $submittedCount = (clone $baseStudentQuery)
            ->whereHas('submissions', fn ($q) => $q->where('assignment_id', $assignment->id))
            ->count();

        $gradedCount = (clone $baseStudentQuery)
            ->whereHas('submissions', fn ($q) => $q->where('assignment_id', $assignment->id)->whereNotNull('graded_at'))
            ->count();

        $missingCount = $totalCount - $submittedCount;

        // Apply status filter
        if ($request->input('status') === 'missing') {
            $query->whereDoesntHave('submissions', fn ($q) => $q->where('assignment_id', $assignment->id));
        } elseif ($request->input('status') === 'submitted') {
            $query->whereHas('submissions', fn ($q) => $q->where('assignment_id', $assignment->id)->whereNull('graded_at'));
        } elseif ($request->input('status') === 'graded') {
            $query->whereHas('submissions', fn ($q) => $q->where('assignment_id', $assignment->id)->whereNotNull('graded_at'));
        }

        $students = $query->paginate(20)->withQueryString();

        return view('instructor.assignments.show', compact(
            'course',
            'assignment',
            'students',
            'totalCount',
            'missingCount',
            'submittedCount',
            'gradedCount'
        ));
    }

    /**
     * Show form for editing the assignment.
     */
    public function edit(Course $course, Assignment $assignment): View
    {
        Gate::authorize('manage', $course);

        if ($assignment->module->course_id !== $course->id) {
            abort(404);
        }

        $hasSubmissions = $assignment->hasSubmissions();
        $highestScore = $assignment->submissions()->max('score') ?? 0;

        return view('instructor.assignments.edit', compact('course', 'assignment', 'hasSubmissions', 'highestScore'));
    }

    /**
     * Update the assignment.
     */
    public function update(UpdateAssignmentRequest $request, Course $course, Assignment $assignment): RedirectResponse
    {
        Gate::authorize('manage', $course);

        if ($assignment->module->course_id !== $course->id) {
            abort(404);
        }

        $assignment->update($request->validated());

        return redirect()->route('instructor.courses.assignments.show', [$course, $assignment])
            ->with('success', 'Assignment updated successfully.');
    }

    /**
     * Delete the assignment.
     */
    public function destroy(Course $course, Assignment $assignment): RedirectResponse
    {
        Gate::authorize('delete', $assignment);

        if ($assignment->module->course_id !== $course->id) {
            abort(404);
        }

        $assignment->delete();

        return redirect()->route('instructor.courses.assignments.index', $course)
            ->with('success', 'Assignment deleted successfully.');
    }

    /**
     * Toggle assignment published status.
     */
    public function publish(Request $request, Course $course, Assignment $assignment): RedirectResponse
    {
        Gate::authorize('manage', $course);

        if ($assignment->module->course_id !== $course->id) {
            abort(404);
        }

        $validated = $request->validate([
            'is_published' => ['required', 'boolean'],
        ]);

        $assignment->is_published = (bool) $validated['is_published'];
        $assignment->save();

        $statusText = $assignment->is_published ? 'published' : 'unpublished';

        return redirect()->back()->with('success', "Assignment {$statusText} successfully.");
    }
}
