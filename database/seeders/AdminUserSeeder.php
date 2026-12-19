<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = (string) config('app.admin_email');
        $password = config('app.admin_password');

        if (! is_string($password) || $password === '') {
            if (app()->environment('production')) {
                throw new RuntimeException('ADMIN_PASSWORD is required to seed the admin account in production.');
            }

            $password = 'Admin@12345';
        }

        $admin = User::updateOrCreate(
            ['email' => $email],
            [
                'name' => 'مدير النظام',
                'password' => $password,
                'email_verified_at' => now(),
            ],
        );

        $admin->assignRole(Role::ADMIN);
    }
}
