<?php

namespace Tests\Feature\Dashboard;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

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
}
