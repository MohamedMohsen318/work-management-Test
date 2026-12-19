<?php

namespace Tests\Feature\Tickets;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Role;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TicketShowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $manager;

    private User $member;

    private User $other;

    private Category $category;

    private Ticket $ticket;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $this->admin = $this->userWithRole(Role::ADMIN, 'سامي عبد الله', 'admin@work-management.test');
        $this->manager = $this->userWithRole(Role::PROJECT_MANAGER, 'منى فؤاد', 'manager@work-management.test');
        $this->member = $this->userWithRole(Role::MEMBER, 'كريم حسن', 'member@work-management.test');
        $this->other = $this->userWithRole(Role::MEMBER, 'هدى سليم', 'other@work-management.test');

        $this->category = Category::create(['name' => 'دعم فني']);

        $this->ticket = Ticket::create([
            'number' => 1,
            'title' => 'الفاتورة لا تُحفظ عند إضافة خصم',
            'status' => TicketStatus::Open->value,
            'priority' => TicketPriority::High->value,
            'assignee_id' => $this->member->id,
            'category_id' => $this->category->id,
            'due_date' => now()->addDays(3)->toDateString(),
            'created_by' => $this->admin->id,
        ]);
    }

    private function userWithRole(string $role, string $name, string $email): User
    {
        $user = User::factory()->create(['name' => $name, 'email' => $email]);

        $user->assignRole($role);

        return $user;
    }

    public function test_a_guest_is_redirected_to_the_login_page(): void
    {
        $this->get('/tickets/'.$this->ticket->id)->assertRedirect(route('login'));
    }

    public function test_an_admin_can_open_any_ticket(): void
    {
        $this->actingAs($this->admin)->get('/tickets/'.$this->ticket->id)->assertOk();
    }

    public function test_a_project_manager_can_open_any_ticket(): void
    {
        $this->actingAs($this->manager)->get('/tickets/'.$this->ticket->id)->assertOk();
    }

    public function test_a_member_can_open_their_own_ticket(): void
    {
        $this->actingAs($this->member)->get('/tickets/'.$this->ticket->id)->assertOk();
    }

    public function test_a_member_cannot_open_another_members_ticket(): void
    {
        // A ticket the user may not see answers 404, so the response does not reveal which ids exist.
        $this->actingAs($this->other)->get('/tickets/'.$this->ticket->id)->assertNotFound();
    }

    public function test_a_ticket_that_does_not_exist_is_not_found(): void
    {
        $this->actingAs($this->admin)->get('/tickets/999')->assertNotFound();
    }

    public function test_the_page_shows_the_ticket_data(): void
    {
        $this->actingAs($this->admin)->get('/tickets/'.$this->ticket->id)
            ->assertSee('الفاتورة لا تُحفظ عند إضافة خصم')
            ->assertSee('#1')
            ->assertSee($this->member->name)
            ->assertSee($this->admin->name)
            ->assertSee('دعم فني')
            ->assertSee('عالية');
    }

    public function test_the_tabs_start_on_the_activity_tab(): void
    {
        $this->actingAs($this->admin)->get('/tickets/'.$this->ticket->id)
            ->assertSee('لا يوجد نشاط بعد')
            ->assertDontSee('لا توجد مهام بعد');
    }

    public function test_each_tab_shows_its_own_empty_state(): void
    {
        $this->actingAs($this->admin)->get('/tickets/'.$this->ticket->id.'?tab=tasks')
            ->assertSee('لا توجد مهام بعد')
            ->assertDontSee('لا يوجد نشاط بعد');

        $this->actingAs($this->admin)->get('/tickets/'.$this->ticket->id.'?tab=attachments')
            ->assertSee('لا توجد مرفقات بعد')
            ->assertDontSee('لا توجد مهام بعد');
    }

    public function test_an_unknown_tab_falls_back_to_the_activity_tab(): void
    {
        $this->actingAs($this->admin)->get('/tickets/'.$this->ticket->id.'?tab=nowhere')
            ->assertSee('لا يوجد نشاط بعد');
    }

    public function test_the_page_stays_under_the_query_ceiling(): void
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $response = $this->actingAs($this->admin)->get('/tickets/'.$this->ticket->id);
        $queryCountForOneTicket = count(DB::getQueryLog());

        $response->assertOk();

        $this->assertLessThan(15, $queryCountForOneTicket);
    }

    public function test_the_list_links_to_the_ticket_page(): void
    {
        $this->actingAs($this->admin)->get('/tickets')
            ->assertSee(route('tickets.show', $this->ticket), false);
    }
}
