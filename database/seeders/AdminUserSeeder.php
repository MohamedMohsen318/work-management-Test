<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    private const LOCAL_PASSWORD = 'Admin@12345';

    public function run(): void
    {
        $email = (string) config('app.admin_email');
        $existing = User::query()->where('email', $email)->first();

        if ($existing instanceof User) {
            $this->ensureIsAdmin($existing);

            return;
        }

        $admin = User::create([
            'name' => 'مدير النظام',
            'email' => $email,
            'password' => $this->passwordForNewAdmin(),
        ]);

        $admin->assignRole(Role::ADMIN);
    }

    /**
     * A seed that finds the account must leave it alone. Promoting a
     * stranger to admin by accident is worse than a seed that stops.
     */
    private function ensureIsAdmin(User $user): void
    {
        if ($user->hasRole(Role::ADMIN)) {
            return;
        }

        throw new RuntimeException(
            'The account '.$user->email.' already exists and is not an admin, so the seeder will not promote it. '
            .'Point ADMIN_EMAIL at a new address, or give that account the admin role yourself.'
        );
    }

    /**
     * Only a new account needs a password, so ADMIN_PASSWORD can leave the
     * environment once the admin exists. The known fallback is for local
     * work and tests, never for another environment.
     */
    private function passwordForNewAdmin(): string
    {
        $password = config('app.admin_password');

        if (is_string($password) && $password !== '') {
            return $password;
        }

        if (app()->environment(['local', 'testing'])) {
            return self::LOCAL_PASSWORD;
        }

        throw new RuntimeException('ADMIN_PASSWORD is required to create the admin account outside local and testing.');
    }
}
