<?php

namespace Tests\Feature\Tickets;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Role;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateTicketTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $manager;

    private User $member;

    private User $other;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $this->admin = $this->userWithRole(Role::ADMIN, 'سامي عبد الله', 'admin@work-management.test');
        $this->manager = $this->userWithRole(Role::PROJECT_MANAGER, 'منى فؤاد', 'manager@work-management.test');
        $this->member = $this->userWithRole(Role::MEMBER, 'كريم حسن', 'member@work-management.test');
        $this->other = $this->userWithRole(Role::MEMBER, 'هدى سليم', 'other@work-management.test');
    }

    private function userWithRole(string $role, string $name, string $email): User
    {
        $user = User::factory()->create(['name' => $name, 'email' => $email]);

        $user->assignRole($role);

        return $user;
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'تذكرة جديدة',
            'status' => TicketStatus::Open->value,
            'priority' => TicketPriority::Medium->value,
            'due_date' => now()->addDays(7)->toDateString(),
        ], $overrides);
    }

    public function test_a_guest_is_redirected_to_the_login_page(): void
    {
        $this->get('/tickets/create')->assertRedirect(route('login'));
        $this->post('/tickets', $this->payload())->assertRedirect(route('login'));
    }

    public function test_every_role_can_open_the_form(): void
    {
        foreach ([$this->admin, $this->manager, $this->member] as $user) {
            $this->actingAs($user)->get('/tickets/create')->assertOk();
        }
    }

    public function test_the_policy_answers_the_create_ability_for_every_role(): void
    {
        foreach ([$this->admin, $this->manager, $this->member] as $user) {
            $this->assertTrue($user->can('create', Ticket::class));
        }
    }

    public function test_the_form_has_the_fields(): void
    {
        $this->actingAs($this->member)->get('/tickets/create')
            ->assertSee('name="title"', false)
            ->assertSee('name="status"', false)
            ->assertSee('name="priority"', false)
            ->assertSee('name="category_id"', false)
            ->assertSee('name="due_date"', false);
    }

    public function test_the_form_offers_only_the_statuses_a_ticket_may_start_in(): void
    {
        $this->actingAs($this->member)->get('/tickets/create')
            ->assertSee('مفتوحة')
            ->assertSee('قيد التنفيذ')
            ->assertDontSee('تم الحل')
            ->assertDontSee('مغلقة');
    }

    public function test_a_valid_submit_creates_a_ticket_and_redirects_with_the_number(): void
    {
        $response = $this->actingAs($this->member)->post('/tickets', $this->payload());

        $response->assertRedirect(route('tickets.show', Ticket::query()->firstOrFail()));
        $response->assertSessionHas('status', fn (string $message) => str_contains($message, '#1'));

        $this->assertDatabaseHas('tickets', [
            'number' => 1,
            'title' => 'تذكرة جديدة',
            'status' => TicketStatus::Open->value,
            'priority' => TicketPriority::Medium->value,
            'assignee_id' => $this->member->id,
            'created_by' => $this->member->id,
        ]);
    }

    public function test_the_page_shows_the_success_message_with_the_number(): void
    {
        $response = $this->actingAs($this->member)->followingRedirects()->post('/tickets', $this->payload());

        $response->assertOk();
        $response->assertSee('تم إنشاء التذكرة رقم #1');
    }

    public function test_the_category_is_saved_from_the_form(): void
    {
        $category = Category::create(['name' => 'دعم فني']);

        $this->actingAs($this->member)
            ->post('/tickets', $this->payload(['category_id' => $category->id]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('tickets', ['number' => 1, 'category_id' => $category->id]);
    }

    public function test_a_ticket_can_be_created_without_a_category(): void
    {
        $this->actingAs($this->member)
            ->post('/tickets', $this->payload(['category_id' => '']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('tickets', ['number' => 1, 'category_id' => null]);
    }

    public function test_an_unknown_category_is_rejected(): void
    {
        $this->actingAs($this->member)
            ->post('/tickets', $this->payload(['category_id' => 999]))
            ->assertSessionHasErrors('category_id');

        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_the_form_offers_the_categories(): void
    {
        Category::create(['name' => 'دعم فني']);

        $this->actingAs($this->member)->get('/tickets/create')
            ->assertSee('دعم فني')
            ->assertSee('بدون تصنيف');
    }

    public function test_the_title_is_required(): void
    {
        $this->actingAs($this->member)
            ->post('/tickets', $this->payload(['title' => '']))
            ->assertSessionHasErrors('title');

        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_the_status_must_be_known(): void
    {
        $this->actingAs($this->member)
            ->post('/tickets', $this->payload(['status' => 'nowhere']))
            ->assertSessionHasErrors('status');

        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_a_ticket_cannot_be_created_resolved_or_closed(): void
    {
        foreach ([TicketStatus::Resolved->value, TicketStatus::Closed->value] as $status) {
            $this->actingAs($this->member)
                ->post('/tickets', $this->payload(['status' => $status]))
                ->assertSessionHasErrors('status');
        }

        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_the_priority_must_be_known(): void
    {
        $this->actingAs($this->member)
            ->post('/tickets', $this->payload(['priority' => 'nowhere']))
            ->assertSessionHasErrors('priority');

        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_the_due_date_must_be_a_date(): void
    {
        $this->actingAs($this->member)
            ->post('/tickets', $this->payload(['due_date' => 'not-a-date']))
            ->assertSessionHasErrors('due_date');

        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_a_member_cannot_choose_the_assignee(): void
    {
        $this->actingAs($this->member)
            ->post('/tickets', $this->payload(['assignee_id' => $this->other->id]))
            ->assertSessionHasErrors('assignee_id');

        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_an_admin_or_a_manager_can_choose_the_assignee(): void
    {
        $this->actingAs($this->admin)
            ->post('/tickets', $this->payload(['assignee_id' => $this->other->id]))
            ->assertSessionHasNoErrors();

        $this->actingAs($this->manager)
            ->post('/tickets', $this->payload(['assignee_id' => $this->member->id]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('tickets', ['number' => 1, 'assignee_id' => $this->other->id]);
        $this->assertDatabaseHas('tickets', ['number' => 2, 'assignee_id' => $this->member->id]);
    }

    public function test_the_form_does_not_offer_other_users_to_a_member(): void
    {
        $this->actingAs($this->member)->get('/tickets/create')
            ->assertOk()
            ->assertDontSee($this->other->name)
            ->assertDontSee($this->admin->name);
    }

    public function test_the_form_offers_the_assignees_to_an_admin(): void
    {
        $this->actingAs($this->admin)->get('/tickets/create')
            ->assertSee($this->other->name);
    }

    public function test_a_hundred_tickets_get_sequential_numbers(): void
    {
        $service = app(TicketService::class);

        for ($index = 0; $index < 100; $index++) {
            $service->create($this->admin, $this->payload());
        }

        $numbers = Ticket::query()
            ->orderBy('number')
            ->pluck('number')
            ->map(fn ($number) => (int) $number)
            ->all();

        $this->assertSame(range(1, 100), $numbers);
    }
}
