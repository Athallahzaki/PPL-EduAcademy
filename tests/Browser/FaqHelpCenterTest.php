<?php

namespace Tests\Browser;

use App\Models\Faq;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class FaqHelpCenterTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_admin_can_validate_create_search_filter_update_and_delete_faqs(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'pbi10-admin@example.test',
        ]);

        $this->browse(function (Browser $browser) use ($admin): void {
            $this->signIn($browser, $admin, '/admin/dashboard');

            $browser->assertSeeLink('Manage FAQ')
                ->clickLink('Manage FAQ')
                ->waitForLocation('/admin/faqs')
                ->waitForText('Manage FAQ')
                ->clickLink('Add FAQ')
                ->waitForLocation('/admin/faqs/create')
                ->waitForText('Create FAQ');

            $browser->script(
                "document.querySelector('#question').removeAttribute('required');".
                "document.querySelector('#answer').removeAttribute('required');".
                "document.querySelector('form[action$=\"/admin/faqs\"]').requestSubmit();"
            );

            $browser->waitForText('The question field is required.')
                ->waitForText('The answer field is required.')
                ->assertPathIs('/admin/faqs/create');

            $this->assertDatabaseCount('faqs', 0);

            $publishedQuestion = 'How do I update my account email?';
            $publishedAnswer = 'Open Account Settings and enter a verified email address.';

            $browser->type('#question', $publishedQuestion)
                ->type('#answer', $publishedAnswer)
                ->type('#category', 'Account Access')
                ->value('#order_number', '10')
                ->press('Create FAQ')
                ->waitForLocation('/admin/faqs')
                ->waitForText('FAQ created successfully.')
                ->waitForText($publishedQuestion)
                ->assertSee($publishedAnswer)
                ->assertSee('Account Access')
                ->assertSee('Published');

            $publishedFaq = Faq::query()->where('question', $publishedQuestion)->firstOrFail();
            $this->assertTrue($publishedFaq->is_published);
            $this->assertSame(10, $publishedFaq->order_number);

            $draftQuestion = 'Where can I see my archived lesson?';
            $draftAnswer = 'An unpublished answer used to verify admin filters.';

            $browser->clickLink('Add FAQ')
                ->waitForLocation('/admin/faqs/create')
                ->type('#question', $draftQuestion)
                ->type('#answer', $draftAnswer)
                ->type('#category', 'Learning')
                ->value('#order_number', '20')
                ->uncheck('#is_published')
                ->press('Create FAQ')
                ->waitForLocation('/admin/faqs')
                ->waitForText('FAQ created successfully.')
                ->waitForText($draftQuestion)
                ->assertSee('Draft');

            $draftFaq = Faq::query()->where('question', $draftQuestion)->firstOrFail();
            $this->assertFalse($draftFaq->is_published);

            $browser->type('#search', 'update my account email')
                ->press('Apply filters')
                ->waitForText($publishedQuestion)
                ->assertDontSee($draftQuestion);

            $browser->visit('/admin/faqs')
                ->type('#search', 'unpublished answer')
                ->press('Apply filters')
                ->waitForText($draftQuestion)
                ->assertDontSee($publishedQuestion);

            $browser->visit('/admin/faqs')
                ->select('#category', 'Account Access')
                ->press('Apply filters')
                ->waitForText($publishedQuestion)
                ->assertDontSee($draftQuestion);

            $browser->visit('/admin/faqs')
                ->select('#status', 'published')
                ->press('Apply filters')
                ->waitForText($publishedQuestion)
                ->assertDontSee($draftQuestion);

            $browser->visit('/admin/faqs')
                ->select('#status', 'draft')
                ->press('Apply filters')
                ->waitForText($draftQuestion)
                ->assertDontSee($publishedQuestion);

            $browser->visit('/admin/faqs')
                ->click('a[href$="/admin/faqs/'.$publishedFaq->id.'/edit"]')
                ->waitForLocation('/admin/faqs/'.$publishedFaq->id.'/edit')
                ->waitForText('Edit FAQ');

            $updatedQuestion = 'How do I change my account email?';
            $updatedAnswer = 'Use Account Settings to save and verify your new email address.';

            $browser->value('#question', $updatedQuestion)
                ->value('#answer', $updatedAnswer)
                ->value('#order_number', '5')
                ->press('Save Changes')
                ->waitForLocation('/admin/faqs')
                ->waitForText('FAQ updated successfully.')
                ->waitForText($updatedQuestion)
                ->assertSee($updatedAnswer)
                ->assertDontSee($publishedQuestion);

            $publishedFaq->refresh();
            $this->assertSame($updatedQuestion, $publishedFaq->question);
            $this->assertSame(5, $publishedFaq->order_number);

            $browser->click('form[action$="/admin/faqs/'.$draftFaq->id.'"] button')
                ->waitForDialog()
                ->assertDialogOpened('Delete this FAQ? This action cannot be undone.')
                ->acceptDialog()
                ->waitForText('FAQ deleted successfully.')
                ->assertDontSee($draftQuestion);

            $this->assertDatabaseMissing('faqs', ['id' => $draftFaq->id]);
        });
    }

    public function test_students_and_instructors_can_search_and_use_the_help_center(): void
    {
        $admin = User::factory()->admin()->create();

        $firstFaq = Faq::create([
            'admin_id' => $admin->id,
            'question' => 'How can I contact course support?',
            'answer' => 'Send a message from the course page for personal help.',
            'category' => 'Courses',
            'is_published' => true,
            'order_number' => 20,
        ]);

        $secondFaq = Faq::create([
            'admin_id' => $admin->id,
            'question' => 'Where do I reset my password?',
            'answer' => 'Choose Forgot Password on the sign-in page.',
            'category' => 'Account Access',
            'is_published' => true,
            'order_number' => 10,
        ]);

        Faq::create([
            'admin_id' => $admin->id,
            'question' => 'Draft-only billing help question',
            'answer' => 'This unpublished answer must stay private.',
            'category' => 'Billing',
            'is_published' => false,
            'order_number' => 1,
        ]);

        foreach ([
            [
                'user' => User::factory()->student()->active()->create([
                    'email' => 'pbi10-student@example.test',
                ]),
                'dashboard' => '/student/dashboard',
                'forum' => '/student/forums',
            ],
            [
                'user' => User::factory()->instructor()->active()->create([
                    'email' => 'pbi10-instructor@example.test',
                ]),
                'dashboard' => '/instructor/dashboard',
                'forum' => '/instructor/forums',
            ],
        ] as $role) {
            $this->browse(function (Browser $browser) use ($role, $firstFaq, $secondFaq): void {
                $this->signIn($browser, $role['user'], $role['dashboard']);

                $browser->assertSeeLink('Help & Support')
                    ->clickLink('Help & Support')
                    ->waitForLocation('/help')
                    ->waitForText($firstFaq->question)
                    ->assertSee($secondFaq->question)
                    ->assertDontSee('Draft-only billing help question');

                $orderedQuestions = $browser->script(
                    "return Array.from(document.querySelectorAll('details > summary')).".
                    'map((summary) => summary.innerText.trim());'
                )[0];
                $this->assertSame([$secondFaq->question, $firstFaq->question], $orderedQuestions);

                $browser->click('details:nth-of-type(2) > summary')
                    ->waitForText($firstFaq->answer)
                    ->assertSeeIn('details[open]', $firstFaq->answer);

                $browser->clickLink('Account Access')
                    ->waitForText($secondFaq->question)
                    ->assertDontSee($firstFaq->question);

                $browser->type('#search', 'Forgot Password')
                    ->press('Search')
                    ->waitForText($secondFaq->question)
                    ->assertDontSee($firstFaq->question);

                $browser->value('#search', 'faq-keyword-that-does-not-exist-92831')
                    ->press('Search')
                    ->waitForText('No answers found')
                    ->assertSee('Try another search term or choose a different topic.')
                    ->assertDontSee($firstFaq->question)
                    ->assertDontSee('Draft-only billing help question');

                $browser->assertSee('Still need help?')
                    ->assertSee('support@eduacademy.id')
                    ->assertAttribute('a[href="mailto:support@eduacademy.id"]', 'href', 'mailto:support@eduacademy.id')
                    ->clickLink('Clear search and filters')
                    ->waitForText($firstFaq->question)
                    ->assertSee('Visit Discussion Forum')
                    ->clickLink('Visit Discussion Forum')
                    ->waitForLocation($role['forum'])
                    ->waitForText('Community Discussion Forum');
            });
        }
    }

    public function test_students_instructors_and_guests_cannot_access_admin_faq_crud_pages(): void
    {
        $admin = User::factory()->admin()->create();
        $faq = Faq::create([
            'admin_id' => $admin->id,
            'question' => 'Protected FAQ question',
            'answer' => 'Protected FAQ answer.',
            'category' => 'General',
            'is_published' => true,
            'order_number' => 1,
        ]);

        foreach ([
            User::factory()->student()->active()->create([
                'email' => 'pbi10-rbac-student@example.test',
            ]),
            User::factory()->instructor()->active()->create([
                'email' => 'pbi10-rbac-instructor@example.test',
            ]),
        ] as $user) {
            $dashboard = $user->isStudent() ? '/student/dashboard' : '/instructor/dashboard';

            $this->browse(function (Browser $browser) use ($user, $dashboard, $faq): void {
                $this->signIn($browser, $user, $dashboard);

                foreach ([
                    '/admin/faqs',
                    '/admin/faqs/create',
                    '/admin/faqs/'.$faq->id.'/edit',
                ] as $path) {
                    $browser->visit($path)
                        ->waitForText('403')
                        ->assertSee('Forbidden');
                }
            });
        }

        $this->browse(function (Browser $browser) use ($faq): void {
            $browser->driver->manage()->deleteAllCookies();

            foreach ([
                '/admin/faqs',
                '/admin/faqs/create',
                '/admin/faqs/'.$faq->id.'/edit',
            ] as $path) {
                $browser->visit($path)
                    ->waitForLocation('/login')
                    ->waitForText('Sign in to your account')
                    ->assertPathIs('/login');
            }
        });
    }

    private function signIn(Browser $browser, User $user, string $dashboardPath): void
    {
        $browser->driver->manage()->deleteAllCookies();

        $browser->visit('/login')
            ->waitForText('Sign in to your account')
            ->type('#email', $user->email)
            ->type('#password', 'password')
            ->press('Sign in')
            ->waitForLocation($dashboardPath)
            ->waitForText('Dashboard');
    }
}
