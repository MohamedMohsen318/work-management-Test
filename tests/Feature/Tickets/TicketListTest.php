<?php

namespace Tests\Feature\Tickets;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Role;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TicketListTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $manager;

    private User $member;

    private User $other;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $this->admin = $this->userWithRole(Role::ADMIN, 'admin@work-management.test');
        $this->manager = $this->userWithRole(Role::PROJECT_MANAGER, 'manager@work-management.test');
        $this->member = $this->userWithRole(Role::MEMBER, 'member@work-management.test');
        $this->other = $this->userWithRole(Role::MEMBER, 'other@work-management.test');
    }

    private function userWithRole(string $role, string $email): User
    {
        $user = User::factory()->create(['email' => $email]);

        $user->assignRole($role);

        return $user;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function ticket(array $attributes = []): Ticket
    {
        $next = Ticket::query()->max('number');

        return Ticket::create(array_merge([
            'number' => is_int($next) ? $next + 1 : 1,
            'title' => 'تذكرة تجريبية',
            'status' => TicketStatus::Open->value,
            'priority' => TicketPriority::Medium->value,
            'assignee_id' => $this->member->id,
            'due_date' => now()->addDays(5)->toDateString(),
            'created_by' => $this->admin->id,
        ], $attributes));
    }

    public function test_a_guest_is_redirected_to_the_login_page(): void
    {
        $this->get('/tickets')->assertRedirect(route('login'));
    }

    public function test_every_role_can_open_the_list(): void
    {
        foreach ([$this->admin, $this->manager, $this->member] as $user) {
            $this->actingAs($user)->get('/tickets')->assertOk();
        }
    }

    public function test_an_admin_sees_the_tickets_of_everyone(): void
    {
        $this->ticket(['number' => 1, 'title' => 'تذكرة عضو الفريق']);
        $this->ticket(['number' => 2, 'title' => 'تذكرة شخص آخر', 'assignee_id' => $this->other->id]);

        $response = $this->actingAs($this->admin)->get('/tickets');

        $response->assertSee('تذكرة عضو الفريق');
        $response->assertSee('تذكرة شخص آخر');
    }

    public function test_a_member_sees_only_their_own_tickets(): void
    {
        $this->ticket(['number' => 1, 'title' => 'تذكرة عضو الفريق']);
        $this->ticket(['number' => 2, 'title' => 'تذكرة شخص آخر', 'assignee_id' => $this->other->id]);

        $response = $this->actingAs($this->member)->get('/tickets');

        $response->assertSee('تذكرة عضو الفريق');
        $response->assertDontSee('تذكرة شخص آخر');
    }

    public function test_the_status_filter_narrows_the_list(): void
    {
        $this->ticket(['number' => 1, 'title' => 'تذكرة مفتوحة', 'status' => TicketStatus::Open->value]);
        $this->ticket(['number' => 2, 'title' => 'تذكرة مغلقة', 'status' => TicketStatus::Closed->value]);

        $response = $this->actingAs($this->admin)->get('/tickets?status=closed');

        $response->assertSee('تذكرة مغلقة');
        $response->assertDontSee('تذكرة مفتوحة');
    }

    public function test_the_priority_filter_narrows_the_list(): void
    {
        $this->ticket(['number' => 1, 'title' => 'تذكرة عاجلة', 'priority' => TicketPriority::Urgent->value]);
        $this->ticket(['number' => 2, 'title' => 'تذكرة منخفضة', 'priority' => TicketPriority::Low->value]);

        $response = $this->actingAs($this->admin)->get('/tickets?priority=urgent');

        $response->assertSee('تذكرة عاجلة');
        $response->assertDontSee('تذكرة منخفضة');
    }

    public function test_the_assignee_filter_narrows_the_list(): void
    {
        $this->ticket(['number' => 1, 'title' => 'تذكرة عضو الفريق']);
        $this->ticket(['number' => 2, 'title' => 'تذكرة شخص آخر', 'assignee_id' => $this->other->id]);

        $response = $this->actingAs($this->admin)->get('/tickets?assignee='.$this->other->id);

        $response->assertSee('تذكرة شخص آخر');
        $response->assertDontSee('تذكرة عضو الفريق');
    }

    public function test_the_search_matches_a_title(): void
    {
        $this->ticket(['number' => 1, 'title' => 'خطأ في الفاتورة']);
        $this->ticket(['number' => 2, 'title' => 'تحسين صفحة البحث']);

        $response = $this->actingAs($this->admin)->get('/tickets?search='.urlencode('الفاتورة'));

        $response->assertSee('خطأ في الفاتورة');
        $response->assertDontSee('تحسين صفحة البحث');
    }

    public function test_the_search_matches_a_number(): void
    {
        $this->ticket(['number' => 12, 'title' => 'تذكرة رقم اثني عشر']);
        $this->ticket(['number' => 13, 'title' => 'تذكرة رقم ثلاثة عشر']);

        $response = $this->actingAs($this->admin)->get('/tickets?search=12');

        $response->assertSee('تذكرة رقم اثني عشر');
        $response->assertDontSee('تذكرة رقم ثلاثة عشر');
    }

    public function test_the_search_matches_a_number_written_with_a_hash(): void
    {
        $this->ticket(['number' => 12, 'title' => 'تذكرة رقم اثني عشر']);
        $this->ticket(['number' => 13, 'title' => 'تذكرة رقم ثلاثة عشر']);

        $response = $this->actingAs($this->admin)->get('/tickets?search='.urlencode('#12'));

        $response->assertSee('تذكرة رقم اثني عشر');
        $response->assertDontSee('تذكرة رقم ثلاثة عشر');
    }

    public function test_the_search_treats_a_percent_sign_literally(): void
    {
        $this->ticket(['number' => 1, 'title' => 'خصم 50% على الفاتورة']);
        $this->ticket(['number' => 2, 'title' => 'خطأ في الطباعة']);

        $response = $this->actingAs($this->admin)->get('/tickets?search='.urlencode('%'));

        $response->assertSee('خصم 50% على الفاتورة');
        $response->assertDontSee('خطأ في الطباعة');
    }

    public function test_the_search_treats_an_underscore_literally(): void
    {
        $this->ticket(['number' => 1, 'title' => 'ملف التقرير_السنوي']);
        $this->ticket(['number' => 2, 'title' => 'خطأ في الطباعة']);

        $response = $this->actingAs($this->admin)->get('/tickets?search='.urlencode('_'));

        $response->assertSee('ملف التقرير_السنوي');
        $response->assertDontSee('خطأ في الطباعة');
    }

    public function test_the_search_treats_the_escape_character_literally(): void
    {
        $this->ticket(['number' => 1, 'title' => 'تنبيه! الفاتورة متأخرة']);
        $this->ticket(['number' => 2, 'title' => 'خطأ في الطباعة']);

        $response = $this->actingAs($this->admin)->get('/tickets?search='.urlencode('!'));

        $response->assertSee('تنبيه! الفاتورة متأخرة');
        $response->assertDontSee('خطأ في الطباعة');
    }

    public function test_a_filter_survives_pagination(): void
    {
        for ($number = 1; $number <= 20; $number++) {
            $this->ticket(['number' => $number, 'status' => TicketStatus::Open->value]);
        }

        $response = $this->actingAs($this->admin)->get('/tickets?status=open');

        $response->assertSee('status=open', false);
        $response->assertSee('page=2', false);
    }

    public function test_the_page_does_not_run_more_queries_as_rows_grow(): void
    {
        for ($number = 1; $number <= 80; $number++) {
            $this->ticket(['number' => $number]);
        }

        DB::flushQueryLog();
        DB::enableQueryLog();
        $response = $this->actingAs($this->admin)->get('/tickets');
        $queryCountForEightyRows = count(DB::getQueryLog());

        $response->assertOk();
        $response->assertSee('page=2', false);

        $this->assertLessThan(15, $queryCountForEightyRows);
    }

    public function test_the_sidebar_shows_the_active_tickets_link(): void
    {
        $response = $this->actingAs($this->member)->get('/tickets');

        $response->assertSee('nav-item active', false);
    }

    public function test_the_list_starts_with_the_newest_ticket(): void
    {
        $this->ticket(['number' => 1, 'title' => 'التذكرة الأولى']);
        $this->ticket(['number' => 2, 'title' => 'التذكرة الثانية']);
        $this->ticket(['number' => 3, 'title' => 'التذكرة الثالثة']);

        $this->actingAs($this->admin)
            ->get('/tickets')
            ->assertSeeInOrder(['التذكرة الثالثة', 'التذكرة الثانية', 'التذكرة الأولى']);
    }

    public function test_the_newest_tickets_sit_on_the_first_page(): void
    {
        for ($number = 1; $number <= 16; $number++) {
            $this->ticket(['number' => $number, 'title' => 'تذكرة رقم '.sprintf('%02d', $number)]);
        }

        $firstPage = $this->actingAs($this->admin)->get('/tickets');

        $firstPage->assertSeeInOrder(['تذكرة رقم 16', 'تذكرة رقم 15', 'تذكرة رقم 02']);
        $firstPage->assertDontSee('تذكرة رقم 01');

        $secondPage = $this->actingAs($this->admin)->get('/tickets?page=2');

        $secondPage->assertSee('تذكرة رقم 01');
        $secondPage->assertDontSee('تذكرة رقم 16');
    }
}
