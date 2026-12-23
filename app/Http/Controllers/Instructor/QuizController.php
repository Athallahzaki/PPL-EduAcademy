<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Controller;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class QuizController extends Controller
{
    public function index(): View
    {
        $quizzes = Quiz::withCount(['questions', 'attempts'])
            ->where('instructor_id', auth()->id())
            ->latest()
            ->get();

        return view('instructor.quizzes.index', compact('quizzes'));
    }

    public function create(): View
    {
        return view('instructor.quizzes.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        $quiz = Quiz::create([
            'instructor_id' => auth()->id(),
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'is_published' => $request->boolean('is_published', true),
        ]);

        return redirect()
            ->route('instructor.quizzes.edit', $quiz)
            ->with('success', 'Kuis berhasil dibuat. Silakan tambahkan soal pilihan ganda.');
    }

    public function edit(Quiz $quiz): View
    {
        $this->authorizeOwner($quiz);
        $quiz->load('questions');

        return view('instructor.quizzes.edit', compact('quiz'));
    }

    public function update(Request $request, Quiz $quiz): RedirectResponse
    {
        $this->authorizeOwner($quiz);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        $quiz->update([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'is_published' => $request->boolean('is_published', false),
        ]);

        return back()->with('success', 'Informasi kuis berhasil diperbarui.');
    }

    public function destroy(Quiz $quiz): RedirectResponse
    {
        $this->authorizeOwner($quiz);
        $quiz->delete();

        return redirect()
            ->route('instructor.quizzes.index')
            ->with('success', 'Kuis berhasil dihapus.');
    }

    public function storeQuestion(Request $request, Quiz $quiz): RedirectResponse
    {
        $this->authorizeOwner($quiz);

        $validated = $request->validate([
            'question_text' => ['required', 'string'],
            'option_a' => ['required', 'string', 'max:255'],
            'option_b' => ['required', 'string', 'max:255'],
            'option_c' => ['required', 'string', 'max:255'],
            'option_d' => ['required', 'string', 'max:255'],
            'correct_option' => ['required', 'in:A,B,C,D'],
            'points' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $quiz->questions()->create([
            'question_text' => $validated['question_text'],
            'option_a' => $validated['option_a'],
            'option_b' => $validated['option_b'],
            'option_c' => $validated['option_c'],
            'option_d' => $validated['option_d'],
            'correct_option' => $validated['correct_option'],
            'points' => $validated['points'] ?? 1,
        ]);

        return back()->with('success', 'Soal pilihan ganda berhasil ditambahkan.');
    }

    public function destroyQuestion(Quiz $quiz, QuizQuestion $question): RedirectResponse
    {
        $this->authorizeOwner($quiz);
        abort_unless($question->quiz_id === $quiz->id, 404);

        $question->delete();

        return back()->with('success', 'Soal berhasil dihapus.');
    }

    public function results(Quiz $quiz): View
    {
        $this->authorizeOwner($quiz);

        $attempts = $quiz->attempts()
            ->with('student')
            ->orderByDesc('score')
            ->get();

        $stats = [
            'participants' => $attempts->count(),
            'average' => round((float) $attempts->avg('score'), 2),
            'highest' => round((float) $attempts->max('score'), 2),
            'lowest' => round((float) $attempts->min('score'), 2),
        ];

        return view('instructor.quizzes.results', compact('quiz', 'attempts', 'stats'));
    }

    private function authorizeOwner(Quiz $quiz): void
    {
        abort_unless($quiz->instructor_id === auth()->id(), 403);
    }
}