<?php

namespace Tests\Feature\Tickets;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Role;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketCreatorTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $manager;

    private User $member;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $this->admin = $this->userWithRole(Role::ADMIN, 'سامي عبد الله', 'admin@work-management.test');
        $this->manager = $this->userWithRole(Role::PROJECT_MANAGER, 'منى فؤاد', 'manager@work-management.test');
        $this->member = $this->userWithRole(Role::MEMBER, 'كريم حسن', 'member@work-management.test');
    }

    private function userWithRole(string $role, string $name, string $email): User
    {
        $user = User::factory()->create(['name' => $name, 'email' => $email]);

        $user->assignRole($role);

        return $user;
    }

    private function ticket(User $creator): Ticket
    {
        return Ticket::create([
            'number' => 1,
            'title' => 'تذكرة صاحبها محذوف',
            'status' => TicketStatus::Open->value,
            'priority' => TicketPriority::Medium->value,
            'assignee_id' => $this->member->id,
            'created_by' => $creator->id,
        ]);
    }

    public function test_deleting_the_creator_keeps_the_ticket(): void
    {
        $ticket = $this->ticket($this->admin);

        $this->admin->delete();

        $ticket->refresh();

        $this->assertDatabaseHas('tickets', ['id' => $ticket->id, 'number' => 1]);
        $this->assertNull($ticket->created_by);
        $this->assertNull($ticket->creator);
    }

    public function test_the_ticket_page_stands_without_a_creator(): void
    {
        $ticket = $this->ticket($this->admin);

        $this->admin->delete();

        $this->actingAs($this->manager)
            ->get('/tickets/'.$ticket->id)
            ->assertOk()
            ->assertSee('غير معروف');
    }
}
