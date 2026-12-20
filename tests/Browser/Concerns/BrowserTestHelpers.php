<?php

namespace Tests\Browser\Concerns;

use App\Enums\CourseStatus;
use App\Enums\Role;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Chapter;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Module;
use App\Models\User;
use Carbon\Carbon;
use Facebook\WebDriver\Remote\UselessFileDetector;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Laravel\Dusk\Browser;
use Throwable;

trait BrowserTestHelpers
{
    /** @var list<string> */
    protected array $temporaryFixturePaths = [];

    /** @var array<string, list<string>> */
    protected array $trackedStoragePaths = [
        'public' => [],
        'local' => [],
    ];

    protected function setUp(): void
    {
        parent::setUp();

        Browser::$waitSeconds = 8;
    }

    protected function tearDown(): void
    {
        $this->cleanTrackedFiles();

        parent::tearDown();
    }

    /**
     * Attach a local fixture file to a file input using UselessFileDetector.
     */
    protected function attachFile(Browser $browser, string $selector, string $path): void
    {
        $element = $browser->resolver->findOrFail($selector);
        $element->setFileDetector(new UselessFileDetector);
        $element->sendKeys($path);
    }

    /**
     * Set a datetime-local input value reliably via JavaScript and trigger change events.
     */
    protected function setDateTimeLocal(Browser $browser, string $selector, Carbon $value): void
    {
        $formatted = $value->format('Y-m-d\TH:i');
        $encodedSelector = json_encode($selector, JSON_THROW_ON_ERROR);
        $encodedValue = json_encode($formatted, JSON_THROW_ON_ERROR);

        $browser->script("
            (() => {
                const input = document.querySelector({$encodedSelector});
                if (!input) {
                    throw new Error('Input not found: ' + {$encodedSelector});
                }
                input.value = {$encodedValue};
                input.dispatchEvent(new Event('input', { bubbles: true }));
                input.dispatchEvent(new Event('change', { bubbles: true }));
            })();
        ");
    }

    /**
     * Wait until Alpine.js has initialized on the page.
     */
    protected function waitForAlpine(Browser $browser): void
    {
        $browser->waitUntil('Boolean(window.Alpine)');
    }

    /**
     * Sign in via the real login form as the given user.
     */
    protected function signIn(Browser $browser, User $user, ?string $dashboardPath = null): void
    {
        $expectedPath = $dashboardPath ?? match ($user->role) {
            Role::Admin => '/admin/dashboard',
            Role::Instructor => '/instructor/dashboard',
            Role::Student => '/student/dashboard',
        };

        $browser->driver->manage()->deleteAllCookies();

        $browser->visit('/login')
            ->waitForText('Sign in to your account')
            ->type('#email', $user->email)
            ->type('#password', 'password')
            ->press('Sign in')
            ->waitForLocation($expectedPath)
            ->waitForText('Dashboard');
    }

    /**
     * Fail if the browser console logged any SEVERE error other than expected third-party embed network notices.
     */
    protected function assertNoSevereConsoleErrors(Browser $browser): void
    {
        try {
            $logs = $browser->driver->manage()->getLog('browser');
        } catch (Throwable $e) {
            $this->markTestSkipped('Browser console logs unavailable: '.$e->getMessage());
        }

        $severeErrors = [];
        foreach ($logs as $entry) {
            if (($entry['level'] ?? '') !== 'SEVERE') {
                continue;
            }

            $message = (string) ($entry['message'] ?? '');
            if (str_contains($message, 'youtube.com')
                || str_contains($message, 'youtube-nocookie.com')
                || str_contains($message, 'player.vimeo.com')) {
                continue;
            }

            $severeErrors[] = $message;
        }

        $this->assertEmpty(
            $severeErrors,
            'Unexpected SEVERE browser console errors: '.implode(' | ', $severeErrors)
        );
    }

    /**
     * Create a valid 1x1 PNG fixture file in storage/framework/testing.
     */
    protected function createSamplePng(?string $filename = null): string
    {
        $filename ??= 'dusk-banner-'.bin2hex(random_bytes(4)).'.png';

        return $this->writeFixtureFile($filename, $this->samplePngBytes());
    }

    /**
     * Create a valid minimal PDF fixture file in storage/framework/testing.
     */
    protected function createSamplePdf(?string $filename = null): string
    {
        $filename ??= 'dusk-doc-'.bin2hex(random_bytes(4)).'.pdf';

        return $this->writeFixtureFile($filename, $this->samplePdfBytes());
    }

    /**
     * Create a text fixture file in storage/framework/testing.
     */
    protected function createSampleTxt(?string $filename = null, string $content = "EduAcademy sample text submission.\n"): string
    {
        $filename ??= 'dusk-notes-'.bin2hex(random_bytes(4)).'.txt';

        return $this->writeFixtureFile($filename, $content);
    }

    /**
     * Create a valid empty ZIP archive fixture file in storage/framework/testing.
     */
    protected function createSampleZip(?string $filename = null): string
    {
        $filename ??= 'dusk-archive-'.bin2hex(random_bytes(4)).'.zip';
        $zipBytes = "PK\x05\x06".str_repeat("\x00", 18);

        return $this->writeFixtureFile($filename, $zipBytes);
    }

    /**
     * Create a MIME-valid oversized PNG fixture (> 2 MB banner limit).
     */
    protected function createOversizePng(?string $filename = null, int $sizeBytes = 2621440): string
    {
        $filename ??= 'dusk-oversize-'.bin2hex(random_bytes(4)).'.png';
        $header = $this->samplePngBytes();
        $padding = str_repeat('0', max(0, $sizeBytes - strlen($header)));

        return $this->writeFixtureFile($filename, $header.$padding);
    }

    /**
     * Create a MIME-valid oversized PDF fixture (> 5 MB submission limit).
     */
    protected function createOversizePdf(?string $filename = null, int $sizeBytes = 5767168): string
    {
        $filename ??= 'dusk-oversize-'.bin2hex(random_bytes(4)).'.pdf';
        $header = $this->samplePdfBytes();
        $padding = str_repeat("% filler\n", (int) ceil(max(0, $sizeBytes - strlen($header)) / 9));

        return $this->writeFixtureFile($filename, $header.$padding);
    }

    /**
     * Create a disallowed file fixture (php, exe, html, svg, gif) with realistic magic bytes/content.
     */
    protected function createDisallowedFile(string $extension, ?string $filename = null): string
    {
        $ext = ltrim(strtolower($extension), '.');
        $filename ??= 'dusk-disallowed-'.bin2hex(random_bytes(4)).'.'.$ext;

        $contents = match ($ext) {
            'php' => "<?php echo 'test';\n",
            'exe' => "MZ\x90\x00\x03\x00\x00\x00\x04\x00\x00\x00\xFF\xFF",
            'html' => "<!DOCTYPE html><html><body><h1>Disallowed</h1></body></html>\n",
            'svg' => '<svg xmlns="http://www.w3.org/2000/svg" width="10" height="10"><rect width="10" height="10"/></svg>',
            'gif' => "GIF89a\x01\x00\x01\x00\x80\x00\x00\x00\x00\x00\xFF\xFF\xFF!\xF9\x04\x01\x00\x00\x00\x00,\x00\x00\x00\x00\x01\x00\x01\x00\x00\x02\x02D\x01\x00;",
            default => "disallowed content\n",
        };

        return $this->writeFixtureFile($filename, $contents);
    }

    /**
     * Check whether CLI PHP upload limits satisfy the >= 10M / 12M rule for oversize submission tests.
     */
    protected function hasSufficientUploadLimits(): bool
    {
        if ((string) env('DUSK_UPLOAD_LIMITS_OK', '') === '1') {
            return true;
        }

        return $this->parseIniSizeBytes((string) ini_get('upload_max_filesize')) >= 10 * 1024 * 1024
            && $this->parseIniSizeBytes((string) ini_get('post_max_size')) >= 12 * 1024 * 1024;
    }

    /**
     * Track a stored file path on a configured disk for deletion during tearDown().
     */
    protected function trackStoredFile(string $disk, ?string $path): void
    {
        if ($path !== null && $path !== '' && ! in_array($path, $this->trackedStoragePaths[$disk] ?? [], true)) {
            $this->trackedStoragePaths[$disk][] = $path;
        }
    }

    /**
     * Collect stored file paths from DB models and delete tracked files & temporary fixtures.
     */
    protected function cleanTrackedFiles(): void
    {
        try {
            if (Schema::hasTable('courses')) {
                Course::withTrashed()
                    ->whereNotNull('banner_path')
                    ->pluck('banner_path')
                    ->each(fn (string $path) => $this->trackStoredFile('public', $path));
            }

            if (Schema::hasTable('assignment_submissions')) {
                AssignmentSubmission::query()
                    ->whereNotNull('file_path')
                    ->pluck('file_path')
                    ->each(fn (string $path) => $this->trackStoredFile('local', $path));
            }
        } catch (Throwable) {
            // DB may already be purged if setUp failed early; continue cleaning explicit paths.
        }

        foreach ($this->temporaryFixturePaths as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
        $this->temporaryFixturePaths = [];

        foreach ($this->trackedStoragePaths as $disk => $paths) {
            foreach ($paths as $path) {
                if (Storage::disk($disk)->exists($path)) {
                    Storage::disk($disk)->delete($path);
                }
            }
            $this->trackedStoragePaths[$disk] = [];
        }
    }

    /**
     * Build an active instructor and a class (published by default).
     *
     * @return array{0: User, 1: Course}
     */
    protected function makeInstructorWithClass(array $courseAttributes = [], array $instructorAttributes = []): array
    {
        $instructor = User::factory()->instructor()->active()->create($instructorAttributes);
        $course = Course::factory()->create(array_merge([
            'instructor_id' => $instructor->id,
            'status' => CourseStatus::Published,
        ], $courseAttributes));

        return [$instructor, $course];
    }

    /**
     * Build a module with generated text and/or video chapters.
     */
    protected function makeModuleWithChapters(
        Course $course,
        bool $published = true,
        int $textChapters = 1,
        int $videoChapters = 0,
        array $moduleAttributes = []
    ): Module {
        $module = Module::factory()->create(array_merge([
            'course_id' => $course->id,
            'is_published' => $published,
        ], $moduleAttributes));

        for ($i = 1; $i <= $textChapters; $i++) {
            Chapter::factory()->text()->create([
                'module_id' => $module->id,
                'is_published' => $published,
            ]);
        }

        for ($i = 1; $i <= $videoChapters; $i++) {
            Chapter::factory()->video()->create([
                'module_id' => $module->id,
                'is_published' => $published,
            ]);
        }

        return $module->fresh();
    }

    /**
     * Build a published assignment inside the given module.
     */
    protected function makePublishedAssignment(Module $module, array $attributes = []): Assignment
    {
        return Assignment::factory()->published()->create(array_merge([
            'module_id' => $module->id,
        ], $attributes));
    }

    /**
     * Enroll a student in a course.
     */
    protected function enroll(User $student, Course $course): Enrollment
    {
        return Enrollment::create([
            'course_id' => $course->id,
            'student_id' => $student->id,
            'enrolled_at' => now(),
        ]);
    }

    protected function writeFixtureFile(string $filename, string $contents): string
    {
        $directory = storage_path('framework/testing');
        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $path = $directory.DIRECTORY_SEPARATOR.$filename;
        file_put_contents($path, $contents);
        $this->temporaryFixturePaths[] = $path;

        return $path;
    }

    protected function samplePngBytes(): string
    {
        // Valid 1x1 transparent PNG
        return base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==',
            true
        );
    }

    protected function samplePdfBytes(): string
    {
        return "%PDF-1.4\n1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj\n2 0 obj << /Type /Pages /Kids [] /Count 0 >> endobj\nxref\n0 3\n0000000000 65535 f \ntrailer << /Size 3 /Root 1 0 R >>\nstartxref\n109\n%%EOF\n";
    }

    private function parseIniSizeBytes(string $value): int
    {
        $trimmed = trim($value);
        if ($trimmed === '' || $trimmed === '-1') {
            return PHP_INT_MAX;
        }

        $unit = strtolower(substr($trimmed, -1));
        $number = (int) $trimmed;

        return match ($unit) {
            'g' => $number * 1024 * 1024 * 1024,
            'm' => $number * 1024 * 1024,
            'k' => $number * 1024,
            default => (int) $trimmed,
        };
    }
}
