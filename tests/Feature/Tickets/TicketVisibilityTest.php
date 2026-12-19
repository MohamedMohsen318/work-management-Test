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

class TicketVisibilityTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $member;

    private User $other;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $this->admin = $this->userWithRole(Role::ADMIN, 'admin@work-management.test');
        $this->member = $this->userWithRole(Role::MEMBER, 'member@work-management.test');
        $this->other = $this->userWithRole(Role::MEMBER, 'other@work-management.test');
    }

    private function userWithRole(string $role, string $email): User
    {
        $user = User::factory()->create(['email' => $email]);

        $user->assignRole($role);

        return $user;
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

    /**
     * The list and the ticket page answer from the same rule: a ticket the list
     * hands out has to open, and a ticket it leaves out has to be not found.
     * The two drifted apart when the refusal became a 404.
     */
    public function test_every_ticket_the_list_returns_opens_and_every_other_one_is_not_found(): void
    {
        $this->ticket($this->member, 1, 'تذكرة عضو الفريق الأولى');
        $this->ticket($this->member, 2, 'تذكرة عضو الفريق الثانية');
        $this->ticket($this->other, 3, 'تذكرة شخص آخر');
        $this->ticket($this->other, 4, 'تذكرة شخص آخر أيضًا');

        $list = $this->actingAs($this->member)->get('/tickets');

        $list->assertOk();
        $list->assertSee('تذكرة عضو الفريق الأولى');
        $list->assertSee('تذكرة عضو الفريق الثانية');
        $list->assertDontSee('تذكرة شخص آخر');

        $html = (string) $list->getContent();
        $listed = 0;

        foreach (Ticket::query()->orderBy('number')->get() as $ticket) {
            $onTheList = str_contains($html, 'href="'.route('tickets.show', $ticket).'"');

            $status = $this->actingAs($this->member)
                ->get(route('tickets.show', $ticket))
                ->getStatusCode();

            if ($onTheList) {
                $listed++;

                $this->assertSame(200, $status, 'The list returned ticket #'.$ticket->number.' but its page answered '.$status.'.');
            } else {
                $this->assertSame(404, $status, 'The list left ticket #'.$ticket->number.' out but its page answered '.$status.'.');
            }
        }

        $this->assertSame(2, $listed, 'The list did not return exactly the tickets of the member.');
    }
}
