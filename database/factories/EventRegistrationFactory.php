<?php

namespace Database\Factories;

use App\Enums\EventRegistrationStatus;
use App\Enums\Role;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EventRegistration>
 */
class EventRegistrationFactory extends Factory
{
    protected $model = EventRegistration::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'student_id' => User::factory()->state(['role' => Role::Student]),
            'status' => EventRegistrationStatus::Registered,
            'registered_at' => now(),
        ];
    }

    public function attended(): static
    {
        return $this->state(fn () => [
            'status' => EventRegistrationStatus::Attended,
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => [
            'status' => EventRegistrationStatus::Cancelled,
        ]);
    }
}
