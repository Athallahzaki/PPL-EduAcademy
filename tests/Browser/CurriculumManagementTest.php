<?php

namespace Tests\Browser;

use App\Enums\ChapterType;
use App\Models\Chapter;
use App\Models\Module;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\BrowserTestHelpers;
use Tests\DuskTestCase;

class CurriculumManagementTest extends DuskTestCase
{
    use BrowserTestHelpers;
    use DatabaseMigrations;

    /**
     * M-01, M-02: Instructor validates/creates modules, edits title, cancels and confirms inline Alpine delete dialog, and verifies contiguous positions.
     */
    public function test_m01_m02_instructor_creates_validates_edits_and_deletes_module_via_alpine_dialog(): void
    {
        [$instructor, $course] = $this->makeInstructorWithClass();

        $this->browse(function (Browser $browser) use ($instructor, $course): void {
            // M-01: Empty state & create validation
            $browser->loginAs($instructor)
                ->visit(route('instructor.courses.modules.index', $course))
                ->waitForText('No modules yet')
                ->clickLink('Add Module')
                ->waitForLocation('/instructor/courses/'.$course->id.'/modules/create');

            $browser->script("document.querySelector('#title').removeAttribute('required');");
            $browser->press('Create Module')
                ->waitForText('The title field is required.');
            $this->assertDatabaseCount('modules', 0);

            // M-01: Create first module
            $browser->type('#title', 'Module One Fundamentals')
                ->type('#description', 'Overview of core concepts.')
                ->press('Create Module')
                ->waitForLocation('/instructor/courses/'.$course->id.'/modules')
                ->waitForText('Module created successfully as draft.')
                ->assertSee('MODULE #1')
                ->assertSee('Module One Fundamentals')
                ->assertSee('Draft')
                ->assertSee('(0 chapters)')
                ->assertSee('No chapters yet in this module.');

            $moduleOne = Module::query()->where('title', 'Module One Fundamentals')->firstOrFail();

            // Add 2 chapters to Module 1 and create Module 2 so delete & renumbering are verified
            Chapter::factory()->text()->create(['module_id' => $moduleOne->id, 'title' => 'Chap A']);
            Chapter::factory()->text()->create(['module_id' => $moduleOne->id, 'title' => 'Chap B']);
            $moduleTwo = Module::factory()->create(['course_id' => $course->id, 'title' => 'Module Two Followup']);

            // M-02: Edit Module 1
            $browser->visit(route('instructor.courses.modules.index', $course))
                ->waitForText('(2 chapters)')
                ->click('a[href$="/modules/'.$moduleOne->id.'/edit"]')
                ->waitForLocation('/instructor/courses/'.$course->id.'/modules/'.$moduleOne->id.'/edit')
                ->clear('#title')
                ->type('#title', 'Module One Updated')
                ->press('Save Changes')
                ->waitForLocation('/instructor/courses/'.$course->id.'/modules')
                ->waitForText('Module updated successfully.')
                ->assertSee('Module One Updated');

            // M-02: Inline Alpine delete dialog — Cancel first, then confirm
            $this->waitForAlpine($browser);
            $deleteButtonSelector = 'form[action$="/modules/'.$moduleOne->id.'"]';

            $browser->click('[title="Delete Module"]')
                ->waitFor('[role="dialog"]')
                ->waitForText('Delete Module')
                ->assertSeeIn('[role="dialog"]', '2')
                ->press('Cancel')
                ->waitUntil('document.querySelector(\'[role="dialog"]\') === null || document.querySelector(\'[role="dialog"]\').style.display === "none" || document.querySelector(\'[role="dialog"]\').getClientRects().length === 0')
                ->assertSee('Module One Updated');

            $browser->click('[title="Delete Module"]')
                ->waitFor($deleteButtonSelector.' button[type="submit"]')
                ->click($deleteButtonSelector.' button[type="submit"]')
                ->waitForLocation('/instructor/courses/'.$course->id.'/modules')
                ->waitForText('Module deleted successfully.')
                ->assertDontSee('Module One Updated');

            $this->assertDatabaseMissing('modules', ['id' => $moduleOne->id]);
            $this->assertDatabaseCount('chapters', 0);
            $this->assertSame(1, $moduleTwo->fresh()->position);
        });
    }

    /**
     * M-05, M-06: Switching chapter type radios toggles fields & clears video_url when reverting to text; server validation catches bad inputs.
     */
    public function test_m05_m06_chapter_type_switching_validation_and_clearing_video_url(): void
    {
        [$instructor, $course] = $this->makeInstructorWithClass();
        $module = Module::factory()->create(['course_id' => $course->id]);

        $this->browse(function (Browser $browser) use ($instructor, $course, $module): void {
            // M-05: Type switching and generic video URL amber notice
            $browser->loginAs($instructor)
                ->visit(route('instructor.courses.modules.chapters.create', [$course, $module]))
                ->waitForText('Add Chapter');

            $this->waitForAlpine($browser);

            $browser->click('label:has(input[name="type"][value="video"])')
                ->waitFor('#video_url')
                ->assertSee('LESSON NOTES (MARKDOWN, OPTIONAL)')
                ->type('#title', 'External Video Lecture')
                ->type('#video_url', 'https://example.com/recorded-talk')
                ->waitForText('Notice: This link cannot be embedded inline')
                ->press('Create Chapter')
                ->waitForText('Chapter created successfully as draft.');

            $chapter = Chapter::query()->where('title', 'External Video Lecture')->firstOrFail();
            $this->assertSame(ChapterType::Video, $chapter->type);
            $this->assertSame('https://example.com/recorded-talk', $chapter->video_url);

            // Switch video -> text on edit clears video_url
            $browser->visit(route('instructor.courses.modules.chapters.edit', [$course, $module, $chapter]))
                ->waitForText('Edit Chapter');
            $this->waitForAlpine($browser);

            $browser->click('label:has(input[name="type"][value="text"])')
                ->waitForText('CHAPTER CONTENT (MARKDOWN)')
                ->type('#body', '# Text replacement content')
                ->press('Save Changes')
                ->waitForText('Chapter updated successfully.');

            $chapter->refresh();
            $this->assertSame(ChapterType::Text, $chapter->type);
            $this->assertNull($chapter->video_url);

            // M-06: Validation edge cases (text without body, video without URL, unsafe schemes, 151-char title)
            $browser->visit(route('instructor.courses.modules.chapters.create', [$course, $module]))
                ->waitForText('Add Chapter');
            $this->waitForAlpine($browser);

            $browser->script("document.querySelectorAll('[required],[maxlength]').forEach(el => { el.removeAttribute('required'); el.removeAttribute('maxlength'); });");
            $browser->type('#title', 'No Body Chapter')
                ->press('Create Chapter')
                ->waitForText('The body field is required when type is text.');

            $browser->click('label:has(input[name="type"][value="video"])')
                ->waitFor('#video_url')
                ->clear('#title')
                ->type('#title', 'Missing Video URL')
                ->press('Create Chapter')
                ->waitForText('The video url field is required when type is video.');

            foreach (['javascript:alert(1)', 'ftp://example.com/clip.mp4'] as $badUrl) {
                $browser->visit(route('instructor.courses.modules.chapters.create', [$course, $module]))
                    ->waitForText('Add Chapter');
                $this->waitForAlpine($browser);
                $browser->click('label:has(input[name="type"][value="video"])')
                    ->waitFor('#video_url');
                $browser->script("document.querySelector('#video_url').setAttribute('type', 'text');");
                $browser->type('#title', 'Invalid Video URL')
                    ->clear('#video_url')
                    ->type('#video_url', $badUrl)
                    ->press('Create Chapter')
                    ->waitForText('The video url field must be a valid URL.');
            }

            $this->waitForAlpine($browser);
            $browser->script("document.querySelectorAll('[maxlength]').forEach(el => el.removeAttribute('maxlength'));");
            $browser->click('label:has(input[name="type"][value="text"])')
                ->waitFor('#body')
                ->clear('#title')
                ->type('#title', str_repeat('A', 151))
                ->type('#body', 'Body text')
                ->press('Create Chapter')
                ->waitForText('The title field must not be greater than 150 characters.');
        });

        // Only the 1 valid chapter created in M-05 should exist
        $this->assertDatabaseCount('chapters', 1);
    }

    /**
     * M-07, M-08, M-17: Reordering modules and chapters with boundary states, publish toggles, draft-module notice, and overview card metrics.
     */
    public function test_m07_m08_m17_reordering_publish_toggles_and_overview_card(): void
    {
        [$instructor, $course] = $this->makeInstructorWithClass();

        $mod1 = Module::factory()->create(['course_id' => $course->id, 'title' => 'Alpha Module']);
        $mod2 = Module::factory()->create(['course_id' => $course->id, 'title' => 'Beta Module']);
        $mod3 = Module::factory()->create(['course_id' => $course->id, 'title' => 'Gamma Module']);

        $chap1 = Chapter::factory()->text()->create(['module_id' => $mod1->id, 'title' => 'First Lesson']);
        $chap2 = Chapter::factory()->text()->create(['module_id' => $mod1->id, 'title' => 'Second Lesson']);
        $chap3 = Chapter::factory()->text()->create(['module_id' => $mod1->id, 'title' => 'Third Lesson']);

        $this->browse(function (Browser $browser) use ($instructor, $course, $mod1, $mod2, $mod3, $chap1, $chap2): void {
            $browser->loginAs($instructor)
                ->visit(route('instructor.courses.modules.index', $course))
                ->waitForText('Alpha Module')
                ->assertPresent('span[title="Already at top"]')
                ->assertPresent('span[title="Already at bottom"]');

            // Move Module 1 down -> Alpha becomes #2, Beta becomes #1
            $browser->click('form[action$="/modules/'.$mod1->id.'/move"] input[value="down"] + button')
                ->waitForText('Module order updated.');

            $this->assertSame(2, $mod1->fresh()->position);
            $this->assertSame(1, $mod2->fresh()->position);
            $this->assertSame(3, $mod3->fresh()->position);

            // Move Chapter 2 up -> Second Lesson becomes #1, First Lesson becomes #2
            $browser->click('form[action$="/chapters/'.$chap2->id.'/move"] input[value="up"] + button')
                ->waitForText('Chapter order updated.');

            $this->assertSame(1, $chap2->fresh()->position);
            $this->assertSame(2, $chap1->fresh()->position);

            // Reload confirms persistence
            $browser->refresh()->waitForText('Alpha Module');
            $this->assertSame(2, $mod1->fresh()->position);

            // M-08: Publish chapter inside draft module -> "Hidden — module is draft"
            $browser->click('form[action$="/chapters/'.$chap1->id.'/publish"] button[type="submit"]')
                ->waitForText('Chapter published successfully.')
                ->assertSee('Hidden — module is draft')
                ->assertSee('Draft module — all chapters inside remain hidden from students');

            // Publish Module 1 -> chapter hidden notice disappears, toggle switches to "Published · Unpublish"
            $browser->click('form[action$="/modules/'.$mod1->id.'/publish"] button[type="submit"]')
                ->waitForText('Module published successfully.');

            $this->assertTrue($mod1->fresh()->is_published);
            $this->assertTrue($chap1->fresh()->is_published);

            // Unpublish Module 1 -> back to Draft
            $browser->click('form[action$="/modules/'.$mod1->id.'/publish"] button[type="submit"]')
                ->waitForText('Module unpublished successfully.');
            $this->assertFalse($mod1->fresh()->is_published);

            // M-17: Instructor course overview card counts
            $mod1->forceFill(['is_published' => true])->save();

            $browser->visit(route('instructor.courses.show', $course))
                ->waitForText('Curriculum')
                ->assertSeeIn('main', 'Modules: 3 (1 published)')
                ->assertSeeIn('main', 'Chapters: 3 (1 published)')
                ->assertSeeLink('Manage Modules & Chapters')
                ->clickLink('Manage Modules & Chapters')
                ->waitForLocation('/instructor/courses/'.$course->id.'/modules');
        });
    }
}
