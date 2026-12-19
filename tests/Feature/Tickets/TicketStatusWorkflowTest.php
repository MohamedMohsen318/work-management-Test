<?php

namespace Tests\Feature\Tickets;

use App\Enums\TicketStatus;
use App\Models\Role;
use App\Models\Ticket;
use App\Models\User;
use App\Support\TicketTransitions;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class TicketStatusWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $manager;

    private User $member;

    private User $other;

    private int $numbers = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $this->admin = $this->userWithRole(Role::ADMIN, 'سامي عبد الله', 'admin@work-management.test');
        $this->manager = $this->userWithRole(Role::PROJECT_MANAGER, 'منى حسن', 'manager@work-management.test');
        $this->member = $this->userWithRole(Role::MEMBER, 'كريم فؤاد', 'member@work-management.test');
        $this->other = $this->userWithRole(Role::MEMBER, 'هدى سالم', 'other@work-management.test');
    }

    private function userWithRole(string $role, string $name, string $email): User
    {
        $user = User::factory()->create(['name' => $name, 'email' => $email]);

        $user->assignRole($role);

        return $user;
    }

    private function ticket(string $status, ?User $assignee = null): Ticket
    {
        $this->numbers++;

        return Ticket::create([
            'number' => $this->numbers,
            'title' => 'تذكرة رقم '.$this->numbers,
            'status' => $status,
            'priority' => Ticket::PRIORITY_MEDIUM,
            'assignee_id' => ($assignee ?? $this->member)->id,
            'created_by' => $this->admin->id,
        ]);
    }

    /**
     * @param  array<string, string>  $body
     */
    private function move(User $user, Ticket $ticket, string $to, ?string $reason = null, ?string $expected = null): TestResponse
    {
        $body = [
            'status' => $to,
            'expected_status' => $expected ?? $ticket->status,
        ];

        if ($reason !== null) {
            $body['reason'] = $reason;
        }

        return $this->actingAs($user)->post('/tickets/'.$ticket->id.'/status', $body);
    }

    /**
     * The approved table: the status left, the status entered, the roles that may
     * make the move and the name the log records it under.
     *
     * @return list<array{0: string, 1: string, 2: list<string>, 3: string}>
     */
    private function table(): array
    {
        return [
            ['open', 'in_progress', ['admin', 'manager', 'member'], 'start'],
            ['in_progress', 'resolved', ['admin', 'manager', 'member'], 'resolve'],
            ['in_progress', 'open', ['admin', 'manager'], 'return_to_open'],
            ['resolved', 'in_progress', ['admin', 'manager'], 'reject'],
            ['open', 'closed', ['admin', 'manager'], 'close'],
            ['in_progress', 'closed', ['admin', 'manager'], 'close'],
            ['resolved', 'closed', ['admin', 'manager'], 'close'],
            ['closed', 'open', ['admin', 'manager'], 'reopen'],
        ];
    }

    private function reason(): string
    {
        return 'السبب مكتوب بوضوح هنا';
    }

    public function test_every_move_in_the_table_works_for_the_roles_that_may_make_it(): void
    {
        foreach ($this->table() as [$from, $to, $roles, $move]) {
            foreach ($roles as $role) {
                $user = $this->{$role};
                $ticket = $this->ticket($from, $user);
                $reason = in_array($move, ['close', 'reopen'], true) ? $this->reason() : null;

                $this->move($user, $ticket, $to, $reason)
                    ->assertRedirect(route('tickets.show', $ticket));

                $this->assertSame($to, $ticket->fresh()?->status, $role.' cannot make '.$from.' to '.$to.'.');
                $this->assertSame(1, $ticket->activities()->count(), 'The move '.$move.' did not write one row.');

                $this->assertDatabaseHas('activities', [
                    'subject_type' => 'ticket',
                    'subject_id' => $ticket->id,
                    'actor_id' => $user->id,
                    'event' => $move,
                    'old_value' => $from,
                    'new_value' => $to,
                    'note' => $reason,
                ]);
            }
        }
    }

    public function test_a_move_the_table_does_not_hold_is_rejected_for_every_role(): void
    {
        foreach (TicketStatus::values() as $from) {
            foreach (TicketStatus::values() as $to) {
                if (TicketTransitions::move(TicketStatus::from($from), TicketStatus::from($to)) !== null) {
                    continue;
                }

                foreach (['admin', 'manager', 'member'] as $role) {
                    $user = $this->{$role};
                    $ticket = $this->ticket($from, $user);

                    $this->move($user, $ticket, $to, $this->reason())
                        ->assertSessionHasErrors('status');

                    $this->assertSame($from, $ticket->fresh()?->status, $role.' moved '.$from.' to '.$to.'.');
                    $this->assertSame(0, $ticket->activities()->count());
                }
            }
        }
    }

    public function test_a_move_a_member_may_not_make_is_forbidden(): void
    {
        foreach ($this->table() as [$from, $to, $roles, $move]) {
            if (in_array('member', $roles, true)) {
                continue;
            }

            $ticket = $this->ticket($from, $this->member);

            $this->move($this->member, $ticket, $to, $this->reason())->assertForbidden();

            $this->assertSame($from, $ticket->fresh()?->status, 'A member made the move '.$move.'.');
            $this->assertSame(0, $ticket->activities()->count());
        }
    }

    public function test_a_member_cannot_close_their_own_ticket(): void
    {
        $ticket = $this->ticket('open', $this->member);

        $this->move($this->member, $ticket, 'closed', $this->reason())->assertForbidden();

        $this->assertSame('open', $ticket->fresh()?->status);
    }

    public function test_a_member_cannot_reopen_a_ticket(): void
    {
        $ticket = $this->ticket('closed', $this->member);

        $this->move($this->member, $ticket, 'open', $this->reason())->assertForbidden();

        $this->assertSame('closed', $ticket->fresh()?->status);
    }

    public function test_a_member_cannot_take_a_ticket_straight_to_resolved(): void
    {
        $ticket = $this->ticket('open', $this->member);

        $this->move($this->member, $ticket, 'resolved')->assertSessionHasErrors('status');

        $this->assertSame('open', $ticket->fresh()?->status);
    }

    public function test_a_member_starts_and_then_resolves_their_own_ticket(): void
    {
        $ticket = $this->ticket('open', $this->member);

        $this->move($this->member, $ticket, 'in_progress')->assertRedirect();

        $ticket->refresh();

        $this->move($this->member, $ticket, 'resolved')->assertRedirect();

        $this->assertSame('resolved', $ticket->fresh()?->status);
        $this->assertSame(2, $ticket->activities()->count());
    }

    public function test_a_member_cannot_move_a_ticket_that_is_not_theirs(): void
    {
        $ticket = $this->ticket('open', $this->other);

        $this->move($this->member, $ticket, 'in_progress')->assertNotFound();

        $this->assertSame('open', $ticket->fresh()?->status);
    }

    public function test_a_close_needs_a_reason(): void
    {
        $ticket = $this->ticket('open', $this->admin);

        $this->move($this->admin, $ticket, 'closed')->assertSessionHasErrors('reason');

        $this->assertSame('open', $ticket->fresh()?->status);
        $this->assertSame(0, $ticket->activities()->count());
    }

    public function test_a_close_reason_must_be_between_ten_and_five_hundred_characters(): void
    {
        $ticket = $this->ticket('open', $this->admin);

        $this->move($this->admin, $ticket, 'closed', 'قصير جدا')->assertSessionHasErrors('reason');
        $this->move($this->admin, $ticket, 'closed', str_repeat('ا', 501))->assertSessionHasErrors('reason');

        $this->assertSame('open', $ticket->fresh()?->status);
        $this->assertSame(0, $ticket->activities()->count());
    }

    public function test_a_reopen_needs_a_reason(): void
    {
        $ticket = $this->ticket('closed', $this->admin);

        $this->move($this->admin, $ticket, 'open')->assertSessionHasErrors('reason');

        $this->assertSame('closed', $ticket->fresh()?->status);
    }

    public function test_a_page_that_went_stale_is_refused(): void
    {
        $ticket = $this->ticket('open', $this->admin);

        $this->move($this->admin, $ticket, 'in_progress')->assertRedirect();

        // The same page, still showing the ticket as open, is sent again.
        $this->move($this->admin, $ticket, 'in_progress', null, 'open')
            ->assertSessionHasErrors('status');

        $this->assertSame('in_progress', $ticket->fresh()?->status);
        $this->assertSame(1, $ticket->activities()->count());
    }

    public function test_the_page_offers_the_moves_the_user_may_make(): void
    {
        $this->actingAs($this->admin)
            ->get('/tickets/'.$this->ticket('open', $this->admin)->id)
            ->assertSee('بدء العمل')
            ->assertSee('إغلاق');

        $this->actingAs($this->member)
            ->get('/tickets/'.$this->ticket('open', $this->member)->id)
            ->assertSee('بدء العمل')
            ->assertDontSee('إغلاق');

        $this->actingAs($this->admin)
            ->get('/tickets/'.$this->ticket('closed', $this->admin)->id)
            ->assertSee('إعادة الفتح');
    }

    public function test_the_activity_tab_shows_the_move_in_its_labels_and_its_reason(): void
    {
        $ticket = $this->ticket('open', $this->admin);
        $reason = 'أُغلقت لأن العميل لم يعد يحتاجها';

        $this->move($this->admin, $ticket, 'closed', $reason)->assertRedirect();

        $this->actingAs($this->admin)
            ->get('/tickets/'.$ticket->id)
            ->assertSee('إغلاق')
            ->assertSee('من مفتوحة إلى مغلقة')
            ->assertSee($reason);
    }

    public function test_a_guest_is_sent_to_the_login_page(): void
    {
        $ticket = $this->ticket('open', $this->admin);

        $this->post('/tickets/'.$ticket->id.'/status', [
            'status' => 'in_progress',
            'expected_status' => 'open',
        ])->assertRedirect(route('login'));

        $this->assertSame('open', $ticket->fresh()?->status);
    }
}
