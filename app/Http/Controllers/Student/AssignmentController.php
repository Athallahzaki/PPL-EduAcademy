<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AssignmentController extends Controller
{
    /**
     * Display cross-class assignments overview for the student (§8.4).
     */
    public function overview(Request $request): View
    {
        $student = $request->user();

        $query = Assignment::visibleToStudent($student)
            ->with([
                'module.course',
                'submissions' => fn ($q) => $q->where('student_id', $student->id),
            ]);

        $filter = $request->input('filter', 'all');

        if ($filter === 'todo') {
            // Not submitted and not yet past due
            $query->whereDoesntHave('submissions', fn ($q) => $q->where('student_id', $student->id))
                ->where('due_at', '>=', now());
        } elseif ($filter === 'overdue') {
            // Not submitted and past due
            $query->whereDoesntHave('submissions', fn ($q) => $q->where('student_id', $student->id))
                ->where('due_at', '<', now());
        } elseif ($filter === 'submitted') {
            // Submitted but not yet graded
            $query->whereHas('submissions', fn ($q) => $q->where('student_id', $student->id)->whereNull('graded_at'));
        } elseif ($filter === 'graded') {
            // Graded
            $query->whereHas('submissions', fn ($q) => $q->where('student_id', $student->id)->whereNotNull('graded_at'));
        }

        $assignments = $query->orderBy('due_at')->paginate(15)->withQueryString();

        return view('student.assignments.overview', compact('assignments', 'filter'));
    }

    /**
     * Display course hub Assignments tab.
     */
    public function index(Request $request, Course $course): View
    {
        Gate::authorize('access', $course);

        $student = $request->user();

        $assignments = $course->assignments()
            ->where('assignments.is_published', true)
            ->whereHas('module', fn ($q) => $q->where('modules.is_published', true))
            ->with([
                'module',
                'submissions' => fn ($q) => $q->where('student_id', $student->id),
            ])
            ->orderBy('due_at')
            ->paginate(15);

        return view('student.courses.assignments.index', compact('course', 'assignments'));
    }

    /**
     * Display assignment detail and submission page.
     */
    public function show(Request $request, Course $course, Assignment $assignment): View
    {
        Gate::authorize('view', $assignment);

        if ($assignment->module->course_id !== $course->id) {
            abort(404);
        }

        $assignment->loadMissing('module.course');

        $submission = $assignment->submissions()
            ->where('student_id', $request->user()->id)
            ->first();

        return view('student.courses.assignments.show', compact('course', 'assignment', 'submission'));
    }
}
