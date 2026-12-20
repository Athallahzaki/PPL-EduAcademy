<?php

namespace Tests\Browser;

use App\Enums\AccountStatus;
use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\BrowserTestHelpers;
use Tests\DuskTestCase;

class CourseVisibilityLifecycleTest extends DuskTestCase
{
    use BrowserTestHelpers;
    use DatabaseMigrations;

    /**
     * C-12: Suspending instructor hides class from catalog for non-enrolled students while enrolled student keeps My Classes access; reactivation restores catalog visibility.
     */
    public function test_c12_instructor_suspension_hides_catalog_entry_but_preserves_enrolled_access(): void
    {
        [$instructor, $course] = $this->makeInstructorWithClass([
            'title' => 'Visibility Lifecycle Class',
        ]);
        $enrolledStudent = User::factory()->student()->active()->create();
        $unenrolledStudent = User::factory()->student()->active()->create();
        $this->enroll($enrolledStudent, $course);

        $this->browse(function (Browser $browser) use ($instructor, $course, $enrolledStudent, $unenrolledStudent): void {
            // Suspend instructor
            $instructor->forceFill(['status' => AccountStatus::Suspended])->save();

            // Non-enrolled student cannot see it in catalog and gets 404 by URL
            $browser->loginAs($unenrolledStudent)
                ->visit(route('student.catalog.index'))
                ->waitForText('Class Catalog')
                ->assertDontSee('Visibility Lifecycle Class')
                ->visit(route('student.catalog.show', $course))
                ->waitForText('404')
                ->assertSee('Page Not Found');

            // Enrolled student keeps My Classes and class hub access
            $browser->loginAs($enrolledStudent)
                ->visit(route('student.courses.index'))
                ->waitForText('Visibility Lifecycle Class')
                ->visit(route('student.courses.show', $course))
                ->waitForText('Course Overview')
                ->assertSee('Visibility Lifecycle Class')
                ->assertSee('Instructor suspended');

            // Reactivate instructor -> visible in catalog again
            $instructor->forceFill(['status' => AccountStatus::Active])->save();

            $browser->loginAs($unenrolledStudent)
                ->visit(route('student.catalog.index'))
                ->waitForText('Visibility Lifecycle Class')
                ->visit(route('student.catalog.show', $course))
                ->waitForText('Enroll Now (Instant)');
        });
    }

    /**
     * C-14: Browser-level access denial returns 403 Forbidden for wrong owner/role and redirects guests to login.
     */
    public function test_c14_browser_level_access_denial_for_course_routes(): void
    {
        [$instructorA, $course] = $this->makeInstructorWithClass();
        $instructorB = User::factory()->instructor()->active()->create();
        $student = User::factory()->student()->active()->create();

        $this->browse(function (Browser $browser) use ($instructorB, $student, $course): void {
            // Another instructor -> 403 Forbidden on hub and edit
            $browser->loginAs($instructorB)
                ->visit(route('instructor.courses.show', $course))
                ->waitForText('403')
                ->assertSee('Forbidden')
                ->assertSeeLink('Return to Dashboard')
                ->visit(route('instructor.courses.edit', $course))
                ->waitForText('403')
                ->assertSee('Forbidden');

            // Student -> 403 Forbidden on instructor route
            $browser->loginAs($student)
                ->visit(route('instructor.courses.index'))
                ->waitForText('403')
                ->assertSee('Forbidden')
                ->assertSeeLink('Return to Dashboard');

            // Instructor -> 403 Forbidden on student route
            $browser->loginAs($instructorB)
                ->visit(route('student.catalog.index'))
                ->waitForText('403')
                ->assertSee('Forbidden');

            // Guest -> redirects to login, then after login lands on role dashboard
            $browser->driver->manage()->deleteAllCookies();
            $browser->visit(route('student.courses.show', $course))
                ->waitForLocation('/login')
                ->waitForText('Sign in to your account')
                ->type('#email', $student->email)
                ->type('#password', 'password')
                ->press('Sign in')
                ->waitForLocation('/student/dashboard')
                ->waitForText('Dashboard');
        });
    }
}
