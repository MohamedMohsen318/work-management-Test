<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RoleSeeder;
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
}
