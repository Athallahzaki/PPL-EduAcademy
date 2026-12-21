<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LiveSessionTest extends TestCase
{
    use RefreshDatabase;

    public function test_instructor_manages_and_enrolled_student_views_sessions(): void
    {
        $instructor = User::factory()->instructor()->active()->create();
        $course = Course::factory()->published()->create(['instructor_id' => $instructor->id]);
        $data = [
            'title' => 'Session 1',
            'platform' => 'zoom',
            'meeting_url' => 'https://zoom.us/j/1',
            'scheduled_at' => now()->addDay()->format('Y-m-d\TH:i'),
            'duration_minutes' => 60,
        ];

        $this->actingAs($instructor);
        $this->get(route('instructor.courses.live-sessions.create', $course))->assertOk();
        $this->post(route('instructor.courses.live-sessions.store', $course), $data)->assertRedirect();
        $session = $course->liveSessions()->firstOrFail();
        $this->get(route('instructor.courses.live-sessions.index', $course))->assertOk();
        $this->get(route('instructor.courses.live-sessions.edit', [$course, $session]))->assertOk();
        $this->put(route('instructor.courses.live-sessions.update', [$course, $session]),
            [...$data, 'status' => 'completed'])->assertRedirect();

        $student = User::factory()->student()->active()->create();
        $this->actingAs($student)
            ->get(route('student.courses.live-sessions.index', $course))->assertForbidden();
        Enrollment::factory()->create(['course_id' => $course->id, 'student_id' => $student->id]);
        $this->get(route('student.courses.live-sessions.index', $course))->assertOk();

        $other = User::factory()->instructor()->active()->create();
        $this->actingAs($other)
            ->delete(route('instructor.courses.live-sessions.destroy', [$course, $session]))->assertForbidden();
        $this->actingAs($instructor)
            ->delete(route('instructor.courses.live-sessions.destroy', [$course, $session]))->assertRedirect();
    }
}