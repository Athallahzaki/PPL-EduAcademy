<?php

namespace Tests\Feature;

use App\Enums\EventRegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * PBI-03: Student public events/webinars browsing and RSVP confirmation.
 */
class StudentEventRsvpTest extends TestCase
{
    use RefreshDatabase;

    private function student(array $overrides = []): User
    {
        return User::factory()->student()->active()->create([
            'onboarded_at' => now(),
            'must_change_password' => false,
            ...$overrides,
        ]);
    }

    public function test_guest_and_non_students_cannot_access_student_events(): void
    {
        $admin = User::factory()->admin()->create(['must_change_password' => false]);
        $instructor = User::factory()->instructor()->active()->create([
            'onboarded_at' => now(),
            'must_change_password' => false,
        ]);
        $event = Event::factory()->published()->create();

        $this->get(route('student.events.index'))->assertRedirect(route('login'));
        $this->post(route('student.events.rsvp.store', $event))->assertRedirect(route('login'));

        $this->actingAs($admin)->get(route('student.events.index'))->assertForbidden();
        $this->actingAs($instructor)->get(route('student.events.index'))->assertForbidden();
        $this->actingAs($instructor)->post(route('student.events.rsvp.store', $event))->assertForbidden();
    }

    public function test_student_can_browse_published_events_only(): void
    {
        $student = $this->student();

        $upcoming = Event::factory()->published()->create([
            'title' => 'Open Cloud Tech Talk',
        ]);
        $pastPublished = Event::factory()->published()->past()->create([
            'title' => 'Past Seminar Recording',
        ]);
        $draft = Event::factory()->draft()->create([
            'title' => 'Hidden Draft Seminar',
        ]);

        $this->actingAs($student)
            ->get(route('student.events.index'))
            ->assertOk()
            ->assertSee($upcoming->title)
            ->assertSee($pastPublished->title)
            ->assertDontSee($draft->title);

        $this->actingAs($student)
            ->get(route('student.events.index', ['availability' => 'upcoming']))
            ->assertOk()
            ->assertSee($upcoming->title)
            ->assertDontSee($pastPublished->title);

        $this->actingAs($student)
            ->get(route('student.events.show', $draft))
            ->assertNotFound();
    }

    public function test_student_can_confirm_and_cancel_rsvp_and_view_meeting_link(): void
    {
        $student = $this->student();
        $event = Event::factory()->published()->create([
            'title' => 'Fullstack Career Webinar',
            'meeting_url' => 'https://meet.google.com/career-webinar',
            'quota' => 50,
        ]);

        // Before RSVP, meeting link is hidden
        $this->actingAs($student)
            ->get(route('student.events.show', $event))
            ->assertOk()
            ->assertDontSee('https://meet.google.com/career-webinar');

        // Confirm RSVP
        $this->actingAs($student)
            ->post(route('student.events.rsvp.store', $event))
            ->assertRedirect(route('student.events.show', $event))
            ->assertSessionHas('success');

        $registration = EventRegistration::where('event_id', $event->id)
            ->where('student_id', $student->id)
            ->firstOrFail();

        $this->assertSame(EventRegistrationStatus::Registered, $registration->status);

        // Meeting link now visible on detail & My RSVPs tab & dashboard
        $this->actingAs($student)
            ->get(route('student.events.show', $event))
            ->assertOk()
            ->assertSee('https://meet.google.com/career-webinar');

        $this->actingAs($student)
            ->get(route('student.events.index', ['tab' => 'rsvps']))
            ->assertOk()
            ->assertSee('Fullstack Career Webinar')
            ->assertSee('Confirmed');

        $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('Fullstack Career Webinar')
            ->assertSee('Confirmed');

        // Duplicate RSVP is forbidden
        $this->actingAs($student)
            ->post(route('student.events.rsvp.store', $event))
            ->assertForbidden();

        // Cancel RSVP
        $this->actingAs($student)
            ->delete(route('student.events.rsvp.destroy', $event))
            ->assertRedirect(route('student.events.show', $event))
            ->assertSessionHas('success');

        $this->assertSame(EventRegistrationStatus::Cancelled, $registration->fresh()->status);

        // Student can re-confirm RSVP after cancelling
        $this->actingAs($student)
            ->post(route('student.events.rsvp.store', $event))
            ->assertRedirect(route('student.events.show', $event));

        $this->assertSame(EventRegistrationStatus::Registered, $registration->fresh()->status);
    }

    public function test_student_cannot_rsvp_when_event_is_full_closed_or_past(): void
    {
        $student1 = $this->student();
        $student2 = $this->student();

        $fullEvent = Event::factory()->published()->create(['quota' => 1]);
        EventRegistration::factory()->create([
            'event_id' => $fullEvent->id,
            'student_id' => $student1->id,
        ]);

        $this->actingAs($student2)
            ->post(route('student.events.rsvp.store', $fullEvent))
            ->assertForbidden();

        $closedEvent = Event::factory()->closed()->create();
        $this->actingAs($student2)
            ->post(route('student.events.rsvp.store', $closedEvent))
            ->assertNotFound();

        $pastEvent = Event::factory()->published()->past()->create();
        $this->actingAs($student2)
            ->post(route('student.events.rsvp.store', $pastEvent))
            ->assertForbidden();
    }
}
