<?php

namespace Tests\Feature\Tickets;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Role;
use App\Models\Ticket;
use App\Models\TicketCounter;
use App\Models\User;
use App\Services\TicketService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class TicketCounterTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $this->admin = User::factory()->create(['name' => 'سامي عبد الله', 'email' => 'admin@work-management.test']);
        $this->admin->assignRole(Role::ADMIN);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(string $title): array
    {
        return [
            'title' => $title,
            'status' => TicketStatus::Open->value,
            'priority' => TicketPriority::Medium->value,
        ];
    }

    private function createTicket(string $title = 'تذكرة جديدة'): Ticket
    {
        return app(TicketService::class)->create($this->admin, $this->payload($title));
    }

    private function counter(): int
    {
        return (int) TicketCounter::query()->orderBy('id')->value('next_number');
    }

    public function test_the_first_two_tickets_on_an_empty_database_are_numbered_one_and_two(): void
    {
        $this->assertSame(1, $this->createTicket('التذكرة الأولى')->number);
        $this->assertSame(2, $this->createTicket('التذكرة الثانية')->number);
    }

    public function test_a_create_after_the_seeder_takes_the_number_after_the_highest_one(): void
    {
        $this->seed(DatabaseSeeder::class);

        $highest = (int) Ticket::query()->max('number');

        $ticket = $this->createTicket('تذكرة بعد التهيئة');

        $this->assertSame($highest + 1, $ticket->number);
        $this->assertSame($highest + 2, $this->counter());
    }

    public function test_deleting_the_newest_ticket_does_not_hand_its_number_out_again(): void
    {
        $this->createTicket('التذكرة الأولى');
        $newest = $this->createTicket('التذكرة الثانية');

        $newest->delete();

        $this->assertSame(3, $this->createTicket('التذكرة الثالثة')->number);
        $this->assertSame(0, Ticket::query()->where('number', 2)->count());
    }

    public function test_a_create_that_fails_after_the_number_was_read_does_not_burn_it(): void
    {
        Ticket::creating(function (): void {
            throw new RuntimeException('The create failed after the number was read.');
        });

        try {
            $this->createTicket();

            $this->fail('The create that failed was not raised.');
        } catch (RuntimeException $exception) {
            $this->assertSame('The create failed after the number was read.', $exception->getMessage());
        }

        $this->assertDatabaseCount('tickets', 0);
        $this->assertSame(1, $this->counter());

        Ticket::flushEventListeners();

        $this->assertSame(1, $this->createTicket()->number);
    }

    public function test_five_creates_in_a_row_never_share_a_number(): void
    {
        $numbers = [];

        for ($index = 1; $index <= 5; $index++) {
            $numbers[] = $this->createTicket('تذكرة رقم '.$index)->number;
        }

        $this->assertSame([1, 2, 3, 4, 5], $numbers);
        $this->assertSame(5, Ticket::query()->distinct()->count('number'));
    }

    public function test_a_missing_counter_row_is_rebuilt_from_the_tickets_that_exist(): void
    {
        $this->createTicket('التذكرة الأولى');
        $this->createTicket('التذكرة الثانية');

        TicketCounter::query()->delete();

        $this->assertSame(3, $this->createTicket('التذكرة الثالثة')->number);
        $this->assertSame(4, $this->counter());
    }
}
