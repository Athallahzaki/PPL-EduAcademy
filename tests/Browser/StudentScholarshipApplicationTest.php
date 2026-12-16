<?php

namespace Tests\Browser;

use App\Enums\ScholarshipApplicationStatus;
use App\Models\Scholarship;
use App\Models\ScholarshipApplication;
use App\Models\User;
use Facebook\WebDriver\Remote\UselessFileDetector;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Storage;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * PBI-02 (Student): Laravel Dusk E2E browser tests for Student Scholarship Application flow.
 */
class StudentScholarshipApplicationTest extends DuskTestCase
{
    use DatabaseMigrations;

    /** @var list<string> */
    private array $temporaryLocalFiles = [];

    /** @var list<string> */
    private array $storedDocumentPaths = [];

    protected function tearDown(): void
    {
        foreach ($this->temporaryLocalFiles as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }

        foreach ($this->storedDocumentPaths as $path) {
            if (Storage::disk('local')->exists($path)) {
                Storage::disk('local')->delete($path);
            }
        }

        $this->temporaryLocalFiles = [];
        $this->storedDocumentPaths = [];

        parent::tearDown();
    }

    public function test_student_can_browse_validate_apply_update_and_withdraw_scholarship_application(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->active()->create([
            'email' => 'pbi02-student@example.test',
        ]);

        $openScholarship = Scholarship::factory()->published()->create([
            'admin_id' => $admin->id,
            'title' => 'AI Talent Fellowship 2026',
            'quota' => 25,
            'start_date' => now()->subDays(2)->toDateString(),
            'deadline' => now()->addDays(20)->toDateString(),
        ]);

        Scholarship::factory()->draft()->create([
            'admin_id' => $admin->id,
            'title' => 'Hidden Draft Scholarship',
        ]);

        $firstPdf = $this->createSamplePdf('pbi02-first.pdf');
        $updatedPdf = $this->createSamplePdf('pbi02-updated.pdf');

        $this->browse(function (Browser $browser) use ($student, $openScholarship, $firstPdf, $updatedPdf): void {
            $this->signIn($browser, $student, '/student/dashboard');

            // Browse published scholarships only
            $browser->assertSeeLink('Scholarships')
                ->clickLink('Scholarships')
                ->waitForLocation('/student/scholarships')
                ->waitForText('AI Talent Fellowship 2026')
                ->assertDontSee('Hidden Draft Scholarship')
                ->clickLink('View Details & Apply')
                ->waitForLocation('/student/scholarships/'.$openScholarship->id)
                ->waitForText('Apply for This Scholarship');

            // Verify server-side validation when document is missing
            $browser->script(
                "document.querySelector('#document').removeAttribute('required');".
                "document.querySelector('form[action$=\"/apply\"]').requestSubmit();"
            );

            $browser->waitForText('The requirement document field is required.')
                ->assertPathIs('/student/scholarships/'.$openScholarship->id);

            $this->assertDatabaseCount('scholarship_applications', 0);

            // Submit application with PDF requirement file & notes
            $this->attachFile($browser, '#document', $firstPdf);

            $browser->type('#notes', 'Attached my student ID, CV, and transcript.')
                ->press('Submit Application')
                ->waitForLocation('/student/scholarships/'.$openScholarship->id)
                ->waitForText('Scholarship application submitted successfully.')
                ->assertSeeIn('main', 'Pending')
                ->assertSeeIn('main', 'Attached my student ID, CV, and transcript.');

            $application = ScholarshipApplication::query()
                ->where('scholarship_id', $openScholarship->id)
                ->where('student_id', $student->id)
                ->firstOrFail();

            $firstStoredPath = $application->document_path;
            $this->storedDocumentPaths[] = $firstStoredPath;

            $this->assertSame(ScholarshipApplicationStatus::Pending, $application->status);
            $this->assertTrue(Storage::disk('local')->exists($firstStoredPath));

            // Update pending application (replace file and notes)
            $this->attachFile($browser, '#document', $updatedPdf);

            $browser->value('#notes', 'Updated notes with revised portfolio PDF.')
                ->press('Save Application Changes')
                ->waitForLocation('/student/scholarships/'.$openScholarship->id)
                ->waitForText('Scholarship application updated successfully.')
                ->assertSeeIn('main', 'Updated notes with revised portfolio PDF.');

            $application->refresh();
            $secondStoredPath = $application->document_path;
            $this->storedDocumentPaths[] = $secondStoredPath;

            $this->assertNotSame($firstStoredPath, $secondStoredPath);
            $this->assertFalse(Storage::disk('local')->exists($firstStoredPath));
            $this->assertTrue(Storage::disk('local')->exists($secondStoredPath));

            // Withdraw pending application with confirmation dialog
            $browser->press('Withdraw Application')
                ->waitForDialog()
                ->assertDialogOpened('Withdraw this scholarship application? Your uploaded file will be deleted.')
                ->acceptDialog()
                ->waitForLocation('/student/scholarships/'.$openScholarship->id)
                ->waitForText('Scholarship application withdrawn successfully.')
                ->waitForText('Apply for This Scholarship');

            $this->assertDatabaseMissing('scholarship_applications', ['id' => $application->id]);
            $this->assertFalse(Storage::disk('local')->exists($secondStoredPath));
        });
    }

    public function test_student_scholarship_portal_rejects_non_students_and_redirects_guests(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'rbac-student-portal-admin@example.test',
        ]);
        $instructor = User::factory()->instructor()->active()->create([
            'email' => 'rbac-student-portal-instructor@example.test',
        ]);

        foreach ([
            [$admin, '/admin/dashboard'],
            [$instructor, '/instructor/dashboard'],
        ] as [$user, $dashboard]) {
            $this->browse(function (Browser $browser) use ($user, $dashboard): void {
                $this->signIn($browser, $user, $dashboard);

                $browser->visit('/student/scholarships')
                    ->waitForText('403')
                    ->assertSee('Forbidden');
            });
        }

        $this->browse(function (Browser $browser): void {
            $browser->driver->manage()->deleteAllCookies();

            $browser->visit('/student/scholarships')
                ->waitForLocation('/login')
                ->waitForText('Sign in to your account')
                ->assertPathIs('/login');
        });
    }

    private function attachFile(Browser $browser, string $selector, string $path): void
    {
        $element = $browser->resolver->findOrFail($selector);
        $element->setFileDetector(new UselessFileDetector);
        $element->sendKeys($path);
    }

    private function createSamplePdf(string $filename): string
    {
        $path = storage_path('framework/testing/'.$filename);
        file_put_contents($path, $this->samplePdfBytes());
        $this->temporaryLocalFiles[] = $path;

        return $path;
    }

    private function samplePdfBytes(): string
    {
        return "%PDF-1.4\n1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj\n2 0 obj << /Type /Pages /Kids [] /Count 0 >> endobj\nxref\n0 3\n0000000000 65535 f \ntrailer << /Size 3 /Root 1 0 R >>\nstartxref\n109\n%%EOF\n";
    }

    private function signIn(Browser $browser, User $user, string $dashboardPath): void
    {
        $browser->driver->manage()->deleteAllCookies();

        $browser->visit('/login')
            ->waitForText('Sign in to your account')
            ->type('#email', $user->email)
            ->type('#password', 'password')
            ->press('Sign in')
            ->waitForLocation($dashboardPath)
            ->waitForText('Dashboard');
    }
}
