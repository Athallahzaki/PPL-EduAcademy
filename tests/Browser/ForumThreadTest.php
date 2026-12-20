<?php

namespace Tests\Browser;

use App\Models\Comment;
use App\Models\DiscussionThread;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * PBI-14 (SCRUM-18): Laravel Dusk E2E UAT tests for Forum Discussion Threads.
 */
class ForumThreadTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_guest_is_redirected_and_active_roles_can_access_forum_shortcuts(): void
    {
        $student = User::factory()->student()->active()->create([
            'email' => 'pbi14-student@example.test',
        ]);
        $instructor = User::factory()->instructor()->active()->create([
            'email' => 'pbi14-instructor@example.test',
        ]);
        $admin = User::factory()->admin()->create([
            'email' => 'pbi14-admin@example.test',
        ]);

        // UAT-14-01: Guest redirected to login
        $this->browse(function (Browser $browser) use ($student, $instructor, $admin): void {
            $browser->driver->manage()->deleteAllCookies();

            $browser->visit('/forum/threads')
                ->waitForLocation('/login')
                ->waitForText('Sign in to your account')
                ->assertPathIs('/login');

            // UAT-14-02: Active Student, Instructor, and Admin can open forum shortcuts
            foreach ([
                [$student, '/student/dashboard', '/student/forums'],
                [$instructor, '/instructor/dashboard', '/instructor/forums'],
                [$admin, '/admin/dashboard', '/admin/forums'],
            ] as [$user, $dashboardPath, $forumShortcut]) {
                $this->signIn($browser, $user, $dashboardPath);

                $browser->visit($forumShortcut)
                    ->waitForText('Community Discussion Forum')
                    ->assertSee('Community Discussion Forum')
                    ->assertSeeLink('New Topic');
            }
        });
    }

    public function test_author_can_create_validate_filter_search_sort_update_and_delete_thread(): void
    {
        $student = User::factory()->student()->active()->create([
            'name' => 'Raka Pratama',
            'email' => 'raka-thread@example.test',
        ]);
        $otherStudent = User::factory()->student()->active()->create([
            'name' => 'Dina Lestari',
            'email' => 'dina-thread@example.test',
        ]);
        $programming = Subject::factory()->create([
            'name' => 'Programming',
            'slug' => 'programming',
        ]);
        $design = Subject::factory()->create([
            'name' => 'Design',
            'slug' => 'design',
        ]);

        $olderPopularThread = DiscussionThread::factory()->create([
            'user_id' => $otherStudent->id,
            'subject_id' => $design->id,
            'title' => 'Older Popular Design Critique',
            'content' => 'Let us share UI critique tips for clean layouts.',
            'created_at' => now()->subDays(5),
        ]);
        Comment::factory()->count(3)->create([
            'thread_id' => $olderPopularThread->id,
            'user_id' => $student->id,
        ]);

        $this->browse(function (Browser $browser) use ($student, $programming, $olderPopularThread): void {
            $this->signIn($browser, $student, '/student/dashboard');

            // UAT-14-04: Validation rejects short title and content
            $browser->visit('/forum/threads/create')
                ->waitForText('Start a New Discussion')
                ->script("document.querySelectorAll('#subject_id, #title, #content').forEach((el) => el.required = false);");

            $browser->select('#subject_id', (string) $programming->id)
                ->type('#title', 'Hi')
                ->type('#content', 'Too short')
                ->press('Publish Topic')
                ->waitForText('The topic title must be at least 5 characters.')
                ->assertSee('The topic title must be at least 5 characters.')
                ->assertSee('The topic content must be at least 10 characters.');

            // UAT-14-03: Author creates a new valid thread
            $title = 'How to understand Laravel Service Layer';
            $content = 'Can someone explain when to extract controller logic into a service class?';
            $updatedTitle = 'Updated: Best Practices for Laravel Services';
            $updatedContent = 'Updated details asking for practical examples of refactoring controllers cleanly.';

            $browser->select('#subject_id', (string) $programming->id)
                ->clear('#title')
                ->type('#title', $title)
                ->clear('#content')
                ->type('#content', $content)
                ->press('Publish Topic')
                ->waitForText('Discussion topic published successfully.')
                ->assertSee($title)
                ->assertSee($content)
                ->assertSee('Programming')
                ->assertSee('Raka Pratama');

            // UAT-14-05: Filter by subject chip, search keyword, and sort options
            $browser->visit('/forum/threads')
                ->waitForText($title)
                ->assertSee($olderPopularThread->title)
                ->clickLink('Programming')
                ->waitForText($title)
                ->assertDontSee($olderPopularThread->title)
                ->clickLink('All')
                ->waitForText($olderPopularThread->title)
                ->type('#q', 'Critique')
                ->press('Filter')
                ->waitForText($olderPopularThread->title)
                ->assertDontSee($title);

            // UAT-14-06: Empty state when search matches nothing
            $browser->clickLink('Reset filters')
                ->waitForText($title)
                ->type('#q', 'KeywordThatDoesNotExistXYZ987')
                ->press('Filter')
                ->waitForText('No discussion topics yet')
                ->assertSee('Create a Topic Now');

            // Sort by Most Discussed puts thread with 3 replies first
            $browser->clickLink('Reset filters')
                ->waitForText($title)
                ->select('#sort', 'popular')
                ->press('Filter')
                ->waitForText($olderPopularThread->title)
                ->assertScript(
                    'return document.querySelector("h3 a")?.innerText.trim()',
                    $olderPopularThread->title,
                );

            // Sort by Oldest puts older thread first
            $browser->select('#sort', 'oldest')
                ->press('Filter')
                ->waitForText($olderPopularThread->title)
                ->assertScript(
                    'return document.querySelector("h3 a")?.innerText.trim()',
                    $olderPopularThread->title,
                );

            // UAT-14-07: Author edits own thread
            $browser->clickLink($title)
                ->waitForText($content)
                ->clickLink('Edit Topic')
                ->waitForText('Edit Topic')
                ->clear('#title')
                ->type('#title', $updatedTitle)
                ->clear('#content')
                ->type('#content', $updatedContent)
                ->press('Save Changes')
                ->waitForText('Discussion topic updated successfully.')
                ->assertSee($updatedTitle)
                ->assertSee($updatedContent);

            // UAT-14-09: Author deletes own thread with confirmation dialog
            $browser->press('Delete')
                ->waitForDialog()
                ->acceptDialog()
                ->waitForLocation('/forum/threads')
                ->waitForText('Discussion topic deleted successfully.')
                ->assertDontSee($updatedTitle);
        });
    }

    public function test_other_user_cannot_modify_thread_while_admin_can_edit_and_delete(): void
    {
        $author = User::factory()->student()->active()->create([
            'email' => 'pbi14-owner@example.test',
        ]);
        $otherUser = User::factory()->student()->active()->create([
            'email' => 'pbi14-other@example.test',
        ]);
        $admin = User::factory()->admin()->create([
            'email' => 'pbi14-mod-admin@example.test',
        ]);
        $subject = Subject::factory()->create([
            'name' => 'Science',
            'slug' => 'science',
        ]);
        $thread = DiscussionThread::factory()->create([
            'user_id' => $author->id,
            'subject_id' => $subject->id,
            'title' => 'Protected Thread Title',
            'content' => 'Original thread content created by the author.',
        ]);

        // UAT-14-08: Other user cannot see Edit/Delete and gets 403 on edit URL
        $this->browse(function (Browser $browser) use ($otherUser, $admin, $thread): void {
            $this->signIn($browser, $otherUser, '/student/dashboard');

            $browser->visit('/forum/threads/'.$thread->id)
                ->waitForText($thread->title)
                ->assertDontSeeLink('Edit Topic')
                ->assertDontSeeIn('article', 'Delete')
                ->visit('/forum/threads/'.$thread->id.'/edit')
                ->waitForText('403')
                ->assertSee('Forbidden');

            // UAT-14-10: Admin can edit and delete any thread
            $this->signIn($browser, $admin, '/admin/dashboard');

            $browser->visit('/forum/threads/'.$thread->id)
                ->waitForText($thread->title)
                ->clickLink('Edit Topic')
                ->waitForText('Edit Topic')
                ->clear('#title')
                ->type('#title', 'Admin Moderated Thread Title')
                ->press('Save Changes')
                ->waitForText('Discussion topic updated successfully.')
                ->assertSee('Admin Moderated Thread Title')
                ->press('Delete')
                ->waitForDialog()
                ->acceptDialog()
                ->waitForLocation('/forum/threads')
                ->waitForText('Discussion topic deleted successfully.')
                ->assertDontSee('Admin Moderated Thread Title');
        });

        $this->assertSoftDeleted('discussion_threads', ['id' => $thread->id]);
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
