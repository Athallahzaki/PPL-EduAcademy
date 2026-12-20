<?php

namespace Tests\Browser;

use App\Models\Chapter;
use App\Models\Module;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\BrowserTestHelpers;
use Tests\DuskTestCase;

class ChapterContentRenderingTest extends DuskTestCase
{
    use BrowserTestHelpers;
    use DatabaseMigrations;

    /**
     * M-03: Create a text chapter with Markdown syntax and verify semantic HTML rendering in Instructor Preview.
     */
    public function test_m03_text_chapter_markdown_creation_and_preview(): void
    {
        [$instructor, $course] = $this->makeInstructorWithClass();
        $module = Module::factory()->create(['course_id' => $course->id]);

        $markdownBody = <<<'MD'
# Architectural Guide

## Core Principles

- **Deterministic** builds
- Automated verification

```php
echo 'Hello EduAcademy';
```

Read [Laravel Docs](https://laravel.com/docs) for more.
MD;

        $this->browse(function (Browser $browser) use ($instructor, $course, $module, $markdownBody): void {
            $browser->loginAs($instructor)
                ->visit(route('instructor.courses.modules.chapters.create', [$course, $module]))
                ->waitForText('Add Chapter');

            $this->waitForAlpine($browser);

            $browser->type('#title', 'Markdown Rendering Lesson')
                ->type('#body', $markdownBody)
                ->press('Create Chapter')
                ->waitForText('Chapter created successfully as draft.')
                ->assertSee('Markdown Rendering Lesson')
                ->assertSee('Draft · Publish')
                ->click('[title="Preview Chapter"]')
                ->waitForText('Instructor Preview Mode')
                ->assertSeeIn('.markdown-body h1', 'Architectural Guide')
                ->assertSeeIn('.markdown-body h2', 'Core Principles')
                ->assertSeeIn('.markdown-body ul li strong', 'Deterministic')
                ->assertSeeIn('.markdown-body pre code', "echo 'Hello EduAcademy';")
                ->assertAttribute('.markdown-body a', 'href', 'https://laravel.com/docs');
        });
    }

    /**
     * M-04, M-13: Video chapter previews render strict privacy-enhanced YouTube/Vimeo iframes or safe external links with proper iframe attributes.
     */
    public function test_m04_m13_video_chapter_embeds_external_link_and_iframe_attributes(): void
    {
        [$instructor, $course] = $this->makeInstructorWithClass();
        $student = User::factory()->student()->active()->create();
        $this->enroll($student, $course);

        $module = Module::factory()->published()->create(['course_id' => $course->id]);
        $ytWatch = Chapter::factory()->published()->video('https://www.youtube.com/watch?v=dQw4w9WgXcQ')->create([
            'module_id' => $module->id,
            'title' => 'YouTube Watch Video',
        ]);
        $ytShort = Chapter::factory()->published()->video('https://youtu.be/abcDEF12345')->create([
            'module_id' => $module->id,
            'title' => 'YouTube Short Link',
        ]);
        $vimeo = Chapter::factory()->published()->video('https://vimeo.com/987654321')->create([
            'module_id' => $module->id,
            'title' => 'Vimeo Lecture',
        ]);
        $generic = Chapter::factory()->published()->video('https://example.org/lectures/talk')->create([
            'module_id' => $module->id,
            'title' => 'External Video Host',
        ]);

        $this->browse(function (Browser $browser) use ($instructor, $student, $course, $module, $ytWatch, $ytShort, $vimeo, $generic): void {
            $browser->loginAs($instructor)
                ->visit(route('instructor.courses.modules.chapters.show', [$course, $module, $ytWatch]))
                ->waitFor('iframe')
                ->assertAttribute('iframe', 'src', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ');

            $browser->visit(route('instructor.courses.modules.chapters.show', [$course, $module, $ytShort]))
                ->waitFor('iframe')
                ->assertAttribute('iframe', 'src', 'https://www.youtube-nocookie.com/embed/abcDEF12345');

            $browser->visit(route('instructor.courses.modules.chapters.show', [$course, $module, $vimeo]))
                ->waitFor('iframe')
                ->assertAttribute('iframe', 'src', 'https://player.vimeo.com/video/987654321');

            $browser->visit(route('instructor.courses.modules.chapters.show', [$course, $module, $generic]))
                ->waitForText('External Video Lesson')
                ->assertMissing('iframe')
                ->assertSeeLink('Open Video')
                ->assertAttribute('a[href="https://example.org/lectures/talk"]', 'target', '_blank');

            $relAttr = (string) $browser->attribute('a[href="https://example.org/lectures/talk"]', 'rel');
            $this->assertStringContainsString('noopener', $relAttr);
            $this->assertStringContainsString('noreferrer', $relAttr);

            // M-13: Check iframe attributes on student reader view
            $browser->loginAs($student)
                ->visit(route('student.courses.modules.chapters.show', [$course, $module, $ytWatch]))
                ->waitFor('iframe')
                ->assertAttribute('iframe', 'loading', 'lazy')
                ->assertAttribute('iframe', 'referrerpolicy', 'strict-origin-when-cross-origin');

            $hasAllowFullscreen = $browser->script("return document.querySelector('iframe').hasAttribute('allowfullscreen');")[0];
            $this->assertTrue($hasAllowFullscreen);
        });
    }

    /**
     * M-11: Markdown renderer neutralizes script tags, inline event handlers, and javascript: URIs in real browser DOM.
     */
    public function test_m11_markdown_xss_sanitization_in_browser(): void
    {
        [$instructor, $course] = $this->makeInstructorWithClass();
        $student = User::factory()->student()->active()->create();
        $this->enroll($student, $course);

        $module = Module::factory()->published()->create(['course_id' => $course->id]);
        $xssBody = <<<'MD'
Safe paragraph before payload.

<script>window.__xss=1</script>

<img src=x onerror="window.__xss=1">

[Click Me](javascript:window.__xss=1)
MD;
        $chapter = Chapter::factory()->published()->text($xssBody)->create([
            'module_id' => $module->id,
            'title' => 'XSS Security Lesson',
        ]);

        $this->browse(function (Browser $browser) use ($student, $course, $module, $chapter): void {
            $browser->loginAs($student)
                ->visit(route('student.courses.modules.chapters.show', [$course, $module, $chapter]))
                ->waitFor('.markdown-body')
                ->assertSee('Safe paragraph before payload.')
                ->assertMissing('.markdown-body script')
                ->assertMissing('.markdown-body [onerror]')
                ->assertMissing('.markdown-body a[href^="javascript:"]');

            $browser->script("document.querySelectorAll('.markdown-body a').forEach(a => a.click());");
            $xssFlag = $browser->script('return typeof window.__xss === "undefined" ? "safe" : window.__xss;')[0];
            $this->assertSame('safe', $xssFlag);
        });
    }
}
