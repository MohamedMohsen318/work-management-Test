<?php

namespace Tests\Feature\Tickets;

use App\Models\Role;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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

    protected function tearDown(): void
    {
        Ticket::flushEventListeners();

        parent::tearDown();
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
            'status' => Ticket::STATUS_OPEN,
            'priority' => Ticket::PRIORITY_MEDIUM,
        ];
    }

    public function test_a_lost_race_on_the_number_is_tried_again(): void
    {
        Ticket::create([
            'number' => 1,
            'title' => 'التذكرة الأولى',
            'status' => Ticket::STATUS_OPEN,
            'priority' => Ticket::PRIORITY_MEDIUM,
            'created_by' => $this->admin->id,
        ]);

        $races = 0;

        Ticket::creating(function () use (&$races): void {
            if ($races > 0) {
                return;
            }

            $races++;

            // Another create slips in with the number this attempt just read, so
            // the insert below meets the unique index and the attempt fails.
            DB::table('tickets')->insert([
                'number' => 2,
                'title' => 'تذكرة سبقت',
                'status' => Ticket::STATUS_OPEN,
                'priority' => Ticket::PRIORITY_MEDIUM,
                'created_by' => $this->admin->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        $ticket = (new TicketService)->create($this->admin, $this->payload());

        $this->assertSame(1, $races);
        $this->assertSame(2, $ticket->number);
        $this->assertSame(1, Ticket::query()->where('number', 2)->count());
        $this->assertSame(2, Ticket::query()->count());
    }
}
