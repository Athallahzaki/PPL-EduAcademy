<?php

namespace Database\Factories;

use App\Enums\SubmissionType;
use App\Models\Assignment;
use App\Models\Module;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Assignment>
 */
class AssignmentFactory extends Factory
{
    protected $model = Assignment::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'module_id' => Module::factory(),
            'title' => fake()->sentence(4),
            'instructions' => fake()->paragraph(4),
            'submission_type' => SubmissionType::File,
            'due_at' => now()->addDays(7),
            'max_score' => 100,
            'is_published' => false,
        ];
    }

    /**
     * Indicate that the assignment is published.
     */
    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_published' => true,
        ]);
    }

    /**
     * State for past due assignment.
     */
    public function pastDue(int $daysAgo = 2): static
    {
        return $this->state(fn (array $attributes) => [
            'due_at' => now()->subDays($daysAgo),
        ]);
    }

    /**
     * State for file-only submission type.
     */
    public function fileOnly(): static
    {
        return $this->state(fn (array $attributes) => [
            'submission_type' => SubmissionType::File,
        ]);
    }

    /**
     * State for text-only submission type.
     */
    public function textOnly(): static
    {
        return $this->state(fn (array $attributes) => [
            'submission_type' => SubmissionType::Text,
        ]);
    }

    /**
     * State for both file and text submission type.
     */
    public function both(): static
    {
        return $this->state(fn (array $attributes) => [
            'submission_type' => SubmissionType::Both,
        ]);
    }
}
