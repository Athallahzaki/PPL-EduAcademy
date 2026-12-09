<?php

namespace Database\Factories;

use App\Enums\EventStatus;
use App\Enums\Role;
use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    protected $model = Event::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = now()->addDays(fake()->numberBetween(3, 25))->setTime(10, 0);

        return [
            'admin_id' => User::factory()->state(['role' => Role::Admin]),
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'speaker' => fake()->name(),
            'location' => 'Online via Zoom',
            'meeting_url' => 'https://meet.google.com/abc-defg-hij',
            'quota' => fake()->numberBetween(20, 200),
            'start_time' => $start,
            'end_time' => (clone $start)->addHours(2),
            'status' => EventStatus::Published,
        ];
    }

    public function draft(): static
    {
        return $this->state(fn () => [
            'status' => EventStatus::Draft,
        ]);
    }

    public function published(): static
    {
        return $this->state(fn () => [
            'status' => EventStatus::Published,
        ]);
    }

    public function closed(): static
    {
        return $this->state(fn () => [
            'status' => EventStatus::Closed,
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => [
            'status' => EventStatus::Cancelled,
        ]);
    }

    public function past(): static
    {
        $start = now()->subDays(5)->setTime(10, 0);

        return $this->state(fn () => [
            'start_time' => $start,
            'end_time' => (clone $start)->addHours(2),
        ]);
    }
}
