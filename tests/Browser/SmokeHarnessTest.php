<?php

namespace Tests\Browser;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\BrowserTestHelpers;
use Tests\DuskTestCase;

class SmokeHarnessTest extends DuskTestCase
{
    use BrowserTestHelpers;
    use DatabaseMigrations;

    /**
     * H-01: Guest opening / redirects to /login with standard login form controls.
     */
    public function test_h01_guest_landing_redirects_to_login(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->driver->manage()->deleteAllCookies();

            $browser->visit('/')
                ->waitForLocation('/login')
                ->waitForText('Sign in to your account')
                ->assertPresent('#email')
                ->assertPresent('#password')
                ->assertSee('Sign in');
        });
    }

    /**
     * H-02: Admin, instructor, and student sign in via the real form, see role sidebars, and log out.
     */
    public function test_h02_all_roles_can_sign_in_through_real_form_and_sign_out(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'smoke-admin@example.test']);
        $instructor = User::factory()->instructor()->active()->create(['email' => 'smoke-instructor@example.test']);
        $student = User::factory()->student()->active()->create(['email' => 'smoke-student@example.test']);

        $this->browse(function (Browser $browser) use ($admin, $instructor, $student): void {
            // Admin
            $this->signIn($browser, $admin, '/admin/dashboard');
            $browser->assertSee('Manage Accounts & Roles')
                ->assertDontSee('Class Catalog')
                ->press('Sign out')
                ->waitForLocation('/login')
                ->waitForText('Sign in to your account');

            // Instructor
            $this->signIn($browser, $instructor, '/instructor/dashboard');
            $browser->assertSee('My Classes')
                ->assertDontSee('Manage Accounts & Roles')
                ->press('Sign out')
                ->waitForLocation('/login')
                ->waitForText('Sign in to your account');

            // Student
            $this->signIn($browser, $student, '/student/dashboard');
            $browser->assertSee('Class Catalog')
                ->assertSee('My Classes')
                ->assertDontSee('Manage Accounts & Roles')
                ->press('Sign out')
                ->waitForLocation('/login')
                ->waitForText('Sign in to your account');
        });
    }

    /**
     * H-03: Verify loginAs per role, database isolation across tests, and public/storage HTTP reachability.
     */
    public function test_h03_harness_isolation_login_as_and_public_storage_link(): void
    {
        // Confirm users created in test_h02 are absent in this fresh test
        $this->assertSame(0, User::query()->count(), 'H-03 expected isolated empty SQLite database per test');

        $admin = User::factory()->admin()->create();
        $instructor = User::factory()->instructor()->active()->create();
        $student = User::factory()->student()->active()->create();

        // Confirm public/storage symlink exists and a file stored on public disk is HTTP reachable
        $this->assertTrue(
            is_dir(public_path('storage')) || is_link(public_path('storage')),
            'H-03 expected public/storage symlink to exist'
        );

        $probePath = 'course-banners/h03-smoke-'.bin2hex(random_bytes(4)).'.png';
        Storage::disk('public')->put($probePath, $this->samplePngBytes());
        $this->trackStoredFile('public', $probePath);

        $response = Http::get($this->baseUrl().'/storage/'.$probePath);
        $this->assertSame(200, $response->status(), 'H-03 expected public/storage file to return HTTP 200');

        $this->browse(function (Browser $browser) use ($admin, $instructor, $student): void {
            $browser->loginAs($admin)
                ->visit('/admin/dashboard')
                ->waitForText('Dashboard')
                ->assertPathIs('/admin/dashboard');

            $browser->loginAs($instructor)
                ->visit('/instructor/dashboard')
                ->waitForText('Dashboard')
                ->assertPathIs('/instructor/dashboard');

            $browser->loginAs($student)
                ->visit('/student/dashboard')
                ->waitForText('Dashboard')
                ->assertPathIs('/student/dashboard');
        });
    }
}
