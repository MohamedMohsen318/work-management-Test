<?php

namespace Tests\Feature\Roles;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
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

    public function test_a_member_cannot_open_the_users_page(): void
    {
        $response = $this->actingAs($this->userWithRole(Role::MEMBER))->get('/admin/users');

        $response->assertForbidden();
    }

    public function test_a_project_manager_cannot_open_the_users_page(): void
    {
        $response = $this->actingAs($this->userWithRole(Role::PROJECT_MANAGER))->get('/admin/users');

        $response->assertForbidden();
    }

    public function test_a_user_without_a_role_cannot_open_the_users_page(): void
    {
        $response = $this->actingAs(User::factory()->create())->get('/admin/users');

        $response->assertForbidden();
    }

    public function test_an_admin_can_open_the_users_page(): void
    {
        $admin = $this->userWithRole(Role::ADMIN);

        $response = $this->actingAs($admin)->get('/admin/users');

        $response->assertOk();
        $response->assertSee($admin->email);
    }

    public function test_a_guest_is_redirected_to_the_login_page(): void
    {
        $response = $this->get('/admin/users');

        $response->assertRedirect(route('login'));
    }

    public function test_the_menu_shows_the_users_link_to_an_admin(): void
    {
        $response = $this->actingAs($this->userWithRole(Role::ADMIN))->get('/home');

        $response->assertSee('المستخدمون');
    }

    public function test_the_menu_hides_the_users_link_from_a_member(): void
    {
        $response = $this->actingAs($this->userWithRole(Role::MEMBER))->get('/home');

        $response->assertDontSee('المستخدمون');
    }
}
