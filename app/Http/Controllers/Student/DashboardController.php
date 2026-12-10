<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\DiscussionThread;
use App\Models\Event;
use App\Models\Scholarship;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Handle the student dashboard request.
     */
    public function __invoke(Request $request): View
    {
        $student = $request->user();

        // PBI-08: Announcements banner
        $announcements = Announcement::query()
            ->visibleToDashboard()
            ->latest('published_at')
            ->get();

        // PBI-11: Continue Learning section (up to 3 most recent enrollments) (§9)
        $recentCourses = $student->enrolledCourses()
            ->with(['subject', 'instructor'])
            ->withCount('enrollments')
            ->orderByPivot('enrolled_at', 'desc')
            ->take(3)
            ->get();

        // PBI-02: Student scholarship application status tracker & open scholarship recommendations
        $scholarshipApplications = $student->scholarshipApplications()
            ->with('scholarship:id,title,deadline,status')
            ->latest('applied_at')
            ->take(3)
            ->get();

        $openScholarships = Scholarship::query()
            ->active()
            ->where(function ($sub) {
                $sub->whereNull('start_date')
                    ->orWhereDate('start_date', '<=', today());
            })
            ->withCount('approvedApplications')
            ->orderBy('deadline')
            ->take(3)
            ->get();

        // PBI-03: Upcoming public events & student RSVP status
        $upcomingEvents = Event::query()
            ->upcoming()
            ->withCount('activeRegistrations')
            ->orderBy('start_time')
            ->take(3)
            ->get();

        $myEventRsvpIds = $student->eventRegistrations()
            ->active()
            ->pluck('event_id')
            ->all();

        // PBI-14 & PBI-15: Forum Diskusi Terbaru
        $recentThreads = DiscussionThread::query()
            ->with(['user', 'subject'])
            ->withCount('comments')
            ->latest('created_at')
            ->take(3)
            ->get();

        // PBI-13: Upcoming deadlines (up to 5 visible assignments with no submission and due_at >= now) (§8.5)
        $upcomingAssignments = \App\Models\Assignment::visibleToStudent($student)
            ->whereDoesntHave('submissions', fn ($q) => $q->where('student_id', $student->id))
            ->where('due_at', '>=', now())
            ->with(['module.course'])
            ->orderBy('due_at')
            ->take(5)
            ->get();

        return view('student.dashboard', compact(
            'announcements',
            'recentCourses',
            'scholarshipApplications',
            'openScholarships',
            'upcomingEvents',
            'myEventRsvpIds',
            'recentThreads',
            'upcomingAssignments'
        ));
    }
}
