<?php

namespace Tests\Feature\Tickets;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Role;
use App\Models\Ticket;
use App\Models\TicketCounter;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\StaleNumberOnceTicketService;
use Tests\TestCase;

class TicketNumberRetryTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $this->admin = $this->userWithRole(Role::ADMIN, 'سامي عبد الله', 'admin@work-management.test');
    }

    private function userWithRole(string $role, string $name, string $email): User
    {
        $user = User::factory()->create(['name' => $name, 'email' => $email]);

        $user->assignRole($role);

        return $user;
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        return [
            'title' => 'تذكرة بعد خسارة السباق',
            'status' => TicketStatus::Open->value,
            'priority' => TicketPriority::Medium->value,
        ];
    }

    private function ticket(int $number, string $title): Ticket
    {
        return Ticket::create([
            'number' => $number,
            'title' => $title,
            'status' => TicketStatus::Open->value,
            'priority' => TicketPriority::Medium->value,
            'assignee_id' => $this->admin->id,
            'created_by' => $this->admin->id,
        ]);
    }

    public function test_a_lost_race_on_the_number_is_tried_again(): void
    {
        // The first attempt answers with 2, which a row written outside the counter
        // already took, so the insert collides on the unique index.
        $this->ticket(1, 'التذكرة الأولى');
        $this->ticket(2, 'التذكرة التي سبقت');

        // The two rows above are written by hand, so the counter is moved past them
        // the way the seeder does it. A number still collides when it was written by
        // something other than the counter, and the retry is what recovers from that.
        TicketCounter::syncWithTickets();

        $service = new StaleNumberOnceTicketService;

        $ticket = $service->create($this->admin, $this->payload());

        $this->assertSame(2, $service->attempts);
        $this->assertSame(3, $ticket->number);
        $this->assertSame(1, Ticket::query()->where('number', 3)->count());
        $this->assertSame(3, Ticket::query()->count());
    }
}
