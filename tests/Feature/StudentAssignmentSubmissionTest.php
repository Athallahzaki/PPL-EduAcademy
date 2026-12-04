<?php

namespace Tests\Feature;

use App\Enums\CourseStatus;
use App\Enums\SubmissionType;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Module;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StudentAssignmentSubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_submit_file_assignment(): void
    {
        Storage::fake('local');

        $instructor = User::factory()->instructor()->active()->create();
        $student = User::factory()->student()->active()->create();
        $course = Course::factory()->published()->create(['instructor_id' => $instructor->id]);
        Enrollment::create(['course_id' => $course->id, 'student_id' => $student->id, 'enrolled_at' => now()]);

        $module = Module::factory()->published()->create(['course_id' => $course->id]);
        $assignment = Assignment::factory()->published()->fileOnly()->create([
            'module_id' => $module->id,
            'due_at' => now()->addDays(3),
        ]);

        $file = UploadedFile::fake()->create('coursework_solution.pdf', 1024, 'application/pdf');

        $response = $this->actingAs($student)
            ->post(route('student.courses.assignments.submission.store', [$course, $assignment]), [
                'file' => $file,
            ]);

        $response->assertRedirect(route('student.courses.assignments.show', [$course, $assignment]));

        $submission = AssignmentSubmission::where('assignment_id', $assignment->id)->where('student_id', $student->id)->first();
        $this->assertNotNull($submission);
        $this->assertTrue($submission->hasFile());
        $this->assertSame('coursework_solution.pdf', $submission->original_filename);
        $this->assertFalse($submission->isLate());
        Storage::disk('local')->assertExists($submission->file_path);
    }

    public function test_student_can_submit_text_assignment(): void
    {
        $instructor = User::factory()->instructor()->active()->create();
        $student = User::factory()->student()->active()->create();
        $course = Course::factory()->published()->create(['instructor_id' => $instructor->id]);
        Enrollment::create(['course_id' => $course->id, 'student_id' => $student->id, 'enrolled_at' => now()]);

        $module = Module::factory()->published()->create(['course_id' => $course->id]);
        $assignment = Assignment::factory()->published()->textOnly()->create(['module_id' => $module->id]);

        $response = $this->actingAs($student)
            ->post(route('student.courses.assignments.submission.store', [$course, $assignment]), [
                'answer_text' => 'My written solution explaining the service architecture.',
            ]);

        $response->assertRedirect(route('student.courses.assignments.show', [$course, $assignment]));

        $this->assertDatabaseHas('assignment_submissions', [
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'answer_text' => 'My written solution explaining the service architecture.',
        ]);
    }

    public function test_resubmission_replaces_old_file_without_orphans(): void
    {
        Storage::fake('local');

        $instructor = User::factory()->instructor()->active()->create();
        $student = User::factory()->student()->active()->create();
        $course = Course::factory()->published()->create(['instructor_id' => $instructor->id]);
        Enrollment::create(['course_id' => $course->id, 'student_id' => $student->id, 'enrolled_at' => now()]);

        $module = Module::factory()->published()->create(['course_id' => $course->id]);
        $assignment = Assignment::factory()->published()->fileOnly()->create(['module_id' => $module->id]);

        // First submission
        $file1 = UploadedFile::fake()->create('version1.pdf', 500, 'application/pdf');
        $this->actingAs($student)->post(route('student.courses.assignments.submission.store', [$course, $assignment]), ['file' => $file1]);

        $sub1 = AssignmentSubmission::where('assignment_id', $assignment->id)->first();
        $oldPath = $sub1->file_path;
        Storage::disk('local')->assertExists($oldPath);

        // Second submission (revision)
        $file2 = UploadedFile::fake()->create('version2.pdf', 600, 'application/pdf');
        $this->actingAs($student)->post(route('student.courses.assignments.submission.store', [$course, $assignment]), ['file' => $file2]);

        $sub2 = $sub1->fresh();
        $newPath = $sub2->file_path;

        // Old file deleted, new file exists
        Storage::disk('local')->assertMissing($oldPath);
        Storage::disk('local')->assertExists($newPath);
        $this->assertSame('version2.pdf', $sub2->original_filename);
    }

    public function test_late_submission_is_flagged(): void
    {
        $instructor = User::factory()->instructor()->active()->create();
        $student = User::factory()->student()->active()->create();
        $course = Course::factory()->published()->create(['instructor_id' => $instructor->id]);
        Enrollment::create(['course_id' => $course->id, 'student_id' => $student->id, 'enrolled_at' => now()]);

        $module = Module::factory()->published()->create(['course_id' => $course->id]);
        $assignment = Assignment::factory()->published()->textOnly()->pastDue(1)->create(['module_id' => $module->id]);

        $response = $this->actingAs($student)
            ->post(route('student.courses.assignments.submission.store', [$course, $assignment]), [
                'answer_text' => 'Submitted after deadline',
            ]);

        $response->assertSessionHas('success');
        $submission = AssignmentSubmission::where('assignment_id', $assignment->id)->first();
        $this->assertTrue($submission->isLate());
    }

    public function test_graded_submission_cannot_be_resubmitted(): void
    {
        $instructor = User::factory()->instructor()->active()->create();
        $student = User::factory()->student()->active()->create();
        $course = Course::factory()->published()->create(['instructor_id' => $instructor->id]);
        Enrollment::create(['course_id' => $course->id, 'student_id' => $student->id, 'enrolled_at' => now()]);

        $module = Module::factory()->published()->create(['course_id' => $course->id]);
        $assignment = Assignment::factory()->published()->textOnly()->create(['module_id' => $module->id]);

        AssignmentSubmission::factory()->graded(90)->create([
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
        ]);

        // Attempt resubmit when graded returns 403 (A-05)
        $this->actingAs($student)
            ->post(route('student.courses.assignments.submission.store', [$course, $assignment]), [
                'answer_text' => 'Attempting to change my graded work',
            ])
            ->assertStatus(403);
    }

    public function test_archived_class_blocks_new_submissions(): void
    {
        $instructor = User::factory()->instructor()->active()->create();
        $student = User::factory()->student()->active()->create();
        $course = Course::factory()->create([
            'instructor_id' => $instructor->id,
            'status' => CourseStatus::Archived,
        ]);
        Enrollment::create(['course_id' => $course->id, 'student_id' => $student->id, 'enrolled_at' => now()]);

        $module = Module::factory()->published()->create(['course_id' => $course->id]);
        $assignment = Assignment::factory()->published()->textOnly()->create(['module_id' => $module->id]);

        $this->actingAs($student)
            ->post(route('student.courses.assignments.submission.store', [$course, $assignment]), [
                'answer_text' => 'Submitting to archived class',
            ])
            ->assertStatus(403);
    }

    public function test_cross_class_overview_page_and_query_count_bounds(): void
    {
        $instructor = User::factory()->instructor()->active()->create();
        $student = User::factory()->student()->active()->create();

        // Enroll student in 2 courses with multiple assignments
        for ($c = 1; $c <= 2; $c++) {
            $course = Course::factory()->published()->create(['instructor_id' => $instructor->id]);
            Enrollment::create(['course_id' => $course->id, 'student_id' => $student->id, 'enrolled_at' => now()]);
            $mod = Module::factory()->published()->create(['course_id' => $course->id]);

            for ($a = 1; $a <= 3; $a++) {
                Assignment::factory()->published()->textOnly()->create(['module_id' => $mod->id]);
            }
        }

        DB::flushQueryLog();
        DB::enableQueryLog();

        $response = $this->actingAs($student)->get(route('student.assignments.index'));

        $response->assertStatus(200);

        // Bounded queries without N+1
        $queryCount = count(DB::getQueryLog());
        $this->assertLessThan(10, $queryCount);
    }
}
