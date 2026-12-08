<?php

namespace App\Http\Controllers\Forum;

use App\Enums\ReportStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Forum\StoreModerationReportRequest;
use App\Models\Comment;
use App\Models\DiscussionThread;
use App\Models\ModerationReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class ModerationReportController extends Controller
{
    /**
     * Store a moderation report targeting a discussion thread.
     */
    public function storeThreadReport(StoreModerationReportRequest $request, DiscussionThread $thread): RedirectResponse
    {
        Gate::authorize('create', ModerationReport::class);
        Gate::authorize('report', $thread);

        $alreadyReported = ModerationReport::query()
            ->where('thread_id', $thread->id)
            ->whereNull('comment_id')
            ->where('reported_by', $request->user()->id)
            ->pending()
            ->exists();

        if ($alreadyReported) {
            return redirect()
                ->route('forum.threads.show', $thread)
                ->with('error', 'You already have a pending report for this discussion topic.');
        }

        ModerationReport::create([
            'thread_id' => $thread->id,
            'comment_id' => null,
            'reported_by' => $request->user()->id,
            'reason' => trim($request->validated('reason')),
            'status' => ReportStatus::Pending,
        ]);

        return redirect()
            ->route('forum.threads.show', $thread)
            ->with('status', 'Thank you. Your report has been submitted for moderator review.');
    }

    /**
     * Store a moderation report targeting a forum comment.
     */
    public function storeCommentReport(StoreModerationReportRequest $request, Comment $comment): RedirectResponse
    {
        Gate::authorize('create', ModerationReport::class);
        Gate::authorize('report', $comment);

        if (! $comment->thread) {
            abort(404);
        }

        $threadUrl = route('forum.threads.show', $comment->thread_id) . '#comment-' . $comment->id;

        $alreadyReported = ModerationReport::query()
            ->where('comment_id', $comment->id)
            ->where('reported_by', $request->user()->id)
            ->pending()
            ->exists();

        if ($alreadyReported) {
            return redirect()
                ->to($threadUrl)
                ->with('error', 'You already have a pending report for this comment.');
        }

        ModerationReport::create([
            'thread_id' => $comment->thread_id,
            'comment_id' => $comment->id,
            'reported_by' => $request->user()->id,
            'reason' => trim($request->validated('reason')),
            'status' => ReportStatus::Pending,
        ]);

        return redirect()
            ->to($threadUrl)
            ->with('status', 'Thank you. Your report has been submitted for moderator review.');
    }
}
