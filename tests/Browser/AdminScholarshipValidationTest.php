<?php

namespace Tests\Browser;

use App\Enums\ScholarshipApplicationStatus;
use App\Models\Scholarship;
use App\Models\ScholarshipApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Storage;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * PBI-02 (Admin): Laravel Dusk E2E browser tests for Admin Scholarship Validation & Status Tracking.
 */
class AdminScholarshipValidationTest extends DuskTestCase
{
    use DatabaseMigrations;

    /** @var list<string> */
    private array $storedDocumentPaths = [];

    protected function tearDown(): void
    {
        foreach ($this->storedDocumentPaths as $path) {
            if (Storage::disk('local')->exists($path)) {
                Storage::disk('local')->delete($path);
            }
        }

        $this->storedDocumentPaths = [];

        parent::tearDown();
    }

    public function test_admin_can_filter_approve_reject_and_enforce_quota_and_student_tracks_result(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'pbi02-admin@example.test',
        ]);
        $studentOne = User::factory()->student()->active()->create([
            'name' => 'Alice Applicant',
            'email' => 'alice-applicant@example.test',
        ]);
        $studentTwo = User::factory()->student()->active()->create([
            'name' => 'Bob Candidate',
            'email' => 'bob-candidate@example.test',
        ]);

        $scholarship = Scholarship::factory()->published()->create([
            'admin_id' => $admin->id,
            'title' => 'SDG 4 Tech Equality Grant',
            'quota' => 1,
        ]);

        $docOne = 'scholarship-documents/dusk-alice-'.bin2hex(random_bytes(4)).'.pdf';
        $docTwo = 'scholarship-documents/dusk-bob-'.bin2hex(random_bytes(4)).'.pdf';
        Storage::disk('local')->put($docOne, $this->samplePdfBytes());
        Storage::disk('local')->put($docTwo, $this->samplePdfBytes());
        $this->storedDocumentPaths[] = $docOne;
        $this->storedDocumentPaths[] = $docTwo;

        $appOne = ScholarshipApplication::factory()->pending()->create([
            'scholarship_id' => $scholarship->id,
            'student_id' => $studentOne->id,
            'document_path' => $docOne,
            'notes' => 'Alice complete requirement package.',
        ]);

        $appTwo = ScholarshipApplication::factory()->pending()->create([
            'scholarship_id' => $scholarship->id,
            'student_id' => $studentTwo->id,
            'document_path' => $docTwo,
            'notes' => 'Bob requirement package.',
        ]);

        $this->browse(function (Browser $browser) use ($admin, $studentOne, $scholarship, $appOne, $appTwo): void {
            $this->signIn($browser, $admin, '/admin/dashboard');

            $browser->assertSeeLink('Scholarship Validation')
                ->clickLink('Scholarship Validation')
                ->waitForLocation('/admin/scholarship-validations')
                ->waitForText('Alice Applicant')
                ->assertSee('Bob Candidate')
                ->type('#q', 'Alice')
                ->press('Filter')
                ->waitForText('Alice Applicant')
                ->assertDontSee('Bob Candidate')
                ->clickLink('Reset filters')
                ->waitForText('Bob Candidate');

            // Approve Alice's application (fills quota of 1)
            $browser->click('a[href$="/admin/scholarship-validations/'.$appOne->id.'"]')
                ->waitForLocation('/admin/scholarship-validations/'.$appOne->id)
                ->waitForText('Alice complete requirement package.')
                ->type('#admin_notes', 'All documents verified and approved.')
                ->click('button[name="status"][value="approved"]')
                ->waitForLocation('/admin/scholarship-validations/'.$appOne->id)
                ->waitForText('Application status updated to Approved.')
                ->assertSeeIn('main', 'Approved');

            $this->assertSame(ScholarshipApplicationStatus::Approved, $appOne->fresh()->status);

            // Attempt to approve Bob's application -> blocked by quota
            $browser->visit('/admin/scholarship-validations/'.$appTwo->id)
                ->waitForText('Bob requirement package.')
                ->click('button[name="status"][value="approved"]')
                ->waitForText('This scholarship has already reached its recipient quota.');

            $this->assertSame(ScholarshipApplicationStatus::Pending, $appTwo->fresh()->status);

            // Reject Bob's application with feedback
            $browser->value('#admin_notes', 'Recipient quota has been filled.')
                ->click('button[name="status"][value="rejected"]')
                ->waitForLocation('/admin/scholarship-validations/'.$appTwo->id)
                ->waitForText('Application status updated to Rejected.')
                ->assertSeeIn('main', 'Rejected');

            $this->assertSame(ScholarshipApplicationStatus::Rejected, $appTwo->fresh()->status);

            // Verify status chips on validation queue
            $browser->visit('/admin/scholarship-validations')
                ->clickLink('Approved')
                ->waitForText('Alice Applicant')
                ->assertDontSee('Bob Candidate')
                ->clickLink('Rejected')
                ->waitForText('Bob Candidate')
                ->assertDontSee('Alice Applicant');

            // Student tracks Approved status on Dashboard, My Applications tab, and detail page
            $this->signIn($browser, $studentOne, '/student/dashboard');

            $browser->waitForText('SDG 4 Tech Equality Grant')
                ->assertSeeIn('main', 'Approved')
                ->visit('/student/scholarships?tab=applications')
                ->waitForText('SDG 4 Tech Equality Grant')
                ->assertSeeIn('main', 'Approved')
                ->assertSeeIn('main', 'All documents verified and approved.')
                ->visit('/student/scholarships/'.$scholarship->id)
                ->waitForText('All documents verified and approved.')
                ->assertDontSee('Withdraw Application');
        });
    }

    public function test_admin_scholarship_validation_pages_reject_non_admins_and_redirect_guests(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->active()->create([
            'email' => 'rbac-admin-validation-student@example.test',
        ]);
        $instructor = User::factory()->instructor()->active()->create([
            'email' => 'rbac-admin-validation-instructor@example.test',
        ]);

        $scholarship = Scholarship::factory()->published()->create(['admin_id' => $admin->id]);
        $application = ScholarshipApplication::factory()->pending()->create([
            'scholarship_id' => $scholarship->id,
            'student_id' => $student->id,
        ]);

        foreach ([
            [$student, '/student/dashboard'],
            [$instructor, '/instructor/dashboard'],
        ] as [$user, $dashboard]) {
            $this->browse(function (Browser $browser) use ($user, $dashboard, $application): void {
                $this->signIn($browser, $user, $dashboard);

                foreach ([
                    '/admin/scholarship-validations',
                    '/admin/scholarship-validations/'.$application->id,
                ] as $path) {
                    $browser->visit($path)
                        ->waitForText('403')
                        ->assertSee('Forbidden');
                }
            });
        }

        $this->browse(function (Browser $browser): void {
            $browser->driver->manage()->deleteAllCookies();

            $browser->visit('/admin/scholarship-validations')
                ->waitForLocation('/login')
                ->waitForText('Sign in to your account')
                ->assertPathIs('/login');
        });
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
