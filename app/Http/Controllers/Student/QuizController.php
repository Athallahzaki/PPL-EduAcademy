<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class QuizController extends Controller
{
    public function index(): View
    {
        $studentId = auth()->id();

        $quizzes = Quiz::withCount('questions')
            ->with(['attempts' => fn ($q) => $q->where('student_id', $studentId)])
            ->where('is_published', true)
            ->latest()
            ->get();

        return view('student.quizzes.index', compact('quizzes'));
    }

    public function show(Quiz $quiz): View|RedirectResponse
    {
        abort_unless($quiz->is_published, 404);

        $existingAttempt = QuizAttempt::where('quiz_id', $quiz->id)
            ->where('student_id', auth()->id())
            ->first();

        if ($existingAttempt) {
            return redirect()->route('student.quizzes.result', $existingAttempt);
        }

        $quiz->load('questions');

        return view('student.quizzes.take', compact('quiz'));
    }

    public function submit(Request $request, Quiz $quiz): RedirectResponse
    {
        abort_unless($quiz->is_published, 404);

        $quiz->load('questions');
        $questions = $quiz->questions;

        $rules = [];
        foreach ($questions as $question) {
            $rules["answers.{$question->id}"] = ['required', 'in:A,B,C,D'];
        }
        $validated = $request->validate($rules);

        $attempt = DB::transaction(function () use ($quiz, $questions, $validated) {
            $totalQuestions = $questions->count();
            $correctCount = 0;
            $earnedPoints = 0;
            $maxPoints = max(1, (int) $questions->sum('points'));

            $attempt = QuizAttempt::updateOrCreate(
                [
                    'quiz_id' => $quiz->id,
                    'student_id' => auth()->id(),
                ],
                [
                    'total_questions' => $totalQuestions,
                    'correct_count' => 0,
                    'score' => 0,
                    'submitted_at' => now(),
                ]
            );

            $attempt->answers()->delete();

            foreach ($questions as $question) {
                $selected = $validated['answers'][$question->id];
                $isCorrect = $selected === $question->correct_option;

                if ($isCorrect) {
                    $correctCount++;
                    $earnedPoints += (int) $question->points;
                }

                $attempt->answers()->create([
                    'question_id' => $question->id,
                    'selected_option' => $selected,
                    'is_correct' => $isCorrect,
                ]);
            }

            $score = round(($earnedPoints / $maxPoints) * 100, 2);

            $attempt->update([
                'correct_count' => $correctCount,
                'total_questions' => $totalQuestions,
                'score' => $score,
                'submitted_at' => now(),
            ]);

            return $attempt;
        });

        return redirect()
            ->route('student.quizzes.result', $attempt)
            ->with('success', 'Jawaban berhasil dikirim dan nilai otomatis tersimpan.');
    }

    public function result(QuizAttempt $attempt): View
    {
        abort_unless($attempt->student_id === auth()->id(), 403);
        $attempt->load(['quiz', 'answers.question']);

        return view('student.quizzes.result', compact('attempt'));
    }
}