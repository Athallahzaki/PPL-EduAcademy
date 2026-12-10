<?php

namespace Tests\Feature\Forum;

use App\Enums\ReportStatus;
use App\Models\Comment;
use App\Models\DiscussionThread;
use App\Models\ModerationReport;
use App\Models\Subject;
use App\Models\User;
use Database\Seeders\ForumSeeder;
use Database\Seeders\SubjectSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModerationReportManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_submit_moderation_report_and_is_redirected_to_login(): void
    {
        $subject = Subject::factory()->create();
        $thread = DiscussionThread::factory()->create(['subject_id' => $subject->id]);
        $comment = Comment::factory()->create(['thread_id' => $thread->id]);

        $this->post(route('forum.threads.reports.store', $thread), [
            'reason' => 'Spam link posted here.',
        ])->assertRedirect(route('login'));

        $this->post(route('forum.comments.reports.store', $comment), [
            'reason' => 'Offensive comment content.',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseEmpty('moderation_reports');
    }

    public function test_active_user_can_report_another_users_thread(): void
    {
        $author = User::factory()->student()->active()->create();
        $reporter = User::factory()->instructor()->active()->create();
        $subject = Subject::factory()->create();
        $thread = DiscussionThread::factory()->create([
            'user_id' => $author->id,
            'subject_id' => $subject->id,
        ]);

        $response = $this->actingAs($reporter)
            ->post(route('forum.threads.reports.store', $thread), [
                'reason' => 'Contains suspicious external phishing links.',
            ]);

        $response->assertRedirect(route('forum.threads.show', $thread));
        $response->assertSessionHas('status', 'Thank you. Your report has been submitted for moderator review.');

        $this->assertDatabaseHas('moderation_reports', [
            'thread_id' => $thread->id,
            'comment_id' => null,
            'reported_by' => $reporter->id,
            'reason' => 'Contains suspicious external phishing links.',
            'status' => ReportStatus::Pending->value,
        ]);
    }

    public function test_active_user_can_report_another_users_comment(): void
    {
        $author = User::factory()->instructor()->active()->create();
        $reporter = User::factory()->student()->active()->create();
        $subject = Subject::factory()->create();
        $thread = DiscussionThread::factory()->create(['subject_id' => $subject->id]);
        $comment = Comment::factory()->create([
            'thread_id' => $thread->id,
            'user_id' => $author->id,
        ]);

        $response = $this->actingAs($reporter)
            ->post(route('forum.comments.reports.store', $comment), [
                'reason' => 'Abusive language directed at peers.',
            ]);

        $response->assertRedirect(route('forum.threads.show', $thread) . '#comment-' . $comment->id);
        $response->assertSessionHas('status', 'Thank you. Your report has been submitted for moderator review.');

        $this->assertDatabaseHas('moderation_reports', [
            'thread_id' => $thread->id,
            'comment_id' => $comment->id,
            'reported_by' => $reporter->id,
            'reason' => 'Abusive language directed at peers.',
            'status' => ReportStatus::Pending->value,
        ]);
    }

    public function test_user_cannot_report_their_own_thread_or_comment(): void
    {
        $author = User::factory()->student()->active()->create();
        $subject = Subject::factory()->create();
        $thread = DiscussionThread::factory()->create([
            'user_id' => $author->id,
            'subject_id' => $subject->id,
        ]);
        $comment = Comment::factory()->create([
            'thread_id' => $thread->id,
            'user_id' => $author->id,
        ]);

        $this->actingAs($author)
            ->post(route('forum.threads.reports.store', $thread), [
                'reason' => 'Trying to report my own topic.',
            ])
            ->assertForbidden();

        $this->actingAs($author)
            ->post(route('forum.comments.reports.store', $comment), [
                'reason' => 'Trying to report my own comment.',
            ])
            ->assertForbidden();

        $this->assertDatabaseEmpty('moderation_reports');
    }

    public function test_suspended_user_cannot_submit_moderation_report(): void
    {
        $author = User::factory()->student()->active()->create();
        $suspended = User::factory()->student()->suspended()->create();
        $subject = Subject::factory()->create();
        $thread = DiscussionThread::factory()->create([
            'user_id' => $author->id,
            'subject_id' => $subject->id,
        ]);

        $this->actingAs($suspended)
            ->post(route('forum.threads.reports.store', $thread), [
                'reason' => 'Suspended user report attempt.',
            ])
            ->assertRedirect(route('login'));

        $this->assertDatabaseEmpty('moderation_reports');
    }

    public function test_user_cannot_submit_duplicate_pending_report_for_same_post_but_can_after_review(): void
    {
        $author = User::factory()->student()->active()->create();
        $reporter = User::factory()->student()->active()->create();
        $subject = Subject::factory()->create();
        $thread = DiscussionThread::factory()->create([
            'user_id' => $author->id,
            'subject_id' => $subject->id,
        ]);
        $comment = Comment::factory()->create([
            'thread_id' => $thread->id,
            'user_id' => $author->id,
        ]);

        // Duplicate pending thread report is rejected
        $existingThreadReport = ModerationReport::factory()->create([
            'thread_id' => $thread->id,
            'comment_id' => null,
            'reported_by' => $reporter->id,
            'status' => ReportStatus::Pending,
        ]);

        $this->actingAs($reporter)
            ->post(route('forum.threads.reports.store', $thread), [
                'reason' => 'Reporting this thread a second time while pending.',
            ])
            ->assertRedirect(route('forum.threads.show', $thread))
            ->assertSessionHas('error', 'You already have a pending report for this discussion topic.');

        $this->assertSame(1, ModerationReport::where('thread_id', $thread->id)->whereNull('comment_id')->count());

        // Duplicate pending comment report is rejected
        ModerationReport::factory()->forComment($comment)->create([
            'reported_by' => $reporter->id,
            'status' => ReportStatus::Pending,
        ]);

        $this->actingAs($reporter)
            ->post(route('forum.comments.reports.store', $comment), [
                'reason' => 'Reporting this comment a second time while pending.',
            ])
            ->assertRedirect(route('forum.threads.show', $thread) . '#comment-' . $comment->id)
            ->assertSessionHas('error', 'You already have a pending report for this comment.');

        // Once the previous thread report is dismissed, user can report again
        $admin = User::factory()->admin()->active()->create();
        $existingThreadReport->markDismissed($admin, 'Cleared earlier.');

        $this->actingAs($reporter)
            ->post(route('forum.threads.reports.store', $thread), [
                'reason' => 'Post was edited later to include spam.',
            ])
            ->assertRedirect(route('forum.threads.show', $thread))
            ->assertSessionHas('status');

        $this->assertSame(2, ModerationReport::where('thread_id', $thread->id)->whereNull('comment_id')->count());
    }

    public function test_report_submission_validates_reason_field(): void
    {
        $author = User::factory()->student()->active()->create();
        $reporter = User::factory()->student()->active()->create();
        $subject = Subject::factory()->create();
        $thread = DiscussionThread::factory()->create([
            'user_id' => $author->id,
            'subject_id' => $subject->id,
        ]);

        $this->actingAs($reporter)
            ->post(route('forum.threads.reports.store', $thread), ['reason' => ''])
            ->assertSessionHasErrors('reason');

        $this->actingAs($reporter)
            ->post(route('forum.threads.reports.store', $thread), ['reason' => 'bad'])
            ->assertSessionHasErrors('reason');

        $this->actingAs($reporter)
            ->post(route('forum.threads.reports.store', $thread), ['reason' => str_repeat('a', 1001)])
            ->assertSessionHasErrors('reason');

        $this->assertDatabaseEmpty('moderation_reports');
    }

    public function test_non_admin_cannot_perform_admin_moderation_actions(): void
    {
        $student = User::factory()->student()->active()->create();
        $instructor = User::factory()->instructor()->active()->create();
        $report = ModerationReport::factory()->create();

        foreach ([$student, $instructor] as $nonAdmin) {
            $this->actingAs($nonAdmin)
                ->patch(route('admin.moderation.resolve', $report))
                ->assertForbidden();

            $this->actingAs($nonAdmin)
                ->patch(route('admin.moderation.dismiss', $report))
                ->assertForbidden();

            $this->actingAs($nonAdmin)
                ->delete(route('admin.moderation.destroy-content', $report))
                ->assertForbidden();
        }

        $report->refresh();
        $this->assertTrue($report->isPending());
    }

    public function test_admin_can_resolve_and_dismiss_pending_reports_and_cannot_re_review(): void
    {
        $admin = User::factory()->admin()->active()->create();
        $reportToResolve = ModerationReport::factory()->create();
        $reportToDismiss = ModerationReport::factory()->create();

        $this->actingAs($admin)
            ->patch(route('admin.moderation.resolve', $reportToResolve), [
                'resolution_note' => 'User warned and issue resolved.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Moderation report marked as resolved.');

        $reportToResolve->refresh();
        $this->assertTrue($reportToResolve->isResolved());
        $this->assertSame($admin->id, $reportToResolve->reviewed_by);
        $this->assertNotNull($reportToResolve->reviewed_at);
        $this->assertSame('User warned and issue resolved.', $reportToResolve->resolution_note);

        // Re-dismissing an already resolved report should fail cleanly
        $this->actingAs($admin)
            ->patch(route('admin.moderation.dismiss', $reportToResolve), [
                'resolution_note' => 'Attempting to overwrite status.',
            ])
            ->assertRedirect()
            ->assertSessionHas('error', 'This report has already been reviewed.');

        $reportToResolve->refresh();
        $this->assertTrue($reportToResolve->isResolved());

        // Dismiss pending report
        $this->actingAs($admin)
            ->patch(route('admin.moderation.dismiss', $reportToDismiss), [
                'resolution_note' => 'Content complies with forum guidelines.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Moderation report dismissed.');

        $reportToDismiss->refresh();
        $this->assertTrue($reportToDismiss->isDismissed());
        $this->assertSame($admin->id, $reportToDismiss->reviewed_by);
        $this->assertSame('Content complies with forum guidelines.', $reportToDismiss->resolution_note);
    }

    public function test_admin_can_delete_reported_thread_and_auto_resolve_pending_reports(): void
    {
        $admin = User::factory()->admin()->active()->create();
        $subject = Subject::factory()->create();
        $thread = DiscussionThread::factory()->create(['subject_id' => $subject->id]);

        $primaryReport = ModerationReport::factory()->create(['thread_id' => $thread->id]);
        $duplicatePendingReport = ModerationReport::factory()->create(['thread_id' => $thread->id]);

        $this->actingAs($admin)
            ->delete(route('admin.moderation.destroy-content', $primaryReport), [
                'resolution_note' => 'Thread deleted due to spam policy violation.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Reported content deleted and report marked as resolved.');

        $this->assertSoftDeleted('discussion_threads', ['id' => $thread->id]);

        $primaryReport->refresh();
        $duplicatePendingReport->refresh();

        $this->assertTrue($primaryReport->isResolved());
        $this->assertSame($admin->id, $primaryReport->reviewed_by);
        $this->assertSame('Thread deleted due to spam policy violation.', $primaryReport->resolution_note);

        $this->assertTrue($duplicatePendingReport->isResolved());
        $this->assertSame($admin->id, $duplicatePendingReport->reviewed_by);
    }

    public function test_admin_can_delete_reported_comment_and_auto_resolve_pending_reports(): void
    {
        $admin = User::factory()->admin()->active()->create();
        $subject = Subject::factory()->create();
        $thread = DiscussionThread::factory()->create(['subject_id' => $subject->id]);
        $comment = Comment::factory()->create(['thread_id' => $thread->id]);

        $commentReport = ModerationReport::factory()->forComment($comment)->create();
        $anotherCommentReport = ModerationReport::factory()->forComment($comment)->create();
        $unrelatedThreadReport = ModerationReport::factory()->create(['thread_id' => $thread->id]);

        $this->actingAs($admin)
            ->delete(route('admin.moderation.destroy-content', $commentReport))
            ->assertRedirect()
            ->assertSessionHas('success', 'Reported content deleted and report marked as resolved.');

        $this->assertSoftDeleted('comments', ['id' => $comment->id]);
        $this->assertDatabaseHas('discussion_threads', [
            'id' => $thread->id,
            'deleted_at' => null,
        ]);

        $commentReport->refresh();
        $anotherCommentReport->refresh();
        $unrelatedThreadReport->refresh();

        $this->assertTrue($commentReport->isResolved());
        $this->assertSame('Reported content removed by administrator.', $commentReport->resolution_note);
        $this->assertTrue($anotherCommentReport->isResolved());
        $this->assertTrue($unrelatedThreadReport->isPending());
    }

    public function test_forum_seeder_populates_sample_moderation_reports_idempotently(): void
    {
        $this->seed(SubjectSeeder::class);
        User::factory()->admin()->active()->create(['email' => 'admin@eduacademy.test']);
        User::factory()->instructor()->active()->create(['email' => 'instructor.active@eduacademy.test']);
        User::factory()->student()->active()->create(['email' => 'student.active@eduacademy.test']);

        $this->seed(ForumSeeder::class);
        $firstCount = ModerationReport::count();

        $this->seed(ForumSeeder::class);
        $secondCount = ModerationReport::count();

        $this->assertGreaterThanOrEqual(2, $firstCount);
        $this->assertSame($firstCount, $secondCount);
    }

    public function test_admin_can_view_and_filter_moderation_queue(): void
    {
        $admin = User::factory()->admin()->active()->create();
        $reporter = User::factory()->student()->active()->create(['name' => 'Maya Reporter']);
        $subject = Subject::factory()->create(['name' => 'Programming']);

        $thread = DiscussionThread::factory()->create([
            'subject_id' => $subject->id,
            'title' => 'Suspicious Crypto Offer',
        ]);
        $comment = Comment::factory()->create([
            'thread_id' => $thread->id,
            'comment' => 'Rude comment example',
        ]);

        ModerationReport::factory()->create([
            'thread_id' => $thread->id,
            'reported_by' => $reporter->id,
            'reason' => 'Spam link detected',
            'status' => ReportStatus::Pending,
        ]);
        ModerationReport::factory()->forComment($comment)->resolved($admin)->create([
            'reason' => 'Resolved harassment report',
        ]);
        ModerationReport::factory()->dismissed($admin)->create([
            'reason' => 'Dismissed false report',
        ]);

        // Unfiltered queue shows chips with counts and no Reset filters link
        $this->actingAs($admin)
            ->get(route('admin.moderation.index'))
            ->assertOk()
            ->assertSee('Forum Moderation')
            ->assertSee('All (3)', false)
            ->assertSee('Pending (1)', false)
            ->assertSee('Resolved (1)', false)
            ->assertSee('Dismissed (1)', false)
            ->assertSee('Suspicious Crypto Offer')
            ->assertDontSee('Reset filters');

        // Filter by status=pending
        $this->actingAs($admin)
            ->get(route('admin.moderation.index', ['status' => 'pending']))
            ->assertOk()
            ->assertSee('Spam link detected')
            ->assertDontSee('Dismissed false report')
            ->assertSee('Reset filters');

        // Filter by type=comment
        $this->actingAs($admin)
            ->get(route('admin.moderation.index', ['type' => 'comment']))
            ->assertOk()
            ->assertSee('Rude comment example')
            ->assertDontSee('Suspicious Crypto Offer');

        // Search by reporter name
        $this->actingAs($admin)
            ->get(route('admin.moderation.index', ['q' => 'Maya Reporter']))
            ->assertOk()
            ->assertSee('Suspicious Crypto Offer')
            ->assertDontSee('Dismissed false report');
    }

    public function test_non_admin_cannot_access_admin_moderation_pages(): void
    {
        $student = User::factory()->student()->active()->create();
        $instructor = User::factory()->instructor()->active()->create();
        $report = ModerationReport::factory()->create();

        foreach ([$student, $instructor] as $nonAdmin) {
            $this->actingAs($nonAdmin)
                ->get(route('admin.moderation.index'))
                ->assertForbidden();

            $this->actingAs($nonAdmin)
                ->get(route('admin.moderation.show', $report))
                ->assertForbidden();
        }
    }

    public function test_admin_can_inspect_report_detail_for_active_and_deleted_posts(): void
    {
        $admin = User::factory()->admin()->active()->create();
        $subject = Subject::factory()->create();
        $thread = DiscussionThread::factory()->create([
            'subject_id' => $subject->id,
            'title' => 'Violating Forum Post',
            'content' => 'Full body of violating post.',
        ]);
        $comment = Comment::factory()->create([
            'thread_id' => $thread->id,
            'comment' => 'Offensive reply body.',
        ]);

        $threadReport = ModerationReport::factory()->create([
            'thread_id' => $thread->id,
            'reason' => 'Spam content violation.',
        ]);
        $commentReport = ModerationReport::factory()->forComment($comment)->create([
            'reason' => 'Abusive comment violation.',
        ]);

        // Active pending thread report shows action buttons and original post preview
        $this->actingAs($admin)
            ->get(route('admin.moderation.show', $threadReport))
            ->assertOk()
            ->assertSee('Violating Forum Post')
            ->assertSee('Full body of violating post.')
            ->assertSee('Spam content violation.')
            ->assertSee('Delete Post &amp; Resolve', false)
            ->assertSee('Dismiss Report');

        // Active comment report shows comment body
        $this->actingAs($admin)
            ->get(route('admin.moderation.show', $commentReport))
            ->assertOk()
            ->assertSee('Offensive reply body.')
            ->assertSee('Abusive comment violation.');

        // Delete thread via moderation action -> detail page still renders deleted post and review outcome
        $this->actingAs($admin)
            ->delete(route('admin.moderation.destroy-content', $threadReport), [
                'resolution_note' => 'Removed for policy breach.',
            ])
            ->assertRedirect(route('admin.moderation.index'));

        $this->actingAs($admin)
            ->get(route('admin.moderation.show', $threadReport))
            ->assertOk()
            ->assertSee('Content Deleted')
            ->assertSee('Removed for policy breach.')
            ->assertDontSee('Take Moderation Action');
    }

    public function test_forum_thread_page_shows_report_controls_only_for_other_users_posts_and_marks_reported(): void
    {
        $author = User::factory()->student()->active()->create();
        $viewer = User::factory()->student()->active()->create();
        $subject = Subject::factory()->create();
        $thread = DiscussionThread::factory()->create([
            'user_id' => $author->id,
            'subject_id' => $subject->id,
            'title' => 'Community Discussion Topic',
        ]);
        $comment = Comment::factory()->create([
            'thread_id' => $thread->id,
            'user_id' => $author->id,
            'comment' => 'Author comment inside thread.',
        ]);

        // Author should NOT see report form actions for their own thread or comment
        $this->actingAs($author)
            ->get(route('forum.threads.show', $thread))
            ->assertOk()
            ->assertDontSee(route('forum.threads.reports.store', $thread))
            ->assertDontSee(route('forum.comments.reports.store', $comment));

        // Another active user sees both thread and comment report forms
        $this->actingAs($viewer)
            ->get(route('forum.threads.show', $thread))
            ->assertOk()
            ->assertSee(route('forum.threads.reports.store', $thread))
            ->assertSee(route('forum.comments.reports.store', $comment));

        // Once viewer submits a pending report on the thread, page displays Reported badge instead of form
        ModerationReport::factory()->create([
            'thread_id' => $thread->id,
            'comment_id' => null,
            'reported_by' => $viewer->id,
            'status' => ReportStatus::Pending,
        ]);

        $this->actingAs($viewer)
            ->get(route('forum.threads.show', $thread))
            ->assertOk()
            ->assertSee('Reported')
            ->assertDontSee(route('forum.threads.reports.store', $thread));
    }

    public function test_admin_dashboard_displays_pending_moderation_report_count(): void
    {
        $admin = User::factory()->admin()->active()->create();
        ModerationReport::factory()->count(2)->create(['status' => ReportStatus::Pending]);
        ModerationReport::factory()->resolved($admin)->create();

        $response = $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Forum Moderation')
            ->assertSee('Review reported posts');

        $this->assertSame(2, $response->viewData('pendingModerationReports'));
    }
}
