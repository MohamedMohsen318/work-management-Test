<?php

namespace Tests\Feature\Activity;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Activity;
use App\Models\Role;
use App\Models\Ticket;
use App\Models\User;
use App\Services\ActivityRecorder;
use App\Services\TicketService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $member;

    private User $other;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $this->admin = $this->userWithRole(Role::ADMIN, 'سامي عبد الله', 'admin@work-management.test');
        $this->member = $this->userWithRole(Role::MEMBER, 'كريم فؤاد', 'member@work-management.test');
        $this->other = $this->userWithRole(Role::MEMBER, 'هدى سالم', 'other@work-management.test');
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
            'title' => 'الفاتورة لا تُحفظ عند إضافة خصم',
            'status' => TicketStatus::Open->value,
            'priority' => TicketPriority::Medium->value,
        ];
    }

    private function createdTicket(): Ticket
    {
        return app(TicketService::class)->create($this->member, $this->payload());
    }

    private function note(Ticket $ticket, string $note): Activity
    {
        return app(ActivityRecorder::class)->record($ticket, Activity::EVENT_CREATED, $this->admin, null, null, $note);
    }

    public function test_creating_a_ticket_writes_one_row(): void
    {
        $ticket = $this->createdTicket();

        $this->assertDatabaseCount('activities', 1);
        $this->assertDatabaseHas('activities', [
            'subject_type' => 'ticket',
            'subject_id' => $ticket->id,
            'actor_id' => $this->member->id,
            'actor_name' => 'كريم فؤاد',
            'event' => Activity::EVENT_CREATED,
            'old_value' => null,
            'new_value' => null,
            'note' => null,
        ]);
    }

    public function test_a_creation_that_fails_writes_no_row(): void
    {
        Ticket::creating(function (): void {
            throw new RuntimeException('The ticket could not be written.');
        });

        $raised = false;

        try {
            $this->createdTicket();
        } catch (RuntimeException $exception) {
            $raised = true;
            $this->assertSame('The ticket could not be written.', $exception->getMessage());
        }

        $this->assertTrue($raised, 'The create that failed was not raised.');

        $this->assertDatabaseCount('tickets', 0);
        $this->assertDatabaseCount('activities', 0);
    }

    public function test_a_row_that_cannot_be_written_leaves_no_ticket(): void
    {
        Activity::creating(function (): void {
            throw new RuntimeException('The activity could not be written.');
        });

        $raised = false;

        try {
            $this->createdTicket();
        } catch (RuntimeException $exception) {
            $raised = true;
            $this->assertSame('The activity could not be written.', $exception->getMessage());
        }

        $this->assertTrue($raised, 'The create that failed was not raised.');

        $this->assertDatabaseCount('tickets', 0);
        $this->assertDatabaseCount('activities', 0);
    }

    public function test_the_tab_lists_the_newest_row_first(): void
    {
        $ticket = $this->createdTicket();

        $this->note($ticket, 'ملاحظة أولى');
        $this->note($ticket, 'ملاحظة ثانية');

        $this->actingAs($this->admin)
            ->get('/tickets/'.$ticket->id.'?tab=activity')
            ->assertOk()
            ->assertSeeInOrder(['ملاحظة ثانية', 'ملاحظة أولى']);
    }

    public function test_a_ticket_with_no_rows_keeps_the_empty_state(): void
    {
        $ticket = Ticket::create([
            'number' => 1,
            'title' => 'تذكرة قديمة',
            'status' => TicketStatus::Open->value,
            'priority' => TicketPriority::Medium->value,
            'assignee_id' => $this->admin->id,
            'created_by' => $this->admin->id,
        ]);

        $this->actingAs($this->admin)
            ->get('/tickets/'.$ticket->id)
            ->assertOk()
            ->assertSee('لا يوجد نشاط بعد');
    }

    public function test_a_member_sees_the_log_of_their_own_ticket_only(): void
    {
        $mine = $this->createdTicket();
        $theirs = app(TicketService::class)->create($this->other, $this->payload());

        $this->actingAs($this->member)
            ->get('/tickets/'.$mine->id)
            ->assertOk()
            ->assertSee('أُنشئت التذكرة');

        $this->actingAs($this->member)
            ->get('/tickets/'.$theirs->id)
            ->assertNotFound();
    }

    public function test_a_row_keeps_the_actor_name_after_the_account_is_gone(): void
    {
        $ticket = $this->createdTicket();

        $this->member->delete();

        $this->assertDatabaseHas('activities', [
            'subject_id' => $ticket->id,
            'actor_id' => null,
            'actor_name' => 'كريم فؤاد',
        ]);

        $this->actingAs($this->admin)
            ->get('/tickets/'.$ticket->id)
            ->assertOk()
            ->assertSee('كريم فؤاد');
    }

    public function test_a_row_cannot_be_changed_or_removed(): void
    {
        $this->createdTicket();

        $activity = Activity::query()->firstOrFail();

        $this->assertFalse($activity->update(['note' => 'شيء آخر']));
        $this->assertNull($activity->fresh()?->note);

        $this->assertFalse($activity->delete());
        $this->assertDatabaseCount('activities', 1);
    }

    public function test_the_page_stays_under_the_query_ceiling_with_a_full_page_of_rows(): void
    {
        $ticket = $this->createdTicket();

        for ($index = 1; $index <= 14; $index++) {
            $this->note($ticket, 'ملاحظة '.$index);
        }

        DB::flushQueryLog();
        DB::enableQueryLog();
        $response = $this->actingAs($this->admin)->get('/tickets/'.$ticket->id.'?tab=activity');
        $queryCount = count(DB::getQueryLog());

        $response->assertOk();

        $this->assertLessThan(15, $queryCount, 'The ticket page ran '.$queryCount.' queries.');
    }
}
