<?php

namespace Tests\Browser;

use App\Enums\EventRegistrationStatus;
use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * PBI-03 (Admin): Laravel Dusk E2E browser tests for Admin Event & Webinar CRUD and RSVP management.
 */
class AdminEventManagementTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_admin_can_validate_create_filter_update_delete_and_restore_events(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'events-admin@example.test',
        ]);

        $this->browse(function (Browser $browser) use ($admin): void {
            $this->signIn($browser, $admin, '/admin/dashboard');

            $browser->assertSeeLink('Events & Webinars')
                ->clickLink('Events & Webinars')
                ->waitForLocation('/admin/events')
                ->waitForText('No events found.')
                ->clickLink('Create Event')
                ->waitForLocation('/admin/events/create')
                ->waitForText('Create Event & Webinar');

            // Verify server-side validation: space-padded description (< 20 alnum), today start date, invalid URL
            $todayStart = now()->addMinutes(30)->format('Y-m-d\TH:i');
            $todayEnd = now()->addHours(2)->format('Y-m-d\TH:i');

            $browser->type('#title', 'Validation Check Event')
                ->type('#description', 'a                         a')
                ->type('#meeting_url', 'not-a-valid-link');

            $this->setDateTimeLocal($browser, '#start_time', $todayStart);
            $this->setDateTimeLocal($browser, '#end_time', $todayEnd);

            $browser->script(
                "document.querySelector('#description').removeAttribute('minlength');".
                "document.querySelector('#meeting_url').setAttribute('type', 'text');".
                "document.querySelector('#start_time').removeAttribute('min');".
                "document.querySelector('#end_time').removeAttribute('min');".
                "document.querySelector('form[action$=\"/admin/events\"]').requestSubmit();"
            );

            $browser->waitForText('The event description must contain at least 20 letters or numbers (excluding spaces).')
                ->waitForText('The event start date must be after today (at least tomorrow).')
                ->waitForText('The meeting link must be a valid URL starting with http:// or https://.')
                ->assertPathIs('/admin/events/create');

            $this->assertDatabaseCount('events', 0);

            // Create valid Online Platform event
            $title = 'AI Engineering Career Webinar 2026';
            $description = 'Comprehensive hands-on webinar covering AI engineering roadmaps and portfolio tips.';
            $start = now()->addDays(5)->setTime(10, 0)->format('Y-m-d\TH:i');
            $end = now()->addDays(5)->setTime(12, 0)->format('Y-m-d\TH:i');

            $browser->value('#title', $title)
                ->value('#speaker', 'Dr. Sarah Jane Smith')
                ->select('#status', 'published')
                ->value('#description', $description)
                ->select('#venue_type', 'platform')
                ->value('#quota', '100')
                ->value('#meeting_url', 'https://meet.google.com/ai-career-webinar');

            $this->setDateTimeLocal($browser, '#start_time', $start);
            $this->setDateTimeLocal($browser, '#end_time', $end);

            $browser->press('Publish Event')
                ->waitForText('Event created successfully.')
                ->waitForText($title);

            $event = Event::query()->where('title', $title)->firstOrFail();

            $event = Event::query()->where('title', $title)->firstOrFail();

            $browser->waitForLocation('/admin/events/'.$event->id)
                ->waitForText('Event created successfully.')
                ->assertSeeIn('main', $title)
                ->assertSeeIn('main', 'Dr. Sarah Jane Smith')
                ->assertSeeIn('main', 'Online Platform');

            $this->assertSame($admin->id, $event->admin_id);
            $this->assertSame(EventStatus::Published, $event->status);
            $this->assertSame('https://meet.google.com/ai-career-webinar', $event->meeting_url);

            // Verify status filter chips & search
            $browser->visit('/admin/events')
                ->waitForText($title)
                ->clickLink('Published')
                ->waitForText($title)
                ->clickLink('Draft')
                ->waitForText('No events found.')
                ->assertDontSee($title)
                ->clickLink('All')
                ->waitForText($title);

            // Edit event and switch Venue / Platform to Offline Venue
            $browser->click('a[href$="/admin/events/'.$event->id.'/edit"]')
                ->waitForLocation('/admin/events/'.$event->id.'/edit')
                ->waitForText('Edit Event & Webinar');

            $updatedTitle = 'AI Engineering Offline Workshop';
            $updatedDescription = 'Offline hands-on workshop hosted at Telkom University main auditorium.';

            $browser->value('#title', $updatedTitle)
                ->value('#description', $updatedDescription)
                ->select('#venue_type', 'venue')
                ->waitFor('#location')
                ->assertVisible('#location')
                ->assertMissing('#meeting_url')
                ->value('#location', 'Main Auditorium, Telkom University')
                ->press('Save Changes')
                ->waitForLocation('/admin/events/'.$event->id)
                ->waitForText('Event updated successfully.')
                ->assertSeeIn('main', $updatedTitle)
                ->assertSeeIn('main', 'Main Auditorium, Telkom University')
                ->assertDontSee('Open Meeting Link');

            $event->refresh();
            $this->assertSame('Main Auditorium, Telkom University', $event->location);
            $this->assertNull($event->meeting_url);

            // Soft delete and restore event
            $browser->visit('/admin/events')
                ->waitForText($updatedTitle)
                ->click('form[action$="/admin/events/'.$event->id.'"] button')
                ->waitForDialog()
                ->assertDialogOpened('Delete this event? It can be restored later by showing deleted items.')
                ->acceptDialog()
                ->waitForText('Event deleted successfully.')
                ->waitForText('No events found.')
                ->assertDontSee($updatedTitle);

            $this->assertSoftDeleted('events', ['id' => $event->id]);

            $browser->check('input[name="trashed"]')
                ->press('Filter')
                ->waitForText($updatedTitle)
                ->assertSee('Deleted')
                ->click('form[action$="/admin/events/'.$event->id.'/restore"] button')
                ->waitForText('Event restored successfully.')
                ->waitForText($updatedTitle);

            $this->assertNotSoftDeleted('events', ['id' => $event->id]);
        });
    }

    public function test_admin_can_manage_event_participants_and_enforce_capacity(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'rsvp-admin@example.test',
        ]);
        $studentA = User::factory()->student()->active()->create([
            'name' => 'Student Alpha',
            'email' => 'student-alpha@example.test',
        ]);
        $studentB = User::factory()->student()->active()->create([
            'name' => 'Student Beta',
            'email' => 'student-beta@example.test',
        ]);

        $event = Event::factory()->published()->create([
            'admin_id' => $admin->id,
            'title' => 'Quota Limited Seminar',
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

        $this->browse(function (Browser $browser) use ($admin, $event, $regA, $regB): void {
            $this->signIn($browser, $admin, '/admin/dashboard');

            $browser->visit('/admin/events/'.$event->id)
                ->waitForText('Student Alpha')
                ->assertSee('Student Beta')
                ->click('form[action$="/admin/events/'.$event->id.'/registrations/'.$regA->id.'"]:has(input[value="attended"]) button')
                ->waitForText('Participant status updated to Attended.');

            $this->assertSame(EventRegistrationStatus::Attended, $regA->fresh()->status);

            // Attempt to confirm cancelled participant when quota is full
            $browser->click('form[action$="/admin/events/'.$event->id.'/registrations/'.$regB->id.'"]:has(input[value="registered"]) button')
                ->waitForText('This event has reached full participant capacity.');

            // Search participant and remove cancelled registration
            $browser->type('#q', 'Student Beta')
                ->press('Filter')
                ->waitForText('Student Beta')
                ->assertDontSee('Student Alpha')
                ->click('form[action$="/admin/events/'.$event->id.'/registrations/'.$regB->id.'"]:has(input[value="DELETE"]) button')
                ->waitForDialog()
                ->assertDialogOpened('Remove this participant registration permanently?')
                ->acceptDialog()
                ->waitForText('Participant registration removed.');

            $this->assertDatabaseMissing('event_registrations', ['id' => $regB->id]);
        });
    }

    public function test_admin_event_pages_reject_non_admins_and_redirect_guests(): void
    {
        $admin = User::factory()->admin()->create();
        $event = Event::factory()->published()->create(['admin_id' => $admin->id]);

        foreach ([
            [User::factory()->student()->active()->create(['email' => 'rbac-events-student@example.test']), '/student/dashboard'],
            [User::factory()->instructor()->active()->create(['email' => 'rbac-events-instructor@example.test']), '/instructor/dashboard'],
        ] as [$user, $dashboard]) {
            $this->browse(function (Browser $browser) use ($user, $dashboard, $event): void {
                $this->signIn($browser, $user, $dashboard);

                foreach ([
                    '/admin/events',
                    '/admin/events/create',
                    '/admin/events/'.$event->id,
                    '/admin/events/'.$event->id.'/edit',
                ] as $path) {
                    $browser->visit($path)
                        ->waitForText('403')
                        ->assertSee('Forbidden');
                }
            });
        }

        $this->browse(function (Browser $browser): void {
            $browser->driver->manage()->deleteAllCookies();

            $browser->visit('/admin/events')
                ->waitForLocation('/login')
                ->waitForText('Sign in to your account')
                ->assertPathIs('/login');
        });
    }

    private function setDateTimeLocal(Browser $browser, string $selector, string $value): void
    {
        $browser->script(
            "const el = document.querySelector('{$selector}');".
            "el.value = '{$value}';".
            "el.dispatchEvent(new Event('input', { bubbles: true }));".
            "el.dispatchEvent(new Event('change', { bubbles: true }));"
        );
    }

    private function signIn(Browser $browser, User $user, string $dashboardPath): void
    {
        $browser->driver->manage()->deleteAllCookies();

        $browser->visit('/login')
            ->waitForText('Sign in to your account')
            ->type('#email', $user->email)
            ->type('#password', 'password')
            ->press('Sign in')
            ->waitForLocation($dashboardPath)
            ->waitForText('Dashboard');
    }
}
