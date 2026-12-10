<?php

namespace Database\Factories;

use App\Enums\ReportStatus;
use App\Models\Comment;
use App\Models\DiscussionThread;
use App\Models\ModerationReport;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ModerationReport>
 */
class ModerationReportFactory extends Factory
{
    protected $model = ModerationReport::class;

    /**
     * Define the model's default state (reporting a discussion thread).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'thread_id' => DiscussionThread::factory(),
            'comment_id' => null,
            'reported_by' => User::factory()->student()->active(),
            'reason' => fake()->sentence(10),
            'status' => ReportStatus::Pending,
            'reviewed_by' => null,
            'reviewed_at' => null,
            'resolution_note' => null,
        ];
    }

    /**
     * Target a specific comment instead of only a thread.
     */
    public function forComment(?Comment $comment = null): static
    {
        return $this->state(function (array $attributes) use ($comment) {
            $targetComment = $comment ?? Comment::factory()->create();

            return [
                'thread_id' => $targetComment->thread_id,
                'comment_id' => $targetComment->id,
            ];
        });
    }

    /**
     * Indicate that the report has been resolved by an admin.
     */
    public function resolved(?User $reviewer = null): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ReportStatus::Resolved,
            'reviewed_by' => $reviewer?->id ?? User::factory()->admin()->active(),
            'reviewed_at' => now(),
            'resolution_note' => 'Reported content violated community guidelines and has been removed.',
        ]);
    }

    /**
     * Indicate that the report has been dismissed by an admin.
     */
    public function dismissed(?User $reviewer = null): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ReportStatus::Dismissed,
            'reviewed_by' => $reviewer?->id ?? User::factory()->admin()->active(),
            'reviewed_at' => now(),
            'resolution_note' => 'No policy violation found upon review.',
        ]);
    }
}
