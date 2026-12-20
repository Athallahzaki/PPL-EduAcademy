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
 * PBI-15 (SCRUM-19): Laravel Dusk E2E UAT tests for Forum Comments and Nested Replies.
 */
class ForumCommentTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_users_can_post_validate_nest_replies_edit_and_delete_comments(): void
    {
        $studentA = User::factory()->student()->active()->create([
            'name' => 'Student Alpha',
            'email' => 'pbi15-alpha@example.test',
        ]);
        $studentB = User::factory()->student()->active()->create([
            'name' => 'Student Beta',
            'email' => 'pbi15-beta@example.test',
        ]);
        $subject = Subject::factory()->create([
            'name' => 'Mathematics',
            'slug' => 'mathematics',
        ]);
        $thread = DiscussionThread::factory()->create([
            'user_id' => $studentA->id,
            'subject_id' => $subject->id,
            'title' => 'Linear Algebra Discussion',
            'content' => 'Share your intuition on eigenvalues and eigenvectors here.',
        ]);

        $this->browse(function (Browser $browser) use ($studentA, $studentB, $thread): void {
            $this->signIn($browser, $studentA, '/student/dashboard');

            $browser->visit('/forum/threads/'.$thread->id)
                ->waitForText('Comments & Responses')
                ->assertSee('No responses yet on this topic.');

            // UAT-15-02: Validation rejects comment shorter than 3 characters
            $browser->script("document.getElementById('root-comment').required = false;");
            $browser->type('#root-comment', 'Hi')
                ->press('Post Comment')
                ->waitForText('Comment must be at least 3 characters.')
                ->assertSee('Comment must be at least 3 characters.');

            // UAT-15-01: Post root comment
            $rootText = 'Think of eigenvectors as directions that only scale during a transformation.';
            $browser->clear('#root-comment')
                ->type('#root-comment', $rootText)
                ->press('Post Comment')
                ->waitForText('Comment posted successfully.')
                ->assertSee($rootText)
                ->assertSeeIn('section h2', '1');

            $rootComment = Comment::where('thread_id', $thread->id)->whereNull('parent_id')->firstOrFail();
            $rootSelector = '#comment-'.$rootComment->id;

            // UAT-15-03 & UAT-15-06: Student B replies to Student A's comment and cannot edit/delete it
            $this->signIn($browser, $studentB, '/student/dashboard');

            $replyText = 'That geometric intuition really helped me understand it!';
            $browser->visit('/forum/threads/'.$thread->id)
                ->waitFor($rootSelector)
                ->within($rootSelector.' > div', function (Browser $comment) use ($replyText): void {
                    $comment->assertDontSee('Edit')
                        ->assertDontSee('Delete')
                        ->assertSee('Report')
                        ->press('Reply')
                        ->waitForText('Replying to Student Alpha')
                        ->waitFor('div[x-show="replying"] textarea[name="comment"]')
                        ->type('div[x-show="replying"] textarea[name="comment"]', $replyText)
                        ->press('Send Reply');
                })
                ->waitForText('Reply submitted successfully.')
                ->assertSee($replyText)
                ->assertSeeIn('section h2', '2');

            $firstReply = Comment::where('parent_id', $rootComment->id)->firstOrFail();
            $replySelector = '#comment-'.$firstReply->id;

            // UAT-15-04: Student A posts a level-2 nested reply and verifies persistence after refresh
            $this->signIn($browser, $studentA, '/student/dashboard');

            $nestedReplyText = 'Glad it helped! Try visualizing a 2x2 diagonal matrix next.';
            $browser->visit('/forum/threads/'.$thread->id)
                ->waitFor($replySelector)
                ->within($replySelector.' > div', function (Browser $reply) use ($nestedReplyText): void {
                    $reply->press('Reply')
                        ->waitForText('Replying to Student Beta')
                        ->waitFor('div[x-show="replying"] textarea[name="comment"]')
                        ->type('div[x-show="replying"] textarea[name="comment"]', $nestedReplyText)
                        ->press('Send Reply');
                })
                ->waitForText('Reply submitted successfully.')
                ->refresh()
                ->waitForText($nestedReplyText)
                ->assertSeeIn($rootSelector, $replyText)
                ->assertSeeIn($replySelector, $nestedReplyText)
                ->assertSeeIn('section h2', '3');

            // UAT-15-05: Author edits own root comment and sees "(edited)" marker
            $updatedRootText = 'Edited: Eigenvectors stay on their span and only get scaled.';
            $browser->within($rootSelector.' > div', function (Browser $comment) use ($updatedRootText): void {
                $comment->press('Edit')
                    ->waitFor('div[x-show="editing"] textarea[name="comment"]')
                    ->clear('div[x-show="editing"] textarea[name="comment"]')
                    ->type('div[x-show="editing"] textarea[name="comment"]', $updatedRootText)
                    ->press('Save Changes');
            })
                ->waitForText('Comment updated successfully.')
                ->assertSee($updatedRootText)
                ->assertSeeIn($rootSelector.' > div', '(edited)');

            // UAT-15-07: Author deletes own nested reply
            $nestedReply = Comment::where('parent_id', $firstReply->id)->firstOrFail();
            $nestedSelector = '#comment-'.$nestedReply->id;

            $browser->within($nestedSelector.' > div', function (Browser $nested): void {
                $nested->press('Delete');
            })
                ->waitForDialog()
                ->acceptDialog()
                ->waitForText('Comment deleted successfully.')
                ->assertDontSee($nestedReplyText)
                ->assertSeeIn('section h2', '2');

            $this->assertSoftDeleted('comments', ['id' => $nestedReply->id]);
        });
    }

    public function test_admin_can_edit_and_delete_any_comment_and_suspended_user_is_blocked(): void
    {
        $author = User::factory()->student()->active()->create([
            'email' => 'pbi15-owner@example.test',
        ]);
        $admin = User::factory()->admin()->create([
            'email' => 'pbi15-admin@example.test',
        ]);
        $suspended = User::factory()->suspended()->create([
            'email' => 'pbi15-suspended@example.test',
        ]);
        $subject = Subject::factory()->create([
            'name' => 'Business',
            'slug' => 'business',
        ]);
        $thread = DiscussionThread::factory()->create([
            'user_id' => $author->id,
            'subject_id' => $subject->id,
            'title' => 'Case Study Review',
            'content' => 'Discuss the marketing strategy from week 2.',
        ]);
        $comment = Comment::factory()->create([
            'thread_id' => $thread->id,
            'user_id' => $author->id,
            'comment' => 'Comment to be moderated by administrator.',
        ]);
        $commentSelector = '#comment-'.$comment->id;

        $this->browse(function (Browser $browser) use ($admin, $suspended, $thread, $comment, $commentSelector): void {
            // UAT-15-08: Admin can edit and delete another user's comment
            $this->signIn($browser, $admin, '/admin/dashboard');

            $browser->visit('/forum/threads/'.$thread->id)
                ->waitFor($commentSelector)
                ->within($commentSelector, function (Browser $row): void {
                    $row->press('Edit')
                        ->waitFor('div[x-show="editing"] textarea[name="comment"]')
                        ->clear('div[x-show="editing"] textarea[name="comment"]')
                        ->type('div[x-show="editing"] textarea[name="comment"]', 'Edited by administrator.')
                        ->press('Save Changes');
                })
                ->waitForText('Comment updated successfully.')
                ->assertSee('Edited by administrator.')
                ->within($commentSelector, function (Browser $row): void {
                    $row->press('Delete');
                })
                ->waitForDialog()
                ->acceptDialog()
                ->waitForText('Comment deleted successfully.')
                ->assertDontSee('Edited by administrator.');

            $this->assertSoftDeleted('comments', ['id' => $comment->id]);

            // UAT-15-09: Suspended user is blocked from accessing/posting in forum
            $browser->driver->manage()->deleteAllCookies();

            $browser->visit('/login')
                ->waitForText('Sign in to your account')
                ->type('#email', $suspended->email)
                ->type('#password', 'password')
                ->press('Sign in')
                ->waitForText('Your account has been suspended. Please contact an administrator.')
                ->visit('/forum/threads/'.$thread->id)
                ->waitForLocation('/login')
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
