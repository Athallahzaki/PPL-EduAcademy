<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseReview;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourseReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_view_submit_update_and_delete_a_review_safely(): void
    {
        $student = User::factory()->student()->active()->create();
        $course = Course::factory()->published()->create();
        Enrollment::create(['course_id' => $course->id, 'student_id' => $student->id]);

        $this->actingAs($student)
            ->get(route('student.courses.show', $course))
            ->assertOk()
            ->assertSee('0.0')
            ->assertSee('Share your learning experience')
            ->assertSee('No reviews for this course yet.');

        $this->actingAs($student)->from(route('student.courses.show', $course))
            ->post(route('student.courses.reviews.store', $course), [
                'rating' => 6,
                'review' => 'Rating tidak valid.',
            ])
            ->assertSessionHasErrors('rating');

        $this->actingAs($student)->post(route('student.courses.reviews.store', $course), [
            'rating' => 5,
            'review' => '<script>alert("xss")</script>Materi sangat jelas.',
            'student_id' => User::factory()->student()->create()->id,
        ])->assertRedirect(route('student.courses.show', $course));

        $review = CourseReview::query()->where('course_id', $course->id)->firstOrFail();
        $this->assertSame($student->id, $review->student_id);
        $this->assertSame(5, $review->rating);

        $this->actingAs($student)
            ->get(route('student.courses.show', $course))
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;Materi sangat jelas.', false)
            ->assertSee('role="dialog"', false)
            ->assertSee('Delete this review?')
            ->assertSee('Edit review')
            ->assertSee('x-show="editing"', false)
            ->assertDontSee('No reviews for this course yet.')
            ->assertDontSee('<script>alert("xss")</script>', false);

        $this->actingAs($student)->put(route('student.reviews.update', $review), [
            'rating' => 4,
            'review' => 'Materi jelas dan mudah diikuti.',
        ])->assertRedirect(route('student.courses.show', $course));

        $this->assertDatabaseHas('course_reviews', [
            'id' => $review->id,
            'rating' => 4,
            'review' => 'Materi jelas dan mudah diikuti.',
        ]);

        $this->actingAs($student)->delete(route('student.reviews.destroy', $review))
            ->assertRedirect(route('student.courses.show', $course));
        $this->assertDatabaseMissing('course_reviews', ['id' => $review->id]);

        $this->actingAs($student)->get(route('student.courses.show', $course))
            ->assertOk()
            ->assertSee('0.0')
            ->assertSee('No reviews for this course yet.');
    }

    public function test_students_must_be_enrolled_and_cannot_access_other_reviews_or_admin_moderation(): void
    {
        $student = User::factory()->student()->active()->create();
        $owner = User::factory()->student()->active()->create();
        $course = Course::factory()->published()->create();
        $review = CourseReview::create([
            'course_id' => $course->id,
            'student_id' => $owner->id,
            'rating' => 5,
            'review' => 'Ulasan pemilik.',
        ]);

        $this->actingAs($student)->post(route('student.courses.reviews.store', $course), [
            'rating' => 4,
            'review' => 'Tidak enrolled.',
        ])->assertForbidden();

        Enrollment::create(['course_id' => $course->id, 'student_id' => $student->id]);
        CourseReview::create([
            'course_id' => $course->id,
            'student_id' => $student->id,
            'rating' => 3,
            'review' => 'Ulasan milik siswa saat ini.',
        ]);

        $this->actingAs($student)->post(route('student.courses.reviews.store', $course), [
            'rating' => 4,
            'review' => 'Review duplicate.',
        ])->assertForbidden();

        $this->actingAs($student)->put(route('student.reviews.update', $review), [
            'rating' => 1,
            'review' => 'Mencoba mengubah ulasan orang lain.',
        ])->assertForbidden();

        $this->actingAs($student)->delete(route('student.reviews.destroy', $review))
            ->assertForbidden();

        $coursePage = $this->actingAs($student)->get(route('student.courses.show', $course));
        $coursePage->assertOk()
            ->assertSee('Ulasan pemilik.');
        $this->assertSame(1, $coursePage->viewData('reviews')->count());
        $this->assertSame($student->id, $coursePage->viewData('ownReview')->student_id);

        $this->actingAs($student)->get(route('admin.reviews.index'))->assertForbidden();
        $this->assertDatabaseHas('course_reviews', ['id' => $review->id, 'rating' => 5]);
    }

    public function test_student_review_list_hides_their_review_and_offers_show_more_for_long_lists(): void
    {
        $student = User::factory()->student()->active()->create();
        $course = Course::factory()->published()->create();
        Enrollment::create(['course_id' => $course->id, 'student_id' => $student->id]);
        CourseReview::create([
            'course_id' => $course->id,
            'student_id' => $student->id,
            'rating' => 5,
            'review' => 'My own review.',
        ]);

        foreach (range(1, 4) as $index) {
            $otherStudent = User::factory()->student()->active()->create();
            CourseReview::create([
                'course_id' => $course->id,
                'student_id' => $otherStudent->id,
                'rating' => 4,
                'review' => "Another student review {$index}.",
            ]);
        }

        $response = $this->actingAs($student)->get(route('student.courses.show', $course));

        $response->assertOk()
            ->assertSee('My own review.')
            ->assertSee('Show more reviews (1)')
            ->assertSee('Another student review 1.');
        $this->assertSame(4, $response->viewData('reviews')->count());
    }

    public function test_instructor_can_view_course_rating_and_reviews_but_cannot_submit_a_student_review(): void
    {
        $instructor = User::factory()->instructor()->active()->create();
        $student = User::factory()->student()->active()->create();
        $course = Course::factory()->published()->create(['instructor_id' => $instructor->id]);
        Enrollment::create(['course_id' => $course->id, 'student_id' => $student->id]);
        CourseReview::create([
            'course_id' => $course->id,
            'student_id' => $student->id,
            'rating' => 5,
            'review' => 'Penjelasan kelas sangat bermanfaat.',
        ]);

        $this->actingAs($instructor)
            ->get(route('instructor.courses.show', $course))
            ->assertOk()
            ->assertSee('5.0/5')
            ->assertSee('Penjelasan kelas sangat bermanfaat.');

        $this->actingAs($instructor)
            ->get(route('instructor.courses.reviews.index', $course))
            ->assertOk()
            ->assertSee($student->name)
            ->assertSee('Penjelasan kelas sangat bermanfaat.');

        $this->actingAs($instructor)->post(route('student.courses.reviews.store', $course), [
            'rating' => 5,
            'review' => 'Ulasan instruktur.',
        ])->assertForbidden();

        $otherInstructor = User::factory()->instructor()->active()->create();
        $this->actingAs($otherInstructor)
            ->get(route('instructor.courses.reviews.index', $course))
            ->assertForbidden();
    }

    public function test_admin_can_moderate_empty_and_populated_review_lists_and_delete_any_review(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->active()->create(['name' => 'Siswa Uji']);
        $instructor = User::factory()->instructor()->active()->create();
        $course = Course::factory()->published()->create([
            'instructor_id' => $instructor->id,
            'title' => 'Kelas Uji Moderasi',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.reviews.index'))
            ->assertOk()
            ->assertSee('There are no reviews to moderate yet.');

        $review = CourseReview::create([
            'course_id' => $course->id,
            'student_id' => $student->id,
            'rating' => 4,
            'review' => 'Perlu moderasi.',
        ]);
        $course->delete();
        $student->delete();

        $this->actingAs($admin)
            ->get(route('admin.reviews.index'))
            ->assertOk()
            ->assertSee('Kelas Uji Moderasi')
            ->assertSee('Siswa Uji')
            ->assertSee('Perlu moderasi.')
            ->assertSee('role="dialog"', false)
            ->assertSee('Delete this review?');

        $this->actingAs($admin)
            ->delete(route('admin.reviews.destroy', $review))
            ->assertRedirect(route('admin.reviews.index'));

        $this->assertDatabaseMissing('course_reviews', ['id' => $review->id]);
    }
}
