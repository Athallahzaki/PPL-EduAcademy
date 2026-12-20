<?php

namespace Tests\Browser;

use App\Enums\AccountStatus;
use App\Enums\CourseStatus;
use App\Models\Chapter;
use App\Models\Module;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\BrowserTestHelpers;
use Tests\DuskTestCase;

class StudentCourseContentTest extends DuskTestCase
{
    use BrowserTestHelpers;
    use DatabaseMigrations;

    /**
     * M-09, M-14: Student home and content outline transition from empty state to showing only published modules and chapters.
     */
    public function test_m09_m14_student_content_outline_visibility_and_home_summary(): void
    {
        [$instructor, $course] = $this->makeInstructorWithClass();
        $student = User::factory()->student()->active()->create();
        $this->enroll($student, $course);

        $this->browse(function (Browser $browser) use ($student, $course): void {
            // M-14: Empty outline before content is published
            $browser->loginAs($student)
                ->visit(route('student.courses.show', $course))
                ->waitForText('No content published yet')
                ->visit(route('student.courses.modules.index', $course))
                ->waitForText('No content published yet');

            // Create mixed published/draft modules and chapters
            $publishedModule = Module::factory()->published()->create(['course_id' => $course->id, 'title' => 'Published Module A']);
            $draftModule = Module::factory()->create(['course_id' => $course->id, 'title' => 'Hidden Draft Module B']);

            $pubChap = Chapter::factory()->published()->create(['module_id' => $publishedModule->id, 'title' => 'Visible Lesson One']);
            Chapter::factory()->create(['module_id' => $publishedModule->id, 'title' => 'Hidden Draft Lesson Two']);
            Chapter::factory()->published()->create(['module_id' => $draftModule->id, 'title' => 'Chapter Inside Draft Module']);

            // M-14 & M-09: Course home outline + Content tab show only visible items
            $browser->visit(route('student.courses.show', $course))
                ->waitForText('Curriculum Outline')
                ->assertSee('Published Module A')
                ->assertSee('1 lesson')
                ->clickLink('Go to Learning Content →')
                ->waitForLocation('/student/courses/'.$course->id.'/content')
                ->waitForText('Course Content Outline')
                ->assertSee('Published Module A')
                ->assertSee('Visible Lesson One')
                ->assertDontSee('Hidden Draft Lesson Two')
                ->assertDontSee('Hidden Draft Module B')
                ->assertDontSee('Chapter Inside Draft Module')
                ->assertPresent('main a[href$="/modules/'.$publishedModule->id.'/chapters/'.$pubChap->id.'"]');

            $browser->clickLink('Start Learning')
                ->waitForLocation('/student/courses/'.$course->id.'/modules/'.$publishedModule->id.'/chapters/'.$pubChap->id)
                ->waitForText('Back to Content Outline')
                ->assertSee('Visible Lesson One');
        });
    }

    /**
     * M-10: Next/Previous reading navigation spans modules and skips hidden draft chapters cleanly.
     */
    public function test_m10_student_chapter_navigation_skips_drafts_across_modules(): void
    {
        [$instructor, $course] = $this->makeInstructorWithClass();
        $student = User::factory()->student()->active()->create();
        $this->enroll($student, $course);

        $mod1 = Module::factory()->published()->create(['course_id' => $course->id, 'title' => 'Module 1']);
        $mod2 = Module::factory()->published()->create(['course_id' => $course->id, 'title' => 'Module 2']);

        $chap1 = Chapter::factory()->published()->create(['module_id' => $mod1->id, 'title' => 'Intro Lesson']);
        Chapter::factory()->create(['module_id' => $mod1->id, 'title' => 'Skipped Draft']);
        $chap3 = Chapter::factory()->published()->create(['module_id' => $mod2->id, 'title' => 'Final Lesson']);

        $this->browse(function (Browser $browser) use ($student, $course, $mod1, $mod2, $chap1, $chap3): void {
            $browser->loginAs($student)
                ->visit(route('student.courses.modules.chapters.show', [$course, $mod1, $chap1]))
                ->waitForText('Intro Lesson')
                ->assertSeeIn('main .max-w-4xl nav', $course->title)
                ->assertSeeIn('main .max-w-4xl nav', 'Module 1')
                ->assertDontSee('Previous:')
                ->assertSee('Next:')
                ->clickLink('Next: Final Lesson')
                ->waitForLocation('/student/courses/'.$course->id.'/modules/'.$mod2->id.'/chapters/'.$chap3->id)
                ->waitForText('Previous:')
                ->assertSee('Final Lesson')
                ->assertDontSee('Next:')
                ->clickLink('Back to Content Outline')
                ->waitForLocation('/student/courses/'.$course->id.'/content');
        });
    }

    /**
     * M-12, M-15: Content authorization blocks non-enrolled students (403) and draft URLs (404), while archived classes and suspended instructors stay readable for enrolled students.
     */
    public function test_m12_m15_curriculum_access_denial_and_archived_or_suspended_readability(): void
    {
        [$instructor, $course] = $this->makeInstructorWithClass();
        $otherInstructor = User::factory()->instructor()->active()->create();
        $enrolledStudent = User::factory()->student()->active()->create();
        $outsiderStudent = User::factory()->student()->active()->create();
        $this->enroll($enrolledStudent, $course);

        $pubMod = Module::factory()->published()->create(['course_id' => $course->id]);
        $draftMod = Module::factory()->create(['course_id' => $course->id]);

        $pubChap = Chapter::factory()->published()->create(['module_id' => $pubMod->id, 'title' => 'Readable Lesson']);
        $draftChap = Chapter::factory()->create(['module_id' => $pubMod->id, 'title' => 'Hidden Chap']);
        $chapInDraftMod = Chapter::factory()->published()->create(['module_id' => $draftMod->id, 'title' => 'In Draft Mod']);

        $this->browse(function (Browser $browser) use (
            $instructor,
            $otherInstructor,
            $enrolledStudent,
            $outsiderStudent,
            $course,
            $pubMod,
            $draftMod,
            $pubChap,
            $draftChap,
            $chapInDraftMod
        ): void {
            // M-12: Non-enrolled student gets 403 Forbidden
            $browser->loginAs($outsiderStudent)
                ->visit(route('student.courses.modules.index', $course))
                ->waitForText('403')
                ->assertSee('Forbidden')
                ->visit(route('student.courses.modules.chapters.show', [$course, $pubMod, $pubChap]))
                ->waitForText('403')
                ->assertSee('Forbidden');

            // M-12: Other instructor gets 403 on curriculum page
            $browser->loginAs($otherInstructor)
                ->visit(route('instructor.courses.modules.index', $course))
                ->waitForText('403')
                ->assertSee('Forbidden');

            // M-12: Enrolled student gets 404 on draft chapter & chapter inside draft module
            $browser->loginAs($enrolledStudent)
                ->visit(route('student.courses.modules.chapters.show', [$course, $pubMod, $draftChap]))
                ->waitForText('404')
                ->assertSee('Page Not Found')
                ->visit(route('student.courses.modules.chapters.show', [$course, $draftMod, $chapInDraftMod]))
                ->waitForText('404')
                ->assertSee('Page Not Found');

            // M-12: Owner instructor can preview draft chapter
            $browser->loginAs($instructor)
                ->visit(route('instructor.courses.modules.chapters.show', [$course, $pubMod, $draftChap]))
                ->waitForText('Instructor Preview Mode')
                ->assertSee('Hidden Chap');

            // M-15: Archived class & suspended instructor remain readable for enrolled student
            $course->forceFill(['status' => CourseStatus::Archived])->save();
            $instructor->forceFill(['status' => AccountStatus::Suspended])->save();

            $browser->loginAs($enrolledStudent)
                ->visit(route('student.courses.modules.chapters.show', [$course, $pubMod, $pubChap]))
                ->waitForText('Readable Lesson')
                ->assertSee('Archived')
                ->assertSee('Instructor suspended');
        });
    }

    /**
     * M-16: On a 390x844 mobile viewport, long code lines and videos fit cleanly without horizontal page overflow, and mobile sidebar opens via toggle.
     */
    public function test_m16_mobile_viewport_chapter_code_block_video_and_sidebar_toggle(): void
    {
        [$instructor, $course] = $this->makeInstructorWithClass();
        $student = User::factory()->student()->active()->create();
        $this->enroll($student, $course);

        $module = Module::factory()->published()->create(['course_id' => $course->id]);
        $longCode = "```bash\n".str_repeat('--very-long-command-argument-', 10)."\n```";
        $chapter = Chapter::factory()->published()->video('https://www.youtube.com/watch?v=dQw4w9WgXcQ', $longCode)->create([
            'module_id' => $module->id,
            'title' => 'Responsive Code & Video Lesson',
        ]);

        $this->browse(function (Browser $browser) use ($student, $course, $module, $chapter): void {
            $browser->loginAs($student)
                ->resize(390, 844)
                ->visit(route('student.courses.modules.chapters.show', [$course, $module, $chapter]))
                ->waitFor('.markdown-body pre')
                ->waitFor('iframe');

            $this->waitForAlpine($browser);

            $noPageOverflow = $browser->script('return document.documentElement.scrollWidth <= window.innerWidth;')[0];
            $this->assertTrue($noPageOverflow, 'M-16 expected no horizontal page overflow at 390px width');

            $iframeFits = $browser->script("return document.querySelector('iframe').getBoundingClientRect().width <= window.innerWidth;")[0];
            $this->assertTrue($iframeFits, 'M-16 expected iframe to fit within 390px mobile viewport');

            // Toggle mobile sidebar via hamburger button
            $browser->click('header button.lg\\:hidden')
                ->waitUntil("(() => { const aside = document.querySelector('aside'); return aside && aside.getBoundingClientRect().left >= 0; })()");
        });
    }
}
