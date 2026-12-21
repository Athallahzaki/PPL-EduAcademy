<?php

namespace Tests\Browser;

use App\Enums\ScholarshipStatus;
use App\Models\Scholarship;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * PBI-01: Laravel Dusk E2E browser tests for Admin Scholarship Info Listing.
 */
class ScholarshipListingTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_admin_can_validate_create_filter_update_delete_and_restore_scholarships(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'scholarships-admin@example.test',
        ]);

        $this->browse(function (Browser $browser) use ($admin): void {
            $this->signIn($browser, $admin, '/admin/dashboard');

            $browser->assertSeeLink('Scholarship Info')
                ->clickLink('Scholarship Info')
                ->waitForLocation('/admin/scholarships')
                ->waitForText('Scholarship Listings')
                ->waitForText('No scholarships found.')
                ->clickLink('Publish Scholarship')
                ->waitForLocation('/admin/scholarships/create')
                ->waitForText('Publish Scholarship');

            // Verify server-side validation by bypassing HTML required attributes
            $browser->script(
                "document.querySelector('#title').removeAttribute('required');".
                "document.querySelector('#quota').removeAttribute('required');".
                "document.querySelector('#deadline').removeAttribute('required');".
                "document.querySelector('#requirements').removeAttribute('required');".
                "document.querySelector('form[action$=\"/admin/scholarships\"]').requestSubmit();"
            );

            $browser->waitForText('The scholarship title field is required.')
                ->waitForText('The scholarship quota field is required.')
                ->waitForText('The registration deadline field is required.')
                ->waitForText('The scholarship requirements field is required.')
                ->assertPathIs('/admin/scholarships/create');

            $this->assertDatabaseCount('scholarships', 0);

            // Create and publish a new scholarship
            $title = 'Digital Talent AI Scholarship 2026';
            $description = 'Intensive machine learning grant for university and high school students.';
            $requirements = "1. Active student.\n2. Upload student ID and CV.";
            $startDate = now()->toDateString();
            $deadline = now()->addDays(30)->toDateString();

            $browser->type('#title', $title)
                ->type('#quota', '100')
                ->select('#status', 'published')
                ->type('#description', $description)
                ->value('#start_date', $startDate)
                ->value('#deadline', $deadline)
                ->type('#requirements', $requirements)
                ->press('Publish Scholarship')
                ->waitForText('Scholarship published successfully.');

            $scholarship = Scholarship::query()->where('title', $title)->firstOrFail();

            $browser->waitForLocation('/admin/scholarships/'.$scholarship->id)
                ->waitForText('Scholarship published successfully.')
                ->assertSeeIn('main', $title)
                ->assertSeeIn('main', '100')
                ->assertSeeIn('main', 'Active student.');

            $this->assertSame($admin->id, $scholarship->admin_id);
            $this->assertSame(100, $scholarship->quota);
            $this->assertSame(ScholarshipStatus::Published, $scholarship->status);

            // Filter by status chips on index page
            $browser->visit('/admin/scholarships')
                ->waitForText($title)
                ->assertSee('100 seats')
                ->clickLink('Published')
                ->waitForText($title)
                ->clickLink('Draft')
                ->waitForText('No scholarships found.')
                ->assertDontSee($title)
                ->clickLink('Closed')
                ->waitForText('No scholarships found.')
                ->clickLink('All')
                ->waitForText($title);

            // Edit scholarship with special characters to guard against double-encoding
            $browser->click('a[href$="/admin/scholarships/'.$scholarship->id.'/edit"]')
                ->waitForLocation('/admin/scholarships/'.$scholarship->id.'/edit')
                ->waitForText('Edit Scholarship');

            $updatedTitle = 'Updated STEM & AI Grant <2026>';
            $updatedRequirements = 'Must submit transcript & portfolio <PDF>.';

            $browser->value('#title', $updatedTitle)
                ->value('#quota', '150')
                ->select('#status', 'draft')
                ->value('#requirements', $updatedRequirements)
                ->press('Save Changes')
                ->waitForLocation('/admin/scholarships/'.$scholarship->id)
                ->waitForText('Scholarship updated successfully.')
                ->assertSeeIn('main', $updatedTitle)
                ->assertSeeIn('main', $updatedRequirements)
                ->assertSeeIn('main', '150')
                ->assertSeeIn('main', 'Draft')
                ->assertDontSee('&amp;amp;');

            $scholarship->refresh();
            $this->assertSame($updatedTitle, $scholarship->title);
            $this->assertSame(150, $scholarship->quota);
            $this->assertSame(ScholarshipStatus::Draft, $scholarship->status);

            // Soft delete from index page with confirmation dialog
            $browser->visit('/admin/scholarships')
                ->waitForText($updatedTitle)
                ->click('form[action$="/admin/scholarships/'.$scholarship->id.'"] button')
                ->waitForDialog()
                ->assertDialogOpened('Delete this scholarship? It can be restored later by showing deleted items.')
                ->acceptDialog()
                ->waitForText('Scholarship deleted successfully.')
                ->waitForText('No scholarships found.')
                ->assertDontSee($updatedTitle);

            $this->assertSoftDeleted('scholarships', ['id' => $scholarship->id]);

            // Show deleted items and restore the scholarship
            $browser->check('input[name="trashed"]')
                ->press('Filter')
                ->waitForText($updatedTitle)
                ->assertSee('Deleted')
                ->click('form[action$="/admin/scholarships/'.$scholarship->id.'/restore"] button')
                ->waitForText('Scholarship restored successfully.')
                ->waitForText($updatedTitle);

            $this->assertNotSoftDeleted('scholarships', ['id' => $scholarship->id]);
        });
    }

    public function test_admin_can_search_and_filter_scholarships_by_keyword_and_status(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'search-scholarships-admin@example.test',
        ]);

        Scholarship::factory()->published()->create([
            'admin_id' => $admin->id,
            'title' => 'Robotics Innovation Award',
        ]);
        Scholarship::factory()->draft()->create([
            'admin_id' => $admin->id,
            'title' => 'Creative Arts Fellowship',
        ]);
        Scholarship::factory()->closed()->create([
            'admin_id' => $admin->id,
            'title' => 'Global Languages Grant',
        ]);

        $this->browse(function (Browser $browser) use ($admin): void {
            $this->signIn($browser, $admin, '/admin/dashboard');

            $browser->visit('/admin/scholarships')
                ->waitForText('Robotics Innovation Award')
                ->type('#q', 'Robotics')
                ->press('Filter')
                ->waitForText('Robotics Innovation Award')
                ->assertDontSee('Creative Arts Fellowship')
                ->assertDontSee('Global Languages Grant')
                ->assertSeeLink('Reset filters')
                ->clickLink('Reset filters')
                ->waitForText('Global Languages Grant')
                ->select('#status', 'closed')
                ->press('Filter')
                ->waitForText('Global Languages Grant')
                ->assertDontSee('Robotics Innovation Award')
                ->assertDontSee('Creative Arts Fellowship');
        });
    }

    public function test_admin_scholarship_pages_reject_students_and_instructors_and_redirect_guests(): void
    {
        $admin = User::factory()->admin()->create();
        $scholarship = Scholarship::factory()->published()->create([
            'admin_id' => $admin->id,
            'title' => 'Protected Scholarship Listing',
        ]);

        foreach ([
            User::factory()->student()->active()->create([
                'email' => 'protected-scholarships-student@example.test',
            ]),
            User::factory()->instructor()->active()->create([
                'email' => 'protected-scholarships-instructor@example.test',
            ]),
        ] as $user) {
            $this->browse(function (Browser $browser) use ($user, $scholarship): void {
                $this->signIn($browser, $user, $user->isStudent() ? '/student/dashboard' : '/instructor/dashboard');

                foreach ([
                    '/admin/scholarships',
                    '/admin/scholarships/create',
                    '/admin/scholarships/'.$scholarship->id,
                    '/admin/scholarships/'.$scholarship->id.'/edit',
                ] as $path) {
                    $browser->visit($path)
                        ->waitForText('403')
                        ->assertSee('Forbidden');
                }
            });
        }

        $this->browse(function (Browser $browser): void {
            $browser->driver->manage()->deleteAllCookies();

            $browser->visit('/admin/scholarships')
                ->waitForLocation('/login')
                ->waitForText('Sign in to your account')
                ->assertPathIs('/login')
                ->assertPresent('#email')
                ->assertPresent('#password');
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
