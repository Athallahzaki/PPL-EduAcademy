<?php

namespace Tests\Browser;

use App\Enums\SubmissionType;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Module;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\BrowserTestHelpers;
use Tests\DuskTestCase;

class InstructorAssignmentManagementTest extends DuskTestCase
{
    use BrowserTestHelpers;
    use DatabaseMigrations;

    /**
     * A-01, A-02, A-03: Instructor validates and creates assignment from module card, toggles publish state, and verifies draft-module hiding.
     */
    public function test_a01_a02_a03_instructor_creates_validates_and_publishes_assignments(): void
    {
        [$instructor, $course] = $this->makeInstructorWithClass();
        $student = User::factory()->student()->active()->create();
        $this->enroll($student, $course);

        $publishedModule = Module::factory()->published()->create(['course_id' => $course->id, 'title' => 'Active Module']);
        $draftModule = Module::factory()->create(['course_id' => $course->id, 'title' => 'Unpublished Module']);

        $this->browse(function (Browser $browser) use ($instructor, $student, $course, $publishedModule, $draftModule): void {
            // A-02: Validation on empty title, short instructions, max_score bounds (0, 1001), and missing due_at
            $browser->loginAs($instructor)
                ->visit(route('instructor.courses.modules.index', $course))
                ->waitForText('Active Module')
                ->click('a[href$="/modules/'.$publishedModule->id.'/assignments/create"]')
                ->waitForLocation('/instructor/courses/'.$course->id.'/modules/'.$publishedModule->id.'/assignments/create');

            $browser->script("document.querySelectorAll('[required],[minlength],[min],[max]').forEach(el => { el.removeAttribute('required'); el.removeAttribute('minlength'); el.removeAttribute('min'); el.removeAttribute('max'); });");
            $browser->type('#instructions', 'short')
                ->clear('#due_at')
                ->clear('#max_score')
                ->type('#max_score', '0')
                ->press('Create Assignment')
                ->waitForText('The title field is required.')
                ->assertSee('The instructions field must be at least 10 characters.')
                ->assertSee('The due at field is required.')
                ->assertSee('The max score field must be at least 1.');

            $browser->script("document.querySelector('form[action*=\"/assignments\"]').setAttribute('novalidate', 'novalidate');");
            $browser->clear('#max_score')
                ->type('#max_score', '1001')
                ->press('Create Assignment')
                ->waitForText('The max score field must not be greater than 1000.');

            $this->assertDatabaseCount('assignments', 0);

            // A-01: Create assignment properly via module card button
            $browser->type('#title', 'Microservice Architecture Essay')
                ->clear('#instructions')
                ->type('#instructions', 'Explain service boundaries, API contracts, and idempotent retries.')
                ->click('label:has(input[name="submission_type"][value="both"])')
                ->clear('#max_score')
                ->type('#max_score', '100');
            $this->setDateTimeLocal($browser, '#due_at', now()->addDays(5));

            $browser->press('Create Assignment')
                ->waitForText('Assignment created successfully as draft.')
                ->assertSee('Microservice Architecture Essay')
                ->assertSee('Draft');

            $assignment = Assignment::query()->where('title', 'Microservice Architecture Essay')->firstOrFail();

            // Module card lists it under MODULE ASSIGNMENTS with Submissions: 0
            $browser->visit(route('instructor.courses.modules.index', $course))
                ->waitForText('MODULE ASSIGNMENTS')
                ->assertSee('Microservice Architecture Essay')
                ->assertSee('Submissions: 0');

            // A-03: Student cannot see draft assignment; publish makes it visible; unpublish hides it
            $browser->loginAs($student)
                ->visit(route('student.courses.assignments.index', $course))
                ->waitForText('Course Assignments')
                ->assertDontSee('Microservice Architecture Essay');

            $browser->loginAs($instructor)
                ->visit(route('instructor.courses.assignments.show', [$course, $assignment]))
                ->waitForText('Draft · Publish')
                ->press('Draft · Publish')
                ->waitForText('Assignment published successfully.');

            $browser->loginAs($student)
                ->visit(route('student.courses.assignments.index', $course))
                ->waitForText('Microservice Architecture Essay')
                ->visit(route('student.courses.modules.index', $course))
                ->waitForText('Microservice Architecture Essay');

            $browser->loginAs($instructor)
                ->visit(route('instructor.courses.assignments.show', [$course, $assignment]))
                ->waitForText('Published · Unpublish')
                ->press('Published · Unpublish')
                ->waitForText('Assignment unpublished successfully.');

            $browser->loginAs($student)
                ->visit(route('student.courses.assignments.index', $course))
                ->waitForText('Course Assignments')
                ->assertDontSee('Microservice Architecture Essay');

            // A-03: Published assignment inside draft module shows hidden notice to instructor & stays hidden from student
            $hiddenAssignment = $this->makePublishedAssignment($draftModule, ['title' => 'Assignment In Draft Module']);
            $browser->loginAs($instructor)
                ->visit(route('instructor.courses.modules.index', $course))
                ->waitForText('Assignment In Draft Module')
                ->assertSee('Hidden — module draft');

            $browser->loginAs($student)
                ->visit(route('student.courses.assignments.show', [$course, $hiddenAssignment]))
                ->waitForText('404')
                ->assertSee('Page Not Found');
        });
    }

    /**
     * A-09, A-12, A-13: Roster filtering/search excludes non-enrolled & soft-deleted students, deletion lock rules, and locked edit fields.
     */
    public function test_a09_a12_a13_roster_filters_delete_locks_and_edit_constraints(): void
    {
        [$instructor, $course] = $this->makeInstructorWithClass();
        $module = Module::factory()->published()->create(['course_id' => $course->id]);

        $missingStudent = User::factory()->student()->active()->create(['name' => 'Student Missing']);
        $ontimeStudent = User::factory()->student()->active()->create(['name' => 'Student Ontime']);
        $lateStudent = User::factory()->student()->active()->create(['name' => 'Student Late']);
        $gradedStudent = User::factory()->student()->active()->create(['name' => 'Student Graded']);
        $deletedStudent = User::factory()->student()->active()->create(['name' => 'Student SoftDeleted']);
        $outsiderStudent = User::factory()->student()->active()->create(['name' => 'Student Outsider']);

        foreach ([$missingStudent, $ontimeStudent, $lateStudent, $gradedStudent, $deletedStudent] as $s) {
            $this->enroll($s, $course);
        }
        $deletedStudent->delete();

        // Assignment due in the past so missingStudent is Missing and late submission is detected
        $assignment = Assignment::factory()->published()->textOnly()->pastDue(2)->create([
            'module_id' => $module->id,
            'title' => 'Graded Architecture Task',
            'max_score' => 100,
        ]);

        $emptyAssignment = Assignment::factory()->published()->textOnly()->create([
            'module_id' => $module->id,
            'title' => 'Deletable Empty Assignment',
        ]);

        AssignmentSubmission::factory()->create([
            'assignment_id' => $assignment->id,
            'student_id' => $ontimeStudent->id,
            'submitted_at' => $assignment->due_at->copy()->subHour(),
        ]);
        AssignmentSubmission::factory()->create([
            'assignment_id' => $assignment->id,
            'student_id' => $lateStudent->id,
            'submitted_at' => $assignment->due_at->copy()->addHours(3),
        ]);
        AssignmentSubmission::factory()->graded(85, 'Solid work')->create([
            'assignment_id' => $assignment->id,
            'student_id' => $gradedStudent->id,
            'submitted_at' => $assignment->due_at->copy()->subHour(),
        ]);

        $this->browse(function (Browser $browser) use (
            $instructor,
            $course,
            $module,
            $assignment,
            $emptyAssignment
        ): void {
            // A-09: Roster counts, excluded deleted/outsider, status filters, and search
            $browser->loginAs($instructor)
                ->visit(route('instructor.courses.assignments.show', [$course, $assignment]))
                ->waitForText('All Students (4)')
                ->assertSee('Missing (1)')
                ->assertSee('Submitted · Ungraded (2)')
                ->assertSee('Graded (1)')
                ->assertSee('Student Missing')
                ->assertSee('Student Ontime')
                ->assertSee('Student Late')
                ->assertSee('Student Graded')
                ->assertDontSee('Student SoftDeleted')
                ->assertDontSee('Student Outsider')
                ->clickLink('Missing (1)')
                ->waitUntilMissingText('Student Graded')
                ->assertSee('Student Missing')
                ->clickLink('Graded (1)')
                ->waitUntilMissingText('Student Missing')
                ->assertSee('Student Graded')
                ->clickLink('All Students (4)')
                ->waitForText('Student Ontime')
                ->type('q', 'Student Late')
                ->keys('input[name="q"]', '{enter}')
                ->waitUntilMissingText('Student Ontime')
                ->assertSee('Student Late');

            // A-13: Edit assignment with existing submissions -> type locked, lowering max_score below 85 rejected, valid edit succeeds
            $browser->visit(route('instructor.courses.assignments.edit', [$course, $assignment]))
                ->waitForText('The submission type is locked to protect student work.')
                ->assertSee('Locked (submissions exist)')
                ->assertPresent('input[type="hidden"][name="submission_type"]');

            $browser->script("document.querySelector('#max_score').removeAttribute('min');");
            $browser->clear('#max_score')
                ->type('#max_score', '80')
                ->press('Save Changes')
                ->waitForText('cannot be set lower than 85');

            $browser->clear('#title')
                ->type('#title', 'Graded Architecture Task Revised')
                ->clear('#instructions')
                ->type('#instructions', 'Updated instructions exceeding ten chars.')
                ->clear('#max_score')
                ->type('#max_score', '95')
                ->press('Save Changes')
                ->waitForLocation('/instructor/courses/'.$course->id.'/assignments/'.$assignment->id)
                ->waitForText('Assignment updated successfully.');

            // A-12: Assignment with submissions has disabled Delete (Locked) & module delete button is disabled
            $browser->assertPresent('button[disabled][title*="cannot be deleted. Move it to draft instead."]');

            $browser->visit(route('instructor.courses.modules.index', $course))
                ->waitForText($module->title)
                ->assertPresent('button[disabled][title*="This module contains assignments with student submissions"]');

            // A-12: Empty assignment can be deleted via inline Alpine modal
            $browser->visit(route('instructor.courses.assignments.show', [$course, $emptyAssignment]))
                ->waitForText('Deletable Empty Assignment');
            $this->waitForAlpine($browser);

            $deleteFormSelector = 'form[action$="/assignments/'.$emptyAssignment->id.'"]';
            $browser->press('Delete')
                ->waitFor('[role="dialog"]')
                ->waitForText('Delete Assignment')
                ->click($deleteFormSelector.' button[type="submit"]')
                ->waitForLocation('/instructor/courses/'.$course->id.'/assignments')
                ->waitForText('Assignment deleted successfully.');

            $this->assertDatabaseMissing('assignments', ['id' => $emptyAssignment->id]);
        });
    }

    /**
     * A-17, A-18: Assignment instructions render escaped without XSS execution, and moving due date toggles Late status dynamically.
     */
    public function test_a17_a18_assignment_xss_escaping_and_due_date_shift_toggles_late_flag(): void
    {
        [$instructor, $course] = $this->makeInstructorWithClass();
        $student = User::factory()->student()->active()->create(['name' => 'Due Shift Student']);
        $this->enroll($student, $course);

        $module = Module::factory()->published()->create(['course_id' => $course->id]);
        $assignment = Assignment::factory()->published()->textOnly()->pastDue(2)->create([
            'module_id' => $module->id,
            'title' => 'XSS & Due Shift Assignment',
            'instructions' => '<script>window.__assignXss=1</script> Follow instructions carefully.',
        ]);

        AssignmentSubmission::factory()->create([
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'answer_text' => '<script>window.__answerXss=1</script> My safe escaped answer.',
            'submitted_at' => now()->subDay(),
        ]);

        $this->browse(function (Browser $browser) use ($instructor, $student, $course, $assignment): void {
            // A-17: Escaped XSS in student instructions and answer + no execution
            $browser->loginAs($student)
                ->visit(route('student.courses.assignments.show', [$course, $assignment]))
                ->waitForText('<script>window.__assignXss=1</script>')
                ->assertSee('<script>window.__answerXss=1</script>')
                ->assertSee('Late');

            $xssFlags = $browser->script('return [typeof window.__assignXss, typeof window.__answerXss];')[0];
            $this->assertSame(['undefined', 'undefined'], $xssFlags);

            // A-18: Instructor shifts due_at into the future -> Late badge disappears; shift back -> Late badge returns
            $browser->loginAs($instructor)
                ->visit(route('instructor.courses.assignments.edit', [$course, $assignment]))
                ->waitForText('Edit Assignment');
            $this->setDateTimeLocal($browser, '#due_at', now()->addDays(3));
            $browser->press('Save Changes')
                ->waitForLocation('/instructor/courses/'.$course->id.'/assignments/'.$assignment->id)
                ->waitForText('Assignment updated successfully.')
                ->assertDontSeeIn('tbody', 'Late');

            $browser->visit(route('instructor.courses.assignments.edit', [$course, $assignment]))
                ->waitForText('Edit Assignment');
            $this->setDateTimeLocal($browser, '#due_at', now()->subDays(2));
            $browser->press('Save Changes')
                ->waitForLocation('/instructor/courses/'.$course->id.'/assignments/'.$assignment->id)
                ->waitForText('Assignment updated successfully.')
                ->assertSeeIn('tbody', 'Late');
        });
    }
}
