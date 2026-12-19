<?php

namespace Tests\Feature\Tickets;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Role;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class AssigneeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $member;

    private User $other;

    private User $withoutRole;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $this->admin = $this->userWithRole(Role::ADMIN, 'سامي عبد الله', 'admin@work-management.test');
        $this->member = $this->userWithRole(Role::MEMBER, 'كريم حسن', 'member@work-management.test');
        $this->other = $this->userWithRole(Role::MEMBER, 'هدى سليم', 'other@work-management.test');

        $this->withoutRole = User::factory()->create([
            'name' => 'بلا دور',
            'email' => 'norole@work-management.test',
        ]);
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
        ], $overrides);
    }

    private function ticket(User $assignee, int $number, string $title): Ticket
    {
        return Ticket::create([
            'number' => $number,
            'title' => $title,
            'status' => TicketStatus::Open->value,
            'priority' => TicketPriority::Medium->value,
            'assignee_id' => $assignee->id,
            'created_by' => $this->admin->id,
        ]);
    }

    public function test_a_user_without_a_role_cannot_be_chosen_as_the_assignee(): void
    {
        $this->actingAs($this->admin)
            ->post('/tickets', $this->payload(['assignee_id' => $this->withoutRole->id]))
            ->assertSessionHasErrors('assignee_id');

        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_a_user_with_a_role_can_be_chosen_as_the_assignee(): void
    {
        $this->actingAs($this->admin)
            ->post('/tickets', $this->payload(['assignee_id' => $this->member->id]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('tickets', ['assignee_id' => $this->member->id]);
    }

    public function test_the_picker_lists_only_the_users_with_a_role(): void
    {
        $this->actingAs($this->admin)
            ->get('/tickets/create')
            ->assertSee($this->member->name)
            ->assertDontSee($this->withoutRole->name);
    }

    public function test_a_member_does_not_get_the_assignee_filter(): void
    {
        $this->ticket($this->member, 1, 'تذكرة كريم');
        $this->ticket($this->other, 2, 'تذكرة هدى');

        $this->actingAs($this->member)
            ->get('/tickets?assignee='.$this->other->id)
            ->assertSee('تذكرة كريم')
            ->assertDontSee('تذكرة هدى');
    }

    public function test_a_non_numeric_assignee_gives_one_message(): void
    {
        $this->actingAs($this->admin)
            ->post('/tickets', $this->payload(['assignee_id' => 'not-a-number']))
            ->assertSessionHasErrors(['assignee_id' => 'المسؤول المختار غير صحيح.']);

        $errors = session('errors');

        $this->assertInstanceOf(ViewErrorBag::class, $errors);
        $this->assertCount(1, $errors->get('assignee_id'));

        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_an_unknown_assignee_gets_the_message_from_the_request(): void
    {
        $this->actingAs($this->admin)
            ->post('/tickets', $this->payload(['assignee_id' => 999999]))
            ->assertSessionHasErrors(['assignee_id' => 'المسؤول المختار غير موجود.']);

        $this->assertDatabaseCount('tickets', 0);
    }
}
