<?php

namespace Tests\Browser;

use App\Enums\CourseLevel;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\InstructorProfile;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\BrowserTestHelpers;
use Tests\DuskTestCase;

class StudentCatalogEnrollmentTest extends DuskTestCase
{
    use BrowserTestHelpers;
    use DatabaseMigrations;

    /**
     * C-08: Catalog displays only published classes owned by active non-deleted instructors.
     */
    public function test_c08_student_catalog_shows_only_published_classes_of_active_instructors(): void
    {
        $student = User::factory()->student()->active()->create();
        $subject = Subject::factory()->create(['name' => 'Software Engineering']);

        $activeInstructor = User::factory()->instructor()->active()->create(['name' => 'Jane Active Instructor']);
        $suspendedInstructor = User::factory()->instructor()->suspended()->create(['name' => 'Sam Suspended']);
        $deletedInstructor = User::factory()->instructor()->active()->create(['name' => 'Dave Deleted']);

        Course::factory()->published()->level(CourseLevel::Intermediate)->create([
            'instructor_id' => $activeInstructor->id,
            'subject_id' => $subject->id,
            'title' => 'Visible Published Class',
            'description' => 'Learn reliable software engineering fundamentals step by step.',
        ]);

        Course::factory()->draft()->create([
            'instructor_id' => $activeInstructor->id,
            'subject_id' => $subject->id,
            'title' => 'Hidden Draft Class',
        ]);

        Course::factory()->archived()->create([
            'instructor_id' => $activeInstructor->id,
            'subject_id' => $subject->id,
            'title' => 'Hidden Archived Class',
        ]);

        Course::factory()->published()->create([
            'instructor_id' => $suspendedInstructor->id,
            'subject_id' => $subject->id,
            'title' => 'Hidden Suspended Instructor Class',
        ]);

        Course::factory()->published()->create([
            'instructor_id' => $deletedInstructor->id,
            'subject_id' => $subject->id,
            'title' => 'Hidden Deleted Instructor Class',
        ]);
        $deletedInstructor->delete();

        $this->browse(function (Browser $browser) use ($student): void {
            $browser->loginAs($student)
                ->visit(route('student.catalog.index'))
                ->waitForText('Visible Published Class')
                ->assertSee('Software Engineering')
                ->assertSee('Intermediate')
                ->assertSee('Jane Active Instructor')
                ->assertSee('Learn reliable software engineering')
                ->assertDontSee('Hidden Draft Class')
                ->assertDontSee('Hidden Archived Class')
                ->assertDontSee('Hidden Suspended Instructor Class')
                ->assertDontSee('Hidden Deleted Instructor Class');
        });
    }

    /**
     * C-09: Catalog search, subject and level filters, combined filtering, pagination (9/page), and empty state reset.
     */
    public function test_c09_student_catalog_search_filters_reset_pagination_and_empty_state(): void
    {
        $student = User::factory()->student()->active()->create();
        $instructor = User::factory()->instructor()->active()->create();
        $targetSubject = Subject::factory()->create(['name' => 'Data Science']);
        $otherSubject = Subject::factory()->create(['name' => 'Visual Arts']);

        for ($i = 1; $i <= 10; $i++) {
            Course::factory()->published()->level(CourseLevel::Intermediate)->create([
                'instructor_id' => $instructor->id,
                'subject_id' => $targetSubject->id,
                'title' => sprintf('Catalog Target Course %02d', $i),
                'created_at' => now()->subMinutes($i),
            ]);
        }

        Course::factory()->published()->level(CourseLevel::Beginner)->create([
            'instructor_id' => $instructor->id,
            'subject_id' => $otherSubject->id,
            'title' => 'Catalog Visual Beginner',
        ]);

        $this->browse(function (Browser $browser) use ($student, $targetSubject): void {
            $browser->loginAs($student)
                ->visit(route('student.catalog.index'))
                ->waitForText('Class Catalog')
                ->type('q', 'Catalog Target')
                ->select('#subject', (string) $targetSubject->id)
                ->select('#level', CourseLevel::Intermediate->value)
                ->press('Filter')
                ->waitForText('Catalog Target Course 01')
                ->assertDontSee('Catalog Visual Beginner')
                ->assertDontSee('Catalog Target Course 10');

            // Verify 9 cards on page 1, then navigate to page 2 keeping query filters
            $cardCountPage1 = $browser->script("return document.querySelectorAll('div.grid > div.group').length;")[0];
            $this->assertSame(9, $cardCountPage1);

            $browser->click('a[aria-label="Next &raquo;"]')
                ->waitForText('Catalog Target Course 10')
                ->assertQueryStringHas('q', 'Catalog Target')
                ->assertQueryStringHas('subject', (string) $targetSubject->id)
                ->assertQueryStringHas('level', CourseLevel::Intermediate->value);

            $cardCountPage2 = $browser->script("return document.querySelectorAll('div.grid > div.group').length;")[0];
            $this->assertSame(1, $cardCountPage2);

            // Empty state & reset link
            $browser->type('q', 'NoMatchingCourseTitleXYZ')
                ->press('Filter')
                ->waitForText('No classes match your search')
                ->clickLink('Reset all filters')
                ->waitForLocation('/student/catalog')
                ->waitForText('Catalog Visual Beginner');
        });
    }

    /**
     * C-10: Student views escaped description, enrolls with one click, and verifies catalog/My Classes/dashboard tracking.
     */
    public function test_c10_student_enrolls_with_escaped_description_and_tracks_enrollment(): void
    {
        $student = User::factory()->student()->active()->create();
        $instructor = User::factory()->instructor()->active()->create();
        InstructorProfile::create([
            'user_id' => $instructor->id,
            'expertise' => 'Backend Architecture',
            'bio' => 'Builds scalable web services.',
        ]);

        $course = Course::factory()->published()->create([
            'instructor_id' => $instructor->id,
            'title' => 'Safe Rendering & Enrollment Course',
            'description' => 'Introduction with literal <b>x</b> HTML tag in description exceeding twenty characters.',
        ]);

        $this->browse(function (Browser $browser) use ($student, $course): void {
            $browser->loginAs($student)
                ->visit(route('student.catalog.index'))
                ->waitForText($course->title)
                ->clickLink($course->title)
                ->waitForLocation('/student/catalog/'.$course->id)
                ->waitForText('Class Enrolment')
                ->assertSee('<b>x</b>');

            // Confirm <b> was NOT parsed into a DOM element
            $boldCount = $browser->script("return document.querySelectorAll('main b').length;")[0];
            $this->assertSame(0, $boldCount);

            $browser->press('Enroll Now (Instant)')
                ->waitForLocation('/student/courses/'.$course->id)
                ->waitForText("You are now enrolled in {$course->title}.")
                ->assertSee('Enrolled')
                ->assertSee('<b>x</b>');

            $this->assertSame(
                1,
                Enrollment::query()->where('course_id', $course->id)->where('student_id', $student->id)->count()
            );

            // Catalog detail redirects enrolled student & catalog card shows Enrolled badge
            $browser->visit(route('student.catalog.show', $course))
                ->waitForLocation('/student/courses/'.$course->id);

            $browser->visit(route('student.catalog.index'))
                ->waitForText($course->title)
                ->assertSee('Enrolled')
                ->visit(route('student.courses.index'))
                ->waitForText($course->title)
                ->visit(route('student.dashboard'))
                ->waitForText('Continue Learning')
                ->assertSee($course->title);
        });
    }

    /**
     * C-11: Student opening draft, archived, or suspended-instructor classes by URL gets a 404 page.
     */
    public function test_c11_student_gets_404_for_draft_archived_and_suspended_instructor_classes(): void
    {
        $student = User::factory()->student()->active()->create();
        $activeInstructor = User::factory()->instructor()->active()->create();
        $suspendedInstructor = User::factory()->instructor()->suspended()->create();

        $draftCourse = Course::factory()->draft()->create(['instructor_id' => $activeInstructor->id]);
        $archivedCourse = Course::factory()->archived()->create(['instructor_id' => $activeInstructor->id]);
        $suspendedCourse = Course::factory()->published()->create(['instructor_id' => $suspendedInstructor->id]);

        $this->browse(function (Browser $browser) use ($student, $draftCourse, $archivedCourse, $suspendedCourse): void {
            $browser->loginAs($student);

            foreach ([$draftCourse, $archivedCourse, $suspendedCourse] as $hiddenCourse) {
                $browser->visit(route('student.catalog.show', $hiddenCourse))
                    ->waitForText('404')
                    ->assertSee('Page Not Found');

                $browser->visit(route('student.courses.show', $hiddenCourse))
                    ->waitForText('404')
                    ->assertSee('Page Not Found');
            }
        });
    }
}
