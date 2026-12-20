<?php

namespace Tests\Browser;

use App\Enums\CourseStatus;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Module;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\BrowserTestHelpers;
use Tests\DuskTestCase;

class StudentAssignmentSubmissionTest extends DuskTestCase
{
    use BrowserTestHelpers;
    use DatabaseMigrations;

    /**
     * A-04, A-07: Student submits PDF to private disk (unreachable over /storage) and resubmits with a new file without leaving orphans.
     */
    public function test_a04_a07_student_submits_file_to_private_disk_and_resubmits_without_orphans(): void
    {
        [$instructor, $course] = $this->makeInstructorWithClass();
        $student = User::factory()->student()->active()->create();
        $this->enroll($student, $course);

        $module = Module::factory()->published()->create(['course_id' => $course->id]);
        $assignment = Assignment::factory()->published()->fileOnly()->create([
            'module_id' => $module->id,
            'title' => 'Private File Upload Assignment',
            'due_at' => now()->addDays(3),
        ]);

        $firstPdf = $this->createSamplePdf('solution-v1.pdf');
        $secondPdf = $this->createSamplePdf('solution-v2.pdf');

        $this->browse(function (Browser $browser) use ($student, $course, $assignment, $firstPdf, $secondPdf): void {
            // A-04: First upload
            $browser->loginAs($student)
                ->visit(route('student.courses.assignments.show', [$course, $assignment]))
                ->waitForText('Submit Assignment');

            $this->attachFile($browser, '#file', $firstPdf);
            $browser->press('Submit Assignment')
                ->waitForText('Your submission has been saved.')
                ->assertSee('Submitted')
                ->assertSee('solution-v1.pdf')
                ->assertSeeLink('Download');

            $submission = AssignmentSubmission::query()
                ->where('assignment_id', $assignment->id)
                ->where('student_id', $student->id)
                ->firstOrFail();

            $firstStoredPath = $submission->file_path;
            $this->trackStoredFile('local', $firstStoredPath);
            $this->assertTrue(Storage::disk('local')->exists($firstStoredPath));
            $this->assertStringStartsWith('assignment-submissions/'.$assignment->id.'/', $firstStoredPath);

            // Private disk path must NOT be reachable via public /storage URL
            $publicProbe = Http::get($this->baseUrl().'/storage/'.$firstStoredPath);
            $this->assertTrue(in_array($publicProbe->status(), [403, 404], true));

            // A-07: Resubmit with a second file -> single row, old file removed, new file stored
            $this->attachFile($browser, '#file', $secondPdf);
            $browser->press('Save Resubmission')
                ->waitForText('solution-v2.pdf')
                ->assertSee('Your submission has been saved.');

            $this->assertDatabaseCount('assignment_submissions', 1);
            $submission->refresh();
            $secondStoredPath = $submission->file_path;
            $this->trackStoredFile('local', $secondStoredPath);

            $this->assertNotSame($firstStoredPath, $secondStoredPath);
            $this->assertFalse(Storage::disk('local')->exists($firstStoredPath));
            $this->assertTrue(Storage::disk('local')->exists($secondStoredPath));
        });
    }

    /**
     * A-05 (part 1): Rejects disallowed file types (.php, .exe, .html, .svg) without storing anything.
     */
    public function test_a05_submission_rejects_disallowed_file_types(): void
    {
        [$instructor, $course] = $this->makeInstructorWithClass();
        $student = User::factory()->student()->active()->create();
        $this->enroll($student, $course);

        $module = Module::factory()->published()->create(['course_id' => $course->id]);
        $assignment = Assignment::factory()->published()->fileOnly()->create(['module_id' => $module->id]);

        $badFiles = [
            $this->createDisallowedFile('php'),
            $this->createDisallowedFile('exe'),
            $this->createDisallowedFile('html'),
            $this->createDisallowedFile('svg'),
        ];

        $filesBefore = Storage::disk('local')->files('assignment-submissions/'.$assignment->id);

        $this->browse(function (Browser $browser) use ($student, $course, $assignment, $badFiles): void {
            $browser->loginAs($student);

            foreach ($badFiles as $badFile) {
                $browser->visit(route('student.courses.assignments.show', [$course, $assignment]))
                    ->waitForText('Submit Assignment');
                $this->attachFile($browser, '#file', $badFile);
                $browser->press('Submit Assignment')
                    ->waitForText('The file must be a file of type: pdf, doc, docx, ppt, pptx, xls, xlsx, txt, zip, jpg, jpeg, png.');
            }
        });

        $this->assertDatabaseCount('assignment_submissions', 0);
        $this->assertSame($filesBefore, Storage::disk('local')->files('assignment-submissions/'.$assignment->id));
    }

    /**
     * A-05 (part 2): Rejects a 5.5 MB valid PDF when CLI PHP limits allow reaching Laravel's 5 MB validation rule.
     */
    public function test_a05_oversize_submission_rejected_over_5mb(): void
    {
        if (! $this->hasSufficientUploadLimits()) {
            $this->markTestSkipped('Requires CLI PHP upload_max_filesize >= 10M and post_max_size >= 12M (set DUSK_UPLOAD_LIMITS_OK=1 once configured).');
        }

        [$instructor, $course] = $this->makeInstructorWithClass();
        $student = User::factory()->student()->active()->create();
        $this->enroll($student, $course);

        $module = Module::factory()->published()->create(['course_id' => $course->id]);
        $assignment = Assignment::factory()->published()->fileOnly()->create(['module_id' => $module->id]);
        $oversizePdf = $this->createOversizePdf('too-large.pdf');

        $this->browse(function (Browser $browser) use ($student, $course, $assignment, $oversizePdf): void {
            $browser->loginAs($student)
                ->visit(route('student.courses.assignments.show', [$course, $assignment]))
                ->waitForText('Submit Assignment');

            $this->attachFile($browser, '#file', $oversizePdf);
            $browser->press('Submit Assignment')
                ->waitForText('Make sure it is smaller than 5 MB.');
        });

        $this->assertDatabaseCount('assignment_submissions', 0);
    }

    /**
     * A-06, A-07 (both): Text-only validation & submission, and Both-type combinations including keeping existing file on text-only revision.
     */
    public function test_a06_a07_text_and_both_submission_type_rules_and_keep_existing_file(): void
    {
        [$instructor, $course] = $this->makeInstructorWithClass();
        $student = User::factory()->student()->active()->create();
        $this->enroll($student, $course);

        $module = Module::factory()->published()->create(['course_id' => $course->id]);
        $textAssignment = Assignment::factory()->published()->textOnly()->create([
            'module_id' => $module->id,
            'title' => 'Text Only Task',
        ]);
        $bothAssignment = Assignment::factory()->published()->both()->create([
            'module_id' => $module->id,
            'title' => 'Both Format Task',
        ]);

        $pdf = $this->createSamplePdf('both-attachment.pdf');

        $this->browse(function (Browser $browser) use ($student, $course, $textAssignment, $bothAssignment, $pdf): void {
            // Text-only empty error then valid text
            $browser->loginAs($student)
                ->visit(route('student.courses.assignments.show', [$course, $textAssignment]))
                ->press('Submit Assignment')
                ->waitForText('A written text answer is required for this assignment.')
                ->type('#answer_text', 'My thorough written coursework answer.')
                ->press('Submit Assignment')
                ->waitForText('Your submission has been saved.')
                ->assertSee('My thorough written coursework answer.');

            // Both: neither -> error
            $browser->visit(route('student.courses.assignments.show', [$course, $bothAssignment]))
                ->press('Submit Assignment')
                ->waitForText('Please provide either a file upload or a written text answer.');

            // Both: file + text
            $this->attachFile($browser, '#file', $pdf);
            $browser->type('#answer_text', 'Initial notes for both assignment.')
                ->press('Submit Assignment')
                ->waitForText('Your submission has been saved.')
                ->assertSee('both-attachment.pdf');

            $submission = AssignmentSubmission::query()
                ->where('assignment_id', $bothAssignment->id)
                ->where('student_id', $student->id)
                ->firstOrFail();
            $this->trackStoredFile('local', $submission->file_path);

            // Both: resubmit text ONLY without selecting a new file -> keeps previous file
            $browser->clear('#answer_text')
                ->type('#answer_text', 'Revised text keeping attached file.')
                ->press('Save Resubmission')
                ->waitForText('Your submission has been saved.')
                ->assertSee('Revised text keeping attached file.')
                ->assertSee('both-attachment.pdf');

            $this->assertSame($submission->file_path, $submission->fresh()->file_path);
        });
    }

    /**
     * A-08, A-15: Submitting past due flashes late notice and shows Late badge; archiving class hides form while preserving existing work.
     */
    public function test_a08_a15_late_submission_flag_and_archived_class_lock(): void
    {
        [$instructor, $course] = $this->makeInstructorWithClass();
        $student = User::factory()->student()->active()->create();
        $this->enroll($student, $course);

        $module = Module::factory()->published()->create(['course_id' => $course->id]);
        $assignment = Assignment::factory()->published()->textOnly()->pastDue(2)->create([
            'module_id' => $module->id,
            'title' => 'Past Due Task',
        ]);

        $this->browse(function (Browser $browser) use ($instructor, $student, $course, $assignment): void {
            // A-08: Late submission
            $browser->loginAs($student)
                ->visit(route('student.courses.assignments.show', [$course, $assignment]))
                ->waitForText('Submit Assignment')
                ->type('#answer_text', 'Late submission answer.')
                ->press('Submit Assignment')
                ->waitForText('Your submission has been saved. Note: this submission is late.')
                ->assertSee('Submitted late');

            $browser->loginAs($instructor)
                ->visit(route('instructor.courses.assignments.show', [$course, $assignment]))
                ->waitForText('Late');

            // A-15: Archive course -> student sees notice & existing work, no form
            $course->forceFill(['status' => CourseStatus::Archived])->save();

            $browser->loginAs($student)
                ->visit(route('student.courses.assignments.show', [$course, $assignment]))
                ->waitForText('This class is archived. New submissions or revisions are closed.')
                ->assertSee('Late submission answer.')
                ->assertMissing('textarea[name="answer_text"]');
        });
    }

    /**
     * A-14: Student assignment statuses and filter chips across Assignments tab, cross-class overview, content outline, and Upcoming Deadlines dashboard card.
     */
    public function test_a14_student_statuses_filters_and_upcoming_deadlines_dashboard(): void
    {
        [$instructor, $course] = $this->makeInstructorWithClass(['title' => 'Algorithms & Data']);
        $student = User::factory()->student()->active()->create();
        $this->enroll($student, $course);

        $module = Module::factory()->published()->create(['course_id' => $course->id]);

        $todo = Assignment::factory()->published()->textOnly()->create([
            'module_id' => $module->id,
            'title' => 'Status Todo Task',
            'due_at' => now()->addDays(2),
        ]);
        $overdue = Assignment::factory()->published()->textOnly()->pastDue(2)->create([
            'module_id' => $module->id,
            'title' => 'Status Overdue Task',
        ]);
        $submitted = Assignment::factory()->published()->textOnly()->create([
            'module_id' => $module->id,
            'title' => 'Status Submitted Task',
            'due_at' => now()->addDays(4),
        ]);
        $late = Assignment::factory()->published()->textOnly()->pastDue(1)->create([
            'module_id' => $module->id,
            'title' => 'Status Late Task',
        ]);
        $graded = Assignment::factory()->published()->textOnly()->create([
            'module_id' => $module->id,
            'title' => 'Status Graded Task',
            'due_at' => now()->addDays(5),
            'max_score' => 100,
        ]);

        AssignmentSubmission::factory()->create([
            'assignment_id' => $submitted->id,
            'student_id' => $student->id,
            'submitted_at' => now()->subHour(),
        ]);
        AssignmentSubmission::factory()->create([
            'assignment_id' => $late->id,
            'student_id' => $student->id,
            'submitted_at' => $late->due_at->copy()->addHours(2),
        ]);
        AssignmentSubmission::factory()->graded(92, 'Excellent')->create([
            'assignment_id' => $graded->id,
            'student_id' => $student->id,
            'submitted_at' => now()->subHour(),
        ]);

        $this->browse(function (Browser $browser) use ($student, $course, $todo): void {
            // Course Assignments tab
            $browser->loginAs($student)
                ->visit(route('student.courses.assignments.index', $course))
                ->waitForText('Status Todo Task')
                ->assertSee('To do')
                ->assertSee('Overdue')
                ->assertSee('Submitted')
                ->assertSee('Submitted late')
                ->assertSee('Graded (92/100)');

            // Content outline shows module assignments
            $browser->visit(route('student.courses.modules.index', $course))
                ->waitForText('MODULE ASSIGNMENTS')
                ->assertSee('Status Todo Task');

            // Cross-class Assignments & Quizzes sidebar & filter chips
            $browser->click('aside a[href$="/student/assignments"]')
                ->waitForLocation('/student/assignments')
                ->waitForText('Status Todo Task')
                ->clickLink('To Do')
                ->waitUntil("window.location.search.includes('filter=todo')")
                ->waitUntilMissingText('Status Overdue Task')
                ->assertSee('Status Todo Task')
                ->assertDontSee('Status Graded Task')
                ->clickLink('Overdue')
                ->waitUntil("window.location.search.includes('filter=overdue')")
                ->waitUntilMissingText('Status Todo Task')
                ->assertSee('Status Overdue Task')
                ->clickLink('Submitted')
                ->waitUntil("window.location.search.includes('filter=submitted')")
                ->waitUntilMissingText('Status Graded Task')
                ->assertSee('Status Submitted Task')
                ->assertSee('Status Late Task')
                ->clickLink('Graded')
                ->waitUntil("window.location.search.includes('filter=graded')")
                ->waitUntilMissingText('Status Todo Task')
                ->assertSee('Status Graded Task');

            // Student dashboard Upcoming Deadlines card shows pending upcoming task
            $browser->visit(route('student.dashboard'))
                ->waitForText('Upcoming Deadlines')
                ->assertSee($todo->title)
                ->assertDontSee('Status Submitted Task');

            // Mark remaining todo as submitted -> Upcoming Deadlines empty state
            AssignmentSubmission::factory()->create([
                'assignment_id' => $todo->id,
                'student_id' => $student->id,
                'submitted_at' => now(),
            ]);

            $browser->refresh()
                ->waitForText('No upcoming deadlines');
        });
    }
}
