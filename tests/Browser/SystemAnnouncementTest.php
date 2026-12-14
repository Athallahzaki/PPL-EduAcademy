<?php

namespace Tests\Browser;

use App\Models\Announcement;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class SystemAnnouncementTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_admin_can_validate_create_filter_update_and_delete_announcements(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'announcements-admin@example.test',
        ]);

        $this->browse(function (Browser $browser) use ($admin): void {
            $this->signIn($browser, $admin, '/admin/dashboard');

            $browser->assertSeeLink('System Announcements')
                ->clickLink('System Announcements')
                ->waitForLocation('/admin/announcements')
                ->waitForText('No announcements have been created yet.')
                ->clickLink('Create Announcement')
                ->waitForLocation('/admin/announcements/create')
                ->waitForText('Create Announcement');

            $browser->script(
                "document.querySelector('#title').removeAttribute('required');".
                "document.querySelector('#content').removeAttribute('required');".
                "document.querySelector('form[action$=\"/admin/announcements\"]').requestSubmit();"
            );

            $browser
                ->waitForText('The title field is required.')
                ->waitForText('The content field is required.')
                ->assertPathIs('/admin/announcements/create');

            $this->assertDatabaseCount('announcements', 0);

            $title = 'Browser test system notice';
            $content = 'Scheduled maintenance for all learners.';
            $imageUrl = 'https://example.test/announcements/maintenance.png';

            $browser->type('#title', $title)
                ->type('#content', $content)
                ->type('#image_url', $imageUrl)
                ->press('Create Announcement')
                ->waitForLocation('/admin/announcements')
                ->waitForText('Announcement created successfully.')
                ->waitForText($title)
                ->assertSee($content);

            $announcement = Announcement::query()->where('title', $title)->firstOrFail();
            $this->assertSame($admin->id, $announcement->admin_id);
            $this->assertSame($imageUrl, $announcement->image_url);
            $this->assertTrue($announcement->is_active);
            $this->assertNotNull($announcement->published_at);

            $browser->clickLink('Active')
                ->waitForText($title)
                ->clickLink('Inactive')
                ->waitForText('No announcements have been created yet.')
                ->assertDontSee($title)
                ->clickLink('All')
                ->waitForText($title)
                ->click('a[href$="/admin/announcements/'.$announcement->id.'/edit"]')
                ->waitForLocation('/admin/announcements/'.$announcement->id.'/edit')
                ->waitForText('Edit Announcement');

            $updatedTitle = 'Updated system notice';
            $updatedContent = 'Updated notice: A & B launch <soon>.';

            $browser->value('#title', $updatedTitle)
                ->value('#content', $updatedContent)
                ->press('Save Changes')
                ->waitForLocation('/admin/announcements')
                ->waitForText('Announcement updated successfully.')
                ->assertSeeIn('main', $updatedTitle)
                ->assertSeeIn('main', $updatedContent)
                ->assertDontSee('&amp;amp;');

            $browser->click('form[action$="/admin/announcements/'.$announcement->id.'"] button')
                ->waitForDialog()
                ->assertDialogOpened('Delete this announcement? This action cannot be undone.')
                ->acceptDialog()
                ->waitForText('Announcement deleted successfully.')
                ->waitForText('No announcements have been created yet.')
                ->assertDontSee($updatedTitle);

            $this->assertDatabaseMissing('announcements', ['id' => $announcement->id]);
        });
    }

    public function test_student_and_instructor_dashboards_show_only_visible_announcements(): void
    {
        $admin = User::factory()->admin()->create();

        Announcement::create([
            'admin_id' => $admin->id,
            'title' => 'Published learner notice',
            'content' => 'This message is visible to both learner roles.',
            'image_url' => 'data:image/gif;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=',
            'is_active' => true,
            'published_at' => now()->subMinute(),
        ]);

        Announcement::create([
            'admin_id' => $admin->id,
            'title' => 'Inactive learner notice',
            'content' => 'This message is hidden.',
            'is_active' => false,
            'published_at' => now()->subMinute(),
        ]);

        Announcement::create([
            'admin_id' => $admin->id,
            'title' => 'Future learner notice',
            'content' => 'This message is not published yet.',
            'is_active' => true,
            'published_at' => now()->addDay(),
        ]);

        Announcement::create([
            'admin_id' => $admin->id,
            'title' => 'Archived learner notice',
            'content' => 'This message is older than six months.',
            'is_active' => true,
            'published_at' => now()->subMonths(6)->subDay(),
        ]);

        foreach ([
            [
                'user' => User::factory()->student()->active()->create([
                    'email' => 'announcements-student@example.test',
                ]),
                'dashboard' => '/student/dashboard',
            ],
            [
                'user' => User::factory()->instructor()->active()->create([
                    'email' => 'announcements-instructor@example.test',
                ]),
                'dashboard' => '/instructor/dashboard',
            ],
        ] as $role) {
            $this->browse(function (Browser $browser) use ($role): void {
                $this->signIn($browser, $role['user'], $role['dashboard']);

                $browser->waitForText('Published learner notice')
                    ->assertSeeIn('main', 'This message is visible to both learner roles.')
                    ->assertAttribute(
                        'main img[alt=""]',
                        'src',
                        'data:image/gif;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs='
                    )
                    ->assertDontSee('Inactive learner notice')
                    ->assertDontSee('Future learner notice')
                    ->assertDontSee('Archived learner notice');
            });
        }
    }

    public function test_student_and_instructor_dashboards_render_cleanly_without_announcements(): void
    {
        foreach ([
            [
                'user' => User::factory()->student()->active()->create([
                    'email' => 'empty-announcements-student@example.test',
                ]),
                'dashboard' => '/student/dashboard',
            ],
            [
                'user' => User::factory()->instructor()->active()->create([
                    'email' => 'empty-announcements-instructor@example.test',
                ]),
                'dashboard' => '/instructor/dashboard',
            ],
        ] as $role) {
            $this->browse(function (Browser $browser) use ($role): void {
                $this->signIn($browser, $role['user'], $role['dashboard']);

                $browser->waitForText('Dashboard')
                    ->assertMissing('section[aria-labelledby^="announcement-title-"]');
            });
        }

        $this->assertDatabaseCount('announcements', 0);
    }

    public function test_admin_announcement_pages_reject_students_and_instructors_and_redirect_guests(): void
    {
        $admin = User::factory()->admin()->create();
        $announcement = Announcement::create([
            'admin_id' => $admin->id,
            'title' => 'Protected admin notice',
            'content' => 'This notice is used to verify edit authorization.',
            'is_active' => true,
            'published_at' => now(),
        ]);

        foreach ([
            User::factory()->student()->active()->create([
                'email' => 'protected-announcements-student@example.test',
            ]),
            User::factory()->instructor()->active()->create([
                'email' => 'protected-announcements-instructor@example.test',
            ]),
        ] as $user) {
            $this->browse(function (Browser $browser) use ($user, $announcement): void {
                $this->signIn($browser, $user, $user->isStudent() ? '/student/dashboard' : '/instructor/dashboard');

                foreach ([
                    '/admin/announcements',
                    '/admin/announcements/create',
                    '/admin/announcements/'.$announcement->id.'/edit',
                ] as $path) {
                    $browser->visit($path)
                        ->waitForText('403')
                        ->assertSee('Forbidden');
                }
            });
        }

        $this->browse(function (Browser $browser): void {
            $browser->driver->manage()->deleteAllCookies();

            $browser->visit('/admin/announcements')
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
