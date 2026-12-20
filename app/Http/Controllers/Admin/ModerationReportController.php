<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\HandleModerationReportRequest;
use App\Models\ModerationReport;
use App\Models\User;
use App\Services\ModerationReportService;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

class ModerationReportController extends Controller
{
    public function __construct(
        private readonly ModerationReportService $moderationReports
    ) {
    }

    /**
     * Display the moderation reports queue for administrators.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', ModerationReport::class);

        $query = $this->moderationReports->buildQueueQuery(
            $request->input('status'),
            $request->input('type'),
            $request->input('q')
        );

        $reports = $query->paginate(15)->withQueryString();

        return view('admin.moderation.index', [
            'reports' => $reports,
            ...$this->moderationReports->statusCounts(),
        ]);
    }

    /**
     * Display details of a specific moderation report for review.
     */
    public function show(ModerationReport $report): View
    {
        Gate::authorize('view', $report);

        $report->load(['reporter', 'reviewer', 'thread.user', 'thread.subject', 'comment.user']);
        $relatedReportsCount = $this->moderationReports->relatedReportsCount($report);

        return view('admin.moderation.show', compact('report', 'relatedReportsCount'));
    }

    /**
     * Mark a pending moderation report as resolved without deleting content.
     */
    public function resolve(HandleModerationReportRequest $request, ModerationReport $report): RedirectResponse
    {
        return $this->handlePendingAction(
            $request,
            $report,
            'moderate',
            fn (User $reviewer, ?string $note) => $report->markResolved($reviewer, $note),
            'Moderation report marked as resolved.'
        );
    }

    /**
     * Dismiss a pending moderation report as no violation found.
     */
    public function dismiss(HandleModerationReportRequest $request, ModerationReport $report): RedirectResponse
    {
        return $this->handlePendingAction(
            $request,
            $report,
            'moderate',
            fn (User $reviewer, ?string $note) => $report->markDismissed($reviewer, $note),
            'Moderation report dismissed.'
        );
    }

    /**
     * Soft-delete the reported thread or comment and resolve pending reports for it.
     */
    public function destroyContent(HandleModerationReportRequest $request, ModerationReport $report): RedirectResponse
    {
        return $this->handlePendingAction(
            $request,
            $report,
            'deleteContent',
            fn (User $reviewer, ?string $note) => $this->moderationReports->deleteTargetAndResolvePending(
                $report,
                $reviewer,
                $note ?? 'Reported content removed by administrator.'
            ),
            'Reported content deleted and report marked as resolved.',
            'Reported content removed by administrator.'
        );
    }

    private function handlePendingAction(
        HandleModerationReportRequest $request,
        ModerationReport $report,
        string $ability,
        Closure $action,
        string $successMessage,
        ?string $defaultNote = null
    ): RedirectResponse {
        Gate::authorize($ability, $report);

        if (! $report->isPending()) {
            return $this->redirectAfterAction()
                ->with('error', 'This report has already been reviewed.');
        }

        $rawNote = $request->validated('resolution_note');
        $note = filled($rawNote) ? trim($rawNote) : $defaultNote;

        $action($request->user(), $note);

        return $this->redirectAfterAction()
            ->with('success', $successMessage);
    }

    private function redirectAfterAction(): RedirectResponse
    {
        $target = Route::has('admin.moderation.index')
            ? route('admin.moderation.index')
            : route('admin.dashboard');

        return redirect()->to($target);
    }
}
