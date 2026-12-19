<?php

namespace Tests\Feature\Dashboard;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Role;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    /**
     * The dashboard asks for its data in a fixed number of queries: one grouped
     * count, one for the five newest tickets, one for their assignees, three for
     * the user counts and the request itself. The ceiling leaves room for that
     * without hiding a query per ticket.
     */
    private const QUERY_CEILING = 15;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();

        $user->assignRole($role);

        return $user;
    }

    public function test_a_guest_is_redirected_to_the_login_page(): void
    {
        $this->get('/home')->assertRedirect(route('login'));
    }

    public function test_the_dashboard_shows_the_counts_to_an_admin(): void
    {
        $admin = $this->userWithRole(Role::ADMIN);
        $this->userWithRole(Role::MEMBER);

        $response = $this->actingAs($admin)->get('/home');

        $response->assertOk();
        $response->assertViewHas('counts', [
            'users' => 2,
            'roles' => 3,
            'admins' => 1,
        ]);
        $response->assertSee('مديرو النظام');
    }

    public function test_the_dashboard_shows_the_empty_state(): void
    {
        $response = $this->actingAs($this->userWithRole(Role::MEMBER))->get('/home');

        $response->assertOk();
        $response->assertSee('لا توجد تذاكر بعد');
    }

    public function test_a_member_sees_no_admin_link_on_the_dashboard(): void
    {
        $response = $this->actingAs($this->userWithRole(Role::MEMBER))->get('/home');

        $response->assertDontSee('المستخدمون');
        $response->assertSee('مساحة عملك ستظهر هنا');
    }

    public function test_the_dashboard_renders_through_the_layout(): void
    {
        $response = $this->actingAs($this->userWithRole(Role::ADMIN))->get('/home');

        $response->assertSee('class="shell"', false);
        $response->assertSee('class="sidebar"', false);
        $response->assertSee('class="breadcrumb"', false);
    }

    public function test_the_admin_page_renders_through_the_layout(): void
    {
        $admin = $this->userWithRole(Role::ADMIN);

        $response = $this->actingAs($admin)->get('/admin/users');

        $response->assertOk();
        $response->assertSee('class="shell"', false);
        $response->assertSee('class="sidebar"', false);
        $response->assertSee($admin->email);
    }

    private function ticket(User $assignee, int $number, string $title, TicketStatus $status = TicketStatus::Open): Ticket
    {
        return Ticket::create([
            'number' => $number,
            'title' => $title,
            'status' => $status->value,
            'priority' => TicketPriority::Medium->value,
            'assignee_id' => $assignee->id,
            'created_by' => $assignee->id,
        ]);
    }

    /**
     * Every measurement starts from a fresh user instance. The page reads the roles
     * twice, once for the header that prints them and once for the permission check,
     * and both reads stay on the instance. Reusing one instance would pay for them
     * in the first measurement only, which makes the second look cheaper than it is.
     *
     * @return Collection<int, string>
     */
    private function queriesFor(User $user): Collection
    {
        $fresh = User::query()->findOrFail($user->id);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->actingAs($fresh)->get('/home')->assertOk();

        $queries = collect(DB::getQueryLog())->pluck('query');

        DB::disableQueryLog();

        return $queries;
    }

    public function test_the_newest_five_tickets_appear_newest_first(): void
    {
        $admin = $this->userWithRole(Role::ADMIN);

        foreach (range(1, 8) as $number) {
            $this->ticket($admin, $number, 'تذكرة رقم '.$number);
        }

        $response = $this->actingAs($admin)->get('/home');

        $response->assertOk();
        $response->assertSeeInOrder([
            'تذكرة رقم 8',
            'تذكرة رقم 7',
            'تذكرة رقم 6',
            'تذكرة رقم 5',
            'تذكرة رقم 4',
        ]);
        $response->assertDontSee('تذكرة رقم 3');
        $response->assertDontSee('لا توجد تذاكر بعد');
    }

    public function test_the_status_counts_are_right(): void
    {
        $admin = $this->userWithRole(Role::ADMIN);

        $this->ticket($admin, 1, 'تذكرة أولى');
        $this->ticket($admin, 2, 'تذكرة ثانية');
        $this->ticket($admin, 3, 'تذكرة ثالثة', TicketStatus::Resolved);

        $response = $this->actingAs($admin)->get('/home');

        $response->assertViewHas('ticketTotal', 3);
        $response->assertViewHas('statusCounts', fn (array $counts): bool => $counts[TicketStatus::Open->value]['count'] === 2
            && $counts[TicketStatus::Resolved->value]['count'] === 1
            && $counts[TicketStatus::Closed->value]['count'] === 0);
    }

    public function test_a_member_sees_only_their_own_tickets(): void
    {
        $member = $this->userWithRole(Role::MEMBER);
        $other = $this->userWithRole(Role::MEMBER);

        $this->ticket($member, 1, 'تذكرة العضو');
        $this->ticket($other, 2, 'تذكرة زميل');

        $response = $this->actingAs($member)->get('/home');

        $response->assertSee('تذكرة العضو');
        $response->assertDontSee('تذكرة زميل');
        $response->assertViewHas('ticketTotal', 1);
    }

    public function test_a_member_with_tickets_is_not_told_their_workspace_is_empty(): void
    {
        $member = $this->userWithRole(Role::MEMBER);

        $this->ticket($member, 1, 'تذكرة العضو');

        $response = $this->actingAs($member)->get('/home');

        $response->assertOk();
        $response->assertSee('تذكرة العضو');
        $response->assertDontSee('مساحة عملك ستظهر هنا');
    }

    public function test_a_member_runs_no_users_count_query(): void
    {
        $member = $this->userWithRole(Role::MEMBER);

        $this->ticket($member, 1, 'تذكرة العضو');

        $queries = $this->queriesFor($member);

        $this->assertSame([], $queries->filter(
            fn (string $query): bool => str_contains($query, 'count(*)') && str_contains($query, 'users')
        )->values()->all());
    }

    public function test_an_admin_does_run_the_users_count_query(): void
    {
        $queries = $this->queriesFor($this->userWithRole(Role::ADMIN));

        $this->assertNotSame([], $queries->filter(
            fn (string $query): bool => str_contains($query, 'count(*)') && str_contains($query, 'users')
        )->values()->all());
    }

    public function test_the_query_count_does_not_grow_with_the_number_of_tickets(): void
    {
        $admin = $this->userWithRole(Role::ADMIN);

        foreach (range(1, 3) as $number) {
            $this->ticket($admin, $number, 'تذكرة رقم '.$number);
        }

        $few = $this->queriesFor($admin)->count();

        foreach (range(4, 30) as $number) {
            $this->ticket($admin, $number, 'تذكرة رقم '.$number);
        }

        $many = $this->queriesFor($admin)->count();

        $this->assertSame($few, $many);
        $this->assertLessThan(self::QUERY_CEILING, $many);
    }
}
