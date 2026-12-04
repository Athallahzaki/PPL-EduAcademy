<?php

namespace Tests\Feature;

use App\Enums\ScholarshipApplicationStatus;
use App\Models\Scholarship;
use App\Models\ScholarshipApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * PBI-02: Student scholarship registration, requirement upload, and status tracking.
 */
class StudentScholarshipApplicationTest extends TestCase
{
    use RefreshDatabase;

    private function student(array $overrides = []): User
    {
        return User::factory()->student()->active()->create([
            'onboarded_at' => now(),
            'must_change_password' => false,
            ...$overrides,
        ]);
    }

    public function test_guest_is_redirected_to_login_when_accessing_student_scholarships(): void
    {
        $scholarship = Scholarship::factory()->published()->create();

        $this->get(route('student.scholarships.index'))->assertRedirect(route('login'));
        $this->get(route('student.scholarships.show', $scholarship))->assertRedirect(route('login'));
        $this->post(route('student.scholarships.applications.store', $scholarship), [])->assertRedirect(route('login'));
    }

    public function test_non_students_cannot_access_student_scholarship_routes(): void
    {
        $admin = User::factory()->admin()->create(['must_change_password' => false]);
        $instructor = User::factory()->instructor()->active()->create([
            'onboarded_at' => now(),
            'must_change_password' => false,
        ]);
        $scholarship = Scholarship::factory()->published()->create();

        $this->actingAs($admin)->get(route('student.scholarships.index'))->assertForbidden();
        $this->actingAs($instructor)->get(route('student.scholarships.index'))->assertForbidden();
        $this->actingAs($instructor)->post(route('student.scholarships.applications.store', $scholarship), [])->assertForbidden();
    }

    public function test_student_can_browse_and_filter_published_scholarships_only(): void
    {
        $student = $this->student();

        $open = Scholarship::factory()->published()->create([
            'title' => 'AI Talent Fellowship',
            'deadline' => now()->addDays(10)->toDateString(),
        ]);
        $closedPublished = Scholarship::factory()->published()->create([
            'title' => 'Expired Open Call',
            'deadline' => now()->subDays(2)->toDateString(),
        ]);
        $draft = Scholarship::factory()->draft()->create([
            'title' => 'Secret Draft Grant',
        ]);

        $this->actingAs($student)
            ->get(route('student.scholarships.index'))
            ->assertOk()
            ->assertSee($open->title)
            ->assertSee($closedPublished->title)
            ->assertDontSee($draft->title);

        $this->actingAs($student)
            ->get(route('student.scholarships.index', ['availability' => 'open']))
            ->assertOk()
            ->assertSee($open->title)
            ->assertDontSee($closedPublished->title);

        $this->actingAs($student)
            ->get(route('student.scholarships.show', $draft))
            ->assertNotFound();
    }

    public function test_student_can_submit_scholarship_application_with_requirement_file(): void
    {
        Storage::fake('local');
        $student = $this->student();
        $scholarship = Scholarship::factory()->published()->create([
            'title' => 'National Coding Grant',
        ]);

        $response = $this->actingAs($student)->post(
            route('student.scholarships.applications.store', $scholarship),
            [
                'document' => UploadedFile::fake()->create('requirements.pdf', 250, 'application/pdf'),
                'notes' => 'Attached transcript, ID card, and CV.',
            ]
        );

        $response->assertRedirect(route('student.scholarships.show', $scholarship))
            ->assertSessionHas('success');

        $application = ScholarshipApplication::query()
            ->where('scholarship_id', $scholarship->id)
            ->where('student_id', $student->id)
            ->firstOrFail();

        $this->assertSame(ScholarshipApplicationStatus::Pending, $application->status);
        $this->assertSame('Attached transcript, ID card, and CV.', $application->notes);
        Storage::disk('local')->assertExists($application->document_path);

        $this->actingAs($student)
            ->get(route('student.scholarships.index', ['tab' => 'applications']))
            ->assertOk()
            ->assertSee('National Coding Grant')
            ->assertSee('Pending');
    }

    public function test_application_validation_rejects_missing_or_unsupported_or_oversized_files(): void
    {
        Storage::fake('local');
        $student = $this->student();
        $scholarship = Scholarship::factory()->published()->create();

        $this->actingAs($student)
            ->from(route('student.scholarships.show', $scholarship))
            ->post(route('student.scholarships.applications.store', $scholarship), [
                'notes' => 'Missing file',
            ])
            ->assertRedirect(route('student.scholarships.show', $scholarship))
            ->assertSessionHasErrors('document');

        $this->actingAs($student)
            ->post(route('student.scholarships.applications.store', $scholarship), [
                'document' => UploadedFile::fake()->create('malware.exe', 100),
            ])
            ->assertSessionHasErrors('document');

        $this->actingAs($student)
            ->post(route('student.scholarships.applications.store', $scholarship), [
                'document' => UploadedFile::fake()->create('huge.pdf', 6000, 'application/pdf'),
            ])
            ->assertSessionHasErrors('document');
    }

    public function test_student_cannot_apply_twice_or_to_closed_scholarship(): void
    {
        Storage::fake('local');
        $student = $this->student();
        $open = Scholarship::factory()->published()->create();
        $closed = Scholarship::factory()->closed()->create();

        ScholarshipApplication::factory()->create([
            'scholarship_id' => $open->id,
            'student_id' => $student->id,
        ]);

        $this->actingAs($student)->post(
            route('student.scholarships.applications.store', $open),
            ['document' => UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf')]
        )->assertForbidden();

        $this->actingAs($student)->post(
            route('student.scholarships.applications.store', $closed),
            ['document' => UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf')]
        )->assertNotFound();
    }

    public function test_student_can_update_and_withdraw_pending_application(): void
    {
        Storage::fake('local');
        $student = $this->student();
        $scholarship = Scholarship::factory()->published()->create();

        $this->actingAs($student)->post(
            route('student.scholarships.applications.store', $scholarship),
            [
                'document' => UploadedFile::fake()->create('first.pdf', 100, 'application/pdf'),
                'notes' => 'Initial notes',
            ]
        );

        $application = ScholarshipApplication::firstOrFail();
        $oldPath = $application->document_path;

        // Replace document and update notes
        $this->actingAs($student)->put(
            route('student.scholarships.applications.update', $application),
            [
                'document' => UploadedFile::fake()->create('updated.pdf', 120, 'application/pdf'),
                'notes' => 'Updated notes',
            ]
        )->assertRedirect(route('student.scholarships.show', $scholarship));

        $application->refresh();
        $this->assertSame('Updated notes', $application->notes);
        $this->assertNotSame($oldPath, $application->document_path);
        Storage::disk('local')->assertMissing($oldPath);
        Storage::disk('local')->assertExists($application->document_path);

        $currentPath = $application->document_path;

        // Withdraw application
        $this->actingAs($student)->delete(
            route('student.scholarships.applications.destroy', $application)
        )->assertRedirect(route('student.scholarships.show', $scholarship));

        $this->assertDatabaseMissing('scholarship_applications', ['id' => $application->id]);
        Storage::disk('local')->assertMissing($currentPath);
    }

    public function test_student_cannot_edit_or_withdraw_validated_application(): void
    {
        Storage::fake('local');
        $student = $this->student();
        $scholarship = Scholarship::factory()->published()->create();
        $application = ScholarshipApplication::factory()->approved()->create([
            'scholarship_id' => $scholarship->id,
            'student_id' => $student->id,
        ]);

        $this->actingAs($student)->put(
            route('student.scholarships.applications.update', $application),
            ['notes' => 'Trying to edit after approval']
        )->assertForbidden();

        $this->actingAs($student)->delete(
            route('student.scholarships.applications.destroy', $application)
        )->assertForbidden();
    }

    public function test_student_can_download_own_document_but_cannot_download_others(): void
    {
        Storage::fake('local');
        $owner = $this->student();
        $other = $this->student();
        $scholarship = Scholarship::factory()->published()->create();

        Storage::disk('local')->put('scholarship-documents/owner-doc.pdf', '%PDF-1.4 test');

        $application = ScholarshipApplication::factory()->create([
            'scholarship_id' => $scholarship->id,
            'student_id' => $owner->id,
            'document_path' => 'scholarship-documents/owner-doc.pdf',
        ]);

        $this->actingAs($owner)
            ->get(route('student.scholarships.applications.document', $application))
            ->assertOk();

        $this->actingAs($other)
            ->get(route('student.scholarships.applications.document', $application))
            ->assertForbidden();
    }

    public function test_student_dashboard_displays_scholarship_application_status(): void
    {
        $student = $this->student();
        $scholarship = Scholarship::factory()->published()->create([
            'title' => 'Dashboard Tracked Grant',
        ]);

        ScholarshipApplication::factory()->approved()->create([
            'scholarship_id' => $scholarship->id,
            'student_id' => $student->id,
        ]);

        $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard Tracked Grant')
            ->assertSee('Approved');
    }
}
