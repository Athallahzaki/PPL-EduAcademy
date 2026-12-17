<?php

namespace Tests\Feature;

use App\Enums\EventRegistrationStatus;
use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * PBI-03: Admin public events/webinars CRUD and participant RSVP management.
 */
class AdminEventManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create(['must_change_password' => false]);
    }

    private function student(array $overrides = []): User
    {
        return User::factory()->student()->active()->create([
            'onboarded_at' => now(),
            'must_change_password' => false,
            ...$overrides,
        ]);
    }

    public function test_guest_and_non_admins_cannot_access_admin_events(): void
    {
        $student = $this->student();
        $instructor = User::factory()->instructor()->active()->create([
            'onboarded_at' => now(),
            'must_change_password' => false,
        ]);
        $event = Event::factory()->create();

        $this->get(route('admin.events.index'))->assertRedirect(route('login'));
        $this->get(route('admin.events.create'))->assertRedirect(route('login'));

        $this->actingAs($student)->get(route('admin.events.index'))->assertForbidden();
        $this->actingAs($student)->post(route('admin.events.store'), [])->assertForbidden();
        $this->actingAs($student)->get(route('admin.events.show', $event))->assertForbidden();

        $this->actingAs($instructor)->get(route('admin.events.index'))->assertForbidden();
        $this->actingAs($instructor)->post(route('admin.events.store'), [])->assertForbidden();
        $this->actingAs($instructor)->delete(route('admin.events.destroy', $event))->assertForbidden();
    }

    public function test_admin_can_list_search_and_filter_events(): void
    {
        $admin = $this->admin();

        Event::factory()->published()->create([
            'admin_id' => $admin->id,
            'title' => 'Cloud Architecture Summit',
            'speaker' => 'Dr. Vance',
        ]);
        Event::factory()->draft()->create([
            'admin_id' => $admin->id,
            'title' => 'Draft Design Workshop',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.events.index'))
            ->assertOk()
            ->assertSee('Cloud Architecture Summit')
            ->assertSee('Draft Design Workshop')
            ->assertSee('Published (1)', false)
            ->assertSee('Draft (1)', false);

        $this->actingAs($admin)
            ->get(route('admin.events.index', ['q' => 'Cloud']))
            ->assertOk()
            ->assertSee('Cloud Architecture Summit')
            ->assertDontSee('Draft Design Workshop');

        $this->actingAs($admin)
            ->get(route('admin.events.index', ['status' => 'draft']))
            ->assertOk()
            ->assertSee('Draft Design Workshop')
            ->assertDontSee('Cloud Architecture Summit');
    }

    public function test_admin_can_create_and_publish_new_event(): void
    {
        $admin = $this->admin();
        $start = now()->addDays(4)->setTime(13, 0);
        $end = (clone $start)->addHours(2);

        $response = $this->actingAs($admin)->post(route('admin.events.store'), [
            'title' => 'AI Product Engineering Webinar',
            'description' => 'Hands-on session building AI apps.',
            'speaker' => 'Prof. Sarah Jenkins',
            'venue_type' => 'platform',
            'meeting_url' => 'https://meet.google.com/xyz-abcd-efg',
            'quota' => 100,
            'start_time' => $start->format('Y-m-d\TH:i'),
            'end_time' => $end->format('Y-m-d\TH:i'),
            'status' => 'published',
        ]);

        $event = Event::where('title', 'AI Product Engineering Webinar')->firstOrFail();

        $response->assertRedirect(route('admin.events.show', $event))
            ->assertSessionHas('success');

        $this->assertSame($admin->id, $event->admin_id);
        $this->assertSame(100, $event->quota);
        $this->assertSame(EventStatus::Published, $event->status);
    }

    public function test_invalid_event_data_and_unsafe_meeting_url_are_rejected(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->from(route('admin.events.create'))
            ->post(route('admin.events.store'), [
                'title' => '',
                'description' => '   ',
                'venue_type' => 'platform',
                'meeting_url' => 'not a valid link',
                'quota' => 0,
                'start_time' => now()->addDays(5)->toDateTimeString(),
                'end_time' => now()->addDays(2)->toDateTimeString(),
                'status' => 'bad-status',
            ])
            ->assertRedirect(route('admin.events.create'))
            ->assertSessionHasErrors(['title', 'description', 'meeting_url', 'quota', 'end_time', 'status']);

        // Reject event scheduled on the current date
        $this->actingAs($admin)
            ->post(route('admin.events.store'), [
                'title' => 'Same Day Seminar',
                'description' => 'Complete seminar agenda with at least twenty letters.',
                'venue_type' => 'venue',
                'location' => 'Main Auditorium',
                'start_time' => now()->addMinutes(30)->format('Y-m-d\TH:i'),
                'end_time' => now()->addHours(2)->format('Y-m-d\TH:i'),
                'status' => 'published',
            ])
            ->assertSessionHasErrors('start_time');

        // Reject space-padded description with fewer than 20 alphanumeric characters
        $this->actingAs($admin)
            ->post(route('admin.events.store'), [
                'title' => 'Padded Space Seminar',
                'description' => 'a                        a',
                'venue_type' => 'venue',
                'location' => 'Main Auditorium',
                'start_time' => now()->addDays(3)->format('Y-m-d\TH:i'),
                'end_time' => now()->addDays(3)->addHours(2)->format('Y-m-d\TH:i'),
                'status' => 'published',
            ])
            ->assertSessionHasErrors('description');

        // Reject symbol-only description and missing venue address when venue_type is venue
        $this->actingAs($admin)
            ->post(route('admin.events.store'), [
                'title' => 'Offline Seminar',
                'description' => '@@@###!!!',
                'venue_type' => 'venue',
                'location' => '   ',
                'start_time' => now()->addDays(3)->format('Y-m-d\TH:i'),
                'end_time' => now()->addDays(3)->addHours(2)->format('Y-m-d\TH:i'),
                'status' => 'published',
            ])
            ->assertSessionHasErrors(['description', 'location']);
    }

    public function test_admin_can_update_soft_delete_and_restore_event(): void
    {
        $admin = $this->admin();
        $event = Event::factory()->draft()->create([
            'admin_id' => $admin->id,
            'title' => 'Old Webinar Title',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.events.update', $event), [
                'title' => 'Updated Webinar Title',
                'description' => 'Updated webinar details and full session agenda.',
                'speaker' => 'New Speaker',
                'venue_type' => 'venue',
                'location' => 'Main Hall',
                'meeting_url' => '',
                'quota' => 50,
                'start_time' => now()->addDays(6)->format('Y-m-d\TH:i'),
                'end_time' => now()->addDays(6)->addHours(2)->format('Y-m-d\TH:i'),
                'status' => 'published',
            ])
            ->assertRedirect(route('admin.events.show', $event))
            ->assertSessionHas('success');

        $this->assertSame('Updated Webinar Title', $event->fresh()->title);
        $this->assertSame('Main Hall', $event->fresh()->location);
        $this->assertNull($event->fresh()->meeting_url);
        $this->assertSame(EventStatus::Published, $event->fresh()->status);

        $this->actingAs($admin)
            ->delete(route('admin.events.destroy', $event))
            ->assertRedirect(route('admin.events.index'))
            ->assertSessionHas('success');

        $this->assertSoftDeleted('events', ['id' => $event->id]);

        $this->actingAs($admin)
            ->post(route('admin.events.restore', $event->id))
            ->assertRedirect(route('admin.events.index'))
            ->assertSessionHas('success');

        $this->assertNotSoftDeleted('events', ['id' => $event->id]);
    }

    public function test_admin_can_manage_event_participants_rsvp_and_attendance(): void
    {
        $admin = $this->admin();
        $studentA = $this->student(['name' => 'Student Alpha']);
        $studentB = $this->student(['name' => 'Student Beta']);

        $event = Event::factory()->published()->create([
            'admin_id' => $admin->id,
            'quota' => 1,
        ]);

        $regA = EventRegistration::factory()->create([
            'event_id' => $event->id,
            'student_id' => $studentA->id,
            'status' => EventRegistrationStatus::Registered,
        ]);

        $regB = EventRegistration::factory()->cancelled()->create([
            'event_id' => $event->id,
            'student_id' => $studentB->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.events.show', $event))
            ->assertOk()
            ->assertSee('Student Alpha')
            ->assertSee('Student Beta');

        // Cannot reactivate cancelled participant when quota is full
        $this->actingAs($admin)
            ->patch(route('admin.events.registrations.update', [$event, $regB]), [
                'status' => 'registered',
            ])
            ->assertSessionHasErrors('status');

        // Mark student A as attended
        $this->actingAs($admin)
            ->patch(route('admin.events.registrations.update', [$event, $regA]), [
                'status' => 'attended',
            ])
            ->assertRedirect(route('admin.events.show', $event));

        $this->assertSame(EventRegistrationStatus::Attended, $regA->fresh()->status);

        // Remove participant B
        $this->actingAs($admin)
            ->delete(route('admin.events.registrations.destroy', [$event, $regB]))
            ->assertRedirect(route('admin.events.show', $event));

        $this->assertDatabaseMissing('event_registrations', ['id' => $regB->id]);
    }

    public function test_admin_dashboard_shows_pbi03_operational(): void
    {
        $admin = $this->admin();
        Event::factory()->published()->count(2)->create(['admin_id' => $admin->id]);

        $response = $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('PBI-03')
            ->assertSee('Events & Webinars (2)');

        $this->assertSame(2, $response->viewData('publishedEvents'));
    }
}
