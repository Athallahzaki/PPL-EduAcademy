<?php

namespace Tests\Feature\Forum;

use App\Enums\ReportStatus;
use App\Models\Comment;
use App\Models\DiscussionThread;
use App\Models\ModerationReport;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class ModerationReportModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_status_enum_labels_and_badge_colors(): void
    {
        $this->assertSame('Pending', ReportStatus::Pending->label());
        $this->assertSame('amber', ReportStatus::Pending->badgeColor());

        $this->assertSame('Resolved', ReportStatus::Resolved->label());
        $this->assertSame('green', ReportStatus::Resolved->badgeColor());

        $this->assertSame('Dismissed', ReportStatus::Dismissed->label());
        $this->assertSame('gray', ReportStatus::Dismissed->badgeColor());
    }

    public function test_moderation_report_can_target_thread_with_relations_and_helpers(): void
    {
        $author = User::factory()->student()->active()->create(['name' => 'Thread Author']);
        $reporter = User::factory()->instructor()->active()->create(['name' => 'Reporter User']);
        $subject = Subject::factory()->create();
        $thread = DiscussionThread::factory()->create([
            'user_id' => $author->id,
            'subject_id' => $subject->id,
            'title' => 'Spam Promotional Link Inside Forum',
            'content' => 'Buy cheap accounts at suspicious-link.example',
        ]);

        $report = ModerationReport::factory()->create([
            'thread_id' => $thread->id,
            'comment_id' => null,
            'reported_by' => $reporter->id,
            'reason' => 'Commercial spam and phishing attempt.',
        ]);

        $this->assertDatabaseHas('moderation_reports', [
            'id' => $report->id,
            'thread_id' => $thread->id,
            'comment_id' => null,
            'reported_by' => $reporter->id,
            'status' => ReportStatus::Pending->value,
        ]);

        $this->assertSame(ReportStatus::Pending, $report->status);
        $this->assertTrue($report->isPending());
        $this->assertFalse($report->isResolved());
        $this->assertFalse($report->isDismissed());

        $this->assertSame('thread', $report->targetType());
        $this->assertTrue($report->thread->is($thread));
        $this->assertTrue($report->reporter->is($reporter));
        $this->assertTrue($report->targetAuthor()->is($author));
        $this->assertSame('Buy cheap accounts at suspicious-link.example', $report->targetContent());
        $this->assertSame('Spam Promotional Link Inside Forum', $report->targetSnippet());
        $this->assertTrue($thread->reports->contains($report));
        $this->assertTrue($reporter->moderationReports->contains($report));
    }

    public function test_moderation_report_can_target_comment_with_relations_and_helpers(): void
    {
        $author = User::factory()->student()->active()->create();
        $reporter = User::factory()->student()->active()->create();
        $subject = Subject::factory()->create();
        $thread = DiscussionThread::factory()->create(['subject_id' => $subject->id]);
        $comment = Comment::factory()->create([
            'thread_id' => $thread->id,
            'user_id' => $author->id,
            'comment' => 'Offensive and disrespectful reply.',
        ]);

        $report = ModerationReport::factory()->forComment($comment)->create([
            'reported_by' => $reporter->id,
            'reason' => 'Harassment / abusive language.',
        ]);

        $this->assertSame('comment', $report->targetType());
        $this->assertTrue($report->comment->is($comment));
        $this->assertTrue($report->thread->is($thread));
        $this->assertTrue($report->targetAuthor()->is($author));
        $this->assertSame('Offensive and disrespectful reply.', $report->targetContent());
        $this->assertSame('Offensive and disrespectful reply.', $report->targetSnippet());
        $this->assertTrue($comment->reports->contains($report));
    }

    public function test_report_still_resolves_target_content_even_after_soft_delete(): void
    {
        $subject = Subject::factory()->create();
        $thread = DiscussionThread::factory()->create([
            'subject_id' => $subject->id,
            'title' => 'Deleted Spam Topic',
            'content' => 'Spam content body',
        ]);
        $report = ModerationReport::factory()->create(['thread_id' => $thread->id]);

        $thread->delete();
        $report->refresh();

        $this->assertNotNull($report->thread);
        $this->assertSame('Deleted Spam Topic', $report->targetSnippet());
        $this->assertSame('Spam content body', $report->targetContent());
    }

    public function test_admin_can_resolve_or_dismiss_report_and_record_reviewer(): void
    {
        $admin = User::factory()->admin()->active()->create();
        $report1 = ModerationReport::factory()->create();
        $report2 = ModerationReport::factory()->create();

        $report1->markResolved($admin, 'Deleted violating post.');
        $report2->markDismissed($admin, 'False alarm.');

        $report1->refresh();
        $report2->refresh();

        $this->assertTrue($report1->isResolved());
        $this->assertSame($admin->id, $report1->reviewed_by);
        $this->assertNotNull($report1->reviewed_at);
        $this->assertSame('Deleted violating post.', $report1->resolution_note);
        $this->assertTrue($admin->reviewedReports->contains($report1));

        $this->assertTrue($report2->isDismissed());
        $this->assertSame($admin->id, $report2->reviewed_by);
        $this->assertSame('False alarm.', $report2->resolution_note);
    }

    public function test_moderation_report_scopes_filter_pending_status_and_search(): void
    {
        $reporter = User::factory()->student()->active()->create(['name' => 'Jane Reporter']);
        $subject = Subject::factory()->create();
        $thread = DiscussionThread::factory()->create([
            'subject_id' => $subject->id,
            'title' => 'Crypto Scam Thread',
        ]);

        $pendingReport = ModerationReport::factory()->create([
            'thread_id' => $thread->id,
            'reported_by' => $reporter->id,
            'reason' => 'Promoting suspicious crypto link',
            'status' => ReportStatus::Pending,
        ]);
        $resolvedReport = ModerationReport::factory()->resolved()->create([
            'reason' => 'Old resolved issue',
        ]);

        $this->assertCount(1, ModerationReport::pending()->get());
        $this->assertTrue(ModerationReport::pending()->first()->is($pendingReport));

        $this->assertCount(1, ModerationReport::status(ReportStatus::Resolved)->get());
        $this->assertTrue(ModerationReport::status(ReportStatus::Resolved)->first()->is($resolvedReport));

        $this->assertCount(1, ModerationReport::search('crypto')->get());
        $this->assertCount(1, ModerationReport::search('Jane Reporter')->get());
        $this->assertCount(0, ModerationReport::search('NonexistentKeyword')->get());
    }

    public function test_policies_enforce_reporting_and_moderation_permissions(): void
    {
        $admin = User::factory()->admin()->active()->create();
        $author = User::factory()->student()->active()->create();
        $otherStudent = User::factory()->student()->active()->create();
        $instructor = User::factory()->instructor()->active()->create();
        $suspendedUser = User::factory()->student()->suspended()->create();

        $subject = Subject::factory()->create();
        $thread = DiscussionThread::factory()->create([
            'user_id' => $author->id,
            'subject_id' => $subject->id,
        ]);
        $comment = Comment::factory()->create([
            'thread_id' => $thread->id,
            'user_id' => $author->id,
        ]);
        $report = ModerationReport::factory()->create(['thread_id' => $thread->id]);

        // Users cannot report their own content, active others can, suspended cannot
        $this->assertFalse(Gate::forUser($author)->allows('report', $thread));
        $this->assertTrue(Gate::forUser($otherStudent)->allows('report', $thread));
        $this->assertTrue(Gate::forUser($instructor)->allows('report', $thread));
        $this->assertFalse(Gate::forUser($suspendedUser)->allows('report', $thread));

        $this->assertFalse(Gate::forUser($author)->allows('report', $comment));
        $this->assertTrue(Gate::forUser($otherStudent)->allows('report', $comment));
        $this->assertFalse(Gate::forUser($suspendedUser)->allows('report', $comment));

        // Report creation & admin-only moderation permissions
        $this->assertTrue(Gate::forUser($otherStudent)->allows('create', ModerationReport::class));
        $this->assertFalse(Gate::forUser($suspendedUser)->allows('create', ModerationReport::class));

        $this->assertTrue(Gate::forUser($admin)->allows('viewAny', ModerationReport::class));
        $this->assertTrue(Gate::forUser($admin)->allows('view', $report));
        $this->assertTrue(Gate::forUser($admin)->allows('moderate', $report));
        $this->assertTrue(Gate::forUser($admin)->allows('deleteContent', $report));

        $this->assertFalse(Gate::forUser($otherStudent)->allows('viewAny', ModerationReport::class));
        $this->assertFalse(Gate::forUser($instructor)->allows('moderate', $report));
        $this->assertFalse(Gate::forUser($otherStudent)->allows('deleteContent', $report));
    }
}
