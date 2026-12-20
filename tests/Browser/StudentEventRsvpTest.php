<?php

namespace Tests\Browser;

use App\Enums\EventRegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * PBI-03 (Student): Laravel Dusk E2E browser tests for Student Event & Webinar browsing and RSVP.
 */
class StudentEventRsvpTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_student_can_browse_confirm_cancel_and_reconfirm_rsvp_and_view_meeting_link(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->active()->create([
            'email' => 'rsvp-student@example.test',
        ]);

        $upcomingEvent = Event::factory()->published()->create([
            'admin_id' => $admin->id,
            'title' => 'Cloud Native Fundamentals Webinar',
            'speaker' => 'Dr. Robert Vance',
            'meeting_url' => 'https://meet.google.com/cloud-native-edu',
            'quota' => 50,
            'start_time' => now()->addDays(4)->setTime(14, 0),
            'end_time' => now()->addDays(4)->setTime(16, 0),
        ]);

        Event::factory()->published()->past()->create([
            'admin_id' => $admin->id,
            'title' => 'Past Archived Tech Talk',
        ]);

        Event::factory()->draft()->create([
            'admin_id' => $admin->id,
            'title' => 'Hidden Draft Webinar',
        ]);

        $this->browse(function (Browser $browser) use ($student, $upcomingEvent): void {
            $this->signIn($browser, $student, '/student/dashboard');

            // Browse published events only and filter Upcoming
            $browser->assertSeeLink('Events & Webinars')
                ->clickLink('Events & Webinars')
                ->waitForLocation('/student/events')
                ->waitForText('Cloud Native Fundamentals Webinar')
                ->assertSee('Past Archived Tech Talk')
                ->assertDontSee('Hidden Draft Webinar')
                ->clickLink('Upcoming')
                ->waitForText('Cloud Native Fundamentals Webinar')
                ->assertDontSee('Past Archived Tech Talk');

            // Before RSVP, meeting link is hidden
            $browser->visit('/student/events/'.$upcomingEvent->id)
                ->waitForText('Event RSVP')
                ->assertDontSee('Join Meeting')
                ->assertDontSee('https://meet.google.com/cloud-native-edu');

            // Confirm free RSVP
            $browser->press('Confirm RSVP (Free)')
                ->waitForLocation('/student/events/'.$upcomingEvent->id)
                ->waitForText('Your RSVP has been confirmed.')
                ->assertSeeIn('main', 'Confirmed')
                ->assertSeeLink('Join Meeting');

            $registration = EventRegistration::query()
                ->where('event_id', $upcomingEvent->id)
                ->where('student_id', $student->id)
                ->firstOrFail();

            $this->assertSame(EventRegistrationStatus::Registered, $registration->status);

            // Verify RSVP appears in My RSVPs tab and Student Dashboard
            $browser->visit('/student/events?tab=rsvps')
                ->waitForText('Cloud Native Fundamentals Webinar')
                ->assertSeeIn('main', 'Confirmed')
                ->assertSeeLink('Join Link')
                ->visit('/student/dashboard')
                ->waitForText('Cloud Native Fundamentals Webinar')
                ->assertSeeIn('main', 'Confirmed');

            // Cancel RSVP with confirmation dialog
            $browser->visit('/student/events/'.$upcomingEvent->id)
                ->press('Cancel RSVP')
                ->waitForDialog()
                ->assertDialogOpened('Cancel your RSVP for this event?')
                ->acceptDialog()
                ->waitForLocation('/student/events/'.$upcomingEvent->id)
                ->waitForText('Your RSVP has been cancelled.')
                ->assertSee('Confirm RSVP (Free)')
                ->assertDontSee('Join Meeting');

            $this->assertSame(EventRegistrationStatus::Cancelled, $registration->fresh()->status);

            // Re-confirm RSVP
            $browser->press('Confirm RSVP (Free)')
                ->waitForText('Your RSVP has been confirmed.')
                ->assertSeeLink('Join Meeting');

            $this->assertSame(EventRegistrationStatus::Registered, $registration->fresh()->status);
        });
    }

    public function test_student_event_portal_rejects_non_students_and_redirects_guests(): void
    {
        foreach ([
            [User::factory()->admin()->create(['email' => 'rbac-stud-events-admin@example.test']), '/admin/dashboard'],
            [User::factory()->instructor()->active()->create(['email' => 'rbac-stud-events-instructor@example.test']), '/instructor/dashboard'],
        ] as [$user, $dashboard]) {
            $this->browse(function (Browser $browser) use ($user, $dashboard): void {
                $this->signIn($browser, $user, $dashboard);

                $browser->visit('/student/events')
                    ->waitForText('403')
                    ->assertSee('Forbidden');
            });
        }

        $this->browse(function (Browser $browser): void {
            $browser->driver->manage()->deleteAllCookies();

            $browser->visit('/student/events')
                ->waitForLocation('/login')
                ->waitForText('Sign in to your account')
                ->assertPathIs('/login');
        });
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
