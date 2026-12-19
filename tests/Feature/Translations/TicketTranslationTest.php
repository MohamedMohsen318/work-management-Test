<?php

namespace Tests\Feature\Translations;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Role;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketTranslationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.locale' => 'ar', 'app.fallback_locale' => 'ar']);

        $this->seed(RoleSeeder::class);

        $this->admin = User::factory()->create(['email' => 'admin@work-management.test']);
        $this->admin->assignRole(Role::ADMIN);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'الفاتورة لا تُحفظ عند إضافة خصم',
            'status' => TicketStatus::Open->value,
            'priority' => TicketPriority::Medium->value,
        ], $overrides);
    }

    public function test_the_form_stores_the_description_and_the_english_wording(): void
    {
        $this->actingAs($this->admin)
            ->post('/tickets', $this->payload([
                'description' => 'يحدث عند الحفظ الثاني.',
                'title_en' => 'The invoice is not saved when a discount is added',
                'description_en' => 'It happens on the second save.',
            ]))
            ->assertSessionHasNoErrors();

        $ticket = Ticket::query()->firstOrFail();

        $this->assertSame('يحدث عند الحفظ الثاني.', $ticket->description);
        $this->assertSame('The invoice is not saved when a discount is added', $ticket->translationValue('title', 'en'));
        $this->assertSame('It happens on the second save.', $ticket->translationValue('description', 'en'));
    }

    public function test_no_translation_row_is_written_when_the_english_fields_are_empty(): void
    {
        $this->actingAs($this->admin)
            ->post('/tickets', $this->payload(['title_en' => '  ', 'description_en' => '']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('tickets', 1);
        $this->assertDatabaseCount('model_translations', 0);
    }

    public function test_the_page_shows_the_column_in_the_language_of_the_app(): void
    {
        $ticket = $this->ticketWithTranslation();

        $this->actingAs($this->admin)
            ->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertSee('الفاتورة لا تُحفظ عند إضافة خصم')
            ->assertDontSee('The invoice is not saved when a discount is added');
    }

    public function test_the_page_shows_the_translation_to_a_reader_of_that_locale(): void
    {
        $ticket = $this->ticketWithTranslation();

        app()->setLocale('en');

        $this->actingAs($this->admin)
            ->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertSee('The invoice is not saved when a discount is added')
            ->assertSee('It happens on the second save.');
    }

    public function test_a_guest_cannot_write_a_translation(): void
    {
        $this->post('/tickets', $this->payload(['title_en' => 'The invoice is not saved']))
            ->assertRedirect(route('login'));

        $this->assertDatabaseCount('tickets', 0);
        $this->assertDatabaseCount('model_translations', 0);
    }

    public function test_a_member_writes_a_translation_on_their_own_ticket(): void
    {
        $member = User::factory()->create(['email' => 'member@work-management.test']);
        $member->assignRole(Role::MEMBER);

        $this->actingAs($member)
            ->post('/tickets', $this->payload(['title_en' => 'The invoice is not saved']))
            ->assertSessionHasNoErrors();

        $ticket = Ticket::query()->firstOrFail();

        $this->assertSame($member->id, $ticket->assignee_id);
        $this->assertSame('The invoice is not saved', $ticket->translationValue('title', 'en'));
    }

    private function ticketWithTranslation(): Ticket
    {
        $this->actingAs($this->admin)
            ->post('/tickets', $this->payload([
                'description' => 'يحدث عند الحفظ الثاني.',
                'title_en' => 'The invoice is not saved when a discount is added',
                'description_en' => 'It happens on the second save.',
            ]))
            ->assertSessionHasNoErrors();

        return Ticket::query()->firstOrFail();
    }
}
