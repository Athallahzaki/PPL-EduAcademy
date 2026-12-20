<?php

namespace App\Services;

use App\Enums\ReportStatus;
use App\Models\Comment;
use App\Models\DiscussionThread;
use App\Models\ModerationReport;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class ModerationReportService
{
    /**
     * Check whether the user already has a pending report for the given thread.
     */
    public function hasPendingThreadReport(int $threadId, int $userId): bool
    {
        return $this->pendingThreadReportsQuery($threadId, $userId)->exists();
    }

    /**
     * Get comment IDs inside a thread that already have a pending report by the user.
     *
     * @return array<int, int>
     */
    public function pendingCommentIdsForThread(int $threadId, int $userId): array
    {
        return ModerationReport::query()
            ->where('thread_id', $threadId)
            ->whereNotNull('comment_id')
            ->where('reported_by', $userId)
            ->pending()
            ->pluck('comment_id')
            ->all();
    }

    /**
     * Submit a moderation report targeting a discussion thread.
     *
     * Returns false when the user already has a pending report for the thread.
     */
    public function submitThreadReport(DiscussionThread $thread, User $reporter, string $reason): bool
    {
        if ($this->hasPendingThreadReport($thread->id, $reporter->id)) {
            return false;
        }

        $this->createPendingReport($thread->id, null, $reporter->id, $reason);

        return true;
    }

    /**
     * Submit a moderation report targeting a forum comment.
     *
     * Returns false when the user already has a pending report for the comment.
     */
    public function submitCommentReport(Comment $comment, User $reporter, string $reason): bool
    {
        $alreadyReported = ModerationReport::query()
            ->where('comment_id', $comment->id)
            ->where('reported_by', $reporter->id)
            ->pending()
            ->exists();

        if ($alreadyReported) {
            return false;
        }

        $this->createPendingReport($comment->thread_id, $comment->id, $reporter->id, $reason);

        return true;
    }

    /**
     * Build the filtered moderation queue query for administrators.
     */
    public function buildQueueQuery(?string $status, ?string $type, ?string $search): Builder
    {
        $query = ModerationReport::query()
            ->with(['reporter', 'reviewer', 'thread.user', 'thread.subject', 'comment.user']);

        if (filled($status)) {
            $query->status($status);
        }

        if ($type === 'thread') {
            $query->whereNull('comment_id');
        } elseif ($type === 'comment') {
            $query->whereNotNull('comment_id');
        }

        if (filled($search)) {
            $query->search($search);
        }

        return $query->latest('created_at');
    }

    /**
     * Get summary counts for the admin moderation queue.
     *
     * @return array<string, int>
     */
    public function statusCounts(): array
    {
        return [
            'totalCount' => ModerationReport::count(),
            'pendingCount' => ModerationReport::status(ReportStatus::Pending)->count(),
            'resolvedCount' => ModerationReport::status(ReportStatus::Resolved)->count(),
            'dismissedCount' => ModerationReport::status(ReportStatus::Dismissed)->count(),
        ];
    }

    /**
     * Count all reports targeting the same thread or comment as the given report.
     */
    public function relatedReportsCount(ModerationReport $report): int
    {
        return ModerationReport::query()
            ->when(
                $report->comment_id !== null,
                fn (Builder $q) => $q->where('comment_id', $report->comment_id),
                fn (Builder $q) => $q->where('thread_id', $report->thread_id)->whereNull('comment_id')
            )
            ->count();
    }

    /**
     * Soft-delete the reported thread or comment and resolve all matching pending reports.
     */
    public function deleteTargetAndResolvePending(ModerationReport $report, User $reviewer, string $note): void
    {
        DB::transaction(function () use ($report, $reviewer, $note) {
            if ($report->comment_id !== null) {
                $this->deleteIfActive($report->comment);
                $this->resolvePendingWhere('comment_id', $report->comment_id, $reviewer, $note);

                return;
            }

            if ($report->thread_id !== null) {
                $this->deleteIfActive($report->thread);
                $this->resolvePendingWhere('thread_id', $report->thread_id, $reviewer, $note);
            }
        });
    }

    private function pendingThreadReportsQuery(int $threadId, int $userId): Builder
    {
        return ModerationReport::query()
            ->where('thread_id', $threadId)
            ->whereNull('comment_id')
            ->where('reported_by', $userId)
            ->pending();
    }

    private function createPendingReport(int $threadId, ?int $commentId, int $reporterId, string $reason): ModerationReport
    {
        return ModerationReport::create([
            'thread_id' => $threadId,
            'comment_id' => $commentId,
            'reported_by' => $reporterId,
            'reason' => trim($reason),
            'status' => ReportStatus::Pending,
        ]);
    }

    private function deleteIfActive(DiscussionThread|Comment|null $target): void
    {
        if ($target && ! $target->trashed()) {
            $target->delete();
        }
    }

    private function resolvePendingWhere(string $column, int $targetId, User $reviewer, string $note): void
    {
        ModerationReport::query()
            ->where($column, $targetId)
            ->pending()
            ->update([
                'status' => ReportStatus::Resolved->value,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'resolution_note' => $note,
            ]);
    }
}
