<?php

namespace Tests\Browser;

use App\Models\Course;
use App\Models\CourseReview;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class CourseReviewTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_unenrolled_student_is_redirected_and_enrolled_student_sees_empty_reviews(): void
    {
        $student = User::factory()->student()->active()->create();
        $course = Course::factory()->published()->create();

        $this->browse(function (Browser $browser) use ($student, $course): void {
            $browser->loginAs($student)
                ->visit(route('student.courses.show', $course))
                ->waitForLocation('/student/catalog/'.$course->id)
                ->assertPathIs('/student/catalog/'.$course->id)
                ->assertMissing('section[aria-labelledby="course-reviews-heading"]');

            Enrollment::create([
                'course_id' => $course->id,
                'student_id' => $student->id,
            ]);

            $browser->visit(route('student.courses.show', $course))
                ->waitFor('section[aria-labelledby="course-reviews-heading"]')
                ->waitForText('0 reviews')
                ->assertSeeIn('section[aria-labelledby="course-reviews-heading"]', '0.0')
                ->assertSee('No reviews for this course yet.')
                ->assertVisible('section[aria-labelledby="course-reviews-heading"] form[action*="/courses/'.$course->id.'/reviews"]');
        });
    }

    public function test_student_can_create_update_and_delete_a_review_with_validation_and_unique_display(): void
    {
        $student = User::factory()->student()->active()->create();
        $otherStudent = User::factory()->student()->active()->create();
        $course = Course::factory()->published()->create();

        Enrollment::create(['course_id' => $course->id, 'student_id' => $student->id]);

        $initialComment = 'The lessons are clear and practical.';
        $updatedComment = 'The examples made the advanced topic easy to understand.';
        $longReview = str_repeat('LongReviewToken', 18);

        $this->browse(function (Browser $browser) use (
            $student,
            $otherStudent,
            $course,
            $initialComment,
            $updatedComment,
            $longReview,
        ): void {
            $reviewForm = 'section[aria-labelledby="course-reviews-heading"] form[action*="/courses/'.$course->id.'/reviews"]';
            $editForm = 'section[aria-labelledby="course-reviews-heading"] div[x-show="editing"] form';

            $browser->loginAs($student)
                ->visit(route('student.courses.show', $course))
                ->waitFor($reviewForm)
                ->script("document.querySelectorAll('input[name=\"rating\"]').forEach((input) => input.required = false);");

            $browser->press('Submit review')
                ->waitForText('The rating field is required.')
                ->assertSee('The rating field is required.');

            $browser->click('label:has(input[name="rating"][value="5"])')
                ->assertScript("return document.querySelector('input[name=\"rating\"][value=\"5\"]').checked", true)
                ->type('review', $initialComment)
                ->press('Submit review')
                ->waitForText('Your review')
                ->waitForText($initialComment)
                ->assertSeeIn('section[aria-labelledby="course-reviews-heading"] div[x-show="!editing"]', '5/5')
                ->assertSeeIn('section[aria-labelledby="course-reviews-heading"] div[x-show="!editing"]', $initialComment)
                ->assertScript(
                    'return document.body.innerText.split('.json_encode($initialComment, JSON_THROW_ON_ERROR).').length - 1',
                    1,
                )
                ->waitUntil('document.querySelector('.json_encode($editForm).').getClientRects().length === 0')
                ->assertScript(
                    'return document.querySelector('.json_encode($editForm).').getClientRects().length === 0',
                    true,
                );

            Enrollment::create(['course_id' => $course->id, 'student_id' => $otherStudent->id]);
            CourseReview::create([
                'course_id' => $course->id,
                'student_id' => $otherStudent->id,
                'rating' => 3,
                'review' => $longReview,
            ]);

            $browser->refresh()
                ->waitForText($longReview)
                ->assertVisible('section[aria-labelledby="course-reviews-heading"] article p.break-words')
                ->assertScript(
                    "(() => { const review = document.querySelector('section[aria-labelledby=\"course-reviews-heading\"] article p.break-words'); return !!review && review.classList.contains('break-words') && review.scrollWidth <= review.clientWidth + 1; })()",
                    true,
                )
                ->waitUntil('Boolean(window.Alpine)')
                ->click('section[aria-labelledby="course-reviews-heading"] button')
                ->waitForText('Edit your review')
                ->click('label:has(input[name="rating"][value="2"])')
                ->clear('review')
                ->type('review', $updatedComment)
                ->press('Save changes')
                ->waitForText($updatedComment)
                ->waitForText('2.5')
                ->assertSeeIn('section[aria-labelledby="course-reviews-heading"] div[x-show="!editing"]', '2/5')
                ->assertSeeIn('section[aria-labelledby="course-reviews-heading"] div[x-show="!editing"]', $updatedComment)
                ->assertSeeIn('section[aria-labelledby="course-reviews-heading"]', '2.5')
                ->assertSeeIn('section[aria-labelledby="course-reviews-heading"]', $longReview)
                ->assertDontSeeIn('section[aria-labelledby="course-reviews-heading"]', $initialComment);

            $browser->waitUntil('Boolean(window.Alpine)')
                ->press('Delete my review')
                ->waitFor('section[aria-labelledby="course-reviews-heading"] [role="dialog"]')
                ->waitForText('Delete this review?')
                ->press('Delete review')
                ->waitForText('Share your learning experience')
                ->waitForText('3.0')
                ->assertSeeIn('section[aria-labelledby="course-reviews-heading"]', '1 review')
                ->assertDontSeeIn('section[aria-labelledby="course-reviews-heading"]', $updatedComment)
                ->assertMissing('section[aria-labelledby="course-reviews-heading"] div[x-show="!editing"]')
                ->assertVisible($reviewForm);
        });
    }

    public function test_course_instructor_can_view_ratings_and_reviews_without_student_review_controls(): void
    {
        $instructor = User::factory()->instructor()->active()->create();
        $firstStudent = User::factory()->student()->active()->create();
        $secondStudent = User::factory()->student()->active()->create();
        $course = Course::factory()->published()->create(['instructor_id' => $instructor->id]);

        foreach ([$firstStudent, $secondStudent] as $student) {
            Enrollment::create(['course_id' => $course->id, 'student_id' => $student->id]);
        }

        CourseReview::create([
            'course_id' => $course->id,
            'student_id' => $firstStudent->id,
            'rating' => 5,
            'review' => 'Clear instructor explanations.',
        ]);
        CourseReview::create([
            'course_id' => $course->id,
            'student_id' => $secondStudent->id,
            'rating' => 3,
            'review' => 'Useful practice exercises.',
        ]);

        $this->browse(function (Browser $browser) use ($instructor, $course, $firstStudent, $secondStudent): void {
            $browser->loginAs($instructor)
                ->visit(route('instructor.courses.reviews.index', $course))
                ->waitForText('Student reviews')
                ->waitForText('Clear instructor explanations.')
                ->assertSee('Average rating:')
                ->assertSee('4.0/5')
                ->assertSee($firstStudent->name)
                ->assertSee($secondStudent->name)
                ->assertSee('Useful practice exercises.')
                ->assertDontSee('Submit review')
                ->assertMissing('input[name="rating"]');
        });
    }

    public function test_admin_can_moderate_and_delete_a_course_review(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->active()->create(['name' => 'Review Student']);
        $course = Course::factory()->published()->create(['title' => 'Moderated Course']);
        $review = CourseReview::create([
            'course_id' => $course->id,
            'student_id' => $student->id,
            'rating' => 1,
            'review' => 'Content that violates the course rules.',
        ]);

        $this->browse(function (Browser $browser) use ($admin, $course, $student): void {
            $browser->loginAs($admin)
                ->visit(route('admin.reviews.index'))
                ->waitForText('Review Moderation')
                ->waitForText('Content that violates the course rules.')
                ->assertSee($course->title)
                ->assertSee($student->name)
                ->assertSee('1/5')
                ->waitUntil('Boolean(window.Alpine)')
                ->press('Hapus')
                ->waitFor('div[role="dialog"]')
                ->waitForText('Delete this review?')
                ->press('Delete review')
                ->waitForText('There are no reviews to moderate yet.')
                ->assertDontSee('Content that violates the course rules.');
        });

        $this->assertDatabaseMissing('course_reviews', ['id' => $review->id]);
    }
}
