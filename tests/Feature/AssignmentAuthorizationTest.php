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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AssignmentAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_instructor_cannot_manage_another_instructors_assignments(): void
    {
        $instructor1 = User::factory()->instructor()->active()->create();
        $instructor2 = User::factory()->instructor()->active()->create();

        $course = Course::factory()->create(['instructor_id' => $instructor1->id]);
        $module = Module::factory()->create(['course_id' => $course->id]);
        $assignment = Assignment::factory()->create(['module_id' => $module->id]);

        // Instructor 2 forbidden
        $this->actingAs($instructor2)->get(route('instructor.courses.assignments.index', $course))->assertStatus(403);
        $this->actingAs($instructor2)->get(route('instructor.courses.modules.assignments.create', [$course, $module]))->assertStatus(403);
        $this->actingAs($instructor2)->post(route('instructor.courses.modules.assignments.store', [$course, $module]), [
            'title' => 'Malicious Assignment',
            'instructions' => 'Some instructions that are long enough',
            'submission_type' => SubmissionType::File->value,
            'due_at' => now()->addDays(3)->format('Y-m-d\TH:i'),
            'max_score' => 100,
        ])->assertStatus(403);
        $this->actingAs($instructor2)->get(route('instructor.courses.assignments.show', [$course, $assignment]))->assertStatus(403);
        $this->actingAs($instructor2)->get(route('instructor.courses.assignments.edit', [$course, $assignment]))->assertStatus(403);
        $this->actingAs($instructor2)->put(route('instructor.courses.assignments.update', [$course, $assignment]), [
            'title' => 'Hacked',
            'instructions' => 'Some instructions that are long enough',
            'submission_type' => SubmissionType::File->value,
            'due_at' => now()->addDays(3)->format('Y-m-d\TH:i'),
            'max_score' => 100,
        ])->assertStatus(403);
        $this->actingAs($instructor2)->delete(route('instructor.courses.assignments.destroy', [$course, $assignment]))->assertStatus(403);
        $this->actingAs($instructor2)->patch(route('instructor.courses.assignments.publish', [$course, $assignment]), ['is_published' => true])->assertStatus(403);
    }

    public function test_scoped_bindings_prevent_cross_course_assignment_and_submission_tampering(): void
    {
        $instructor = User::factory()->instructor()->active()->create();

        $courseA = Course::factory()->create(['instructor_id' => $instructor->id]);
        $courseB = Course::factory()->create(['instructor_id' => $instructor->id]);

        $moduleA = Module::factory()->create(['course_id' => $courseA->id]);
        $moduleB = Module::factory()->create(['course_id' => $courseB->id]);

        $assignmentA = Assignment::factory()->create(['module_id' => $moduleA->id]);
        $assignmentB = Assignment::factory()->create(['module_id' => $moduleB->id]);

        $submissionB = AssignmentSubmission::factory()->create(['assignment_id' => $assignmentB->id]);

        // Accessing assignmentB via courseA URL must 404
        $this->actingAs($instructor)->get(route('instructor.courses.assignments.show', [$courseA, $assignmentB]))->assertStatus(404);
        $this->actingAs($instructor)->get(route('instructor.courses.assignments.edit', [$courseA, $assignmentB]))->assertStatus(404);
        $this->actingAs($instructor)->put(route('instructor.courses.assignments.update', [$courseA, $assignmentB]), ['title' => 'X'])->assertStatus(404);

        // Accessing submissionB via assignmentA URL must 404
        $this->actingAs($instructor)->get(route('instructor.courses.assignments.submissions.show', [$courseA, $assignmentA, $submissionB]))->assertStatus(404);
        $this->actingAs($instructor)->put(route('instructor.courses.assignments.submissions.grade', [$courseA, $assignmentA, $submissionB]), ['score' => 80])->assertStatus(404);
    }

    public function test_student_cannot_view_draft_assignments_or_assignments_in_draft_modules(): void
    {
        $instructor = User::factory()->instructor()->active()->create();
        $student = User::factory()->student()->active()->create();
        $course = Course::factory()->published()->create(['instructor_id' => $instructor->id]);

        Enrollment::create([
            'course_id' => $course->id,
            'student_id' => $student->id,
            'enrolled_at' => now(),
        ]);

        $pubModule = Module::factory()->published()->create(['course_id' => $course->id]);
        $draftModule = Module::factory()->create(['course_id' => $course->id, 'is_published' => false]);

        $draftAssignment = Assignment::factory()->create([
            'module_id' => $pubModule->id,
            'is_published' => false,
        ]);

        $pubAssignmentInDraftModule = Assignment::factory()->published()->create([
            'module_id' => $draftModule->id,
        ]);

        // Must 404
        $this->actingAs($student)->get(route('student.courses.assignments.show', [$course, $draftAssignment]))->assertStatus(404);
        $this->actingAs($student)->get(route('student.courses.assignments.show', [$course, $pubAssignmentInDraftModule]))->assertStatus(404);
    }

    public function test_non_enrolled_student_is_denied_access_to_assignments(): void
    {
        $student = User::factory()->student()->active()->create();
        $course = Course::factory()->published()->create();
        $module = Module::factory()->published()->create(['course_id' => $course->id]);
        $assignment = Assignment::factory()->published()->create(['module_id' => $module->id]);

        $this->actingAs($student)->get(route('student.courses.assignments.index', $course))->assertStatus(403);
        $this->actingAs($student)->get(route('student.courses.assignments.show', [$course, $assignment]))->assertStatus(404);
    }

    public function test_admin_is_forbidden_from_all_assignment_content_routes(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->published()->create();
        $module = Module::factory()->published()->create(['course_id' => $course->id]);
        $assignment = Assignment::factory()->published()->create(['module_id' => $module->id]);

        $this->actingAs($admin)->get(route('instructor.courses.assignments.index', $course))->assertStatus(403);
        $this->actingAs($admin)->get(route('student.courses.assignments.index', $course))->assertStatus(403);
        $this->actingAs($admin)->get(route('student.assignments.index'))->assertStatus(403);
    }

    public function test_submission_download_authorization_and_safety(): void
    {
        Storage::fake('local');

        $instructor1 = User::factory()->instructor()->active()->create();
        $instructor2 = User::factory()->instructor()->active()->create();
        $student1 = User::factory()->student()->active()->create();
        $student2 = User::factory()->student()->active()->create();
        $admin = User::factory()->admin()->create();

        $course = Course::factory()->published()->create(['instructor_id' => $instructor1->id]);
        Enrollment::create(['course_id' => $course->id, 'student_id' => $student1->id, 'enrolled_at' => now()]);
        Enrollment::create(['course_id' => $course->id, 'student_id' => $student2->id, 'enrolled_at' => now()]);

        $module = Module::factory()->published()->create(['course_id' => $course->id]);
        $assignment = Assignment::factory()->published()->create(['module_id' => $module->id]);

        $filePath = "assignment-submissions/{$assignment->id}/homework.pdf";
        Storage::disk('local')->put($filePath, 'PDF content');

        $submission = AssignmentSubmission::factory()->create([
            'assignment_id' => $assignment->id,
            'student_id' => $student1->id,
            'file_path' => $filePath,
            'original_filename' => 'homework.pdf',
        ]);

        // 1. Owner student can download
        $this->actingAs($student1)
            ->get(route('student.courses.assignments.submission.download', [$course, $assignment]))
            ->assertStatus(200);

        // 2. Class instructor can download
        $this->actingAs($instructor1)
            ->get(route('instructor.courses.assignments.submissions.download', [$course, $assignment, $submission]))
            ->assertStatus(200);

        // 3. Other student cannot download
        $this->actingAs($student2)
            ->get(route('instructor.courses.assignments.submissions.download', [$course, $assignment, $submission]))
            ->assertStatus(403);

        // 4. Other instructor cannot download
        $this->actingAs($instructor2)
            ->get(route('instructor.courses.assignments.submissions.download', [$course, $assignment, $submission]))
            ->assertStatus(403);

        // 5. Admin cannot download
        $this->actingAs($admin)
            ->get(route('instructor.courses.assignments.submissions.download', [$course, $assignment, $submission]))
            ->assertStatus(403);
    }

    public function test_mass_assignment_protection_on_assignment_and_submission(): void
    {
        $instructor = User::factory()->instructor()->active()->create();
        $student = User::factory()->student()->active()->create();
        $course = Course::factory()->published()->create(['instructor_id' => $instructor->id]);
        Enrollment::create(['course_id' => $course->id, 'student_id' => $student->id, 'enrolled_at' => now()]);

        $module = Module::factory()->published()->create(['course_id' => $course->id]);
        $otherModule = Module::factory()->create();

        // Attempt mass-assignment on Assignment creation
        $this->actingAs($instructor)->post(route('instructor.courses.modules.assignments.store', [$course, $module]), [
            'title' => 'Secure Assignment',
            'instructions' => 'Valid instructions text with sufficient length',
            'submission_type' => SubmissionType::Text->value,
            'due_at' => now()->addDays(5)->format('Y-m-d\TH:i'),
            'max_score' => 100,
            'module_id' => $otherModule->id,
            'is_published' => true,
        ])->assertRedirect();

        $assignment = Assignment::where('title', 'Secure Assignment')->first();
        $this->assertNotNull($assignment);
        $this->assertSame($module->id, $assignment->module_id);
        $this->assertFalse($assignment->is_published); // Defaults to draft

        // Publish assignment so it is visible for student submission testing
        $assignment->forceFill(['is_published' => true])->save();

        // Attempt mass-assignment on Submission creation (student trying to set score or graded_at)
        $this->actingAs($student)->post(route('student.courses.assignments.submission.store', [$course, $assignment]), [
            'answer_text' => 'My answer text',
            'score' => 100,
            'graded_at' => now(),
            'student_id' => 999,
        ])->assertRedirect();

        $submission = AssignmentSubmission::where('assignment_id', $assignment->id)->first();
        $this->assertNotNull($submission);
        $this->assertSame($student->id, $submission->student_id);
        $this->assertNull($submission->score);
        $this->assertNull($submission->graded_at);
    }
}
