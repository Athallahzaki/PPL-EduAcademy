<?php

namespace Tests\Browser;

use App\Enums\ReportStatus;
use App\Models\Comment;
use App\Models\DiscussionThread;
use App\Models\ModerationReport;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * PBI-16 (SCRUM-20): Laravel Dusk E2E UAT tests for Forum Reporting & Admin Moderation.
 */
class ForumModerationTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_users_can_report_other_posts_with_validation_and_cannot_report_own_posts(): void
    {
        $author = User::factory()->student()->active()->create([
            'name' => 'Thread Owner',
            'email' => 'pbi16-owner@example.test',
        ]);
        $reporter = User::factory()->student()->active()->create([
            'name' => 'Reporter Student',
            'email' => 'pbi16-reporter@example.test',
        ]);
        $subject = Subject::factory()->create([
            'name' => 'Programming',
            'slug' => 'programming',
        ]);
        $thread = DiscussionThread::factory()->create([
            'user_id' => $author->id,
            'subject_id' => $subject->id,
            'title' => 'Thread Under Review',
            'content' => 'Suspicious promotional link inside this forum topic.',
        ]);
        $comment = Comment::factory()->create([
            'thread_id' => $thread->id,
            'user_id' => $author->id,
            'comment' => 'Offensive comment violating community guidelines.',
        ]);
        $commentSelector = '#comment-'.$comment->id;

        $this->browse(function (Browser $browser) use ($author, $reporter, $thread, $comment, $commentSelector): void {
            // UAT-16-01: Author cannot see Report button on own thread or comment
            $this->signIn($browser, $author, '/student/dashboard');

            $browser->visit('/forum/threads/'.$thread->id)
                ->waitForText($thread->title)
                ->assertDontSeeIn('article', 'Report')
                ->assertDontSeeIn($commentSelector, 'Report');

            // UAT-16-04: Reporter sees validation error when report reason is too short
            $this->signIn($browser, $reporter, '/student/dashboard');

            $browser->visit('/forum/threads/'.$thread->id)
                ->waitForText($thread->title)
                ->within('article', function (Browser $article): void {
                    $article->press('Report');
                })
                ->waitFor('#thread-report-reason')
                ->script("document.getElementById('thread-report-reason').required = false; document.getElementById('thread-report-reason').minLength = 0;");

            $browser->type('#thread-report-reason', 'bad')
                ->press('Submit Report')
                ->waitForText('The report reason must be at least 5 characters.')
                ->assertSee('The report reason must be at least 5 characters.');

            // UAT-16-02: Reporter submits a valid thread report -> badge changes to Reported
            $browser->clear('#thread-report-reason')
                ->type('#thread-report-reason', 'This topic contains spam and promotional links.')
                ->press('Submit Report')
                ->waitForText('Thank you. Your report has been submitted for moderator review.')
                ->assertSeeIn('article', 'Reported');

            // UAT-16-03: Reporter submits a valid comment report -> badge changes to Reported
            $browser->within($commentSelector, function (Browser $row): void {
                $row->press('Report')
                    ->waitFor('div[x-show="reporting"] textarea[name="reason"]')
                    ->type('div[x-show="reporting"] textarea[name="reason"]', 'This comment uses offensive language.')
                    ->press('Submit Report');
            })
                ->waitForText('Thank you. Your report has been submitted for moderator review.')
                ->assertSeeIn($commentSelector, 'Reported');

            $this->assertDatabaseHas('moderation_reports', [
                'thread_id' => $thread->id,
                'comment_id' => null,
                'reported_by' => $reporter->id,
                'status' => ReportStatus::Pending->value,
            ]);
            $this->assertDatabaseHas('moderation_reports', [
                'thread_id' => $thread->id,
                'comment_id' => $comment->id,
                'reported_by' => $reporter->id,
                'status' => ReportStatus::Pending->value,
            ]);
        });
    }

    public function test_admin_can_filter_review_dismiss_resolve_delete_content_and_allow_re_report(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'pbi16-admin@example.test',
        ]);
        $author = User::factory()->student()->active()->create([
            'name' => 'Content Author',
            'email' => 'pbi16-content-author@example.test',
        ]);
        $reporterOne = User::factory()->student()->active()->create([
            'name' => 'First Reporter',
            'email' => 'pbi16-first-reporter@example.test',
        ]);
        $reporterTwo = User::factory()->student()->active()->create([
            'name' => 'Second Reporter',
            'email' => 'pbi16-second-reporter@example.test',
        ]);
        $subject = Subject::factory()->create([
            'name' => 'Other',
            'slug' => 'other',
        ]);

        $dismissThread = DiscussionThread::factory()->create([
            'user_id' => $author->id,
            'subject_id' => $subject->id,
            'title' => 'Harmless Study Question',
            'content' => 'Nothing violates rules in this topic.',
        ]);
        $dismissReport = ModerationReport::factory()->create([
            'thread_id' => $dismissThread->id,
            'comment_id' => null,
            'reported_by' => $reporterOne->id,
            'reason' => 'False alarm report for dismiss test.',
        ]);

        $resolveThread = DiscussionThread::factory()->create([
            'user_id' => $author->id,
            'subject_id' => $subject->id,
            'title' => 'Borderline Discussion Topic',
            'content' => 'Needs a quick moderator review but stays visible.',
        ]);
        $resolveReport = ModerationReport::factory()->create([
            'thread_id' => $resolveThread->id,
            'comment_id' => null,
            'reported_by' => $reporterOne->id,
            'reason' => 'Possible off-topic report for resolve test.',
        ]);

        $deleteThread = DiscussionThread::factory()->create([
            'user_id' => $author->id,
            'subject_id' => $subject->id,
            'title' => 'Spam Promotional Thread',
            'content' => 'Buy cheap fake certificates here!',
        ]);
        $deleteReportOne = ModerationReport::factory()->create([
            'thread_id' => $deleteThread->id,
            'comment_id' => null,
            'reported_by' => $reporterOne->id,
            'reason' => 'Spam advertisement detected.',
        ]);
        $deleteReportTwo = ModerationReport::factory()->create([
            'thread_id' => $deleteThread->id,
            'comment_id' => null,
            'reported_by' => $reporterTwo->id,
            'reason' => 'Second spam report on same topic.',
        ]);

        $commentReport = ModerationReport::factory()->forComment(
            Comment::factory()->create([
                'thread_id' => $resolveThread->id,
                'user_id' => $author->id,
                'comment' => 'Comment reported for queue filtering.',
            ])
        )->create([
            'reported_by' => $reporterTwo->id,
            'reason' => 'Comment spam check.',
        ]);

        $this->browse(function (Browser $browser) use (
            $admin,
            $reporterOne,
            $dismissThread,
            $dismissReport,
            $resolveThread,
            $resolveReport,
            $deleteThread,
            $deleteReportOne,
            $deleteReportTwo,
            $commentReport,
        ): void {
            // UAT-16-13: Admin dashboard displays accurate pending moderation report count (5 pending)
            $this->signIn($browser, $admin, '/admin/dashboard');

            $browser->assertSee('Forum Moderation (5)')
                ->assertSee('FORUM REPORTS')
                ->assertSeeLink('Review reported posts →')
                ->clickLink('Forum Moderation (5)')
                ->waitForLocation('/admin/moderation')
                ->waitForText('Forum Moderation');

            // UAT-16-06: Filter queue by Post Type and Search
            $browser->select('#type', 'comment')
                ->press('Filter')
                ->waitForText('Comment spam check.')
                ->assertDontSee('Spam advertisement detected.')
                ->clickLink('Reset filters')
                ->waitForText('Spam advertisement detected.')
                ->type('#q', 'False alarm')
                ->press('Filter')
                ->waitForText('False alarm report for dismiss test.')
                ->assertDontSee('Spam advertisement detected.');

            // UAT-16-08: Dismiss report (content remains visible)
            $browser->click('a[href$="/admin/moderation/'.$dismissReport->id.'"]')
                ->waitForLocation('/admin/moderation/'.$dismissReport->id)
                ->waitForText('Currently Visible')
                ->type('#resolution_note', 'Reviewed and no violation found.')
                ->press('Dismiss Report')
                ->waitForDialog()
                ->acceptDialog()
                ->waitForLocation('/admin/moderation')
                ->waitForText('Moderation report dismissed.');

            $this->assertSame(ReportStatus::Dismissed, $dismissReport->fresh()->status);
            $this->assertNull($dismissThread->fresh()->deleted_at);

            // UAT-16-09 & UAT-16-11: Resolve without deleting & confirm action panel disappears after review
            $browser->visit('/admin/moderation/'.$resolveReport->id)
                ->waitForText('Take Moderation Action')
                ->type('#resolution_note', 'Warning issued, post kept visible.')
                ->press('Mark Resolved (Keep Post)')
                ->waitForDialog()
                ->acceptDialog()
                ->waitForLocation('/admin/moderation')
                ->waitForText('Moderation report marked as resolved.')
                ->visit('/admin/moderation/'.$resolveReport->id)
                ->waitForText('REVIEW OUTCOME')
                ->assertSee('Warning issued, post kept visible.')
                ->assertDontSee('Take Moderation Action');

            $this->assertSame(ReportStatus::Resolved, $resolveReport->fresh()->status);
            $this->assertNull($resolveThread->fresh()->deleted_at);

            // UAT-16-07 & UAT-16-10: Multiple reports badge & Delete Post & Resolve auto-resolves all pending reports
            $browser->visit('/admin/moderation/'.$deleteReportOne->id)
                ->waitForText('2 total reports on this post')
                ->assertSee('Currently Visible')
                ->type('#resolution_note', 'Confirmed spam; topic removed.')
                ->press('Delete Post & Resolve')
                ->waitForDialog()
                ->acceptDialog()
                ->waitForLocation('/admin/moderation')
                ->waitForText('Reported content deleted and report marked as resolved.')
                ->clickLink('Resolved')
                ->waitForText('Spam advertisement detected.')
                ->assertSee('Deleted');

            $this->assertSoftDeleted('discussion_threads', ['id' => $deleteThread->id]);
            $this->assertSame(ReportStatus::Resolved, $deleteReportOne->fresh()->status);
            $this->assertSame(ReportStatus::Resolved, $deleteReportTwo->fresh()->status);
            $this->assertSame(ReportStatus::Pending, $commentReport->fresh()->status);

            // UAT-16-12: Reporter can report again after previous report was dismissed
            $this->signIn($browser, $reporterOne, '/student/dashboard');

            $browser->visit('/forum/threads/'.$dismissThread->id)
                ->waitForText($dismissThread->title)
                ->assertDontSeeIn('article', 'Reported')
                ->within('article', function (Browser $article): void {
                    $article->press('Report');
                })
                ->waitFor('#thread-report-reason')
                ->type('#thread-report-reason', 'Re-reporting with additional policy details.')
                ->press('Submit Report')
                ->waitForText('Thank you. Your report has been submitted for moderator review.')
                ->assertSeeIn('article', 'Reported');
        });
    }

    public function test_non_admins_cannot_access_moderation_queue_or_detail_pages(): void
    {
        $student = User::factory()->student()->active()->create([
            'email' => 'pbi16-rbac-student@example.test',
        ]);
        $instructor = User::factory()->instructor()->active()->create([
            'email' => 'pbi16-rbac-instructor@example.test',
        ]);
        $report = ModerationReport::factory()->create([
            'reported_by' => $student->id,
        ]);

        // UAT-16-05: Non-admins get 403 Forbidden
        $this->browse(function (Browser $browser) use ($student, $instructor, $report): void {
            foreach ([
                [$student, '/student/dashboard'],
                [$instructor, '/instructor/dashboard'],
            ] as [$user, $dashboard]) {
                $this->signIn($browser, $user, $dashboard);

                foreach ([
                    '/admin/moderation',
                    '/admin/moderation/'.$report->id,
                ] as $path) {
                    $browser->visit($path)
                        ->waitForText('403')
                        ->assertSee('Forbidden');
                }
            }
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
