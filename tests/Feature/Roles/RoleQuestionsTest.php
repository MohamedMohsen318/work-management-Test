<?php

namespace Tests\Feature\Roles;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RoleQuestionsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $manager;

    private User $member;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $this->admin = $this->userWithRole(Role::ADMIN, 'admin@work-management.test');
        $this->manager = $this->userWithRole(Role::PROJECT_MANAGER, 'manager@work-management.test');
        $this->member = $this->userWithRole(Role::MEMBER, 'member@work-management.test');
    }

    private function userWithRole(string $role, string $email): User
    {
        $user = User::factory()->create(['email' => $email]);

        $user->assignRole($role);

        return $user;
    }

    public function test_an_admin_answers_yes_to_the_three_questions(): void
    {
        $this->assertTrue($this->admin->canSeeAllTickets());
        $this->assertTrue($this->admin->canAssignTickets());
        $this->assertTrue($this->admin->canFilterByAssignee());
    }

    public function test_a_project_manager_answers_yes_to_the_three_questions(): void
    {
        $this->assertTrue($this->manager->canSeeAllTickets());
        $this->assertTrue($this->manager->canAssignTickets());
        $this->assertTrue($this->manager->canFilterByAssignee());
    }

    public function test_a_member_answers_no_to_the_three_questions(): void
    {
        $this->assertFalse($this->member->canSeeAllTickets());
        $this->assertFalse($this->member->canAssignTickets());
        $this->assertFalse($this->member->canFilterByAssignee());
    }

    public function test_the_roles_are_read_once_for_each_user(): void
    {
        $user = $this->member;

        DB::enableQueryLog();
        DB::flushQueryLog();

        $user->canSeeAllTickets();
        $user->canAssignTickets();
        $user->canFilterByAssignee();
        $user->hasRole(Role::MEMBER);

        $this->assertCount(1, DB::getQueryLog());
    }

    public function test_the_role_names_come_from_the_loaded_relation(): void
    {
        $user = User::query()->with('roles')->findOrFail($this->member->id);

        DB::enableQueryLog();
        DB::flushQueryLog();

        $this->assertTrue($user->hasRole(Role::MEMBER));
        $this->assertSame([Role::MEMBER], $user->roleNames());

        $this->assertCount(0, DB::getQueryLog());
    }

    public function test_a_page_reads_the_role_rows_once(): void
    {
        DB::enableQueryLog();
        DB::flushQueryLog();

        $this->actingAs($this->member)->get('/tickets')->assertOk();

        $roleReads = 0;

        foreach (DB::getQueryLog() as $entry) {
            if (str_contains((string) $entry['query'], 'role_user')) {
                $roleReads++;
            }
        }

        $this->assertSame(1, $roleReads);
    }

    public function test_a_role_change_is_read_back_after_the_change(): void
    {
        $user = User::query()->findOrFail($this->member->id);

        $this->assertFalse($user->hasRole(Role::ADMIN));

        $user->assignRole(Role::ADMIN);

        $this->assertTrue($user->hasRole(Role::ADMIN));
    }
}
