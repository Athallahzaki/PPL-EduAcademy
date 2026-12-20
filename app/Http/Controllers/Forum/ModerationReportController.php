<?php

namespace App\Http\Controllers\Forum;

use App\Http\Controllers\Controller;
use App\Http\Requests\Forum\StoreModerationReportRequest;
use App\Models\Comment;
use App\Models\DiscussionThread;
use App\Models\ModerationReport;
use App\Services\ModerationReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class ModerationReportController extends Controller
{
    public function __construct(
        private readonly ModerationReportService $moderationReports
    ) {
    }

    /**
     * Store a moderation report targeting a discussion thread.
     */
    public function storeThreadReport(StoreModerationReportRequest $request, DiscussionThread $thread): RedirectResponse
    {
        Gate::authorize('create', ModerationReport::class);
        Gate::authorize('report', $thread);

        $submitted = $this->moderationReports->submitThreadReport(
            $thread,
            $request->user(),
            $request->validated('reason')
        );

        return $this->redirectWithReportResult(
            route('forum.threads.show', $thread),
            $submitted,
            'discussion topic'
        );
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

        $submitted = $this->moderationReports->submitCommentReport(
            $comment,
            $request->user(),
            $request->validated('reason')
        );

        $threadUrl = route('forum.threads.show', $comment->thread_id) . '#comment-' . $comment->id;

        return $this->redirectWithReportResult($threadUrl, $submitted, 'comment');
    }

    private function redirectWithReportResult(string $url, bool $submitted, string $targetLabel): RedirectResponse
    {
        if (! $submitted) {
            return redirect()
                ->to($url)
                ->with('error', "You already have a pending report for this {$targetLabel}.");
        }

        return redirect()
            ->to($url)
            ->with('status', 'Thank you. Your report has been submitted for moderator review.');
    }
}
