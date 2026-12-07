<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReportStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\HandleModerationReportRequest;
use App\Models\ModerationReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

class ModerationReportController extends Controller
{
    /**
     * Display the moderation reports queue for administrators.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', ModerationReport::class);

        $query = ModerationReport::query()
            ->with(['reporter', 'reviewer', 'thread.user', 'thread.subject', 'comment.user']);

        if ($request->filled('status')) {
            $query->status($request->input('status'));
        }

        if ($request->input('type') === 'thread') {
            $query->whereNull('comment_id');
        } elseif ($request->input('type') === 'comment') {
            $query->whereNotNull('comment_id');
        }

        if ($request->filled('q')) {
            $query->search($request->input('q'));
        }

        $reports = $query->latest('created_at')->paginate(15)->withQueryString();

        $totalCount = ModerationReport::count();
        $pendingCount = ModerationReport::status(ReportStatus::Pending)->count();
        $resolvedCount = ModerationReport::status(ReportStatus::Resolved)->count();
        $dismissedCount = ModerationReport::status(ReportStatus::Dismissed)->count();

        return view('admin.moderation.index', compact(
            'reports',
            'totalCount',
            'pendingCount',
            'resolvedCount',
            'dismissedCount'
        ));
    }

    /**
     * Display details of a specific moderation report for review.
     */
    public function show(ModerationReport $report): View
    {
        Gate::authorize('view', $report);

        $report->load(['reporter', 'reviewer', 'thread.user', 'thread.subject', 'comment.user']);

        $relatedReportsCount = ModerationReport::query()
            ->when(
                $report->comment_id !== null,
                fn ($q) => $q->where('comment_id', $report->comment_id),
                fn ($q) => $q->where('thread_id', $report->thread_id)->whereNull('comment_id')
            )
            ->count();

        return view('admin.moderation.show', compact('report', 'relatedReportsCount'));
    }

    /**
     * Mark a pending moderation report as resolved without deleting content.
     */
    public function resolve(HandleModerationReportRequest $request, ModerationReport $report): RedirectResponse
    {
        Gate::authorize('moderate', $report);

        if (! $report->isPending()) {
            return $this->redirectAfterAction()
                ->with('error', 'This report has already been reviewed.');
        }

        $note = filled($request->validated('resolution_note'))
            ? trim($request->validated('resolution_note'))
            : null;

        $report->markResolved($request->user(), $note);

        return $this->redirectAfterAction()
            ->with('success', 'Moderation report marked as resolved.');
    }

    /**
     * Dismiss a pending moderation report as no violation found.
     */
    public function dismiss(HandleModerationReportRequest $request, ModerationReport $report): RedirectResponse
    {
        Gate::authorize('moderate', $report);

        if (! $report->isPending()) {
            return $this->redirectAfterAction()
                ->with('error', 'This report has already been reviewed.');
        }

        $note = filled($request->validated('resolution_note'))
            ? trim($request->validated('resolution_note'))
            : null;

        $report->markDismissed($request->user(), $note);

        return $this->redirectAfterAction()
            ->with('success', 'Moderation report dismissed.');
    }

    /**
     * Soft-delete the reported thread or comment and resolve pending reports for it.
     */
    public function destroyContent(HandleModerationReportRequest $request, ModerationReport $report): RedirectResponse
    {
        Gate::authorize('deleteContent', $report);

        if (! $report->isPending()) {
            return $this->redirectAfterAction()
                ->with('error', 'This report has already been reviewed.');
        }

        $note = filled($request->validated('resolution_note'))
            ? trim($request->validated('resolution_note'))
            : 'Reported content removed by administrator.';

        $reviewer = $request->user();

        DB::transaction(function () use ($report, $reviewer, $note) {
            if ($report->comment_id !== null) {
                $comment = $report->comment;

                if ($comment && ! $comment->trashed()) {
                    $comment->delete();
                }

                ModerationReport::query()
                    ->where('comment_id', $report->comment_id)
                    ->pending()
                    ->update([
                        'status' => ReportStatus::Resolved->value,
                        'reviewed_by' => $reviewer->id,
                        'reviewed_at' => now(),
                        'resolution_note' => $note,
                    ]);

                return;
            }

            if ($report->thread_id !== null) {
                $thread = $report->thread;

                if ($thread && ! $thread->trashed()) {
                    $thread->delete();
                }

                ModerationReport::query()
                    ->where('thread_id', $report->thread_id)
                    ->pending()
                    ->update([
                        'status' => ReportStatus::Resolved->value,
                        'reviewed_by' => $reviewer->id,
                        'reviewed_at' => now(),
                        'resolution_note' => $note,
                    ]);
            }
        });

        return $this->redirectAfterAction()
            ->with('success', 'Reported content deleted and report marked as resolved.');
    }

    private function redirectAfterAction(): RedirectResponse
    {
        $target = Route::has('admin.moderation.index')
            ? route('admin.moderation.index')
            : route('admin.dashboard');

        return redirect()->to($target);
    }
}
