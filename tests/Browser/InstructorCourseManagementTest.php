<?php

namespace Tests\Browser;

use App\Enums\AccountStatus;
use App\Enums\CourseLevel;
use App\Enums\CourseStatus;
use App\Models\Course;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Storage;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\BrowserTestHelpers;
use Tests\DuskTestCase;

class InstructorCourseManagementTest extends DuskTestCase
{
    use BrowserTestHelpers;
    use DatabaseMigrations;

    /**
     * C-01, C-03, C-04: Instructor creates a draft class with live char counter and banner preview, edits details, replaces banner, and removes banner.
     */
    public function test_c01_c03_c04_instructor_creates_updates_and_manages_class_banner(): void
    {
        $instructor = User::factory()->instructor()->active()->create();
        $subject = Subject::factory()->create(['name' => 'Computer Science']);
        $firstBanner = $this->createSamplePng('banner-first.png');
        $secondBanner = $this->createSamplePng('banner-second.png');

        $this->browse(function (Browser $browser) use ($instructor, $subject, $firstBanner, $secondBanner): void {
            // C-01 & C-03: Create Class with live description counter and banner preview
            $browser->loginAs($instructor)
                ->visit(route('instructor.courses.index'))
                ->waitForText('My Classes')
                ->clickLink('Create Class')
                ->waitForLocation('/instructor/courses/create');

            $this->waitForAlpine($browser);

            $description = 'Comprehensive guide to modern distributed systems and automated testing.';
            $browser->type('#title', 'Distributed Systems 101')
                ->select('#subject_id', (string) $subject->id)
                ->select('#level', CourseLevel::Beginner->value)
                ->type('#description', $description)
                ->waitForText(strlen($description).' / 5000 characters');

            $this->attachFile($browser, '#banner', $firstBanner);
            $browser->waitFor('img[alt="Banner Preview"]')
                ->press('Create Class (Draft)')
                ->waitForText('Class created as a draft. Publish it when you are ready.')
                ->assertSee('Distributed Systems 101')
                ->assertSee('Draft')
                ->assertPresent('img[src*="/storage/course-banners/"]');

            $course = Course::query()->where('title', 'Distributed Systems 101')->firstOrFail();
            $this->assertSame(CourseStatus::Draft, $course->status);
            $this->assertSame($instructor->id, $course->instructor_id);
            $this->assertNotNull($course->banner_path);
            $this->trackStoredFile('public', $course->banner_path);
            $this->assertTrue(Storage::disk('public')->exists($course->banner_path));

            $firstStoredBanner = $course->banner_path;

            // C-04: Edit details & replace banner
            $browser->clickLink('Edit')
                ->waitForLocation('/instructor/courses/'.$course->id.'/edit')
                ->waitForText('Edit Class Details')
                ->clear('#title')
                ->type('#title', 'Distributed Systems Advanced')
                ->select('#level', CourseLevel::Intermediate->value);

            $this->waitForAlpine($browser);
            $this->attachFile($browser, '#banner', $secondBanner);
            $browser->waitFor('img[alt="Banner Preview"]')
                ->press('Save Changes')
                ->waitForLocation('/instructor/courses/'.$course->id)
                ->waitForText('Class details updated successfully.')
                ->assertSee('Distributed Systems Advanced')
                ->assertSee('Intermediate')
                ->assertSee('Draft')
                ->assertPresent('img[src*="/storage/course-banners/"]');

            $course->refresh();
            $secondStoredBanner = $course->banner_path;
            $this->trackStoredFile('public', $secondStoredBanner);

            $this->assertNotSame($firstStoredBanner, $secondStoredBanner);
            $this->assertFalse(Storage::disk('public')->exists($firstStoredBanner));
            $this->assertTrue(Storage::disk('public')->exists($secondStoredBanner));

            // C-04: Edit again and remove banner
            $browser->clickLink('Edit')
                ->waitForLocation('/instructor/courses/'.$course->id.'/edit');

            $this->waitForAlpine($browser);
            $browser->press('Remove current banner')
                ->waitForText('No banner selected')
                ->press('Save Changes')
                ->waitForLocation('/instructor/courses/'.$course->id)
                ->waitForText('Class details updated successfully.')
                ->assertMissing('img[src*="/storage/course-banners/"]');

            $course->refresh();
            $this->assertNull($course->banner_path);
            $this->assertFalse(Storage::disk('public')->exists($secondStoredBanner));
        });
    }

    /**
     * C-02: Create class form rejects empty required fields, short description, disallowed banner MIME types, and oversized banner.
     */
    public function test_c02_instructor_create_class_validation_and_banner_rejection(): void
    {
        $instructor = User::factory()->instructor()->active()->create();
        $subject = Subject::factory()->create();
        $gifFile = $this->createDisallowedFile('gif');
        $svgFile = $this->createDisallowedFile('svg');
        $oversizePng = $this->createOversizePng();

        $this->browse(function (Browser $browser) use ($instructor, $subject, $gifFile, $svgFile, $oversizePng): void {
            $browser->loginAs($instructor)
                ->visit(route('instructor.courses.create'))
                ->waitForText('Create Class');

            // Empty required fields (strip browser native required attributes)
            $browser->script("document.querySelectorAll('[required]').forEach(el => el.removeAttribute('required'));");
            $browser->press('Create Class (Draft)')
                ->waitForText('The title field is required.')
                ->assertSee('The description field is required.')
                ->assertSee('The subject id field is required.');

            // Too-short description preserves typed title
            $browser->type('#title', 'Preserved Course Title')
                ->select('#subject_id', (string) $subject->id)
                ->select('#level', CourseLevel::Beginner->value)
                ->type('#description', 'Too short')
                ->press('Create Class (Draft)')
                ->waitForText('The description field must be at least 20 characters.')
                ->assertInputValue('#title', 'Preserved Course Title');

            // Disallowed GIF and SVG banners
            foreach ([$gifFile, $svgFile] as $badBanner) {
                $browser->visit(route('instructor.courses.create'))
                    ->waitForText('Create Class')
                    ->type('#title', 'Preserved Course Title')
                    ->select('#subject_id', (string) $subject->id)
                    ->select('#level', CourseLevel::Beginner->value)
                    ->type('#description', 'Valid long course description exceeding twenty characters.');
                $this->attachFile($browser, '#banner', $badBanner);
                $browser->press('Create Class (Draft)')
                    ->waitUntil("document.body.innerText.includes('The banner field must be an image.') || document.body.innerText.includes('The banner field must be a file of type:') || document.body.innerText.includes('The banner field must have one of the following extensions:')");
            }

            // Oversized 2.5 MB PNG banner: Laravel validates max:2048 when CLI upload/post limits allow it;
            // otherwise PHP rejects the upload (UPLOAD_ERR_INI_SIZE -> "The banner failed to upload.") or returns 413.
            $browser->visit(route('instructor.courses.create'))
                ->waitForText('Create Class')
                ->type('#title', 'Preserved Course Title')
                ->select('#subject_id', (string) $subject->id)
                ->select('#level', CourseLevel::Beginner->value)
                ->type('#description', 'Valid long course description exceeding twenty characters.');
            $this->attachFile($browser, '#banner', $oversizePng);
            $browser->press('Create Class (Draft)');

            if ($this->hasSufficientUploadLimits()) {
                $browser->waitForText('The banner field must not be greater than 2048 kilobytes.');
            } else {
                $browser->waitUntil("document.body.innerText.includes('The banner failed to upload.') || document.body.innerText.includes('413 Content Too Large') || document.body.innerText.includes('2048 kilobytes')");
            }
        });

        $this->assertDatabaseCount('courses', 0);
        $this->assertEmpty(Storage::disk('public')->files('course-banners'));
    }

    /**
     * C-05, C-06: Instructor publishes, dismisses and accepts archive dialog, republishes, reverts to draft, verifies locked draft revert & delete rules.
     */
    public function test_c05_c06_instructor_class_status_transitions_and_delete_rules(): void
    {
        $instructor = User::factory()->instructor()->active()->create();
        $subject = Subject::factory()->create();
        $student = User::factory()->student()->active()->create();

        $course = Course::factory()->draft()->create([
            'instructor_id' => $instructor->id,
            'subject_id' => $subject->id,
            'title' => 'Lifecycle Class',
        ]);

        $bannerPath = 'course-banners/dusk-delete-'.bin2hex(random_bytes(4)).'.png';
        Storage::disk('public')->put($bannerPath, $this->samplePngBytes());
        $this->trackStoredFile('public', $bannerPath);

        $deletableDraft = Course::factory()->draft()->create([
            'instructor_id' => $instructor->id,
            'subject_id' => $subject->id,
            'title' => 'Draft To Delete',
            'banner_path' => $bannerPath,
        ]);

        $this->browse(function (Browser $browser) use ($instructor, $course, $deletableDraft, $student): void {
            // C-05: Publish -> Archive (dismiss then accept) -> Republish -> Move to Draft
            $browser->loginAs($instructor)
                ->visit(route('instructor.courses.show', $course))
                ->waitForText('Lifecycle Class')
                ->assertSee('Draft')
                ->press('Publish Class')
                ->waitForText('Class status changed to Published.')
                ->assertSee('Published')
                ->assertDontSee('Delete'); // C-06: Published class hides Delete control

            // Dismiss Archive native confirm -> stays Published
            $browser->press('Archive')
                ->waitForDialog()
                ->assertDialogOpened('Archive this class? No new students can enroll, but enrolled students retain access.')
                ->dismissDialog();

            $this->assertSame(CourseStatus::Published, $course->fresh()->status);

            // Accept Archive native confirm
            $browser->press('Archive')
                ->waitForDialog()
                ->acceptDialog()
                ->waitForText('Class status changed to Archived.')
                ->assertSee('Archived')
                ->assertDontSee('Delete');

            // Republish and revert to Draft while 0 enrollments
            $browser->press('Republish Class')
                ->waitForText('Class status changed to Published.')
                ->press('Move to Draft')
                ->waitForText('Class status changed to Draft.')
                ->assertSee('Draft');

            // Re-publish, enroll student -> Move to Draft disabled and Delete absent
            $browser->press('Publish Class')
                ->waitForText('Class status changed to Published.');

            $this->enroll($student, $course);

            $browser->refresh()
                ->waitFor('button[disabled][title="Students are enrolled; cannot revert to draft"]')
                ->assertDontSee('Delete');

            // C-06: Delete draft class with 0 enrollments and verify soft delete + banner removal
            $browser->visit(route('instructor.courses.show', $deletableDraft))
                ->waitForText('Draft To Delete')
                ->press('Delete')
                ->waitForDialog()
                ->assertDialogOpened('Delete this draft class permanently?')
                ->acceptDialog()
                ->waitForLocation('/instructor/courses')
                ->waitForText('Class deleted successfully.')
                ->assertDontSee('Draft To Delete');

            $deleted = Course::withTrashed()->findOrFail($deletableDraft->id);
            $this->assertTrue($deleted->trashed());
            $this->assertNull($deleted->banner_path);
        });

        $this->assertFalse(Storage::disk('public')->exists($bannerPath));
    }

    /**
     * C-07: Instructor My Classes supports status filter chips, search, pagination keeping filters, and empty state.
     */
    public function test_c07_instructor_my_classes_filters_search_pagination_and_empty_state(): void
    {
        $instructor = User::factory()->instructor()->active()->create();
        $subject = Subject::factory()->create();

        for ($i = 1; $i <= 11; $i++) {
            Course::factory()->published()->create([
                'instructor_id' => $instructor->id,
                'subject_id' => $subject->id,
                'title' => sprintf('Filterable Course %02d', $i),
                'updated_at' => now()->subMinutes($i),
            ]);
        }

        Course::factory()->draft()->create([
            'instructor_id' => $instructor->id,
            'subject_id' => $subject->id,
            'title' => 'Unique Draft Course',
        ]);

        Course::factory()->archived()->create([
            'instructor_id' => $instructor->id,
            'subject_id' => $subject->id,
            'title' => 'Unique Archived Course',
        ]);

        $this->browse(function (Browser $browser) use ($instructor): void {
            $browser->loginAs($instructor)
                ->visit(route('instructor.courses.index'))
                ->waitForText('My Classes')
                ->clickLink('Draft')
                ->waitForText('Unique Draft Course')
                ->assertDontSee('Unique Archived Course')
                ->clickLink('Archived')
                ->waitForText('Unique Archived Course')
                ->assertDontSee('Unique Draft Course')
                ->clickLink('Published')
                ->waitForText('Filterable Course 01');

            // Search preserves filter across pagination (11 published -> 10 on page 1, 1 on page 2)
            $browser->type('#q', 'Filterable Course')
                ->press('Filter')
                ->waitForText('Filterable Course 01')
                ->assertDontSee('Filterable Course 11')
                ->click('a[aria-label="Next &raquo;"]')
                ->waitForText('Filterable Course 11')
                ->assertQueryStringHas('status', 'published')
                ->assertQueryStringHas('q', 'Filterable Course');

            // Empty state
            $browser->visit(route('instructor.courses.index'))
                ->type('#q', 'NonExistentCourseXYZ')
                ->press('Filter')
                ->waitForText('No classes found.')
                ->assertSee('Create your first class');
        });
    }

    /**
     * C-13, C-15, C-16: Enrolled students tab with suspended badge, role dashboards/tabs navigation, and all subjects/levels selectable.
     */
    public function test_c13_c15_c16_instructor_students_roster_dashboards_navigation_and_selects(): void
    {
        $subjects = [
            Subject::factory()->create(['name' => 'Alpha Engineering']),
            Subject::factory()->create(['name' => 'Beta Design']),
        ];

        $instructor = User::factory()->instructor()->active()->create();
        $course = Course::factory()->published()->create([
            'instructor_id' => $instructor->id,
            'subject_id' => $subjects[0]->id,
            'title' => 'Roster & Hub Verification Class',
        ]);

        $activeStudent = User::factory()->student()->active()->create([
            'name' => 'Active Learner',
            'email' => 'active-learner@example.test',
        ]);
        $suspendedStudent = User::factory()->student()->suspended()->create([
            'name' => 'Suspended Learner',
            'email' => 'suspended-learner@example.test',
        ]);

        $this->enroll($activeStudent, $course);
        $this->enroll($suspendedStudent, $course);

        $this->browse(function (Browser $browser) use ($instructor, $course, $activeStudent, $suspendedStudent, $subjects): void {
            // C-15: Instructor dashboard stat cards (styled uppercase via CSS) & sidebar link
            $browser->loginAs($instructor)
                ->visit(route('instructor.dashboard'))
                ->waitForText('PUBLISHED CLASSES')
                ->assertSeeIn('main', 'PUBLISHED CLASSES')
                ->assertSeeIn('main', 'DRAFT CLASSES')
                ->assertSeeIn('main', 'TOTAL STUDENTS ENROLLED')
                ->click('aside a[href$="/instructor/courses"]')
                ->waitForLocation('/instructor/courses');

            // C-15: Instructor hub tabs
            $browser->visit(route('instructor.courses.show', $course))
                ->waitForText('About this Class')
                ->assertSee('Overview')
                ->assertSee('Students')
                ->assertSee('Modules')
                ->assertSee('Assignments')
                ->assertSee('Reviews')
                ->assertSee('Sesi Live');

            // C-13: Instructor Students tab + suspended badge + search
            $browser->clickLink('Students')
                ->waitForLocation('/instructor/courses/'.$course->id.'/students')
                ->waitForText($activeStudent->name)
                ->assertSee($activeStudent->email)
                ->assertSee($suspendedStudent->name)
                ->assertSee('Suspended')
                ->type('#q', 'Suspended')
                ->press('Search')
                ->waitUntil("window.location.search.includes('q=Suspended')")
                ->waitUntilMissingText('Active Learner')
                ->assertSee('Suspended Learner');

            // C-16: All factory subjects and 3 levels selectable in create class form
            $browser->visit(route('instructor.courses.create'))
                ->waitFor('#subject_id');

            foreach ($subjects as $subject) {
                $browser->select('#subject_id', (string) $subject->id)
                    ->assertSelected('#subject_id', (string) $subject->id);
            }

            foreach (CourseLevel::cases() as $level) {
                $browser->select('#level', $level->value)
                    ->assertSelected('#level', $level->value);
            }

            // C-15 & C-16: Student dashboard Continue learning cards, hub tabs, and catalog selects
            $browser->loginAs($activeStudent)
                ->visit(route('student.dashboard'))
                ->waitForText('Continue Learning')
                ->assertSee('Roster & Hub Verification Class')
                ->visit(route('student.courses.show', $course))
                ->waitForText('Course Overview')
                ->assertSee('Overview')
                ->assertSee('Content')
                ->assertSee('Assignments')
                ->assertSee('Sesi Live')
                ->visit(route('student.catalog.index'))
                ->waitFor('#subject');

            foreach ($subjects as $subject) {
                $browser->select('#subject', (string) $subject->id)
                    ->assertSelected('#subject', (string) $subject->id);
            }

            foreach (CourseLevel::cases() as $level) {
                $browser->select('#level', $level->value)
                    ->assertSelected('#level', $level->value);
            }
        });
    }
}
