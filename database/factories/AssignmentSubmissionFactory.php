<?php

namespace Database\Factories;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\AssignmentSubmission>
 */
class AssignmentSubmissionFactory extends Factory
{
    protected $model = AssignmentSubmission::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'assignment_id' => Assignment::factory(),
            'student_id' => User::factory()->student(),
            'answer_text' => fake()->paragraphs(2, true),
            'file_path' => null,
            'original_filename' => null,
            'submitted_at' => now(),
            'score' => null,
            'feedback' => null,
            'graded_at' => null,
        ];
    }

    /**
     * State for a graded submission.
     */
    public function graded(int $score = 90, ?string $feedback = 'Good work!'): static
    {
        return $this->state(fn (array $attributes) => [
            'score' => $score,
            'feedback' => $feedback,
            'graded_at' => now(),
        ]);
    }

    /**
     * State for a late submission.
     */
    public function late(): static
    {
        return $this->state(function (array $attributes) {
            $assignment = isset($attributes['assignment_id'])
                ? Assignment::find($attributes['assignment_id'])
                : null;

            $due = $assignment ? $assignment->due_at : now()->subDays(1);

            return [
                'submitted_at' => $due->copy()->addHours(3),
            ];
        });
    }
}
