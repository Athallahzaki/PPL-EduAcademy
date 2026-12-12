<?php

namespace Tests\Feature;

use App\Models\Faq;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FaqTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_browse_filter_create_update_and_delete_faqs(): void
    {
        $admin = User::factory()->admin()->create();
        $faq = Faq::create([
            'question' => 'How do lessons work?',
            'answer' => 'Lessons are available online.',
            'category' => 'Classes & Learning',
            'is_published' => true,
            'order_number' => 2,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.faqs.index'))
            ->assertOk()
            ->assertSee('How do lessons work?');

        $this->actingAs($admin)
            ->get(route('admin.faqs.index', [
                'search' => 'available online',
                'category' => 'Classes & Learning',
                'status' => 'published',
            ]))
            ->assertOk()
            ->assertSee('How do lessons work?');

        $this->actingAs($admin)
            ->post(route('admin.faqs.store'), [
                'question' => 'How do I enroll?',
                'answer' => 'Open the class catalog and choose a class.',
                'category' => 'Classes & Learning',
                'is_published' => '1',
                'order_number' => '1',
            ])
            ->assertRedirect(route('admin.faqs.index'))
            ->assertSessionHas('success');

        $created = Faq::query()->where('question', 'How do I enroll?')->firstOrFail();
        $this->assertSame($admin->id, $created->admin_id);

        $this->actingAs($admin)
            ->post(route('admin.faqs.store'), [
                'question' => 'Default FAQ settings',
                'answer' => 'Optional values use the documented defaults.',
            ])
            ->assertRedirect(route('admin.faqs.index'));

        $defaults = Faq::query()->where('question', 'Default FAQ settings')->firstOrFail();
        $this->assertSame('General', $defaults->category);
        $this->assertTrue($defaults->is_published);
        $this->assertSame(0, $defaults->order_number);

        $this->actingAs($admin)
            ->put(route('admin.faqs.update', $faq), [
                'question' => 'How do updated lessons work?',
                'answer' => 'Lessons are available online with progress tracking.',
                'category' => 'Classes & Learning',
                'is_published' => '0',
                'order_number' => '3',
            ])
            ->assertRedirect(route('admin.faqs.index'))
            ->assertSessionHas('success');

        $this->assertSame('How do updated lessons work?', $faq->fresh()->question);
        $this->assertFalse($faq->fresh()->is_published);
        $this->assertSame(3, $faq->fresh()->order_number);

        $this->actingAs($admin)
            ->put(route('admin.faqs.update', $created), [
                'question' => 'Updated enroll question',
                'answer' => 'Updated answer without optional fields.',
            ])
            ->assertRedirect(route('admin.faqs.index'));

        $this->assertSame('Classes & Learning', $created->fresh()->category);
        $this->assertTrue($created->fresh()->is_published);
        $this->assertSame(1, $created->fresh()->order_number);

        $this->actingAs($admin)
            ->delete(route('admin.faqs.destroy', $faq))
            ->assertRedirect(route('admin.faqs.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('faqs', ['id' => $faq->id]);
    }

    public function test_question_and_answer_are_required(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->from(route('admin.faqs.create'))
            ->post(route('admin.faqs.store'), [
                'question' => '',
                'answer' => '',
            ])
            ->assertSessionHasErrors(['question', 'answer']);
    }

    public function test_students_and_instructors_can_search_and_filter_only_published_faqs(): void
    {
        Faq::create([
            'question' => 'Published account question',
            'answer' => 'Find this answer by keyword.',
            'category' => 'Account & Access',
            'is_published' => true,
            'order_number' => 1,
        ]);
        Faq::create([
            'question' => 'Published class question',
            'answer' => 'Class information.',
            'category' => 'Classes & Learning',
            'is_published' => true,
            'order_number' => 2,
        ]);
        Faq::create([
            'question' => 'Draft secret question',
            'answer' => 'Draft-only answer.',
            'category' => 'Account & Access',
            'is_published' => false,
            'order_number' => 0,
        ]);

        foreach ([
            User::factory()->student()->active()->create(),
            User::factory()->instructor()->active()->create(),
        ] as $user) {
            $forumRoute = $user->isInstructor() ? 'instructor.forums.index' : 'student.forums.index';

            $this->actingAs($user)
                ->get(route('help'))
                ->assertOk()
                ->assertSee('Published account question')
                ->assertSee('Published class question')
                ->assertDontSee('Draft secret question')
                ->assertSee('support@eduacademy.id')
                ->assertSee('mailto:support@eduacademy.id', false)
                ->assertSee(route($forumRoute), false)
                ->assertSee('Visit Discussion Forum');

            $this->actingAs($user)
                ->get(route('help', ['search' => 'keyword']))
                ->assertOk()
                ->assertSee('Published account question')
                ->assertDontSee('Published class question')
                ->assertDontSee('Draft secret question');

            $this->actingAs($user)
                ->get(route('help', ['category' => 'Classes & Learning']))
                ->assertOk()
                ->assertSee('Published class question')
                ->assertDontSee('Published account question')
                ->assertDontSee('Draft secret question');
        }
    }

    public function test_non_admin_roles_and_guests_cannot_access_admin_faq_crud(): void
    {
        $faq = Faq::create([
            'question' => 'Existing question',
            'answer' => 'Existing answer',
        ]);

        $nonAdminRequests = [
            fn () => $this->get(route('admin.faqs.index')),
            fn () => $this->get(route('admin.faqs.create')),
            fn () => $this->post(route('admin.faqs.store'), ['question' => 'No access', 'answer' => 'No access']),
            fn () => $this->get(route('admin.faqs.edit', $faq)),
            fn () => $this->put(route('admin.faqs.update', $faq), ['question' => 'No access', 'answer' => 'No access']),
            fn () => $this->delete(route('admin.faqs.destroy', $faq)),
        ];

        foreach ([
            User::factory()->student()->active()->create(),
            User::factory()->instructor()->active()->create(),
        ] as $user) {
            foreach ($nonAdminRequests as $request) {
                $this->actingAs($user);
                $request()->assertForbidden();
            }
        }

        foreach ($nonAdminRequests as $request) {
            auth()->logout();
            $request()->assertRedirect(route('login'));
        }
    }
}
