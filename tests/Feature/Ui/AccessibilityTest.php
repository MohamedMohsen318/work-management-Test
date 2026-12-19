<?php

namespace Tests\Feature\Ui;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Role;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessibilityTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Ticket $ticket;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $this->admin = User::factory()->create(['name' => 'سامي عبد الله']);

        $this->admin->assignRole(Role::ADMIN);

        $this->ticket = $this->makeTicket(1, 'تذكرة الوصول');
    }

    private function makeTicket(int $number, string $title): Ticket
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

    public function test_the_active_menu_item_is_marked(): void
    {
        $response = $this->actingAs($this->admin)->get('/tickets');

        $response->assertOk();
        $response->assertSee('href="'.route('tickets.index').'" class="nav-item active" aria-current="page"', false);
        $this->assertSame(1, substr_count($response->getContent(), 'aria-current="page"'));
    }

    public function test_the_dashboard_menu_item_is_marked_on_the_dashboard(): void
    {
        $this->actingAs($this->admin)->get('/home')
            ->assertSee('href="'.route('home').'" class="nav-item active" aria-current="page"', false);
    }

    public function test_the_active_tab_is_marked(): void
    {
        $this->actingAs($this->admin)->get('/tickets/'.$this->ticket->id)
            ->assertSee('class="tab active" aria-current="page"', false);
    }

    public function test_the_list_headers_are_scoped(): void
    {
        $response = $this->actingAs($this->admin)->get('/tickets');

        $response->assertOk();
        $this->assertSame(6, substr_count($response->getContent(), '<th scope="col">'));
    }

    public function test_the_pager_has_a_label(): void
    {
        foreach (range(2, 16) as $number) {
            $this->makeTicket($number, 'تذكرة رقم '.$number);
        }

        $this->actingAs($this->admin)->get('/tickets')
            ->assertSee('aria-label="ترقيم الصفحات"', false);
    }
}
