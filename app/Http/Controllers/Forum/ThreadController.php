<?php

namespace App\Http\Controllers\Forum;

use App\Http\Controllers\Controller;
use App\Http\Requests\Forum\StoreThreadRequest;
use App\Http\Requests\Forum\UpdateThreadRequest;
use App\Models\DiscussionThread;
use App\Models\Subject;
use App\Services\ModerationReportService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ThreadController extends Controller
{
    public function __construct(
        private readonly ModerationReportService $moderationReports
    ) {
    }

    /**
     * Display a listing of forum threads.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', DiscussionThread::class);

        $query = DiscussionThread::query()
            ->with(['user', 'subject'])
            ->withCount('comments');

        $this->applySubjectFilter($query, $request);

        if ($request->filled('q')) {
            $query->search($request->input('q'));
        }

        $query->sortBy($request->input('sort'));

        $threads = $query->paginate(10)->withQueryString();
        $subjects = Subject::orderBy('name')->get();
        $selectedSubject = $this->resolveSelectedSubject($subjects, $request);
        $totalThreads = DiscussionThread::count();

        return view('forum.threads.index', compact(
            'threads',
            'subjects',
            'selectedSubject',
            'totalThreads'
        ));
    }

    /**
     * Show the form for creating a new thread.
     */
    public function create(): View
    {
        Gate::authorize('create', DiscussionThread::class);

        $subjects = Subject::orderBy('name')->get();

        return view('forum.threads.create', compact('subjects'));
    }

    /**
     * Store a newly created thread in storage.
     */
    public function store(StoreThreadRequest $request): RedirectResponse
    {
        Gate::authorize('create', DiscussionThread::class);

        $thread = DiscussionThread::create([
            ...$request->validated(),
            'user_id' => $request->user()->id,
        ]);

        return $this->redirectToThread($thread, 'Discussion topic published successfully.');
    }

    /**
     * Display the specified thread.
     */
    public function show(DiscussionThread $thread): View
    {
        Gate::authorize('view', $thread);

        $thread->loadWithCommentTree();

        $userId = auth()->id();
        $reportedThread = $userId
            ? $this->moderationReports->hasPendingThreadReport($thread->id, $userId)
            : false;
        $reportedCommentIds = $userId
            ? $this->moderationReports->pendingCommentIdsForThread($thread->id, $userId)
            : [];

        return view('forum.threads.show', compact('thread', 'reportedThread', 'reportedCommentIds'));
    }

    /**
     * Show the form for editing the thread.
     */
    public function edit(DiscussionThread $thread): View
    {
        Gate::authorize('update', $thread);

        $subjects = Subject::orderBy('name')->get();

        return view('forum.threads.edit', compact('thread', 'subjects'));
    }

    /**
     * Update the specified thread in storage.
     */
    public function update(UpdateThreadRequest $request, DiscussionThread $thread): RedirectResponse
    {
        Gate::authorize('update', $thread);

        $thread->update($request->validated());

        return $this->redirectToThread($thread, 'Discussion topic updated successfully.');
    }

    /**
     * Remove the specified thread from storage.
     */
    public function destroy(DiscussionThread $thread): RedirectResponse
    {
        Gate::authorize('delete', $thread);

        $thread->delete();

        return redirect()
            ->route('forum.threads.index')
            ->with('status', 'Discussion topic deleted successfully.');
    }

    private function applySubjectFilter(Builder $query, Request $request): void
    {
        if ($request->filled('subject')) {
            $query->withSubject($request->input('subject'));
        } elseif ($request->filled('subject_id')) {
            $query->where('subject_id', (int) $request->input('subject_id'));
        }
    }

    private function resolveSelectedSubject(Collection $subjects, Request $request): ?Subject
    {
        if ($request->filled('subject')) {
            return $subjects->firstWhere('slug', $request->input('subject'));
        }

        if ($request->filled('subject_id')) {
            return $subjects->firstWhere('id', (int) $request->input('subject_id'));
        }

        return null;
    }

    private function redirectToThread(DiscussionThread $thread, string $message): RedirectResponse
    {
        return redirect()
            ->route('forum.threads.show', $thread)
            ->with('status', $message);
    }
}
