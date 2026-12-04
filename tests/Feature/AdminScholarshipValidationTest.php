<?php

namespace Tests\Feature;

use App\Enums\ScholarshipApplicationStatus;
use App\Models\Scholarship;
use App\Models\ScholarshipApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * PBI-02: Admin scholarship application inspection and validation (approve/reject).
 */
class AdminScholarshipValidationTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create(['must_change_password' => false]);
    }

    private function student(array $overrides = []): User
    {
        return User::factory()->student()->active()->create([
            'onboarded_at' => now(),
            'must_change_password' => false,
            ...$overrides,
        ]);
    }

    public function test_non_admins_cannot_access_admin_scholarship_validations(): void
    {
        $student = $this->student();
        $instructor = User::factory()->instructor()->active()->create([
            'onboarded_at' => now(),
            'must_change_password' => false,
        ]);
        $application = ScholarshipApplication::factory()->create();

        $this->get(route('admin.scholarship-validations.index'))->assertRedirect(route('login'));

        $this->actingAs($student)->get(route('admin.scholarship-validations.index'))->assertForbidden();
        $this->actingAs($student)->get(route('admin.scholarship-validations.show', $application))->assertForbidden();
        $this->actingAs($student)->patch(route('admin.scholarship-validations.update', $application), ['status' => 'approved'])->assertForbidden();

        $this->actingAs($instructor)->get(route('admin.scholarship-validations.index'))->assertForbidden();
        $this->actingAs($instructor)->patch(route('admin.scholarship-validations.update', $application), ['status' => 'approved'])->assertForbidden();
    }

    public function test_admin_can_view_and_filter_validation_queue(): void
    {
        $admin = $this->admin();
        $alice = $this->student(['name' => 'Alice Applicant']);
        $bob = $this->student(['name' => 'Bob Candidate']);

        $programA = Scholarship::factory()->published()->create(['title' => 'AI Fellowship']);
        $programB = Scholarship::factory()->published()->create(['title' => 'Cloud Grant']);

        ScholarshipApplication::factory()->pending()->create([
            'scholarship_id' => $programA->id,
            'student_id' => $alice->id,
        ]);
        ScholarshipApplication::factory()->approved($admin)->create([
            'scholarship_id' => $programB->id,
            'student_id' => $bob->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.scholarship-validations.index'))
            ->assertOk()
            ->assertSee('Alice Applicant')
            ->assertSee('Bob Candidate')
            ->assertSee('Pending (1)', false)
            ->assertSee('Approved (1)', false);

        $this->actingAs($admin)
            ->get(route('admin.scholarship-validations.index', ['status' => 'pending']))
            ->assertOk()
            ->assertSee('Alice Applicant')
            ->assertDontSee('Bob Candidate');

        $this->actingAs($admin)
            ->get(route('admin.scholarship-validations.index', ['scholarship_id' => $programB->id]))
            ->assertOk()
            ->assertSee('Bob Candidate')
            ->assertDontSee('Alice Applicant');

        $this->actingAs($admin)
            ->get(route('admin.scholarship-validations.index', ['q' => 'Alice']))
            ->assertOk()
            ->assertSee('Alice Applicant')
            ->assertDontSee('Bob Candidate');
    }

    public function test_admin_can_inspect_and_download_applicant_document(): void
    {
        Storage::fake('local');
        $admin = $this->admin();
        $student = $this->student(['name' => 'Clara Student']);
        $scholarship = Scholarship::factory()->published()->create(['title' => 'Design Grant']);

        Storage::disk('local')->put('scholarship-documents/clara.pdf', '%PDF-1.4 clara');

        $application = ScholarshipApplication::factory()->pending()->create([
            'scholarship_id' => $scholarship->id,
            'student_id' => $student->id,
            'document_path' => 'scholarship-documents/clara.pdf',
            'notes' => 'Please review my portfolio PDF.',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.scholarship-validations.show', $application))
            ->assertOk()
            ->assertSee('Clara Student')
            ->assertSee('Design Grant')
            ->assertSee('Please review my portfolio PDF.');

        $this->actingAs($admin)
            ->get(route('admin.scholarship-validations.document', $application))
            ->assertOk();
    }

    public function test_admin_can_approve_and_reject_applications(): void
    {
        $admin = $this->admin();
        $scholarship = Scholarship::factory()->published()->create(['quota' => 5]);
        $app1 = ScholarshipApplication::factory()->pending()->create(['scholarship_id' => $scholarship->id]);
        $app2 = ScholarshipApplication::factory()->pending()->create(['scholarship_id' => $scholarship->id]);

        // Approve app1
        $this->actingAs($admin)
            ->patch(route('admin.scholarship-validations.update', $app1), [
                'status' => 'approved',
                'admin_notes' => 'Verified all documents.',
            ])
            ->assertRedirect(route('admin.scholarship-validations.show', $app1))
            ->assertSessionHas('success');

        $app1->refresh();
        $this->assertSame(ScholarshipApplicationStatus::Approved, $app1->status);
        $this->assertSame('Verified all documents.', $app1->admin_notes);
        $this->assertSame($admin->id, $app1->reviewed_by);
        $this->assertNotNull($app1->reviewed_at);

        // Reject app2
        $this->actingAs($admin)
            ->patch(route('admin.scholarship-validations.update', $app2), [
                'status' => 'rejected',
                'admin_notes' => 'Missing signed recommendation letter.',
            ])
            ->assertRedirect(route('admin.scholarship-validations.show', $app2))
            ->assertSessionHas('success');

        $app2->refresh();
        $this->assertSame(ScholarshipApplicationStatus::Rejected, $app2->status);
        $this->assertSame('Missing signed recommendation letter.', $app2->admin_notes);
    }

    public function test_admin_cannot_approve_beyond_scholarship_quota(): void
    {
        $admin = $this->admin();
        $scholarship = Scholarship::factory()->published()->create(['quota' => 1]);

        ScholarshipApplication::factory()->approved($admin)->create([
            'scholarship_id' => $scholarship->id,
        ]);

        $secondApplication = ScholarshipApplication::factory()->pending()->create([
            'scholarship_id' => $scholarship->id,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.scholarship-validations.show', $secondApplication))
            ->patch(route('admin.scholarship-validations.update', $secondApplication), [
                'status' => 'approved',
            ])
            ->assertRedirect(route('admin.scholarship-validations.show', $secondApplication))
            ->assertSessionHasErrors('status');

        $this->assertSame(ScholarshipApplicationStatus::Pending, $secondApplication->fresh()->status);
    }

    public function test_admin_validation_rejects_invalid_status_values(): void
    {
        $admin = $this->admin();
        $application = ScholarshipApplication::factory()->pending()->create();

        $this->actingAs($admin)
            ->patch(route('admin.scholarship-validations.update', $application), [
                'status' => 'pending',
            ])
            ->assertSessionHasErrors('status');
    }

    public function test_admin_dashboard_shows_pending_validation_count_and_pbi02_operational(): void
    {
        $admin = $this->admin();
        ScholarshipApplication::factory()->pending()->count(2)->create();

        $response = $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('PBI-02')
            ->assertSee('Scholarship Validation (2)');

        $this->assertSame(2, $response->viewData('pendingScholarshipApplications'));
    }
}
