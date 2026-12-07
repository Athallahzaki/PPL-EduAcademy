<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReportStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\HandleModerationReportRequest;
use App\Models\ModerationReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

class ModerationReportController extends Controller
{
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
