<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Enums\ScholarshipApplicationStatus;
use App\Models\Scholarship;
use App\Models\ScholarshipApplication;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ScholarshipApplication>
 */
class ScholarshipApplicationFactory extends Factory
{
    protected $model = ScholarshipApplication::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'scholarship_id' => Scholarship::factory(),
            'student_id' => User::factory()->state(['role' => Role::Student]),
            'document_path' => 'scholarship-documents/' . fake()->uuid() . '.pdf',
            'notes' => fake()->sentence(10),
            'status' => ScholarshipApplicationStatus::Pending,
            'admin_notes' => null,
            'reviewed_by' => null,
            'applied_at' => now(),
            'reviewed_at' => null,
        ];
    }

    public function pending(): static
    {
        return $this->state(fn () => [
            'status' => ScholarshipApplicationStatus::Pending,
            'reviewed_by' => null,
            'reviewed_at' => null,
        ]);
    }

    public function approved(?User $admin = null): static
    {
        return $this->state(fn () => [
            'status' => ScholarshipApplicationStatus::Approved,
            'admin_notes' => 'All eligibility requirements and documents have been verified.',
            'reviewed_by' => $admin?->id ?? User::factory()->state(['role' => Role::Admin]),
            'reviewed_at' => now(),
        ]);
    }

    public function rejected(?User $admin = null): static
    {
        return $this->state(fn () => [
            'status' => ScholarshipApplicationStatus::Rejected,
            'admin_notes' => 'Submitted documents did not meet all stated program criteria.',
            'reviewed_by' => $admin?->id ?? User::factory()->state(['role' => Role::Admin]),
            'reviewed_at' => now(),
        ]);
    }
}
