<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\CategorySeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoUserSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\TicketSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class SeedingTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_local_seed_creates_the_demo_accounts_and_the_tickets(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseHas('users', ['email' => 'admin@work-management.test']);
        $this->assertDatabaseHas('users', ['email' => 'manager@work-management.test']);
        $this->assertDatabaseHas('users', ['email' => 'member@work-management.test']);
        $this->assertDatabaseCount('roles', 3);
        $this->assertDatabaseCount('categories', 4);
        $this->assertDatabaseCount('tickets', 50);
    }

    public function test_the_production_seed_skips_the_demo_accounts_and_the_tickets(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config(['app.admin_password' => 'Production@12345']);

        Artisan::call('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true]);

        $this->assertDatabaseHas('users', ['email' => 'admin@work-management.test']);
        $this->assertDatabaseMissing('users', ['email' => 'manager@work-management.test']);
        $this->assertDatabaseMissing('users', ['email' => 'member@work-management.test']);
        $this->assertDatabaseCount('roles', 3);
        $this->assertDatabaseCount('categories', 4);
        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_the_admin_password_comes_from_the_configuration(): void
    {
        $this->seed(RoleSeeder::class);
        config(['app.admin_password' => 'FromConfig@12345']);

        $this->seed(AdminUserSeeder::class);

        $password = User::query()->where('email', 'admin@work-management.test')->value('password');

        $this->assertIsString($password);
        $this->assertTrue(Hash::check('FromConfig@12345', $password));
    }

    public function test_the_admin_seeder_stops_in_production_without_a_password(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config(['app.admin_password' => null]);

        $this->expectException(RuntimeException::class);

        app(AdminUserSeeder::class)->run();
    }

    public function test_reseeding_does_not_reset_the_admin_password(): void
    {
        $this->seed(RoleSeeder::class);
        $this->seed(AdminUserSeeder::class);

        User::query()->where('email', 'admin@work-management.test')->firstOrFail()
            ->update(['password' => 'Changed@12345']);

        $this->seed(AdminUserSeeder::class);

        $this->assertAdminPasswordIs('Changed@12345');
    }

    public function test_a_new_configured_password_does_not_replace_the_password_of_an_existing_admin(): void
    {
        $this->seed(RoleSeeder::class);
        config(['app.admin_password' => 'First@12345']);
        $this->seed(AdminUserSeeder::class);

        config(['app.admin_password' => 'Second@12345']);
        $this->seed(AdminUserSeeder::class);

        $this->assertAdminPasswordIs('First@12345');
    }

    public function test_the_admin_seeder_stops_outside_local_and_testing_without_a_password(): void
    {
        $this->seed(RoleSeeder::class);
        $this->app->detectEnvironment(fn () => 'staging');
        config(['app.admin_password' => null]);

        $this->expectException(RuntimeException::class);

        app(AdminUserSeeder::class)->run();
    }

    public function test_a_production_reseed_needs_no_password_when_the_admin_exists(): void
    {
        $this->seed(RoleSeeder::class);
        config(['app.admin_password' => 'First@12345']);
        $this->seed(AdminUserSeeder::class);

        $this->app->detectEnvironment(fn () => 'production');
        config(['app.admin_password' => null]);

        app(AdminUserSeeder::class)->run();

        $this->assertDatabaseCount('users', 1);
        $this->assertAdminPasswordIs('First@12345');
    }

    public function test_the_admin_seeder_refuses_to_promote_an_existing_account(): void
    {
        $this->seed(RoleSeeder::class);
        $member = User::factory()->create(['email' => 'admin@work-management.test']);
        $member->assignRole(Role::MEMBER);

        $message = null;

        try {
            app(AdminUserSeeder::class)->run();
        } catch (RuntimeException $exception) {
            $message = $exception->getMessage();
        }

        $this->assertNotNull($message, 'The seeder did not stop on an existing account that is not an admin.');
        $this->assertStringContainsString('admin@work-management.test', $message);
        $this->assertFalse($member->hasRole(Role::ADMIN));
    }

    public function test_seeding_twice_leaves_the_same_data(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('users', 3);
        $this->assertDatabaseCount('roles', 3);
        $this->assertDatabaseCount('categories', 4);
        $this->assertDatabaseCount('tickets', 50);
    }

    public function test_the_ticket_seeder_reads_the_creator_from_the_admin_email_setting(): void
    {
        config(['app.admin_email' => 'owner@work-management.test']);

        $this->seed(RoleSeeder::class);
        $this->seed(CategorySeeder::class);
        $this->seed(AdminUserSeeder::class);
        $this->seed(TicketSeeder::class);

        $owner = User::query()->where('email', 'owner@work-management.test')->firstOrFail();

        $this->assertSame(50, Ticket::query()->where('created_by', $owner->id)->count());
    }

    public function test_the_demo_account_seeder_stops_outside_local_and_testing(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        $this->expectException(RuntimeException::class);

        app(DemoUserSeeder::class)->run();
    }

    public function test_the_demo_account_seeder_creates_nothing_when_it_stops(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        try {
            app(DemoUserSeeder::class)->run();
        } catch (RuntimeException) {
            // The test above is the one that asserts the seeder stops.
        }

        $this->assertDatabaseMissing('users', ['email' => 'manager@work-management.test']);
        $this->assertDatabaseMissing('users', ['email' => 'member@work-management.test']);
    }

    public function test_the_ticket_seeder_stops_outside_local_and_testing(): void
    {
        $this->seed(RoleSeeder::class);
        $this->seed(AdminUserSeeder::class);

        $this->app->detectEnvironment(fn () => 'production');

        $this->expectException(RuntimeException::class);

        app(TicketSeeder::class)->run();
    }

    public function test_the_ticket_seeder_creates_nothing_when_it_stops(): void
    {
        $this->seed(RoleSeeder::class);
        $this->seed(AdminUserSeeder::class);

        $this->app->detectEnvironment(fn () => 'production');

        try {
            app(TicketSeeder::class)->run();
        } catch (RuntimeException) {
            // The test above is the one that asserts the seeder stops.
        }

        $this->assertDatabaseCount('tickets', 0);
    }

    private function assertAdminPasswordIs(string $expected): void
    {
        $password = User::query()->where('email', 'admin@work-management.test')->value('password');

        $this->assertIsString($password);
        $this->assertTrue(Hash::check($expected, $password));
    }
}
