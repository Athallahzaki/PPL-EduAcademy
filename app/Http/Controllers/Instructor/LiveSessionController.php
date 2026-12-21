<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Controller;
use App\Http\Requests\Instructor\StoreLiveSessionRequest;
use App\Http\Requests\Instructor\UpdateLiveSessionRequest;
use App\Models\Course;
use App\Models\LiveSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Support\Facades\Gate;

class LiveSessionController extends Controller
{
    public function index(Course $course): View
    {
        Gate::authorize('viewAny', [LiveSession::class, $course]);

        $liveSessions = $course->liveSessions()
            ->orderByDesc('scheduled_at')
            ->paginate(10);

        return view('instructor.live-sessions.index', compact('course', 'liveSessions'));
    }

    public function create(Course $course): View
    {
        Gate::authorize('create', [LiveSession::class, $course]);

        return view('instructor.live-sessions.create', compact('course'));
    }

    public function store(StoreLiveSessionRequest $request, Course $course): RedirectResponse
    {
        $course->liveSessions()->create([
            ...$request->validated(),
            'instructor_id' => $request->user()->id,
            'status' => $request->input('status', 'scheduled'),
        ]);

        return redirect()
            ->route('instructor.courses.live-sessions.index', $course)
            ->with('success', 'Jadwal sesi live berhasil dibuat.');
    }

    public function edit(Course $course, LiveSession $liveSession): View
    {
        abort_unless($liveSession->course_id === $course->id, 404);
        Gate::authorize('update', $liveSession);

        return view('instructor.live-sessions.edit', compact('course', 'liveSession'));
    }

    public function update(UpdateLiveSessionRequest $request, Course $course, LiveSession $liveSession): RedirectResponse
    {
        abort_unless($liveSession->course_id === $course->id, 404);

        $liveSession->update($request->validated());

        return redirect()
            ->route('instructor.courses.live-sessions.index', $course)
            ->with('success', 'Jadwal sesi live berhasil diperbarui.');
    }

    public function destroy(Course $course, LiveSession $liveSession): RedirectResponse
    {
        abort_unless($liveSession->course_id === $course->id, 404);
        Gate::authorize('delete', $liveSession);

        $liveSession->delete();

        return redirect()
            ->route('instructor.courses.live-sessions.index', $course)
            ->with('success', 'Jadwal sesi live berhasil dihapus.');
    }
}