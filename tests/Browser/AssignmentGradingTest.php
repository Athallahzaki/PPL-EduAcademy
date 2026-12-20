<?php

namespace Tests\Browser;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Module;
use App\Models\User;
use Facebook\WebDriver\Chrome\ChromeOptions;
use Facebook\WebDriver\Remote\DesiredCapabilities;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\BrowserTestHelpers;
use Tests\DuskTestCase;

class AssignmentGradingTest extends DuskTestCase
{
    use BrowserTestHelpers;
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();

        Browser::$waitSeconds = 8;
        $this->cleanDownloadsDirectory();
    }

    protected function tearDown(): void
    {
        $this->cleanDownloadsDirectory();
        $this->cleanTrackedFiles();

        parent::tearDown();
    }

    /**
     * Configure Chrome automatic downloads exclusively for this test class (§5.8).
     */
    protected function driver(): RemoteWebDriver
    {
        $downloadDir = $this->downloadDirectory();
        if (! is_dir($downloadDir)) {
            mkdir($downloadDir, 0755, true);
        }

        $options = (new ChromeOptions)
            ->addArguments(collect([
                '--window-size=1920,1080',
                '--disable-search-engine-choice-screen',
                '--disable-smooth-scrolling',
            ])->unless($this->hasHeadlessDisabled(), function (Collection $items) {
                return $items->merge([
                    '--disable-gpu',
                    '--headless=new',
                ]);
            })->all())
            ->setExperimentalOption('prefs', [
                'download.default_directory' => $downloadDir,
                'download.prompt_for_download' => false,
                'download.directory_upgrade' => true,
                'plugins.always_open_pdf_externally' => true,
            ]);

        return RemoteWebDriver::create(
            $_ENV['DUSK_DRIVER_URL'] ?? env('DUSK_DRIVER_URL') ?? 'http://localhost:9515',
            DesiredCapabilities::chrome()->setCapability(
                ChromeOptions::CAPABILITY,
                $options
            )
        );
    }

    /**
     * A-10, A-11: Instructor reviews escaped work, downloads file to Chrome download directory, validates/grades, regrades, and reopens submission via Alpine modal.
     */
    public function test_a10_a11_instructor_downloads_grades_regrades_and_reopens_submission(): void
    {
        [$instructor, $course] = $this->makeInstructorWithClass();
        $student = User::factory()->student()->active()->create(['name' => 'Alex Submission']);
        $this->enroll($student, $course);

        $module = Module::factory()->published()->create(['course_id' => $course->id]);
        $assignment = Assignment::factory()->published()->both()->create([
            'module_id' => $module->id,
            'title' => 'Grading Workflow Assignment',
            'max_score' => 100,
        ]);

        $pdfBytes = $this->samplePdfBytes();
        $storedPath = 'assignment-submissions/'.$assignment->id.'/dusk-grading-'.bin2hex(random_bytes(4)).'.pdf';
        Storage::disk('local')->put($storedPath, $pdfBytes);
        $this->trackStoredFile('local', $storedPath);

        $submission = AssignmentSubmission::factory()->create([
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'file_path' => $storedPath,
            'original_filename' => 'dusk-submission-report.pdf',
            'answer_text' => '<script>window.__gradeXss=1</script> Detailed analysis report.',
            'submitted_at' => now()->subHours(2),
        ]);

        $this->browse(function (Browser $browser) use ($instructor, $student, $course, $assignment, $submission, $pdfBytes): void {
            // Confirm instructor dashboard starts with Awaiting Grading = 1
            $browser->loginAs($instructor)
                ->visit(route('instructor.dashboard'))
                ->waitForText('AWAITING GRADING')
                ->assertSeeIn('main', '1');

            // A-10: Review submission, escaped text, download file
            $browser->visit(route('instructor.courses.assignments.submissions.show', [$course, $assignment, $submission]))
                ->waitForText('Submission Review')
                ->assertSee('<script>window.__gradeXss=1</script>')
                ->assertSee('dusk-submission-report.pdf');

            $gradeXss = $browser->script('return typeof window.__gradeXss;')[0];
            $this->assertSame('undefined', $gradeXss);

            // Download File and verify saved filename and size in downloads directory
            $browser->clickLink('Download File');
            $downloadedPath = $this->waitForDownloadedFile('dusk-submission-report.pdf');
            $this->assertSame(strlen($pdfBytes), filesize($downloadedPath));

            // Invalid scores (> max_score, negative)
            $browser->script("document.querySelector('form[action$=\"/grade\"]').setAttribute('novalidate', 'novalidate');");
            $browser->type('#score', '120')
                ->press('Submit Grade')
                ->waitForText('The score field must not be greater than 100.');

            $browser->script("document.querySelector('form[action$=\"/grade\"]').setAttribute('novalidate', 'novalidate');");
            $browser->clear('#score')
                ->type('#score', '-5')
                ->press('Submit Grade')
                ->waitForText('The score field must be at least 0.');

            // Valid grade -> roster shows Graded 88 / 100 & dashboard awaiting count drops to 0
            $browser->clear('#score')
                ->type('#score', '88')
                ->type('#feedback', 'Well structured solution.')
                ->press('Submit Grade')
                ->waitForLocation('/instructor/courses/'.$course->id.'/assignments/'.$assignment->id)
                ->waitForText('Submission graded successfully.')
                ->assertSee('Graded')
                ->assertSee('88');

            $browser->visit(route('instructor.dashboard'))
                ->waitForText('AWAITING GRADING')
                ->assertSeeIn('main', '0');

            // A-11: Student reloads and sees score, feedback, and locked state (no form)
            $browser->loginAs($student)
                ->visit(route('student.courses.assignments.show', [$course, $assignment]))
                ->waitForText('88 / 100')
                ->assertSee('Well structured solution.')
                ->assertSee('this submission is locked.')
                ->assertMissing('textarea[name="answer_text"]');

            // A-11: Instructor regrades -> updated score visible, then Reopen via Alpine modal -> grade cleared & student can resubmit
            $browser->loginAs($instructor)
                ->visit(route('instructor.courses.assignments.submissions.show', [$course, $assignment, $submission]))
                ->waitForText('Update Grade')
                ->clear('#score')
                ->type('#score', '94')
                ->clear('#feedback')
                ->type('#feedback', 'Updated grade after second review.')
                ->press('Save Updated Grade')
                ->waitForLocation('/instructor/courses/'.$course->id.'/assignments/'.$assignment->id)
                ->waitForText('Submission graded successfully.')
                ->assertSee('94');

            $browser->visit(route('instructor.courses.assignments.submissions.show', [$course, $assignment, $submission]))
                ->waitForText('Reopen Submission');
            $this->waitForAlpine($browser);

            $reopenFormSelector = 'form[action$="/submissions/'.$submission->id.'/reopen"]';
            $browser->press('Reopen Submission')
                ->waitFor('[role="dialog"]')
                ->waitForText('Reopen Submission?')
                ->click($reopenFormSelector.' button[type="submit"]')
                ->waitForText('Submission reopened. The student can now edit and resubmit their work.');

            $this->assertNull($submission->fresh()->graded_at);
            $this->assertNull($submission->fresh()->score);

            // Student can now edit and resubmit
            $browser->loginAs($student)
                ->visit(route('student.courses.assignments.show', [$course, $assignment]))
                ->waitForText('Resubmit Your Work')
                ->clear('#answer_text')
                ->type('#answer_text', 'Revised after instructor reopened.')
                ->press('Save Resubmission')
                ->waitForText('Your submission has been saved.')
                ->assertSee('Revised after instructor reopened.');
        });
    }

    /**
     * A-16: Unauthorized access to submissions, downloads, non-enrolled students, and draft assignments returns 403/404 with no file leak.
     */
    public function test_a16_assignment_and_submission_authorization_boundaries(): void
    {
        [$instructor, $course] = $this->makeInstructorWithClass();
        $otherInstructor = User::factory()->instructor()->active()->create();
        $admin = User::factory()->admin()->create();
        $enrolledStudent = User::factory()->student()->active()->create();
        $otherEnrolledStudent = User::factory()->student()->active()->create();
        $outsiderStudent = User::factory()->student()->active()->create();

        $this->enroll($enrolledStudent, $course);
        $this->enroll($otherEnrolledStudent, $course);

        $module = Module::factory()->published()->create(['course_id' => $course->id]);
        $publishedAssignment = $this->makePublishedAssignment($module);
        $draftAssignment = Assignment::factory()->create(['module_id' => $module->id, 'is_published' => false]);

        $storedPath = 'assignment-submissions/'.$publishedAssignment->id.'/secret-'.bin2hex(random_bytes(4)).'.pdf';
        Storage::disk('local')->put($storedPath, $this->samplePdfBytes());
        $this->trackStoredFile('local', $storedPath);

        $submission = AssignmentSubmission::factory()->create([
            'assignment_id' => $publishedAssignment->id,
            'student_id' => $enrolledStudent->id,
            'file_path' => $storedPath,
            'original_filename' => 'secret-work.pdf',
        ]);

        $this->browse(function (Browser $browser) use (
            $otherInstructor,
            $admin,
            $enrolledStudent,
            $otherEnrolledStudent,
            $outsiderStudent,
            $course,
            $publishedAssignment,
            $draftAssignment,
            $submission
        ): void {
            // Admin & other instructor -> 403 on review & download
            foreach ([$admin, $otherInstructor] as $unauthorized) {
                $browser->loginAs($unauthorized)
                    ->visit(route('instructor.courses.assignments.submissions.show', [$course, $publishedAssignment, $submission]))
                    ->waitForText('403')
                    ->assertSee('Forbidden')
                    ->visit(route('instructor.courses.assignments.submissions.download', [$course, $publishedAssignment, $submission]))
                    ->waitForText('403')
                    ->assertSee('Forbidden');
            }

            // Another student -> 403 on instructor submission routes
            $browser->loginAs($otherEnrolledStudent)
                ->visit(route('instructor.courses.assignments.submissions.show', [$course, $publishedAssignment, $submission]))
                ->waitForText('403')
                ->visit(route('instructor.courses.assignments.submissions.download', [$course, $publishedAssignment, $submission]))
                ->waitForText('403');

            // Non-enrolled student -> 404 on published assignment URL (CoursePolicy/AssignmentPolicy hides non-accessible assignment as 404)
            $browser->loginAs($outsiderStudent)
                ->visit(route('student.courses.assignments.show', [$course, $publishedAssignment]))
                ->waitForText('404')
                ->assertSee('Page Not Found');

            // Enrolled student -> 404 on draft assignment URL
            $browser->loginAs($enrolledStudent)
                ->visit(route('student.courses.assignments.show', [$course, $draftAssignment]))
                ->waitForText('404')
                ->assertSee('Page Not Found');
        });

        $this->assertEmpty(glob($this->downloadDirectory().DIRECTORY_SEPARATOR.'*'));
    }

    private function downloadDirectory(): string
    {
        return base_path('tests'.DIRECTORY_SEPARATOR.'Browser'.DIRECTORY_SEPARATOR.'downloads');
    }

    private function cleanDownloadsDirectory(): void
    {
        $dir = $this->downloadDirectory();
        if (! is_dir($dir)) {
            return;
        }

        foreach (glob($dir.DIRECTORY_SEPARATOR.'*') ?: [] as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
    }

    private function waitForDownloadedFile(string $filename): string
    {
        $target = $this->downloadDirectory().DIRECTORY_SEPARATOR.$filename;
        $deadline = microtime(true) + 8;

        while (microtime(true) < $deadline) {
            clearstatcache(true, $target);
            if (is_file($target) && filesize($target) > 0) {
                return $target;
            }
            usleep(100000);
        }

        $this->fail("Timed out waiting for downloaded file [{$filename}] in {$this->downloadDirectory()}");
    }
}
