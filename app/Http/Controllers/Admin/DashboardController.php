<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AccountStatus;
use App\Enums\CourseStatus;
use App\Enums\EventStatus;
use App\Enums\Role;
use App\Enums\ScholarshipApplicationStatus;
use App\Enums\ScholarshipStatus;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\ModerationReport;
use App\Models\Scholarship;
use App\Models\ScholarshipApplication;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Handle the admin dashboard request.
     */
    public function __invoke(): View
    {
        $totalUsers = User::count();
        $pendingInstructors = User::where('role', Role::Instructor->value)
            ->where('status', AccountStatus::Pending->value)
            ->count();
        $activeStudents = User::where('role', Role::Student->value)
            ->where('status', AccountStatus::Active->value)
            ->count();
        $activeInstructors = User::where('role', Role::Instructor->value)
            ->where('status', AccountStatus::Active->value)
            ->count();
        $publishedCourses = Course::where('status', CourseStatus::Published->value)->count();
        $totalScholarships = Scholarship::count();
        $publishedScholarships = Scholarship::where('status', ScholarshipStatus::Published->value)->count();
        $pendingModerationReports = ModerationReport::pending()->count();
        $totalScholarshipApplications = ScholarshipApplication::count();
        $pendingScholarshipApplications = ScholarshipApplication::where('status', ScholarshipApplicationStatus::Pending->value)->count();
        $recentPendingApplications = ScholarshipApplication::query()
            ->where('status', ScholarshipApplicationStatus::Pending->value)
            ->with(['student:id,name,email', 'scholarship:id,title'])
            ->latest('applied_at')
            ->take(5)
            ->get();
        $publishedEvents = Event::where('status', EventStatus::Published->value)->count();
        $totalEventParticipants = EventRegistration::active()->count();

        return view('admin.dashboard', compact(
            'totalUsers',
            'pendingInstructors',
            'activeStudents',
            'activeInstructors',
            'publishedCourses',
            'totalScholarships',
            'publishedScholarships',
            'pendingModerationReports',
            'totalScholarshipApplications',
            'pendingScholarshipApplications',
            'recentPendingApplications',
            'publishedEvents',
            'totalEventParticipants'
        ));
    }
}
