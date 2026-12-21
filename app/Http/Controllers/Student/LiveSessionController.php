<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\LiveSession;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class LiveSessionController extends Controller
{
    public function index(Course $course): View
    {
        Gate::authorize('viewAny', [LiveSession::class, $course]);

        $upcomingSessions = $course->liveSessions()
            ->whereIn('status', ['scheduled', 'ongoing'])
            ->where('scheduled_at', '>=', now()->subHours(3))
            ->orderBy('scheduled_at')
            ->get();

        $pastSessions = $course->liveSessions()
            ->where(function ($query) {
                $query->whereIn('status', ['completed', 'cancelled'])
                    ->orWhere('scheduled_at', '<', now()->subHours(3));
            })
            ->orderByDesc('scheduled_at')
            ->get();

        return view('student.courses.live-sessions.index', compact('course', 'upcomingSessions', 'pastSessions'));
    }
}