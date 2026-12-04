<?php

namespace Tests\Feature;

use App\Enums\SubmissionType;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Module;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InstructorAssignmentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_instructor_can_create_assignment_with_validation(): void
    {
        $instructor = User::factory()->instructor()->active()->create();
        $course = Course::factory()->create(['instructor_id' => $instructor->id]);
        $module = Module::factory()->create(['course_id' => $course->id]);

        // Validation error on missing required fields
        $this->actingAs($instructor)
            ->post(route('instructor.courses.modules.assignments.store', [$course, $module]), [
                'title' => '',
                'instructions' => 'too short',
            ])
            ->assertSessionHasErrors(['title', 'instructions', 'submission_type', 'due_at', 'max_score']);

        // Successful creation
        $due = now()->addDays(7)->format('Y-m-d\TH:i');
        $this->actingAs($instructor)
            ->post(route('instructor.courses.modules.assignments.store', [$course, $module]), [
                'title' => 'Build a Microservice',
                'instructions' => 'Here are detailed instructions explaining the requirements for this assignment.',
                'submission_type' => SubmissionType::Both->value,
                'due_at' => $due,
                'max_score' => 100,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('assignments', [
            'module_id' => $module->id,
            'title' => 'Build a Microservice',
            'submission_type' => SubmissionType::Both->value,
            'max_score' => 100,
            'is_published' => false,
        ]);
    }

    public function test_locked_fields_on_update_when_submissions_exist(): void
    {
        $instructor = User::factory()->instructor()->active()->create();
        $student = User::factory()->student()->active()->create();
        $course = Course::factory()->create(['instructor_id' => $instructor->id]);
        $module = Module::factory()->create(['course_id' => $course->id]);

        $assignment = Assignment::factory()->create([
            'module_id' => $module->id,
            'submission_type' => SubmissionType::File,
            'max_score' => 100,
        ]);

        // Create a submission with score 85
        AssignmentSubmission::factory()->create([
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'score' => 85,
            'graded_at' => now(),
        ]);

        // 1. Changing submission_type is rejected (A-10)
        $this->actingAs($instructor)
            ->put(route('instructor.courses.assignments.update', [$course, $assignment]), [
                'title' => 'Updated Title',
                'instructions' => 'Valid instructions text with sufficient length',
                'submission_type' => SubmissionType::Text->value, // Changed from File!
                'due_at' => now()->addDays(5)->format('Y-m-d\TH:i'),
                'max_score' => 100,
            ])
            ->assertSessionHasErrors('submission_type');

        // 2. Setting max_score below 85 is rejected (A-10)
        $this->actingAs($instructor)
            ->put(route('instructor.courses.assignments.update', [$course, $assignment]), [
                'title' => 'Updated Title',
                'instructions' => 'Valid instructions text with sufficient length',
                'submission_type' => SubmissionType::File->value,
                'due_at' => now()->addDays(5)->format('Y-m-d\TH:i'),
                'max_score' => 80, // Lower than awarded 85!
            ])
            ->assertSessionHasErrors('max_score');

        // 3. Valid update succeeds
        $this->actingAs($instructor)
            ->put(route('instructor.courses.assignments.update', [$course, $assignment]), [
                'title' => 'Updated Title',
                'instructions' => 'Valid instructions text with sufficient length',
                'submission_type' => SubmissionType::File->value,
                'due_at' => now()->addDays(5)->format('Y-m-d\TH:i'),
                'max_score' => 90,
            ])
            ->assertRedirect(route('instructor.courses.assignments.show', [$course, $assignment]));

        $this->assertSame(90, $assignment->fresh()->max_score);
    }

    public function test_assignment_deletion_blocked_if_submissions_exist(): void
    {
        $instructor = User::factory()->instructor()->active()->create();
        $student = User::factory()->student()->active()->create();
        $course = Course::factory()->create(['instructor_id' => $instructor->id]);
        $module = Module::factory()->create(['course_id' => $course->id]);

        $assignment = Assignment::factory()->create(['module_id' => $module->id]);

        AssignmentSubmission::factory()->create([
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
        ]);

        // Delete assignment returns 403 (blocked by policy A-09)
        $this->actingAs($instructor)
            ->delete(route('instructor.courses.assignments.destroy', [$course, $assignment]))
            ->assertStatus(403);

        $this->assertDatabaseHas('assignments', ['id' => $assignment->id]);
    }

    public function test_module_deletion_blocked_when_containing_assignment_with_submissions(): void
    {
        $instructor = User::factory()->instructor()->active()->create();
        $student = User::factory()->student()->active()->create();
        $course = Course::factory()->create(['instructor_id' => $instructor->id]);
        $module = Module::factory()->create(['course_id' => $course->id]);

        $assignment = Assignment::factory()->create(['module_id' => $module->id]);

        // Before submissions exist, module can be deleted
        $this->assertTrue($module->canBeDeleted());
        $this->assertNull($module->deletionBlockedReason());

        // Create submission
        AssignmentSubmission::factory()->create([
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
        ]);

        // Now module cannot be deleted
        $this->assertFalse($module->fresh()->canBeDeleted());
        $this->assertNotNull($module->fresh()->deletionBlockedReason());

        // Deleting module via controller redirects back with error
        $this->actingAs($instructor)
            ->delete(route('instructor.courses.modules.destroy', [$course, $module]))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('modules', ['id' => $module->id]);
    }

    public function test_instructor_roster_view_and_filtering(): void
    {
        $instructor = User::factory()->instructor()->active()->create();
        $student1 = User::factory()->student()->active()->create(['name' => 'Alice']);
        $student2 = User::factory()->student()->active()->create(['name' => 'Bob']);

        $course = Course::factory()->create(['instructor_id' => $instructor->id]);
        Enrollment::create(['course_id' => $course->id, 'student_id' => $student1->id, 'enrolled_at' => now()]);
        Enrollment::create(['course_id' => $course->id, 'student_id' => $student2->id, 'enrolled_at' => now()]);

        $module = Module::factory()->create(['course_id' => $course->id]);
        $assignment = Assignment::factory()->create(['module_id' => $module->id]);

        // Student 1 submitted
        AssignmentSubmission::factory()->create([
            'assignment_id' => $assignment->id,
            'student_id' => $student1->id,
        ]);

        // Student 2 has not submitted

        $response = $this->actingAs($instructor)
            ->get(route('instructor.courses.assignments.show', [$course, $assignment]));

        $response->assertStatus(200);
        $response->assertSee('Alice');
        $response->assertSee('Bob');
        $response->assertSee('Submitted');
    }

    public function test_grading_and_reopening_submissions(): void
    {
        $instructor = User::factory()->instructor()->active()->create();
        $student = User::factory()->student()->active()->create();
        $course = Course::factory()->create(['instructor_id' => $instructor->id]);
        $module = Module::factory()->create(['course_id' => $course->id]);
        $assignment = Assignment::factory()->create(['module_id' => $module->id, 'max_score' => 100]);

        $submission = AssignmentSubmission::factory()->create([
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
        ]);

        // 1. Grade submission
        $this->actingAs($instructor)
            ->put(route('instructor.courses.assignments.submissions.grade', [$course, $assignment, $submission]), [
                'score' => 92,
                'feedback' => 'Great job on the architecture!',
            ])
            ->assertRedirect(route('instructor.courses.assignments.show', [$course, $assignment]));

        $this->assertTrue($submission->fresh()->isGraded());
        $this->assertSame(92, $submission->fresh()->score);
        $this->assertSame('Great job on the architecture!', $submission->fresh()->feedback);

        // 2. Reopen submission
        $this->actingAs($instructor)
            ->post(route('instructor.courses.assignments.submissions.reopen', [$course, $assignment, $submission]))
            ->assertRedirect();

        $this->assertFalse($submission->fresh()->isGraded());
        $this->assertNull($submission->fresh()->score);
        $this->assertNull($submission->fresh()->feedback);
    }
}
