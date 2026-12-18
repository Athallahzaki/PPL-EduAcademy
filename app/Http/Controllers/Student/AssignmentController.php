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
        $filter = $request->input('filter', 'all');

        $assignments = Assignment::visibleToStudent($student)
            ->filterForStudent($student, $filter)
            ->with([
                'module.course',
                'submissions' => fn ($q) => $q->where('student_id', $student->id),
            ])
            ->orderBy('due_at')
            ->paginate(15)
            ->withQueryString();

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
            ->visibleInCourse()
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
        abort_unless($assignment->belongsToCourse($course), 404);

        $assignment->loadMissing('module.course');

        $submission = $assignment->submissions()
            ->where('student_id', $request->user()->id)
            ->first();

        return view('student.courses.assignments.show', compact('course', 'assignment', 'submission'));
    }
}
