<?php

namespace Tests\Feature\Tickets;

use App\Enums\TaskStatus;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Role;
use App\Models\Task;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TaskTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $manager;

    private User $member;

    private User $other;

    private Ticket $ticket;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $this->admin = $this->userWithRole(Role::ADMIN, 'سامي عبد الله', 'admin@work-management.test');
        $this->manager = $this->userWithRole(Role::PROJECT_MANAGER, 'منى فؤاد', 'manager@work-management.test');
        $this->member = $this->userWithRole(Role::MEMBER, 'كريم حسن', 'member@work-management.test');
        $this->other = $this->userWithRole(Role::MEMBER, 'هدى سليم', 'other@work-management.test');

        $this->ticket = $this->ticketFor($this->member, 1, 'الفاتورة لا تُحفظ عند إضافة خصم');
    }

    private function userWithRole(string $role, string $name, string $email): User
    {
        $user = User::factory()->create(['name' => $name, 'email' => $email]);

        $user->assignRole($role);

        return $user;
    }

    private function ticketFor(User $assignee, int $number, string $title): Ticket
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

    private function task(array $attributes): Task
    {
        return $this->ticket->tasks()->create($attributes + [
            'title' => 'مراجعة الفاتورة',
            'status' => TaskStatus::Open->value,
        ]);
    }

    private function tasksPage(): string
    {
        return '/tickets/'.$this->ticket->id.'?tab=tasks';
    }

    public function test_a_task_is_stored_with_its_ticket_and_its_assignee(): void
    {
        $this->actingAs($this->admin)
            ->post('/tickets/'.$this->ticket->id.'/tasks', [
                'title' => 'إضافة تصفية بالتاريخ',
                'status' => TaskStatus::Open->value,
                'assignee_id' => $this->member->id,
                'due_date' => '2027-01-10',
            ])
            ->assertRedirect(route('tickets.show', ['ticket' => $this->ticket, 'tab' => 'tasks']));

        $this->assertDatabaseCount('tasks', 1);
        $this->assertDatabaseHas('tasks', [
            'ticket_id' => $this->ticket->id,
            'title' => 'إضافة تصفية بالتاريخ',
            'status' => TaskStatus::Open->value,
            'assignee_id' => $this->member->id,
            'due_date' => '2027-01-10',
        ]);
    }

    public function test_the_tab_lists_a_task_with_its_assignee_its_due_date_and_its_state(): void
    {
        $this->task([
            'title' => 'مراجعة التقرير الشهري',
            'status' => TaskStatus::Completed->value,
            'assignee_id' => $this->member->id,
            'due_date' => '2027-01-10',
        ]);

        $this->actingAs($this->admin)->get($this->tasksPage())
            ->assertOk()
            ->assertSee('مراجعة التقرير الشهري')
            ->assertSee($this->member->name)
            ->assertSee('2027-01-10')
            ->assertSee('مكتملة');
    }

    public function test_the_tab_offers_the_tasks_section_with_its_empty_state(): void
    {
        $this->actingAs($this->member)->get($this->tasksPage())
            ->assertOk()
            ->assertSee(route('tickets.show', ['ticket' => $this->ticket, 'tab' => 'tasks']), false)
            ->assertSee('لا توجد مهام بعد')
            ->assertSee('إضافة المهمة');
    }

    public function test_a_draft_task_is_not_counted_in_the_progress(): void
    {
        $this->task(['status' => TaskStatus::Completed->value]);
        $this->task(['title' => 'مهمة قيد التنفيذ']);
        $this->task(['title' => 'مهمة أخرى']);
        $this->task(['title' => 'مهمة لم تبدأ', 'status' => TaskStatus::Draft->value]);

        $this->actingAs($this->admin)->get($this->tasksPage())
            ->assertOk()
            ->assertSee('33%')
            ->assertSee('مكتملة 1 من 3')
            ->assertSee('المسودات لا تُحتسب في النسبة')
            ->assertSee('مسودة');
    }

    public function test_completed_tasks_move_the_progress_percentage(): void
    {
        $first = $this->task(['title' => 'المهمة الأولى']);
        $this->task(['title' => 'المهمة الثانية']);

        $this->actingAs($this->admin)->get($this->tasksPage())
            ->assertOk()
            ->assertSee('0%')
            ->assertSee('مكتملة 0 من 2');

        $this->actingAs($this->admin)
            ->post('/tickets/'.$this->ticket->id.'/tasks/'.$first->id.'/status', ['status' => TaskStatus::Completed->value])
            ->assertRedirect(route('tickets.show', ['ticket' => $this->ticket, 'tab' => 'tasks']));

        $this->actingAs($this->admin)->get($this->tasksPage())
            ->assertOk()
            ->assertSee('50%')
            ->assertSee('مكتملة 1 من 2');
    }

    public function test_an_open_task_whose_due_date_has_passed_is_marked_overdue(): void
    {
        $this->task(['title' => 'مهمة التأشيرة', 'due_date' => now()->subDay()->toDateString()]);

        $this->assertTrue($this->ticket->tasks()->firstOrFail()->isOverdue());

        $this->actingAs($this->admin)->get($this->tasksPage())
            ->assertOk()
            ->assertSee('متأخرة');
    }

    public function test_an_open_task_due_today_is_not_overdue(): void
    {
        $this->task(['title' => 'مهمة اليوم', 'due_date' => now()->toDateString()]);

        $this->assertFalse($this->ticket->tasks()->firstOrFail()->isOverdue());

        $this->actingAs($this->admin)->get($this->tasksPage())
            ->assertOk()
            ->assertDontSee('متأخرة');
    }

    public function test_a_task_that_is_not_open_is_never_overdue(): void
    {
        $this->task(['title' => 'مهمة أُغلقت بعد موعدها', 'status' => TaskStatus::Completed->value, 'due_date' => now()->subWeek()->toDateString()]);
        $this->task(['title' => 'مسودة قديمة', 'status' => TaskStatus::Draft->value, 'due_date' => now()->subWeek()->toDateString()]);

        $this->assertSame(0, $this->ticket->tasks()->get()->filter(fn (Task $task): bool => $task->isOverdue())->count());

        $this->actingAs($this->admin)->get($this->tasksPage())
            ->assertOk()
            ->assertDontSee('متأخرة');
    }

    public function test_a_task_moves_from_draft_to_open_and_then_to_completed(): void
    {
        $task = $this->task(['title' => 'مهمة مسودة', 'status' => TaskStatus::Draft->value]);

        $this->actingAs($this->admin)
            ->post('/tickets/'.$this->ticket->id.'/tasks/'.$task->id.'/status', ['status' => TaskStatus::Open->value])
            ->assertRedirect(route('tickets.show', ['ticket' => $this->ticket, 'tab' => 'tasks']));

        $this->assertSame(TaskStatus::Open->value, $task->fresh()?->status);

        $this->actingAs($this->admin)
            ->post('/tickets/'.$this->ticket->id.'/tasks/'.$task->id.'/status', ['status' => TaskStatus::Completed->value]);

        $this->assertSame(TaskStatus::Completed->value, $task->fresh()?->status);
    }

    public function test_a_completed_task_can_be_reopened(): void
    {
        $task = $this->task(['status' => TaskStatus::Completed->value]);

        $this->actingAs($this->admin)
            ->post('/tickets/'.$this->ticket->id.'/tasks/'.$task->id.'/status', ['status' => TaskStatus::Open->value])
            ->assertRedirect(route('tickets.show', ['ticket' => $this->ticket, 'tab' => 'tasks']));

        $this->assertSame(TaskStatus::Open->value, $task->fresh()?->status);
    }

    public function test_a_draft_task_cannot_jump_straight_to_completed(): void
    {
        $task = $this->task(['status' => TaskStatus::Draft->value]);

        $this->actingAs($this->admin)
            ->post('/tickets/'.$this->ticket->id.'/tasks/'.$task->id.'/status', ['status' => TaskStatus::Completed->value])
            ->assertSessionHasErrors('status');

        $this->assertSame(TaskStatus::Draft->value, $task->fresh()?->status);
    }

    public function test_a_task_needs_a_title(): void
    {
        $this->actingAs($this->admin)
            ->post('/tickets/'.$this->ticket->id.'/tasks', ['title' => '   ', 'status' => TaskStatus::Open->value])
            ->assertSessionHasErrors('title');

        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_a_members_task_belongs_to_the_member(): void
    {
        $this->actingAs($this->member)
            ->post('/tickets/'.$this->ticket->id.'/tasks', [
                'title' => 'مهمة عضو الفريق',
                'status' => TaskStatus::Open->value,
            ])
            ->assertRedirect(route('tickets.show', ['ticket' => $this->ticket, 'tab' => 'tasks']));

        $this->assertDatabaseHas('tasks', [
            'ticket_id' => $this->ticket->id,
            'title' => 'مهمة عضو الفريق',
            'assignee_id' => $this->member->id,
        ]);
    }

    public function test_a_member_cannot_give_a_task_to_someone_else(): void
    {
        $this->actingAs($this->member)
            ->post('/tickets/'.$this->ticket->id.'/tasks', [
                'title' => 'مهمة عضو الفريق',
                'status' => TaskStatus::Open->value,
                'assignee_id' => $this->other->id,
            ])
            ->assertSessionHasErrors('assignee_id');

        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_a_member_who_cannot_see_the_ticket_cannot_add_a_task(): void
    {
        $this->actingAs($this->other)
            ->post('/tickets/'.$this->ticket->id.'/tasks', [
                'title' => 'محاولة',
                'status' => TaskStatus::Open->value,
            ])
            ->assertNotFound();

        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_a_task_cannot_be_moved_through_another_ticket(): void
    {
        $task = $this->task(['title' => 'مهمة التذكرة الأولى']);
        $second = $this->ticketFor($this->member, 2, 'التذكرة الثانية');

        $this->actingAs($this->admin)
            ->post('/tickets/'.$second->id.'/tasks/'.$task->id.'/status', ['status' => TaskStatus::Completed->value])
            ->assertNotFound();

        $this->assertSame(TaskStatus::Open->value, $task->fresh()?->status);
    }

    public function test_a_guest_is_sent_to_the_login_page(): void
    {
        $this->post('/tickets/'.$this->ticket->id.'/tasks', [
            'title' => 'محاولة',
            'status' => TaskStatus::Open->value,
        ])->assertRedirect(route('login'));

        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_the_tasks_tab_stays_under_the_query_ceiling(): void
    {
        $this->task(['title' => 'المهمة الأولى']);
        $this->task(['title' => 'المهمة الثانية']);

        DB::flushQueryLog();
        DB::enableQueryLog();
        $response = $this->actingAs($this->admin)->get($this->tasksPage());
        $queryCount = count(DB::getQueryLog());

        $response->assertOk();

        $this->assertLessThan(15, $queryCount);
    }
}
